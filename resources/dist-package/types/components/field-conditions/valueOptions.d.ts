export function hasValueOptions(field: any, operator: any): boolean;
export function valueOptions(field: any, operator: any): {
    value: any;
    label: string;
}[] | {
    value: string;
    label: any;
}[] | null;
export function valueLabel(field: any, operator: any, value: any): any;
