<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Tests\Export;

use c975L\CardBundle\Export\ExportDirectory;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;

class ExportDirectoryTest extends TestCase
{
    // Nothing set, the project and the state where it always stood
    public function testTheProjectByDefault(): void
    {
        foreach ([null, '', ' '] as $value) {
            $this->assertSame('/project/paper/a.pdf', $this->directory($value)->path('paper/a.pdf'));
            $this->assertSame('/project/Construction/card-export.json', $this->directory($value)->stateFile());
        }
    }

    // A folder set takes both, its "~/" being the home and its closing slash of no matter
    public function testTheFolderSet(): void
    {
        $this->assertSame('/cards/paper/a.pdf', $this->directory('/cards/')->path('paper/a.pdf'));
        $this->assertSame('/cards/card-export.json', $this->directory('/cards')->stateFile());
        $this->assertSame(getenv('HOME') . '/cards/a.pdf', $this->directory('~/cards')->path('a.pdf'));
    }

    // A relative folder would land wherever the command is run from
    public function testARelativeFolderIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->directory('cards')->path('a.pdf');
    }

    // Without a home, "~/" would name a folder at the root of the disk
    public function testAHomeMissingIsRefused(): void
    {
        $home = getenv('HOME');
        putenv('HOME');
        try {
            $this->directory('~/cards')->path('a.pdf');
            $this->fail('Refused');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('no home folder', $exception->getMessage());
        } finally {
            putenv(false === $home ? 'HOME' : 'HOME=' . $home);
        }
    }

    private function directory(?string $value): ExportDirectory
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturn($value);

        return new ExportDirectory($config, '/project');
    }
}
