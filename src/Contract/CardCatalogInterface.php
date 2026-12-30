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

// Optional tagged site catalogue, never stored here, cards named by reference and shown raw without it
#[AutoconfigureTag('c975l.card_catalog')]
interface CardCatalogInterface
{
    // The card's name, null for a reference the catalogue no longer knows
    public function getCardName(string $reference): ?string;
}
