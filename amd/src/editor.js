// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * WebLab assignment submission editor and live read-only viewer.
 *
 * @module     assignsubmission_weblab/editor
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {mount} from 'filter_weblab/viewer';
import {normalise} from 'filter_weblab/config';
import {PRESETS, CATEGORIES} from 'filter_weblab/presets';
import {getStrings} from 'core/str';

/**
 * Safely parse a JSON string.
 *
 * @param {string} raw
 * @returns {Object|null}
 */
const safeParse = (raw) => {
    if (!raw) {
        return null;
    }
    try {
        const obj = JSON.parse(raw);
        return obj && typeof obj === 'object' ? obj : null;
    } catch (e) {
        return null;
    }
};

/**
 * Build a weblab-v1 configuration object from teacher settings.
 *
 * @param {Object} opts
 * @returns {Object}
 */
const buildConfig = (opts) => {
    const custom = safeParse(opts.starterConfig);
    if (custom && custom.schema === 'weblab-v1') {
        return custom;
    }
    const cfg = {
        schema: 'weblab-v1',
        viewport: opts.viewport || 'desktop',
        autorun: true,
    };
    if (opts.preset) {
        cfg.preset = opts.preset;
    }
    if (Array.isArray(opts.libs) && opts.libs.length) {
        cfg.libs = opts.libs;
    }
    return cfg;
};

/**
 * The exercise with the files of the student. A configuration that has files does not read its built-in exercise any more,
 * so the libraries, the fake API, the media and the read-only files of that exercise are taken over first.
 *
 * @param {Object} config
 * @param {Object} files
 * @returns {Object}
 */
const withFiles = (config, files) => Object.assign({}, normalise(config), {files});

/**
 * Mount the interactive WebLab editor inside the submission form.
 *
 * @param {string} hostId
 * @param {string} fieldName
 * @param {Object} opts
 */
export const initEditor = async(hostId, fieldName, opts = {}) => {
    const host = document.getElementById(hostId);
    const input = document.querySelector(`input[name="${fieldName}"]`);
    if (!host || !input) {
        return;
    }
    const baseCfg = buildConfig(opts);
    const savedFiles = safeParse(input.value);
    // Reset goes back to the files of the teacher, also when they come from a built-in exercise.
    const startFiles = normalise(baseCfg).files;
    await mount(host, savedFiles ? withFiles(baseCfg, savedFiles) : baseCfg, {
        readOnly: false,
        startFiles,
        allowedLibs: opts.allowedLibs || [],
        allowedHosts: opts.allowedHosts || [],
        onChange: (changed) => {
            input.value = JSON.stringify(changed);
        },
    });
};

/**
 * Mount the live read-only WebLab viewer for grading and review.
 *
 * @param {string} hostId
 * @param {string} payload
 * @param {Object} opts
 */
export const initViewer = async(hostId, payload, opts = {}) => {
    const host = document.getElementById(hostId);
    const savedFiles = safeParse(payload);
    if (!host || !savedFiles) {
        return;
    }
    const baseCfg = buildConfig(opts);
    // Without startFiles Reset shows the submitted files again.
    await mount(host, withFiles(baseCfg, savedFiles), {
        readOnly: true,
        allowedLibs: opts.allowedLibs || [],
        allowedHosts: opts.allowedHosts || [],
    });
};

/**
 * Enhance the preset text field in the assignment settings form with a grouped dropdown of built-in presets.
 *
 * @param {string} inputId
 */
export const initPresetPicker = async(inputId) => {
    const input = document.getElementById(inputId);
    if (!input || input.dataset.weblabPicker) {
        return;
    }
    input.dataset.weblabPicker = '1';
    const requests = [{key: 'preset_none', component: 'assignsubmission_weblab'}]
        .concat(CATEGORIES.map((cat) => ({key: `presetcat_${cat}`, component: 'filter_weblab'})))
        .concat(PRESETS.map((p) => ({key: `preset_${p.id}`, component: 'filter_weblab'})));
    let labels = [];
    try {
        labels = await getStrings(requests);
    } catch (e) {
        return;
    }
    const select = document.createElement('select');
    select.className = 'custom-select form-select';
    select.id = `${inputId}_select`;
    // The label of the form belongs to the hidden field: let it name the list.
    const label = document.querySelector(`label[for="${inputId}"]`);
    if (label) {
        label.htmlFor = select.id;
    }
    const noneOpt = document.createElement('option');
    noneOpt.value = '';
    noneOpt.textContent = labels[0] || '';
    select.appendChild(noneOpt);

    const catOffset = 1;
    const presetOffset = 1 + CATEGORIES.length;
    const byCat = new Map();
    CATEGORIES.forEach((cat, idx) => {
        const group = document.createElement('optgroup');
        group.label = labels[catOffset + idx] || cat;
        byCat.set(cat, group);
        select.appendChild(group);
    });
    PRESETS.forEach((preset, idx) => {
        const opt = document.createElement('option');
        opt.value = preset.id;
        opt.textContent = labels[presetOffset + idx] || preset.id;
        const parent = byCat.get(preset.category) || select;
        parent.appendChild(opt);
    });

    if (input.value && !PRESETS.some((p) => p.id === input.value)) {
        const customOpt = document.createElement('option');
        customOpt.value = input.value;
        customOpt.textContent = input.value;
        select.appendChild(customOpt);
    }
    select.value = input.value;
    select.addEventListener('change', () => {
        input.value = select.value;
    });
    input.hidden = true;
    input.insertAdjacentElement('afterend', select);
};
