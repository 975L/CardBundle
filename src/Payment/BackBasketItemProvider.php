<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Payment;

use c975L\CardBundle\Entity\CardBack;
use c975L\CardBundle\Repository\CardBackRepository;
use c975L\CardBundle\Repository\CollectedBackRepository;
use c975L\CardBundle\Service\BackCollector;
use c975L\CardBundle\Service\CardCatalog;
use c975L\CardBundle\Service\CardHolder;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\PaymentBundle\Contract\AccountBasketItemProviderInterface;
use c975L\PaymentBundle\Contract\RefundableBasketItemProviderInterface;
use c975L\PaymentBundle\Entity\Basket;
use c975L\PaymentBundle\Repository\BasketRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

// Backs sold in PaymentBundle's basket, needing an account, given as "shop" once paid and taken back on refund
class BackBasketItemProvider implements RefundableBasketItemProviderInterface, AccountBasketItemProviderInterface
{
    use CardBasketTrait;

    public const string KIND = 'cardback';

    // What a back bought on the site is given as, beside the stores' "apple" and "google"
    public const string SOURCE = 'shop';

    public function __construct(
        private readonly CardBackRepository $backRepository,
        private readonly CollectedBackRepository $collectedBackRepository,
        private readonly BackCollector $backCollector,
        private readonly CardCatalog $cardCatalog,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
        private readonly BasketRepository $basketRepository,
    ) {
    }

    // The basket item type the backs are filed under
    public function getKind(): string
    {
        return self::KIND;
    }

    // The back an item id names, only while it is on sale
    public function findItem(int | string $id): ?object
    {
        $back = $this->backRepository->find((int) $id);

        return null !== $back && $back->isForSale() ? $back : null;
    }

    // Refuses a back withdrawn, asked twice or already held, as the visitor fills the basket
    public function validateAddition(object $item, int $quantity): ?string
    {
        // A removal is never refused
        if ($quantity <= 0) {
            return null;
        }

        if (!$item instanceof CardBack || !$item->isForSale()) {
            return $this->translator->trans('label.back_unavailable', [], 'card');
        }

        // A back is held once: a second in the basket would be paid for nothing
        if ($quantity > 1) {
            return $this->translator->trans('label.back_once', [], 'card');
        }

        $user = $this->security->getUser();

        return $user instanceof UserInterface && $this->holds($user, $item) ? $this->translator->trans('label.back_already_held', [], 'card') : null;
    }

    // Rechecked at checkout, the back maybe withdrawn or already earned, the account being needed to receive it
    public function validateCheckout(Basket $basket, array $itemsOfThisKind): ?string
    {
        $user = $this->accountOf($basket);
        if (null === $user) {
            return $this->noAccount($basket, 'label.sign_in_required');
        }

        foreach ($itemsOfThisKind as $id => $itemContent) {
            $back = $this->findItem($id);
            if (null === $back) {
                return $this->translator->trans('label.back_unavailable', [], 'card');
            }
            if ((int) ($itemContent['quantity'] ?? 0) > 1) {
                return $this->translator->trans('label.back_once', [], 'card');
            }
            if ($this->holds($user, $back)) {
                return $this->translator->trans('label.back_already_held', [], 'card');
            }
        }

        return null;
    }

    // The back as the basket stores it, under the card backs' heading
    public function toBasketData(object $item, int $quantity): array
    {
        \assert($item instanceof CardBack);

        return $this->basketData((int) $item->getId(), (string) $item->getName(), $item->getImage(), (int) $item->getPrice(), $item->getVat(), 'label.card_backs', $quantity);
    }

    // Gives each back even if withdrawn since, logging ones already earned or gone for refund, test baskets give nothing
    public function onBasketPaid(Basket $basket, array $itemsOfThisKind, array $checkoutData): void
    {
        $user = $basket->getUser();
        if (null === $user || $basket->isTestMode()) {
            return;
        }

        foreach (array_keys($itemsOfThisKind) as $id) {
            $back = $this->backRepository->find((int) $id);
            if (null === $back || !$this->backCollector->grant(CardHolder::ofUser($user), $back, self::SOURCE, paid: true)) {
                $this->logger->warning('Card back {back} paid in basket {basket} but not given to {holder}', ['back' => $back?->getSlug() ?? $id, 'basket' => $basket->getId(), 'holder' => CardHolder::ofUser($user)]);
            }
        }
    }

    // A full refund takes back each back the payment gave, the same one earned another way or paid by another order staying, a test basket having given none
    public function onBasketRefunded(Basket $basket, array $itemsOfThisKind): void
    {
        $user = $basket->getUser();
        if (null === $user || $basket->isTestMode()) {
            return;
        }

        foreach (array_keys($itemsOfThisKind) as $id) {
            $back = $this->backRepository->find((int) $id);
            if (null !== $back && !$this->basketRepository->hasPaidFor($user, self::KIND, $id)) {
                $this->backCollector->revoke(CardHolder::ofUser($user), $back, self::SOURCE);
            }
        }
    }

    // Whether the account already holds the back, whichever way it got it
    private function holds(UserInterface $user, CardBack $back): bool
    {
        return null !== $this->collectedBackRepository->findOneBy(['holder' => CardHolder::ofUser($user), 'back' => $back]);
    }
}
