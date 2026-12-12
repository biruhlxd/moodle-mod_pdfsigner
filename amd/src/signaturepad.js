// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Minimal pointer-based signature pad, plus a modal to capture a signature.
 *
 * @module     mod_pdfsigner/signaturepad
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';


/**
 * Drawing surface.
 */
export class SignaturePad {
    /**
     * @param {HTMLCanvasElement} canvas
     */
    constructor(canvas) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.ctx.lineWidth = 2.5;
        this.ctx.lineCap = 'round';
        this.ctx.lineJoin = 'round';
        this.ctx.strokeStyle = '#0b1f66';
        this.empty = true;
        this.last = null;
        canvas.style.touchAction = 'none';
        canvas.addEventListener('pointerdown', (e) => this.start(e));
        canvas.addEventListener('pointermove', (e) => this.move(e));
        ['pointerup', 'pointercancel', 'pointerleave'].forEach((t) => canvas.addEventListener(t, () => {
            this.last = null;
        }));
    }

    /**
     * Canvas coordinates of a pointer event.
     *
     * @param {PointerEvent} e
     * @returns {Object}
     */
    point(e) {
        const r = this.canvas.getBoundingClientRect();
        return {
            x: (e.clientX - r.left) * this.canvas.width / r.width,
            y: (e.clientY - r.top) * this.canvas.height / r.height,
        };
    }

    /**
     * @param {PointerEvent} e
     */
    start(e) {
        e.preventDefault();
        this.canvas.setPointerCapture?.(e.pointerId);
        this.last = this.point(e);
        this.mid = this.last;
        // A dot for a simple tap.
        this.ctx.beginPath();
        this.ctx.arc(this.last.x, this.last.y, this.ctx.lineWidth / 2, 0, Math.PI * 2);
        this.ctx.fillStyle = this.ctx.strokeStyle;
        this.ctx.fill();
        this.empty = false;
    }

    /**
     * @param {PointerEvent} e
     */
    move(e) {
        if (!this.last) {
            return;
        }
        e.preventDefault();
        const p = this.point(e);
        const mid = {x: (this.last.x + p.x) / 2, y: (this.last.y + p.y) / 2};
        // Quadratic curve through midpoints gives a smooth stroke.
        this.ctx.beginPath();
        this.ctx.moveTo(this.mid.x, this.mid.y);
        this.ctx.quadraticCurveTo(this.last.x, this.last.y, mid.x, mid.y);
        this.ctx.stroke();
        this.last = p;
        this.mid = mid;
    }

    /**
     * Wipe.
     */
    clear() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        this.empty = true;
    }

    /**
     * @returns {Boolean}
     */
    isEmpty() {
        return this.empty;
    }

    /**
     * PNG of the drawing cropped to its ink.
     *
     * @returns {String} data URL
     */
    toDataURL() {
        const {width, height} = this.canvas;
        const data = this.ctx.getImageData(0, 0, width, height).data;
        let top = height;
        let left = width;
        let right = -1;
        let bottom = -1;
        for (let y = 0; y < height; y++) {
            for (let x = 0; x < width; x++) {
                if (data[(y * width + x) * 4 + 3] > 0) {
                    if (x < left) {
                        left = x;
                    }
                    if (x > right) {
                        right = x;
                    }
                    if (y < top) {
                        top = y;
                    }
                    bottom = y;
                }
            }
        }
        if (right < 0) {
            return '';
        }
        const pad = 4;
        left = Math.max(0, left - pad);
        top = Math.max(0, top - pad);
        right = Math.min(width - 1, right + pad);
        bottom = Math.min(height - 1, bottom + pad);
        const out = document.createElement('canvas');
        out.width = right - left + 1;
        out.height = bottom - top + 1;
        out.getContext('2d').drawImage(this.canvas, left, top, out.width, out.height, 0, 0, out.width, out.height);
        return out.toDataURL('image/png');
    }
}

/**
 * Ask the user to draw a signature.
 *
 * @param {String} title
 * @returns {Promise<String|null>} PNG data URL, or null if cancelled
 */
export const capture = async(title) => {
    const body = '<p class="text-muted">' + M.util.get_string('drawsignature', 'mod_pdfsigner') + '</p>' +
        '<canvas class="pdfsigner-sigpad" width="700" height="220"></canvas>' +
        '<button type="button" class="btn btn-link px-0" data-action="clear">' +
        M.util.get_string('clear', 'mod_pdfsigner') + '</button>';
    const modal = await ModalSaveCancel.create({
        title,
        body,
        buttons: {save: M.util.get_string('adoptsign', 'mod_pdfsigner')},
        removeOnClose: true,
        large: true,
    });
    return new Promise((resolve) => {
        let result = null;
        modal.getRoot().on(ModalEvents.save, (e) => {
            if (!modal.pad || modal.pad.isEmpty()) {
                e.preventDefault();
                return;
            }
            result = modal.pad.toDataURL();
        });
        modal.getRoot().on(ModalEvents.hidden, () => resolve(result));
        modal.getBodyPromise().then(() => {
            const root = modal.getRoot()[0];
            modal.pad = new SignaturePad(root.querySelector('canvas.pdfsigner-sigpad'));
            root.querySelector('[data-action="clear"]').addEventListener('click', () => modal.pad.clear());
            return null;
        }).catch(() => null);
        modal.show();
    });
};
