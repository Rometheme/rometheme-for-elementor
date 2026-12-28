import type { PostStatus } from './posts';
import type { Language, Translation } from './languages';

export type ConditionGroup = 'include' | 'exclude';

export type ConditionPage = 'entire' | 'archives' | 'singular' | 'woocommerce' | 'error_404';

export type ConditionSubValue = true | string | string[];

export interface ConditionRule {
  page: string;
  sub?: Record<string, ConditionSubValue>;
}

export interface ThemeBuilderConditions {
  include?: ConditionRule[];
  exclude?: ConditionRule[];
}

export interface ConditionRow {
  key: number;
  group: ConditionGroup;
  page: ConditionPage;
  sub: string;
  specific: string;
}

export interface ConditionSubOption {
  value: string;
  label: string;
  specific?: string;
}

export interface ThemeBuilderType {
  id: string;
  title: string;
  locked: boolean;
}

export interface ThemeBuilderField {
  key: string;
  label: string;
  type: 'text' | 'url';
  placeholder: string;
  description: string;
  types: string[];
}

export interface ThemeBuilderItem {
  id: number;
  title: string;
  type: string;
  typeLabel: string;
  active: boolean;
  status: PostStatus;
  display: string[];
  conditions: ThemeBuilderConditions;
  meta: Record<string, string>;
  author: string;
  date: string;
  month: string;
  monthLabel: string;
  editUrl: string;
  elementorUrl: string;
  lang: string;
  langs: string[];
  group: number[];
  translations: Translation[];
}

export interface ThemeBuilderData {
  isPro: boolean;
  upgradeUrl: string;
  hasWooCommerce: boolean;
  languages: Language[];
  defaultLanguage: string;
  types: ThemeBuilderType[];
  fields: ThemeBuilderField[];
  items: ThemeBuilderItem[];
  processed?: number;
  savedId?: number;
}

export interface ThemeBuilderPayload {
  id?: number;
  title: string;
  type: string;
  active: boolean;
  conditions: ThemeBuilderConditions;
  meta: Record<string, string>;
  lang?: string;
}

export interface LookupOption {
  value: string;
  label: string;
}
