<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Service;

use c975L\UiBundle\Contract\BundleScriptProviderInterface;
use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;

// Controller and stylesheet of public card backs, loaded site-wide, the controller registered only where a back shows
class AssetProvider implements BundleScriptProviderInterface, BundleStylesheetProviderInterface
{
    public function getScripts(): array
    {
        return [
            '@c975l/card-bundle/controllers.js',
        ];
    }

    public function getStylesheets(): array
    {
        return [
            'bundles/c975lcard/css/styles.min.css',
        ];
    }
}
