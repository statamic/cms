export enum ChartMetric {
    Percent = 'percent',
    Count = 'count',
}

export interface ChartItem {
    key: string;
    label: string;
    count: number;
    percent: number;
    rank?: number;
    icon?: string;
    image?: string;
    badge?: string;
    other?: boolean;
    clickable?: boolean;
}

export interface ChartPayload {
    handle: string;
    component: string;
    props: {
        items: ChartItem[];
        drilldown?: {
            items: ChartItem[];
            [prop: string]: unknown;
        };
        [prop: string]: unknown;
    };
}

export interface InsightPayload {
    handle: string;
    component: string;
    props: Record<string, unknown>;
}

export interface SummaryField {
    handle: string;
    display: string;
    icon: string;
    fieldtype: string;
    number: number | null;
    responses: number;
    decimals?: number | null;
    chart: ChartPayload;
    insights: InsightPayload[];
    layout: ChartConfig;
}

export interface InsightConfig {
    type: string;
}

export interface ChartConfig {
    field: string;
    chart: string;
    insights?: InsightConfig[];
}

export interface MetaChart {
    handle: string;
    title: string;
    icon: string | null;
    component: string;
}

export interface MetaField {
    handle: string;
    display: string;
    icon: string;
    default_chart: string;
    charts: string[];
}

export interface Summary {
    total: number;
    fields: SummaryField[];
    meta: {
        charts?: MetaChart[];
        fields?: MetaField[];
    };
}
