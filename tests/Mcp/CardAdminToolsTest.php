<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Tests\Mcp;

use c975L\CardBundle\Entity\CardBack;
use c975L\CardBundle\Entity\CardSkin;
use c975L\CardBundle\Mcp\CardAdminTools;
use c975L\CardBundle\Mcp\CardRows;
use c975L\CardBundle\Repository\CardBackRepository;
use c975L\CardBundle\Repository\CardSkinRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;

class CardAdminToolsTest extends TestCase
{
    use CardGuardTrait;

    // An account editing nothing is refused every tool, an editor the administrator's
    public function testRefusals(): void
    {
        $editor = $this->tools(['site-role-editor']);
        foreach ([static fn (): array => $editor->sale('back', 1, 500), static fn (): array => $editor->delete('skin', 1)] as $call) {
            $this->assertStringContainsString('administrator', $this->refusal($call));
        }
        $none = $this->tools([]);
        foreach ([static fn (): array => $none->skin(1), static fn (): array => $none->createSkin('item-1'), static fn (): array => $none->editSkin(1, 'item-1')] as $call) {
            $this->assertStringContainsString('may not', $this->refusal($call));
        }
    }

    // A skin added unpublished with a slug kept unique, renamed with its slug kept, an empty name refused
    public function testCreateAndEditSkin(): void
    {
        $skins = $this->createStub(CardSkinRepository::class);
        $skins->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?CardSkin => 'item-1' === $criteria['slug'] ? new CardSkin() : null);
        $persisted = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });
        $tools = $this->tools(['site-role-editor'], skins: $skins, entityManager: $entityManager);

        $this->assertSame('item-1-2', $tools->createSkin(' Item 1 ')['slug']);
        $this->assertInstanceOf(CardSkin::class, $persisted[0]);
        $this->assertSame(['Item 1', false, null], [$persisted[0]->getName(), $persisted[0]->isPublished(), $persisted[0]->getPrice()]);
        $this->assertSame('The name is empty.', $this->refusal(static fn (): array => $tools->createSkin(' ')));

        $skin = new CardSkin()->setName('item-1')->setSlug('item-1');
        $tools = $this->tools(['site-role-editor'], skin: $skin);
        $tools->editSkin(1, 'item-2');
        $this->assertSame(['item-2', 'item-1'], [$skin->getName(), $skin->getSlug()]);
        $this->assertSame('The name is empty.', $this->refusal(static fn (): array => $tools->editSkin(1, ' ')));
        $this->assertSame(['item-2', 'item-1', false], [$tools->skin(1)['name'], $tools->skin(1)['slug'], $tools->skin(1)['published']]);
    }

    // One standard back kept, only what is given changed, a skin never standard, an unknown kind refused
    public function testSale(): void
    {
        $back = new CardBack()->setName('item-1')->setPublished(true)->setPosition(3);
        $other = new CardBack()->setName('item-2')->setStandard(true);
        $backs = $this->createStub(CardBackRepository::class);
        $backs->method('find')->willReturn($back);
        $backs->method('findBy')->willReturn([$other]);
        $tools = $this->tools(['site-role-admin'], $backs, skin: new CardSkin());

        $tools->sale('back', 1, 500, standard: true);
        $this->assertSame([true, false, 500, 3, true], [$back->isStandard(), $other->isStandard(), $back->getPrice(), $back->getPosition(), $back->isPublished()]);
        $this->assertStringContainsString('Only a back', $this->refusal(static fn (): array => $tools->sale('skin', 1, standard: true)));
        $this->assertSame('The kind is back or skin.', $this->refusal(static fn (): array => $tools->sale('card', 1)));
    }

    // A back someone holds unpublished rather than deleted
    public function testDeleteHeld(): void
    {
        $back = new CardBack()->setName('item-1')->setPublished(true);
        $backs = $this->createStub(CardBackRepository::class);
        $backs->method('find')->willReturn($back);
        $collected = $this->createStub(EntityRepository::class);
        $collected->method('count')->willReturn(1);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($collected);

        $this->assertFalse($this->tools(['site-role-admin'], $backs, $entityManager)->delete('back', 1)['deleted']);
        $this->assertFalse($back->isPublished());
    }

    // A skin nobody holds removed
    public function testDeleteUnheld(): void
    {
        $skin = new CardSkin()->setName('item-1');
        $collected = $this->createStub(EntityRepository::class);
        $collected->method('count')->willReturn(0);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($collected);
        $entityManager->expects($this->once())->method('remove')->with($skin);

        $this->assertTrue($this->tools(['site-role-admin'], entityManager: $entityManager, skin: $skin)->delete('skin', 1)['deleted']);
    }

    // The tools for an account holding the role entries given
    /** @param list<string> $roles */
    private function tools(array $roles, ?CardBackRepository $backs = null, ?EntityManagerInterface $entityManager = null, ?CardSkin $skin = null, ?CardSkinRepository $skins = null): CardAdminTools
    {
        if (null === $skins) {
            $skins = $this->createStub(CardSkinRepository::class);
            $skins->method('find')->willReturn($skin);
        }
        $guard = $this->guard($roles);

        return new CardAdminTools($guard, new CardRows($guard), $backs ?? $this->createStub(CardBackRepository::class), $skins, $entityManager ?? $this->createStub(EntityManagerInterface::class));
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}
