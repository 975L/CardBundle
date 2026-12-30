<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Payment;

use c975L\CardBundle\Repository\CardSkinRepository;
use c975L\CardBundle\Service\CardCatalog;
use c975L\CardBundle\Service\CardHolder;
use c975L\CardBundle\Service\SkinCollector;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\PaymentBundle\Contract\AccountBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\RefundableBasketItemProviderInterface;
use c975L\PaymentBundle\Entity\Basket;
use c975L\PaymentBundle\Repository\BasketRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

// Skins sold per pack in the basket, id like "skin.toon.gob", given once paid as "shop" and taken back on refund
class SkinBasketItemProvider implements RefundableBasketItemProviderInterface, AccountBasketItemProviderInterface
{
    use CardBasketTrait;

    public const string KIND = 'cardskin';

    public function __construct(
        private readonly CardSkinRepository $skinRepository,
        private readonly SkinCollector $skinCollector,
        private readonly CardCatalog $cardCatalog,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
        private readonly BasketRepository $basketRepository,
    ) {
    }

    // The basket item type the skins are filed under
    public function getKind(): string
    {
        return self::KIND;
    }

    // The skin and pack an item id names, only while on sale
    public function findItem(int | string $id): ?object
    {
        $item = $this->item((string) $id);

        return true === $item?->isForSale() ? $item : null;
    }

    // Refuses a skin withdrawn, asked twice or already held for that pack, as the visitor fills the basket
    public function validateAddition(object $item, int $quantity): ?string
    {
        // A removal is never refused
        if ($quantity <= 0) {
            return null;
        }

        if (!$item instanceof SkinItem || !$item->isForSale()) {
            return $this->translator->trans('label.skin_unavailable', [], 'card');
        }

        // A skin is held once per pack: a second in the basket would be paid for nothing
        if ($quantity > 1) {
            return $this->translator->trans('label.skin_once', [], 'card');
        }

        $user = $this->security->getUser();

        return $user instanceof UserInterface && $this->holds($user, $item) ? $this->translator->trans('label.skin_already_held', [], 'card') : null;
    }

    // Rechecked at checkout, the skin maybe withdrawn or already earned, the account being needed to receive it
    public function validateCheckout(Basket $basket, array $itemsOfThisKind): ?string
    {
        $user = $this->accountOf($basket);
        if (null === $user) {
            return $this->noAccount($basket, 'label.sign_in_required_skin');
        }

        foreach ($itemsOfThisKind as $id => $itemContent) {
            $error = $this->checkoutError($user, (string) $id, (int) ($itemContent['quantity'] ?? 0));
            if (null !== $error) {
                return $error;
            }
        }

        return null;
    }

    // The skin as the basket stores it, named with its pack under the skins' heading
    public function toBasketData(object $item, int $quantity): array
    {
        \assert($item instanceof SkinItem);

        return $this->basketData($item->getId(), $item->skin->getName() . ' - ' . $this->cardCatalog->packName($item->pack), $item->skin->getImage(), (int) $item->skin->getPrice(), $item->skin->getVat(), 'label.card_skins', $quantity);
    }

    // Gives each skin even if withdrawn since, logging ones already earned or gone for refund, test baskets give nothing
    public function onBasketPaid(Basket $basket, array $itemsOfThisKind, array $checkoutData): void
    {
        $user = $basket->getUser();
        if (null === $user || $basket->isTestMode()) {
            return;
        }

        foreach (array_keys($itemsOfThisKind) as $id) {
            $item = $this->item((string) $id);
            if (null === $item || !$this->skinCollector->grant(CardHolder::ofUser($user), $item->skin, $item->pack, BackBasketItemProvider::SOURCE, paid: true)) {
                $this->logger->warning('Card skin {skin} paid in basket {basket} but not given to {holder}', ['skin' => $id, 'basket' => $basket->getId(), 'holder' => CardHolder::ofUser($user)]);
            }
        }
    }

    // A full refund takes back each skin the payment gave for its pack, the same one earned another way or paid by another order staying, a test basket having given none
    public function onBasketRefunded(Basket $basket, array $itemsOfThisKind): void
    {
        $user = $basket->getUser();
        if (null === $user || $basket->isTestMode()) {
            return;
        }

        foreach (array_keys($itemsOfThisKind) as $id) {
            $item = $this->item((string) $id);
            if (null !== $item && !$this->basketRepository->hasPaidFor($user, self::KIND, $id)) {
                $this->skinCollector->revoke(CardHolder::ofUser($user), $item->skin, $item->pack, BackBasketItemProvider::SOURCE);
            }
        }
    }

    // What refuses one line at the checkout, null when it can be paid
    private function checkoutError(UserInterface $user, string $id, int $quantity): ?string
    {
        $item = $this->findItem($id);
        if (null === $item) {
            return $this->translator->trans('label.skin_unavailable', [], 'card');
        }
        if ($quantity > 1) {
            return $this->translator->trans('label.skin_once', [], 'card');
        }

        return $this->holds($user, $item) ? $this->translator->trans('label.skin_already_held', [], 'card') : null;
    }

    // The skin and pack a product id names, on sale or not
    private function item(string $id): ?SkinItem
    {
        $found = $this->skinRepository->findByProductId($id);

        return null === $found ? null : new SkinItem(...$found);
    }

    // Whether the account already holds the skin for that pack, whichever way it got it
    private function holds(UserInterface $user, SkinItem $item): bool
    {
        return $this->skinCollector->holds(CardHolder::ofUser($user), $item->skin, $item->pack);
    }
}
