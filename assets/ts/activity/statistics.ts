import { html, nothing, type PropertyValues, type TemplateResult } from 'lit';
import { customElement, property } from 'lit/decorators.js';
import { fetchStatistics } from './api';
import './closed-years';
import './exchange';
import './filter';
import { comparedWith, type FigureGroup } from './figures';
import './flow';
import './newcomers';
import './patterns';
import { LightElement } from './light-element';
import { Loader } from './loader';
import { type ActivityState } from './state';
import './timeline';
import type { ActivityStatistics as Statistics } from './types';

const REFRESH_SECONDS = 60;

/**
 * The statistics of the activity: one board of all of it, or of one user, see personalBoard(), the key figures, the waits, what came in and went out,
 * the new contributors, the events over time and per weekday and hour, what was closed over the years. Only the
 * time window changes it: so each widget has its fixed place, see ".widget-grid". It loads them with the API
 * and renders them again every minute while the window ends now.
 */
@customElement('forger-activity-statistics')
export class ActivityStatisticsElement extends LightElement {
    @property({ attribute: false }) state!: ActivityState;
    @property({ attribute: 'api-url' }) apiUrl = '';
    @property({ attribute: 'statistics-url' }) statisticsUrl = '';
    @property({ attribute: 'stream-url' }) streamUrl = '';
    @property({ attribute: 'week-hours-api-url' }) weekHoursApiUrl = '';
    @property({ attribute: 'days-api-url' }) daysApiUrl = '';
    @property({ attribute: 'newcomers-api-url' }) newcomersApiUrl = '';
    @property({ attribute: 'closed-years-api-url' }) closedYearsApiUrl = '';
    @property({ attribute: 'exchange-api-url' }) exchangeApiUrl = '';
    @property({ attribute: 'changes-url' }) changesUrl = '';

    private readonly loader = new Loader<Statistics>(this);
    private timer: number | undefined;

    private get statistics(): Statistics | null {
        return this.loader.data;
    }

    override disconnectedCallback(): void {
        super.disconnectedCallback();
        window.clearTimeout(this.timer);
    }

    protected override willUpdate(changed: PropertyValues<this>): void {
        // The patterns and the charts with settings of their own load their own data: a change of those settings
        // alone leaves the statistics as they are
        const withoutPatterns = (state: ActivityState | undefined): string => JSON.stringify(state === undefined
            ? null
            : {
                ...state,
                hours: null,
                year: null,
                split: null,
                timelineInterval: null,
                flowInterval: null,
            });
        const patternOnly = changed.get('state') !== undefined
            && withoutPatterns(changed.get('state')) === withoutPatterns(this.state);
        if ((changed.has('state') && !patternOnly) || changed.has('apiUrl')) {
            void this.load();
        }
    }

    protected override render(): TemplateResult {
        const statistics = this.statistics;

        return html`
            <div class="d-flex flex-wrap row-gap-2 column-gap-3 align-items-center mb-4">
                <forger-activity-filter
                    section="time"
                    start
                    .state=${this.state}
                    page-url=${this.statisticsUrl}
                ></forger-activity-filter>
                ${statistics === null ? nothing : html`
                    <p class="text-muted small mb-0">
                        <strong class="fw-semibold text-body">${windowLabel(statistics)}</strong>
                        ${this.fromTheStart() ? nothing : html` · ${comparedWith(statistics)}`}
                    </p>
                `}
            </div>
            ${this.board()}
        `;
    }

    /**
     * A window without a first day starts with the first day of Forge: no time before it to compare with.
     */
    private fromTheStart(): boolean {
        return this.state.from === null && this.state.to !== null;
    }

