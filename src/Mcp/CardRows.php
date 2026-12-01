<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use Doctrine\Persistence\ObjectRepository;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Component\String\Slugger\AsciiSlugger;

// What the card tools share: the roles of the screens, the name an agent gives a back or a skin, its slug kept unique
class CardRows
{
    public function __construct(
        private readonly McpGuard $guard,
    ) {
    }

    // The backs and skins are the editor's, as on the back office
    public function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the card backs and skins.');
    }

    // Pricing, publishing and deleting are the administrator's
    public function admin(): void
    {
        $this->guard->role('site-role-admin', 'Only an administrator prices, publishes or deletes a back or a skin.');
    }

    // A name cut to its column, an empty one refused
    public function name(string $name): string
    {
        $text = mb_substr(trim($name), 0, 60);
        if ('' === $text) {
            throw new ToolCallException('The name is empty.');
        }

        return $text;
    }

    // A slug from the name, a number added while another row of the repository holds it
    /** @param ObjectRepository<object> $repository */
    public function slug(string $name, ObjectRepository $repository, string $fallback): string
    {
        $base = trim(mb_substr(strtolower(new AsciiSlugger()->slug($name)->toString()), 0, 70), '-') ?: $fallback;
        $slug = $base;
        for ($number = 2; null !== $repository->findOneBy(['slug' => $slug]); ++$number) {
            $slug = $base . '-' . $number;
        }

        return $slug;
    }
}
