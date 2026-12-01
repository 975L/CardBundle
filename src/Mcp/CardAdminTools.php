<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Mcp;

use c975L\CardBundle\Entity\CardBack;
use c975L\CardBundle\Entity\CardSkin;
use c975L\CardBundle\Entity\CollectedBack;
use c975L\CardBundle\Entity\CollectedSkin;
use c975L\CardBundle\Repository\CardBackRepository;
use c975L\CardBundle\Repository\CardSkinRepository;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The skins as an editor writes them, and what is sold of the backs and skins as an administrator keeps it: price, tax, rank, publication, the standard back, a deletion refused while someone holds it
class CardAdminTools
{
    public function __construct(
        private readonly McpGuard $guard,
        private readonly CardRows $rows,
        private readonly CardBackRepository $backRepository,
        private readonly CardSkinRepository $skinRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('card_skin_get', 'Card skin', 'A skin of the card faces: name, slug, price in cents, tax, rank, published, and the packs it has a picture for.', $this->skin(...));
        yield new McpTool('card_skin_create', 'Add an unpublished skin', 'Adds a skin, unpublished and not for sale, with its name; its pictures are uploaded pack by pack on the back office.', $this->createSkin(...), true);
        yield new McpTool('card_skin_edit', 'Write a skin', 'Renames a skin, its slug staying as it is.', $this->editSkin(...), true);
        yield new McpTool('card_sale', 'Sell a back or a skin', 'For an administrator: changes only the price in cents, tax, rank or publication given of a back or a skin, and makes a back the standard one, the others unmarked.', $this->sale(...), true);
        yield new McpTool('card_delete', 'Delete a back or a skin', 'For an administrator: deletes a back or a skin nobody holds; one someone holds is unpublished instead, which keeps the purchases.', $this->delete(...), true, true);
    }

    // A skin with the packs it has a picture for
    /**
     * @param int $skin id of the skin
     *
     * @return array<string, mixed>
     */
    public function skin(int $skin): array
    {
        $this->rows->editor();
        $found = $this->foundSkin($skin);

        return ['id' => $found->getId(), 'name' => $found->getName(), 'slug' => $found->getSlug(), 'price' => $found->getPrice(), 'vat' => $found->getVat(), 'position' => $found->getPosition(), 'published' => $found->isPublished(), 'packs' => $found->getPacks()];
    }

    // A skin added unpublished, its slug made from its name and kept unique
    /**
     * @param string $name name of the skin
     *
     * @return array{id: ?int, slug: ?string}
     */
    public function createSkin(string $name): array
    {
        $this->rows->editor();
        $text = $this->rows->name($name);
        $skin = new CardSkin()->setName($text)->setSlug($this->rows->slug($text, $this->skinRepository, 'skin'))->setPublished(false);
        $this->guard->valid($skin);
        $this->entityManager->persist($skin);
        $this->entityManager->flush();

        return ['id' => $skin->getId(), 'slug' => $skin->getSlug()];
    }

    // A skin renamed, its slug kept
    /**
     * @param int    $skin id of the skin
     * @param string $name its new name
     *
     * @return array{id: ?int}
     */
    public function editSkin(int $skin, string $name): array
    {
        $this->rows->editor();
        $found = $this->foundSkin($skin);
        $found->setName($this->rows->name($name));
        $this->guard->valid($found);
        $this->entityManager->flush();

        return ['id' => $found->getId()];
    }

    // What is sold of a back or a skin, only what is given, one standard back kept
    /**
     * @param string $kind      back or skin
     * @param int    $id        id of the back or skin
     * @param ?int   $price     its price in cents
     * @param ?float $vat       its tax rate in percent
     * @param ?int   $position  its rank
     * @param ?bool  $published whether it is offered
     * @param ?bool  $standard  for a back, whether it is the one every card wears by default
     *
     * @return array{id: ?int, published: bool}
     */
    public function sale(string $kind, int $id, ?int $price = null, ?float $vat = null, ?int $position = null, ?bool $published = null, ?bool $standard = null): array
    {
        $this->rows->admin();
        $row = $this->row($kind, $id);
        $row->setPrice($price ?? $row->getPrice())->setVat($vat ?? $row->getVat())->setPosition($position ?? $row->getPosition())->setPublished($published ?? $row->isPublished());
        if (null !== $standard) {
            $this->standard($row, $standard);
        }
        $this->guard->valid($row);
        $this->entityManager->flush();

        return ['id' => $row->getId(), 'published' => $row->isPublished()];
    }

    // A back or a skin deleted when nobody holds it, unpublished otherwise
    /**
     * @param string $kind back or skin
     * @param int    $id   id of the back or skin
     *
     * @return array{id: int, deleted: bool}
     */
    public function delete(string $kind, int $id): array
    {
        $this->rows->admin();
        $row = $this->row($kind, $id);
        [$collected, $field] = $row instanceof CardBack ? [CollectedBack::class, 'back'] : [CollectedSkin::class, 'skin'];
        if (0 < $this->entityManager->getRepository($collected)->count([$field => $row])) {
            $row->setPublished(false);
            $this->entityManager->flush();

            return ['id' => $id, 'deleted' => false];
        }
        $this->entityManager->remove($row);
        $this->entityManager->flush();

        return ['id' => $id, 'deleted' => true];
    }

    // A back or a skin by its kind and id
    private function row(string $kind, int $id): CardBack | CardSkin
    {
        return match ($kind) {
            'back' => $this->backRepository->find($id) ?? throw new ToolCallException(sprintf('No card back %d.', $id)),
            'skin' => $this->foundSkin($id),
            default => throw new ToolCallException('The kind is back or skin.'),
        };
    }

    // A skin by its id
    private function foundSkin(int $id): CardSkin
    {
        return $this->skinRepository->find($id) ?? throw new ToolCallException(sprintf('No card skin %d.', $id));
    }

    // A back made the standard one, the others unmarked as its screen does
    private function standard(CardBack | CardSkin $row, bool $standard): void
    {
        if (!$row instanceof CardBack) {
            throw new ToolCallException('Only a back is the standard one.');
        }
        if ($standard) {
            foreach ($this->backRepository->findBy(['standard' => true]) as $other) {
                $other->setStandard($other === $row);
            }
        }
        $row->setStandard($standard);
    }
}
