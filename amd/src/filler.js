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
 * Fill in and sign the PDF.
 *
 * @module     mod_pdfsigner/filler
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {renderDocument, place} from 'mod_pdfsigner/pdfjs';
import {capture} from 'mod_pdfsigner/signaturepad';

/* global M */

const str = (id, a) => M.util.get_string(id, 'mod_pdfsigner', a);

/**
 * Is a field filled in?
 *
 * @param {Object} f
 * @returns {Boolean}
 */
const filled = (f) => f.value !== '' && f.value !== null && f.value !== undefined;

/**
 * Build the widget for one field.
 *
 * @param {Object} f
 * @param {Function} changed
 * @returns {HTMLElement}
 */
const widget = (f, changed) => {
    const wrap = document.createElement('div');
    wrap.className = 'pdfsigner-input pdfsigner-input-' + f.input + (f.required ? ' required' : '');
    wrap.title = f.label;
    let control;
    if (f.input === 'signature') {
        control = document.createElement('button');
        control.type = 'button';
        const show = () => {
            control.innerHTML = '';
            if (filled(f)) {
                const img = document.createElement('img');
                img.src = f.value;
                img.alt = str('signature');
                control.appendChild(img);
            } else {
                control.textContent = f.label || str('clicktosign');
            }
        };
        control.addEventListener('click', async() => {
            const data = await capture(f.label || str('signature'));
            if (data) {
                f.value = data;
                show();
                changed();
            }
        });
        show();
    } else if (f.input === 'checkbox') {
        control = document.createElement('input');
        control.type = 'checkbox';
        control.checked = f.value === '1';
        control.addEventListener('change', () => {
            f.value = control.checked ? '1' : '';
            changed();
        });
    } else {
        control = document.createElement(f.input === 'textarea' ? 'textarea' : 'input');
        if (f.input !== 'textarea') {
            control.type = f.input === 'date' ? 'date' : 'text';
        }
        control.value = f.value || '';
        control.placeholder = f.label;
        control.readOnly = !!f.locked;
        control.addEventListener('input', () => {
            f.value = control.value;
            changed();
        });
    }
    control.setAttribute('aria-label', f.label + (f.required ? ' (' + str('required') + ')' : ''));
    wrap.appendChild(control);
    return wrap;
};

/**
 * Initialise.
 *
 * @param {String} selector of the filler root
 */
export const init = async(selector) => {
    const root = document.querySelector(selector);
    const config = JSON.parse(root.dataset.config);
    const container = root.querySelector('[data-region="pages"]');
    const button = root.querySelector('[data-action="submit"]');
    const progress = root.querySelector('[data-region="progress"]');
    const fields = config.fields;

    const update = () => {
        const required = fields.filter((f) => f.required);
        const done = required.filter(filled).length;
        progress.textContent = str('progress', {done, total: required.length});
        fields.forEach((f) => f.el?.classList.toggle('missing', f.required && !filled(f)));
        button.disabled = done < required.length;
    };

    try {
        const pages = await renderDocument(config.pdfurl, container);
        fields.forEach((f) => {
            const page = pages.find((p) => p.number === f.page);
            if (!page) {
                return;
            }
            f.el = widget(f, update);
            place(f.el, f);
            page.layer.appendChild(f.el);
        });
    } catch (e) {
        container.textContent = str('cannotrender');
        Notification.exception(e);
        return;
    }
    update();

    button.addEventListener('click', async() => {
        try {
            await Notification.saveCancelPromise(str('confirmsigntitle'), str('confirmsign'), str('signdocument'));
        } catch (e) {
            return; // Cancelled.
        }
        button.disabled = true;
        root.classList.add('pdfsigner-busy');
        try {
            await Ajax.call([{
                methodname: 'mod_pdfsigner_submit',
                args: {
                    cmid: config.cmid,
                    values: fields.map((f) => ({fieldid: f.id, value: filled(f) ? String(f.value) : ''})),
                },
            }])[0];
            window.location.href = M.cfg.wwwroot + '/mod/pdfsigner/view.php?id=' + config.cmid + '&signed=1';
        } catch (e) {
            root.classList.remove('pdfsigner-busy');
            button.disabled = false;
            Notification.exception(e);
        }
    });
};
