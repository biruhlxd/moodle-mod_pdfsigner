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
 * Teacher field editor: place, move, resize and label fields on the PDF.
 *
 * @module     mod_pdfsigner/editor
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {add as toast} from 'core/toast';
import {renderDocument, place} from 'mod_pdfsigner/pdfjs';

/* global M */

let root;
let config;
let fields = [];
let selected = null;
let pending = null;
let dirty = false;
let nextuid = 1;

const str = (id, a) => M.util.get_string(id, 'mod_pdfsigner', a);
const typeOf = (type) => config.types.find((t) => t.type === type);
const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));

/**
 * Show a field's properties in the side panel.
 */
const showProperties = () => {
    const panel = root.querySelector('[data-region="properties"]');
    panel.hidden = !selected;
    root.querySelectorAll('.pdfsigner-field').forEach((el) => {
        el.classList.toggle('selected', selected !== null && el.dataset.uid == selected.uid);
    });
    if (!selected) {
        return;
    }
    panel.querySelector('[data-region="typename"]').textContent = typeOf(selected.type)?.name ?? selected.type;
    panel.querySelector('[name="label"]').value = selected.label;
    panel.querySelector('[name="required"]').checked = selected.required;
};

/**
 * Text shown inside a field box.
 *
 * @param {Object} f
 * @returns {String}
 */
const caption = (f) => (f.label || typeOf(f.type)?.name || f.type) + (f.required ? ' *' : '');

/**
 * Create the DOM element of a field.
 *
 * @param {Object} f
 * @param {Array} pages
 */
const draw = (f, pages) => {
    const page = pages.find((p) => p.number === f.page);
    if (!page) {
        return;
    }
    const el = document.createElement('div');
    el.className = 'pdfsigner-field pdfsigner-type-' + f.type;
    el.dataset.uid = f.uid;
    el.tabIndex = 0;
    el.innerHTML = '<span class="pdfsigner-caption"></span><span class="pdfsigner-handle" aria-hidden="true"></span>';
    el.querySelector('.pdfsigner-caption').textContent = caption(f);
    place(el, f);
    page.layer.appendChild(el);
    f.el = el;

    el.addEventListener('pointerdown', (e) => {
        e.stopPropagation();
        e.preventDefault();
        selected = f;
        showProperties();
        const rect = page.layer.getBoundingClientRect();
        const resizing = e.target.classList.contains('pdfsigner-handle');
        const start = {x: e.clientX, y: e.clientY, fx: f.x, fy: f.y, fw: f.w, fh: f.h};
        el.setPointerCapture(e.pointerId);
        const move = (ev) => {
            const dx = (ev.clientX - start.x) / rect.width;
            const dy = (ev.clientY - start.y) / rect.height;
            if (resizing) {
                f.w = clamp(start.fw + dx, 0.01, 1 - f.x);
                f.h = clamp(start.fh + dy, 0.01, 1 - f.y);
            } else {
                f.x = clamp(start.fx + dx, 0, 1 - f.w);
                f.y = clamp(start.fy + dy, 0, 1 - f.h);
            }
            place(el, f);
            dirty = true;
        };
        const up = () => {
            el.removeEventListener('pointermove', move);
            el.removeEventListener('pointerup', up);
        };
        el.addEventListener('pointermove', move);
        el.addEventListener('pointerup', up);
    });
    el.addEventListener('keydown', (e) => {
        const step = e.shiftKey ? 0.01 : 0.002;
        const moves = {ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step]};
        if (moves[e.key]) {
            e.preventDefault();
            f.x = clamp(f.x + moves[e.key][0], 0, 1 - f.w);
            f.y = clamp(f.y + moves[e.key][1], 0, 1 - f.h);
            place(el, f);
            dirty = true;
        } else if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            remove(f);
        }
    });
};

/**
 * Remove a field.
 *
 * @param {Object} f
 */
const remove = (f) => {
    f.el?.remove();
    fields = fields.filter((x) => x !== f);
    if (selected === f) {
        selected = null;
    }
    dirty = true;
    showProperties();
};

/**
 * Save all fields.
 */
const save = async() => {
    const button = root.querySelector('[data-action="save"]');
    button.disabled = true;
    try {
        await Ajax.call([{
            methodname: 'mod_pdfsigner_save_fields',
            args: {
                cmid: config.cmid,
                fields: fields.map((f) => ({
                    type: f.type, label: f.label, page: f.page,
                    x: f.x, y: f.y, w: f.w, h: f.h, required: f.required,
                })),
            },
        }])[0];
        dirty = false;
        toast(str('fieldssaved'));
    } catch (e) {
        Notification.exception(e);
    } finally {
        button.disabled = false;
    }
};

/**
 * Initialise.
 *
 * @param {String} selector of the editor root
 */
export const init = async(selector) => {
    root = document.querySelector(selector);
    config = JSON.parse(root.dataset.config);
    const container = root.querySelector('[data-region="pages"]');

    let pages;
    try {
        pages = await renderDocument(config.pdfurl, container);
    } catch (e) {
        container.textContent = str('cannotrender');
        Notification.exception(e);
        return;
    }

    fields = config.fields.map((f) => ({...f, uid: nextuid++}));
    fields.forEach((f) => draw(f, pages));

    // Palette: choose a type, then click the page to drop it.
    root.querySelectorAll('[data-fieldtype]').forEach((btn) => btn.addEventListener('click', () => {
        pending = btn.dataset.fieldtype;
        root.querySelectorAll('[data-fieldtype]').forEach((b) => b.classList.toggle('active', b === btn));
        root.classList.add('pdfsigner-placing');
    }));

    pages.forEach((page) => page.layer.addEventListener('pointerdown', (e) => {
        if (!pending) {
            selected = null;
            showProperties();
            return;
        }
        const type = typeOf(pending);
        const rect = page.layer.getBoundingClientRect();
        const f = {
            uid: nextuid++,
            type: type.type,
            label: type.name,
            page: page.number,
            w: type.defaultw,
            h: type.defaulth,
            required: true,
        };
        f.x = clamp((e.clientX - rect.left) / rect.width - f.w / 2, 0, 1 - f.w);
        f.y = clamp((e.clientY - rect.top) / rect.height - f.h / 2, 0, 1 - f.h);
        fields.push(f);
        draw(f, pages);
        selected = f;
        pending = null;
        root.classList.remove('pdfsigner-placing');
        root.querySelectorAll('[data-fieldtype]').forEach((b) => b.classList.remove('active'));
        dirty = true;
        showProperties();
        root.querySelector('[data-region="properties"] [name="label"]').focus();
    }));

    const panel = root.querySelector('[data-region="properties"]');
    panel.querySelector('[name="label"]').addEventListener('input', (e) => {
        if (selected) {
            selected.label = e.target.value;
            selected.el.querySelector('.pdfsigner-caption').textContent = caption(selected);
            dirty = true;
        }
    });
    panel.querySelector('[name="required"]').addEventListener('change', (e) => {
        if (selected) {
            selected.required = e.target.checked;
            selected.el.querySelector('.pdfsigner-caption').textContent = caption(selected);
            dirty = true;
        }
    });
    panel.querySelector('[data-action="delete"]').addEventListener('click', () => selected && remove(selected));
    root.querySelector('[data-action="save"]').addEventListener('click', save);

    window.addEventListener('beforeunload', (e) => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    showProperties();
};
