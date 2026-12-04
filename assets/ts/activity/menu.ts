import { html, nothing, type TemplateResult } from 'lit';
import { classMap } from 'lit/directives/class-map.js';
import { icon } from './definitions';

/**
 * How a menu looks and where it opens.
 */
export interface MenuOptions {
    /**
     * What the button says: the choice made.
     */
    label: TemplateResult | string;
    /**
     * What the menu holds, for a screen reader.
     */
    name: string;
    title?: string;
    /**
     * An icon of the template bundle before the label.
     */
    icon?: string;
    /**
     * An avatar in the place of the icon, like the person picked.
     */
    avatar?: TemplateResult | typeof nothing;
    /**
     * Whether the menu has a choice other than its default: the button stands out.
     */
    active?: boolean;
    /**
     * The menu opens to the left of the button, for a menu at the right edge.
     */
    end?: boolean;
    /**
     * A part of a switch, like "Custom" beside the ranges, in place of a button of its own.
     */
    segment?: boolean;
    /**
     * A small, light button, for a menu in the head of a chart beside a small switch.
     */
    small?: boolean;
    /**
     * The choices have a check: the active ones show it.
     */
    check?: boolean;
    /**
     * A size of the menu: "wide" for a search in it, "fit" for a daypicker.
     */
    size?: 'wide' | 'fit';
    /**
     * A selector of the part of the menu that takes the focus when the menu opens, like a search field.
     */
    focus?: string;
}

/**
 * A menu of the activity: a button with the choice made, and a dropdown of the template bundle below it. All menus
 * of the filter and of the charts are this one, so they look and behave alike. A click on a choice closes the menu.
 * A choice with "data-dropdown-keep" leaves it open, to pick several.
 *
 * The classes go through classMap(): Bootstrap marks the open button and menu with "show", and a new label must
 * not take that away.
 */
export function menu(options: MenuOptions, content: TemplateResult): TemplateResult {
    const segment = options.segment ?? false;
    const button = {
        'toggle-item': segment,
        'dropdown-button': !segment,
        'dropdown-toggle': !segment,
        'dropdown-button-sm': !segment && (options.small ?? false),
        'is-active': options.active ?? false,
    };
    const panel = {
        'dropdown-menu': true,
        'dropdown-menu-end': options.end ?? false,
        'dropdown-menu-check': options.check ?? false,
        'dropdown-menu-wide': options.size === 'wide',
        'dropdown-menu-fit': options.size === 'fit',
    };

    return html`
        <div class="dropdown" @shown.bs.dropdown=${(event: Event) => focusOnOpen(event, options.focus)}>
            <button
                type="button"
                class=${classMap(button)}
                data-bs-toggle="dropdown"
                aria-expanded="false"
                title=${options.title ?? nothing}
            >
                ${options.avatar ?? (options.icon === undefined ? nothing : icon(options.icon))}
                <span>${options.label}</span>
            </button>
            <div class=${classMap(panel)} aria-label=${options.name}>${content}</div>
        </div>
    `;
}

function focusOnOpen(event: Event, selector: string | undefined): void {
    if (selector !== undefined) {
        (event.currentTarget as HTMLElement).querySelector<HTMLElement>(selector)?.focus();
    }
}

/**
 * Closes the menu a part of it is in, like the daypicker after the second day: a click on its button closes it,
 * as Bootstrap does.
 */
export function closeMenu(inside: Element): void {
    const button = inside.closest('.dropdown')?.querySelector<HTMLElement>('[data-bs-toggle="dropdown"]');
    if (button?.classList.contains('show')) {
        button.click();
    }
}
