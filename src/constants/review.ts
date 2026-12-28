import { applyFilters } from '../wp';
import type { ReviewBackendConfig } from '../types/review';

export const FORCE_SHOW_RATE_US_BTN = false;
export const FORCE_SLIDING_TEXT_SHOW = false;
export const REVIEW_RULE_VERSION = '3.0.3';
export const REVIEW_STORAGE_KEY = 'rtmkit-review-prompt-v1';
export const REVIEW_CONFIG_FILTER = 'rtmkit-v3/review_config';
export const REVIEW_MIN_ACTIVE_DAYS = 7;
export const REVIEW_SNOOZE_DAYS = 14;
export const REVIEW_MIN_WIDGET_PAGES = 2;
export const REVIEW_SLIDING_TEXT_INTERVAL_MS = 5 * 60 * 1000;
export const REVIEW_SLIDING_TEXT_DURATION_MS = 20 * 1000;
export const REVIEW_AUTO_OPEN_DELAY_MS = 350;
export const DAY_MS = 24 * 60 * 60 * 1000;

export function getReviewConfig(): ReviewBackendConfig {
  const fromWindow = window.RTMKIT_DASHBOARD?.review ?? window.MY_PLUGIN?.review;
  const base: ReviewBackendConfig = {
    ruleVersion: REVIEW_RULE_VERSION,
    minActiveDays: REVIEW_MIN_ACTIVE_DAYS,
    snoozeDays: REVIEW_SNOOZE_DAYS,
    minWidgetPages: REVIEW_MIN_WIDGET_PAGES,
    ...(fromWindow && typeof fromWindow === 'object' ? fromWindow : {}),
  };

  const filtered = applyFilters(REVIEW_CONFIG_FILTER, base);
  return filtered && typeof filtered === 'object' ? { ...base, ...filtered } : base;
}
