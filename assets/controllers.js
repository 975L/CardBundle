/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { startStimulusApp } from '@symfony/stimulus-bundle';

// Front-end controllers on public pages, loaded as their own <script type="module"> tag (see the site's importmap.php), joining the one Stimulus application the other c975L bundles share
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;

// Dynamic import() makes AssetMapper load these lazily, keys matching the data-controller identifiers
const LAZY_CONTROLLERS = {
    'card-back': () => import('./js/back.js'),
};

const registered = new Set();

// Registers only controllers present in the document, Stimulus still picking up elements already in the DOM
function registerPresentControllers() {
    for (const [identifier, load] of Object.entries(LAZY_CONTROLLERS)) {
        if (registered.has(identifier) || !document.querySelector(`[data-controller~="${identifier}"]`)) {
            continue;
        }

        registered.add(identifier);
        load().then((module) => app.register(identifier, module.default));
    }
}

registerPresentControllers();

// Turbo swaps the <body> without re-running this module, so a page reached by navigation would otherwise never get its own lazy controllers
document.addEventListener('turbo:load', registerPresentControllers);
