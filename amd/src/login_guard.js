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
 * Watches the login page for code that is added after the page was loaded.
 *
 * It cannot see code that only listens to the keyboard, and code that runs before it can switch it off.
 *
 * @module     local_activeguard/login_guard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {alert as showAlert} from 'core/notification';
import {getStrings} from 'core/str';

const reported = new Set();

/**
 * Returns the server of an address, or an empty text for this site and for addresses that open no server.
 *
 * @param {string} address
 * @returns {string}
 */
const foreignHost = (address) => {
    try {
        const url = new URL(address, window.location.href);
        return /^https?:$/.test(url.protocol) && url.origin !== window.location.origin ? url.hostname : '';
    } catch (e) {
        return '';
    }
};

/**
 * Tells the site about a change, each one once.
 *
 * @param {string} change
 * @param {string} host
 */
const report = (change, host) => {
    const key = change + '/' + host;
    if (reported.has(key)) {
        return;
    }
    reported.add(key);
    // Nobody who only wants to log in should see an error of this report.
    fetchMany([{methodname: 'local_activeguard_report_login_change', args: {change, host}}], true, false)[0]
        .catch(() => null);
};

/**
 * Server to which a form sends, if it is another one.
 *
 * @param {HTMLFormElement} form
 * @returns {string}
 */
const targetHost = (form) => foreignHost(form.getAttribute('action') || '');

/**
 * Looks at an element that was added.
 *
 * @param {Element} element
 * @param {Set} known servers of scripts that the page itself has loaded
 */
const inspect = (element, known) => {
    const scripts = element.matches('script[src]') ? [element] : [...element.querySelectorAll('script[src]')];
    scripts.map((script) => foreignHost(script.src))
        .filter((host) => host && !known.has(host))
        .forEach((host) => report('script', host));
    const forms = element.matches('form') ? [element] : [...element.querySelectorAll('form')];
    forms.filter((form) => form.querySelector('input[type="password"]'))
        .map(targetHost)
        .filter((host) => host)
        .forEach((host) => report('form', host));
};

/**
 * Starts watching.
 *
 * @param {boolean} enforce whether a form with a password may not be sent to another server
 */
export const init = (enforce) => {
    const known = new Set([...document.scripts].map((script) => foreignHost(script.src)));
    new MutationObserver((changes) => changes.forEach((change) => {
        if (change.type === 'attributes') {
            const host = change.target.matches('form') ? targetHost(change.target) : '';
            if (host) {
                report('target', host);
            }
            return;
        }
        [...change.addedNodes].filter((node) => node.nodeType === Node.ELEMENT_NODE).forEach((node) => inspect(node, known));
    })).observe(document.documentElement, {
        attributeFilter: ['action'],
        childList: true,
        subtree: true,
    });

    document.addEventListener('submit', (event) => {
        const host = event.target.querySelector('input[type="password"]') ? targetHost(event.target) : '';
        if (!host) {
            return;
        }
        report('target', host);
        if (enforce) {
            event.preventDefault();
            event.stopImmediatePropagation();
            getStrings([
                {key: 'stop_login_title', component: 'local_activeguard'},
                {key: 'stop_login_page', component: 'local_activeguard'},
            ]).then(([title, text]) => showAlert(title, text)).catch(() => null);
        }
    }, true);
};
