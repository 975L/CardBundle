/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// Base for a site back controller drawing on a canvas, only in view and once for reduced-motion visitors
import { Controller } from "@hotwired/stimulus";

const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");

export default class extends Controller {
    connect() {
        if (!this.wanted()) {
            return;
        }
        this.canvas = document.createElement("canvas");
        this.canvas.className = "card-back__sky";
        this.canvas.setAttribute("aria-hidden", "true");
        this.element.append(this.canvas);
        this.observer = new IntersectionObserver(([entry]) => {
            cancelAnimationFrame(this.frame);
            if (entry.isIntersecting) {
                this.canvas.width = this.canvas.clientWidth * devicePixelRatio;
                this.canvas.height = this.canvas.clientHeight * devicePixelRatio;
                this.draw(performance.now());
            }
        });
        this.observer.observe(this.element);
    }

    disconnect() {
        this.observer?.disconnect();
        cancelAnimationFrame(this.frame);
        this.canvas?.remove();
    }

    // Whether this back draws anything
    wanted() {
        return true;
    }

    // One frame, the canvas cleared
    paint() {}

    // Whether to draw a still picture rather than a moving one
    get still() {
        return reduce.matches;
    }

    draw(time) {
        const context = this.canvas.getContext("2d");
        context.clearRect(0, 0, this.canvas.width, this.canvas.height);
        this.paint(context, time);
        if (!this.still) {
            this.frame = requestAnimationFrame((next) => this.draw(next));
        }
    }
}
