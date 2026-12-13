<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Export;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Where the exported files land: the folder "card-export-directory" names on the local machine, the project when it is empty. Read at each call, a worker outliving the setting
class ExportDirectory
{
    // The state of the last runs, beside the files it describes, and where it stands when the files land under the project
    private const string STATE_FILE = 'card-export.json';
    private const string PROJECT_STATE_FILE = 'Construction/' . self::STATE_FILE;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // The file a source's relative path names
    /** @throws \InvalidArgumentException when the folder set is not an absolute path */
    public function path(string $relative): string
    {
        return ($this->directory() ?? $this->projectDir) . '/' . $relative;
    }

    // The state of the last runs
    /** @throws \InvalidArgumentException when the folder set is not an absolute path */
    public function stateFile(): string
    {
        return $this->path(null === $this->directory() ? self::PROJECT_STATE_FILE : self::STATE_FILE);
    }

    // The folder set, its "~/" read as the home of whoever runs the export and refused without one, null when none is
    private function directory(): ?string
    {
        $directory = rtrim(trim((string) $this->configService->get('card-export-directory')), '/');
        if ('' === $directory) {
            return null;
        }
        if (str_starts_with($directory, '~/')) {
            $home = (string) getenv('HOME');
            if ('' === $home) {
                throw new \InvalidArgumentException('"card-export-directory" starts with "~/", but the process knows no home folder. Give an absolute path.');
            }
            $directory = $home . substr($directory, 1);
        }
        if (!str_starts_with($directory, '/')) {
            throw new \InvalidArgumentException(\sprintf('"card-export-directory" refused: "%s". Expected an absolute path, or one starting with "~/".', $directory));
        }

        return $directory;
    }
}
