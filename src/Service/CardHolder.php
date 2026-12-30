<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Service;

use c975L\CardBundle\Contract\HolderStoreInterface;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\UiBundle\Service\FavoriteService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

// Caller's collection, the signed-in account or device token, the same key UiBundle uses for favorites and plays
class CardHolder
{
    /** @param iterable<HolderStoreInterface> $stores */
    public function __construct(
        private readonly FavoriteService $favoriteService,
        private readonly Security $security,
        #[AutowireIterator('c975l.card_holder_store')]
        private readonly iterable $stores,
    ) {
    }

    // Returns the key or null, handing device holdings to the account on every call since no login event sees the token
    public function resolve(?string $token): ?string
    {
        $holder = $this->favoriteService->resolveHolder($token);
        if (null !== $holder && null !== $token && $holder !== $token && 1 === preg_match(FavoriteService::TOKEN_PATTERN, $token)) {
            foreach ($this->stores as $store) {
                // Read before writing: a member whose device keeps its token would otherwise lock the table on every call for nothing
                if ($store->hasHolder($token)) {
                    $store->moveHolder($token, $holder);
                }
            }
        }

        return $holder;
    }

    // The key of an account, as the collection holds it
    public static function ofUser(UserInterface $user): string
    {
        return 'u' . $user->getId();
    }

    // Whether a key is an account's rather than a device's token, which is hexadecimal
    public static function isAccountKey(string $holder): bool
    {
        return 1 === preg_match('/^u\d+$/', $holder);
    }

    // The key as a log may carry it: an account's as it is, a device's token - the only credential of its collection - as the start of its hash, enough to tell two devices apart
    public static function forLog(string $holder): string
    {
        return self::isAccountKey($holder) ? $holder : substr(hash('sha256', $holder), 0, 12);
    }

    // Whether the caller is signed in, the collection then being safe from a lost phone - an account not saved yet has no key, its collection still being the device's
    public function isAccount(): bool
    {
        $user = $this->security->getUser();

        return $user instanceof UserInterface && null !== $user->getId();
    }
}
