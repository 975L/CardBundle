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

// Optional tagged packs a back can be made for, as the site cuts its catalogue, else typed in the back office
#[AutoconfigureTag('c975l.card_pack_provider')]
interface CardPackProviderInterface
{
    /** @return array<string, string> pack key => name shown in the back office */
    public function getPacks(): array;
}
