import type { PostStatus } from './posts';

export interface PopupConditionRow {
  operator: string;
  group: string;
  name: string;
  value: string;
}

export interface PopupItem {
  id: number;
  title: string;
  status: PostStatus;
  layout?: string;
  conditions?: PopupConditionRow[];
  instances: string;
  author: string;
  shortcode: string;
  elementorUrl: string;
  canvasUrl?: string;
  previewUrl: string;
  duplicateUrl: string;
  exportUrl: string;
  date: string;
  month: string;
  monthLabel: string;
}

export interface PopupData {
  available: boolean;
  isPro: boolean;
  upgradeUrl: string;
  newUrl: string;
  items: PopupItem[];
  savedId?: number;
  processed?: number;
}

export interface PopupPayload {
  id: number;
  title: string;
  active: boolean;
}

export type PopupTab = 'templates' | 'analytics';