    private board(): TemplateResult {
        if (this.loader.error !== null) {
            return html`<p class="empty-state">The statistics could not be loaded: ${this.loader.error}</p>`;
        }
        const statistics = this.statistics;
        if (statistics === null) {
            return html`<p class="empty-state" aria-busy="true">Counting the activity …</p>`;
        }

        const figures = (group: FigureGroup): TemplateResult => html`
            <forger-activity-figures
                group=${group}
                .statistics=${statistics}
                .state=${this.state}
                stream-url=${this.streamUrl}
            ></forger-activity-figures>
        `;

        if (this.state.own !== null) {
            return this.personalBoard(statistics, figures);
        }
        const crew = statistics.crews.length > 0;

        return html`
            <div class="widget-grid-container live-region" aria-busy=${this.loader.loading ? 'true' : 'false'}>
                <h2 class="visually-hidden">Key figures</h2>
                <div class="widget-grid">
                    ${figures('open')}
                    ${figures('counts')}
                    ${figures('waits')}
                    ${(['forge', 'gerrit'] as const).map(source => html`
                        <forger-activity-flow
                            class="widget is-l"
                            .statistics=${statistics}
                            .state=${this.state}
                            source=${source}
                            api-url=${this.apiUrl}
                            statistics-url=${this.statisticsUrl}
                            stream-url=${this.streamUrl}
                        ></forger-activity-flow>
                    `)}
                    <forger-activity-newcomers
                        class="widget is-full"
                        .statistics=${statistics}
                        .state=${this.state}
                        api-url=${this.newcomersApiUrl}
                        stream-url=${this.streamUrl}
                        collapsed
                    ></forger-activity-newcomers>
                    <forger-activity-timeline
                        class="widget is-full"
                        .statistics=${statistics}
                        .state=${this.state}
                        api-url=${this.apiUrl}
                        statistics-url=${this.statisticsUrl}
                        stream-url=${this.streamUrl}
                    ></forger-activity-timeline>
                    ${figures('crew')}
                    <forger-activity-hours
                        class="widget ${crew ? 'is-xl' : 'is-full'}"
                        .state=${this.state}
                        api-url=${this.weekHoursApiUrl}
                        statistics-url=${this.statisticsUrl}
                    ></forger-activity-hours>
                    <forger-activity-year
                        class="widget is-full"
                        .state=${this.state}
                        api-url=${this.daysApiUrl}
                        statistics-url=${this.statisticsUrl}
                        stream-url=${this.streamUrl}
                    ></forger-activity-year>
                    <forger-activity-closed-years
                        api-url=${this.closedYearsApiUrl}
                    ></forger-activity-closed-years>
                </div>
            </div>
        `;
    }

    /**
     * The board of one user: what the user got done, how long the changes of the user wait, the reviews with
     * others, the activity over time, per weekday and hour, and over the year. The open work, the waits of all, the
     * flow and the crews count all people, so they stay on the board of all.
     */
    private personalBoard(
        statistics: Statistics,
        figures: (group: FigureGroup) => TemplateResult,
    ): TemplateResult {
        return html`
            <div class="widget-grid-container live-region" aria-busy=${this.loader.loading ? 'true' : 'false'}>
                <h2 class="visually-hidden">Key figures</h2>
                <div class="widget-grid">
                    ${figures('counts')}
                    <forger-activity-exchange
                        .state=${this.state}
                        api-url=${this.exchangeApiUrl}
                        stream-url=${this.streamUrl}
                        changes-url=${this.changesUrl}
                    ></forger-activity-exchange>
                    <forger-activity-timeline
                        class="widget is-full"
                        .statistics=${statistics}
                        .state=${this.state}
                        api-url=${this.apiUrl}
                        statistics-url=${this.statisticsUrl}
                        stream-url=${this.streamUrl}
                    ></forger-activity-timeline>
                    <forger-activity-hours
                        class="widget is-full"
                        .state=${this.state}
                        api-url=${this.weekHoursApiUrl}
                        statistics-url=${this.statisticsUrl}
                    ></forger-activity-hours>
                    <forger-activity-year
                        class="widget is-full"
                        .state=${this.state}
                        api-url=${this.daysApiUrl}
                        statistics-url=${this.statisticsUrl}
                        stream-url=${this.streamUrl}
                    ></forger-activity-year>
                </div>
            </div>
        `;
    }

    private async load(): Promise<void> {
        if (this.apiUrl === '') {
            return;
        }
        window.clearTimeout(this.timer);
        const last = await this.loader.load(
            signal => fetchStatistics(this.apiUrl, this.state, 'total', null, signal),
        );
        if (last) {
            this.schedule();
        }
    }

    private schedule(): void {
        window.clearTimeout(this.timer);
        if (this.statistics?.window.open) {
            this.timer = window.setTimeout(() => {
                if (document.visibilityState === 'visible') {
                    void this.load();
                } else {
                    this.schedule();
                }
            }, REFRESH_SECONDS * 1000);
        }
    }
}

const day = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

/**
 * The window as the heading names it: "Nov 15, 2026 – Nov 21, 2026", the last day included.
 */
function windowLabel(statistics: Statistics): string {
    const from = new Date(statistics.window.from);
    const last = new Date(new Date(statistics.window.until).getTime() - 1000);

    return `${day.format(from)} – ${day.format(last)}`;
}

declare global {
    interface HTMLElementTagNameMap {
        'forger-activity-statistics': ActivityStatisticsElement;
    }
}
