/**
 * The search that pins to a pinned board, in the dialog of its button "Pin", see
 * templates/sprint/_pinned_parts.html.twig: while someone types, it suggests issues and reviews with a preview of
 * each, see PinnedBoardController::search(). A pick pins at once: it puts the type and the number into the form and
 * sends it. Enter without a suggestion sends what was typed, like an address. The arrow keys move through the
 * suggestions. The dialog of the template bundle opens and closes, see searchdialog.js.
 */
interface Suggestion {
    type: 'issue' | 'change';
    label: string;
    number: number;
    title: string;
    state: string;
    stateLabel: string;
    context: string;
    pinned: boolean;
}

const DELAY_MS = 200;
const MIN_LENGTH = 2;

/**
 * The text with the typed words marked where they stand in it, built from text nodes only.
 */
function highlighted(text: string, term: string): DocumentFragment {
    const fragment = document.createDocumentFragment();
    const start = term === '' ? -1 : text.toLowerCase().indexOf(term.toLowerCase());
    if (start < 0) {
        fragment.append(text);
        return fragment;
    }
    const mark = document.createElement('mark');
    mark.textContent = text.slice(start, start + term.length);
    fragment.append(text.slice(0, start), mark, text.slice(start + term.length));
    return fragment;
}

function span(className: string, ...content: (Node | string)[]): HTMLSpanElement {
    const element = document.createElement('span');
    element.className = className;
    element.append(...content);
    return element;
}

class PinSearch {
    private readonly input: HTMLInputElement;
    private readonly type: HTMLInputElement;
    private readonly results: HTMLUListElement;
    private readonly message: HTMLElement;
    private suggestions: Suggestion[] = [];
    private active = -1;
    private timer: number | undefined;
    private request: AbortController | null = null;

    constructor(private readonly form: HTMLFormElement, private readonly url: string) {
        this.input = form.querySelector<HTMLInputElement>('input[name="item"]')!;
        this.type = form.querySelector<HTMLInputElement>('input[name="type"]')!;
        this.results = form.querySelector<HTMLUListElement>('.search-dialog-results')!;
        this.message = form.querySelector<HTMLElement>('.search-dialog-message')!;
        this.input.addEventListener('input', () => this.onInput());
        this.input.addEventListener('keydown', (event) => this.onKey(event));
    }

    private onInput(): void {
        const term = this.input.value.trim();
        window.clearTimeout(this.timer);
        if (term.length < MIN_LENGTH) {
            this.request?.abort();
            this.suggestions = [];
            this.close();
            return;
        }
        this.timer = window.setTimeout(() => void this.search(term), DELAY_MS);
    }

    private onKey(event: KeyboardEvent): void {
        const count = this.suggestions.length;
        if (event.key === 'ArrowDown' && count > 0) {
            event.preventDefault();
            this.show();
            this.moveTo((this.active + 1) % count);
        } else if (event.key === 'ArrowUp' && count > 0) {
            event.preventDefault();
            this.moveTo((this.active - 1 + count) % count);
        } else if (event.key === 'Enter' && !this.results.hidden && this.active >= 0) {
            event.preventDefault();
            this.pick(this.suggestions[this.active]);
        }
    }

    private async search(term: string): Promise<void> {
        this.request?.abort();
        const request = new AbortController();
        this.request = request;
        this.form.classList.add('is-loading');
        try {
            const url = `${this.url}?${new URLSearchParams({term}).toString()}`;
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: request.signal});
            this.suggestions = response.ok ? (await response.json()) as Suggestion[] : [];
            this.render(term);
        } catch {
            // Aborted for newer words, or the server is away: the list stays as it is
        } finally {
            if (this.request === request) {
                this.form.classList.remove('is-loading');
            }
        }
    }

    private render(term: string): void {
        this.results.replaceChildren(
            ...this.suggestions.map((suggestion, index) => this.option(suggestion, index, term)),
        );
        this.active = -1;
        const first = this.suggestions.findIndex((suggestion) => !suggestion.pinned);
        if (first >= 0) {
            this.moveTo(first);
        }
        this.show();
    }

    /**
     * A suggestion as a preview: what it is, its number and title, then the column it goes to and where it belongs.
     */
    private option(suggestion: Suggestion, index: number, term: string): HTMLLIElement {
        const option = document.createElement('li');
        option.id = `${this.results.id}-${index}`;
        option.className = `search-field-option${suggestion.pinned ? ' is-selected' : ''}`;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.setAttribute('aria-disabled', suggestion.pinned ? 'true' : 'false');
        const icon = this.form.querySelector<HTMLTemplateElement>(`template[data-pin-icon="${suggestion.type}"]`);
        const swatch = span(`legend-swatch board-state-${suggestion.state}`);
        swatch.setAttribute('aria-hidden', 'true');
        const meta = [suggestion.stateLabel, suggestion.context].filter(Boolean).join(' · ');
        option.append(
            span('search-field-option-icon', icon?.content.cloneNode(true) ?? ''),
            span(
                'search-field-option-body',
                span(
                    'search-field-label',
                    span('search-field-key', suggestion.label),
                    ' ',
                    highlighted(suggestion.title, term),
                ),
                span('search-field-meta', swatch, suggestion.pinned ? `Pinned already · ${meta}` : meta),
            ),
        );
        option.addEventListener('mousedown', (event) => event.preventDefault());
        option.addEventListener('mousemove', () => this.moveTo(index));
        option.addEventListener('click', () => this.pick(suggestion));
        return option;
    }

    private moveTo(index: number): void {
        this.active = index;
        for (const [position, option] of [...this.results.children].entries()) {
            option.classList.toggle('is-active', position === index);
            option.setAttribute('aria-selected', position === index ? 'true' : 'false');
        }
        const option = this.results.children[index];
        option?.scrollIntoView({block: 'nearest'});
        this.input.setAttribute('aria-activedescendant', option?.id ?? '');
    }

    private pick(suggestion: Suggestion | undefined): void {
        if (suggestion === undefined || suggestion.pinned) {
            return;
        }
        this.type.value = suggestion.type;
        this.input.value = String(suggestion.number);
        this.close();
        this.form.requestSubmit();
    }

    private show(): void {
        if (this.input.value.trim().length < MIN_LENGTH || this.request === null) {
            return;
        }
        const empty = this.suggestions.length === 0;
        this.results.hidden = empty;
        this.message.hidden = !empty;
        this.message.textContent = empty ? 'Nothing matches. Paste a number or an address to pin it.' : '';
        this.input.setAttribute('aria-expanded', empty ? 'false' : 'true');
    }

    private close(): void {
        this.results.hidden = true;
        this.message.hidden = true;
        this.input.setAttribute('aria-expanded', 'false');
        this.input.removeAttribute('aria-activedescendant');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    for (const form of document.querySelectorAll<HTMLFormElement>('form[data-pin-search]')) {
        new PinSearch(form, form.dataset.pinSearch ?? '');
    }
});

export {};
