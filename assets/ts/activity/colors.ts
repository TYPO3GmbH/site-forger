/**
 * The chart color of a key, a custom property of the template bundle. The keys come from the server:
 * StreamSourceEnum::colorKey(), StreamKindEnum::colorKey() and "total" for all events.
 */
const CHART_COLORS: Record<string, number> = {
    'forge': 2,
    'gerrit': 1,
    'total': 1,
    'kind-created': 1,
    'kind-commented': 2,
    'kind-changed': 3,
    'kind-uploaded': 4,
    'kind-voted': 5,
    'kind-merged': 6,
    'kind-resolved': 7,
    'kind-closed': 8,
};

export function chartColor(key: string): string {
    return `var(--chart-${CHART_COLORS[key]})`;
}

/**
 * The color of a year in "Closed per year": one blue from dark to light, the current year first.
 */
export function yearColor(index: number): string {
    return `var(--chart-seq-${index + 1})`;
}
