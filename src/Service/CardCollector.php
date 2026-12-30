<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Service;

use c975L\CardBundle\Entity\CollectedCard;
use c975L\CardBundle\Enum\CardFinish;
use c975L\CardBundle\Repository\CollectedCardRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

// The single way a card enters a collection, the site choosing card and finish and checking CardFinish::requires()
class CardCollector
{
    public function __construct(
        private readonly CollectedCardRepository $collectedCardRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // Gives a card finish, null if already held, doubles refused by the unique index which closes the EntityManager
    public function grant(string $holder, string $reference, CardFinish $finish, string $source): ?CollectedCard
    {
        if (null !== $this->collectedCardRepository->findOneBy(['holder' => $holder, 'reference' => $reference, 'finish' => $finish])) {
            return null;
        }

        $collected = new CollectedCard($holder, $reference, $finish, $source);
        $this->entityManager->persist($collected);
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        return $collected;
    }
}
