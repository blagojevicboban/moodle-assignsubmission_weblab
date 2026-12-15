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
    const startFiles = baseCfg.files ? Object.assign({}, baseCfg.files) : undefined;
    const mountCfg = savedFiles ? Object.assign({}, baseCfg, {files: savedFiles}) : baseCfg;
    await mount(host, mountCfg, {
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
    const startFiles = baseCfg.files ? Object.assign({}, baseCfg.files) : undefined;
    await mount(host, Object.assign({}, baseCfg, {files: savedFiles}), {
        readOnly: true,
        startFiles,
        allowedLibs: opts.allowedLibs || [],
        allowedHosts: opts.allowedHosts || [],
    });
};
