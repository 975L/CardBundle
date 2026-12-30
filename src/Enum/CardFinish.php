<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Enum;

// The three finishes of a card, a holding being a card plus a finish, their names and effects left to the site
enum CardFinish: string
{
    case Normal = 'normal';
    case Shiny = 'shiny';
    case Magic = 'magic';

    // The sign written after the card's number and under each slot of an album, the same on every site so a finish is read without a word
    public function mark(): string
    {
        return match ($this) {
            self::Normal => '●',
            self::Shiny => '◆',
            self::Magic => '✦',
        };
    }

    // From the plainest to the rarest, the order an album lays them out in
    public function rank(): int
    {
        return match ($this) {
            self::Normal => 0,
            self::Shiny => 1,
            self::Magic => 2,
        };
    }

    // The finish below, for a site that only gives a finish over the one under it (La Guilde) - CardCollector never imposes it, Papa Câlin drawing any finish at random
    public function requires(): ?self
    {
        return match ($this) {
            self::Normal => null,
            self::Shiny => self::Normal,
            self::Magic => self::Shiny,
        };
    }

    // The rarest of those given, the one a card is shown in when several are held, null when none is
    /** @param iterable<self> $finishes */
    public static function best(iterable $finishes): ?self
    {
        $best = null;
        foreach ($finishes as $finish) {
            if (null === $best || $finish->rank() > $best->rank()) {
                $best = $finish;
            }
        }

        return $best;
    }
}
