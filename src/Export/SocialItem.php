<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Export;

// One card finish for networks, still 1080x1350 and video 1080x1920 via still() and frame(t), added to the manifest
final readonly class SocialItem
{
    /** @param array<string, mixed> $entry what the manifest says of the card, the files and duration added by the export */
    public function __construct(
        public string $path,
        public string $postHtml,
        public string $reelHtml,
        public string $manifest,
        public array $entry = [],
    ) {
    }

    public function jpg(): string
    {
        return $this->path . '.jpg';
    }

    public function mp4(): string
    {
        return $this->path . '.mp4';
    }

    // The files this item leaves behind
    /** @return list<string> */
    public function outputs(): array
    {
        return [$this->jpg(), $this->mp4()];
    }

    // The manifest's entry as the export writes it
    /** @return array<string, mixed> */
    public function manifestEntry(float $duration): array
    {
        return [...$this->entry, 'jpg' => $this->jpg(), 'mp4' => $this->mp4(), 'duration' => $duration];
    }
}
