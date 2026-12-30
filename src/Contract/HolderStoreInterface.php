<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Contract;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

// Holder-keyed data a site keeps, handed to the account by CardHolder and erased by HolderAnonymizedListener
#[AutoconfigureTag('c975l.card_holder_store')]
interface HolderStoreInterface
{
    // Whether the holder has anything at all, read before a move that would otherwise lock the table for nothing
    public function hasHolder(string $holder): bool;

    // Moves $from to $to within the account's daily caps, since any 32-hex string is a fresh token and token caps cap nothing
    public function moveHolder(string $from, string $to): void;

    // Forgets everything of the holder
    public function deleteByHolder(string $holder): void;
}
