<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Entity;

use c975L\CardBundle\Enum\CardFinish;
use c975L\CardBundle\Repository\CollectedCardRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// One finish of one card held by reference, keyed "u<id>" or by device token so devices collect before signup
#[ORM\Entity(repositoryClass: CollectedCardRepository::class)]
#[ORM\Table(name: 'card_collected')]
#[ORM\UniqueConstraint(name: 'uniq_card_collected', columns: ['holder', 'reference', 'finish'])]
#[ORM\Index(name: 'idx_card_collected_holder', columns: ['holder'])]
class CollectedCard
{
    use HoldingTrait;

    public function __construct(
        #[ORM\Column(length: 40)]
        #[Assert\Length(max: 40)]
        private string $holder,
        #[ORM\Column(length: 80)]
        #[Assert\Length(max: 80)]
        private string $reference,
        #[ORM\Column(length: 10, enumType: CardFinish::class)]
        private CardFinish $finish,
        // What gave it, in the site's own words ("quiz", "draw", "app"), so a collection can tell its ways in apart
        #[ORM\Column(length: 20)]
        #[Assert\Length(max: 20)]
        private string $source,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getFinish(): CardFinish
    {
        return $this->finish;
    }
}
