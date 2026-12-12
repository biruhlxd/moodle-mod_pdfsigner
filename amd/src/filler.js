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
import ModalEvents from 'core/modal_events';
import ModalSaveCancel from 'core/modal_save_cancel';
import {renderDocument, place} from 'mod_pdfsigner/pdfjs';
import {capture} from 'mod_pdfsigner/signaturepad';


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
 * Confirm signing in a dialog holding the inputs add-ons added (sign_dialog_inputs hook).
 *
 * @param {String} html the inputs
 * @returns {Promise<Array|null>} name/value pairs, or null when cancelled
 */
const askInputs = (html) => new Promise((resolve) => {
    ModalSaveCancel.create({
        title: str('confirmsigntitle'),
        body: '<form><p>' + str('confirmsign') + '</p>' + html + '</form>',
        buttons: {save: str('signdocument')},
        removeOnClose: true,
        show: true,
    }).then((modal) => {
        let result = null;
        modal.getRoot().on(ModalEvents.save, (e) => {
            const form = modal.getRoot()[0].querySelector('form');
            if (!form.reportValidity()) {
                e.preventDefault();
                return;
            }
            result = [...form.querySelectorAll('[name]')].map((el) => {
                if (el.type === 'checkbox') {
                    return {name: el.name, value: el.checked ? '1' : ''};
                }
                return {name: el.name, value: el.value};
            });
        });
        modal.getRoot().on(ModalEvents.hidden, () => resolve(result));
        return modal;
    }).catch((e) => {
        Notification.exception(e);
        resolve(null);
    });
});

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
        const inputs = root.querySelector('[data-region="signinputs"]');
        let extra = [];
        if (inputs) {
            extra = await askInputs(inputs.innerHTML);
            if (!extra) {
                return; // Cancelled.
            }
        } else {
            try {
                await Notification.saveCancelPromise(str('confirmsigntitle'), str('confirmsign'), str('signdocument'));
            } catch (e) {
                return; // Cancelled.
            }
        }
        button.disabled = true;
        root.classList.add('pdfsigner-busy');
        try {
            await Ajax.call([{
                methodname: 'mod_pdfsigner_submit',
                args: {
                    cmid: config.cmid,
                    values: fields.map((f) => ({fieldid: f.id, value: filled(f) ? String(f.value) : ''})),
                    extra,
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
