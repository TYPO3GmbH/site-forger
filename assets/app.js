import './css/app.scss';

/**
 * The scripts of Forger itself, each with the markup that needs it: a page loads only what it has. Everything two
 * applications share is in t3g/hottie-ui, which the template bundle brings.
 */
const scripts = [
    ['.form-rst-helper', () => import('./js/rst.js')],
    ['form[data-sprint-wizard]', () => import('./js/sprint-wizard.js')],
    ['[data-runs-page]', () => import('./js/command-runs.js')],
    ['.js-search-tabs', () => import('./js/search-tabs.js')],
    ['textarea[data-editor]', () => import('./js/textarea-editor.js')],
    ['[data-board-refresh]', () => import('./ts/sprint/live-board.ts')],
    ['forger-activity', () => import('./ts/activity/activity.ts')],
    ['forger-activity-stream', () => import('./ts/activity/stream.ts')],
    ['forger-activity-newcomers', () => import('./ts/activity/newcomers.ts')],
    ['forger-time-window', () => import('./ts/activity/time-window.ts')],
    ['forger-path-filter', () => import('./ts/filter/path-filter.ts')],
];

for (const [selector, load] of scripts) {
    if (document.querySelector(selector) !== null) {
        load().catch((error) => console.error(error));
    }
}
