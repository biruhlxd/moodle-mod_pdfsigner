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
 * Loads the bundled pdf.js library (thirdparty/pdfjs) once.
 *
 * @module     mod_pdfsigner/pdfjs
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global M */

/** The AMD name pdf.js registers itself under. */
const MODULE = 'pdfjs-dist/build/pdf';

let promise = null;

/**
 * Get pdf.js.
 *
 * @returns {Promise<Object>} the pdfjsLib object
 */
export const load = () => {
    if (!promise) {
        const base = M.cfg.wwwroot + '/mod/pdfsigner/thirdparty/pdfjs/';
        promise = new Promise((resolve, reject) => {
            window.require.config({paths: {[MODULE]: base + 'pdf.min'}});
            window.require([MODULE], (lib) => {
                lib = lib || window.pdfjsLib;
                lib.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.js';
                resolve(lib);
            }, reject);
        });
    }
    return promise;
};

/**
 * Render every page of a PDF into a container.
 *
 * Each page becomes a div.pdfsigner-page holding a canvas and an empty
 * div.pdfsigner-layer on top of it, where fields are positioned in percentages.
 *
 * @param {String} url
 * @param {HTMLElement} container
 * @returns {Promise<Array>} [{number, element, layer}]
 */
export const renderDocument = async(url, container) => {
    const pdfjs = await load();
    // Eval disabled: defence in depth against malicious fonts (CVE-2024-4367).
    const doc = await pdfjs.getDocument({url, isEvalSupported: false, withCredentials: true}).promise;
    container.innerHTML = '';
    const width = Math.min(container.clientWidth || 800, 1000);
    const ratio = window.devicePixelRatio || 1;
    const pages = [];
    for (let n = 1; n <= doc.numPages; n++) {
        const page = await doc.getPage(n);
        const scale = width / page.getViewport({scale: 1}).width;
        const viewport = page.getViewport({scale});

        const element = document.createElement('div');
        element.className = 'pdfsigner-page';
        element.dataset.page = n;
        element.style.width = viewport.width + 'px';
        element.style.aspectRatio = viewport.width + ' / ' + viewport.height;

        const canvas = document.createElement('canvas');
        canvas.width = Math.floor(viewport.width * ratio);
        canvas.height = Math.floor(viewport.height * ratio);
        element.appendChild(canvas);

        const layer = document.createElement('div');
        layer.className = 'pdfsigner-layer';
        element.appendChild(layer);

        container.appendChild(element);
        await page.render({
            canvasContext: canvas.getContext('2d'),
            viewport,
            transform: ratio === 1 ? null : [ratio, 0, 0, ratio, 0, 0],
        }).promise;
        pages.push({number: n, element, layer});
    }
    return pages;
};

/**
 * Position an element over a page layer using fractional coordinates.
 *
 * @param {HTMLElement} el
 * @param {Object} f with x, y, w, h in 0..1
 */
export const place = (el, f) => {
    el.style.left = (f.x * 100) + '%';
    el.style.top = (f.y * 100) + '%';
    el.style.width = (f.w * 100) + '%';
    el.style.height = (f.h * 100) + '%';
};
