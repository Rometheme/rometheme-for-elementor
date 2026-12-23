import { CONDITION_SUBS } from '../constants/themebuilder';
import type {
  ConditionGroup,
  ConditionPage,
  ConditionRow,
  ConditionRule,
  ThemeBuilderConditions,
} from '../types/themebuilder';

let seed = 0;

export const nextConditionKey = () => ++seed;

export const createConditionRow = (group: ConditionGroup = 'include'): ConditionRow => ({
  key: nextConditionKey(),
  group,
  page: 'entire',
  sub: '',
  specific: '',
});

export function conditionsToRows(conditions?: ThemeBuilderConditions | null): ConditionRow[] {
  const rows: ConditionRow[] = [];
  if (!conditions) return rows;

  (['include', 'exclude'] as ConditionGroup[]).forEach((group) => {
    (conditions[group] ?? []).forEach((rule: ConditionRule | string) => {
      const page = (typeof rule === 'string' ? rule : rule.page) as ConditionPage;
      const sub = typeof rule === 'string' ? undefined : rule.sub;

      if (!sub || !Object.keys(sub).length) {
        rows.push({ key: nextConditionKey(), group, page, sub: '', specific: '' });
        return;
      }

      Object.entries(sub).forEach(([key, value]) => {
        const values = Array.isArray(value) ? value : [value];
        values.forEach((v) => {
          rows.push({ key: nextConditionKey(), group, page, sub: key, specific: v === true ? '' : String(v) });
        });
      });
    });
  });

  return rows;
}

export function rowsToConditions(rows: ConditionRow[]): ThemeBuilderConditions {
  const result: Required<ThemeBuilderConditions> = { include: [], exclude: [] };

  rows.forEach((row) => {
    const list = result[row.group];
    const subs = CONDITION_SUBS[row.page];

    if (!subs) {
      if (!list.some((rule) => rule.page === row.page && !rule.sub)) list.push({ page: row.page });
      return;
    }

    const subKey = row.sub || subs[0].value;
    const value = row.specific || true;
    let rule = list.find((r) => r.page === row.page && r.sub);
    if (!rule) {
      rule = { page: row.page, sub: {} };
      list.push(rule);
    }

    const sub = rule.sub as Record<string, true | string | string[]>;
    const current = sub[subKey];

    if (current === undefined || value === true || current === true) {
      sub[subKey] = current === true || value === true ? true : value;
    } else {
      const merged = Array.isArray(current) ? current : [current];
      if (!merged.includes(value)) sub[subKey] = [...merged, value];
    }
  });

  return result;
}
