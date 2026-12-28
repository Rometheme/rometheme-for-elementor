import { useEffect, useState } from '../wp';
import * as api from '../api';
import { rtmkit } from '../rtmkit';
import { compareVersions } from '../utils/version';
import {
  DAY_MS,
  FORCE_SHOW_RATE_US_BTN,
  FORCE_SLIDING_TEXT_SHOW,
  REVIEW_AUTO_OPEN_DELAY_MS,
  REVIEW_MIN_ACTIVE_DAYS,
  REVIEW_MIN_WIDGET_PAGES,
  REVIEW_RULE_VERSION,
  REVIEW_SLIDING_TEXT_DURATION_MS,
  REVIEW_SLIDING_TEXT_INTERVAL_MS,
  REVIEW_SNOOZE_DAYS,
  REVIEW_STORAGE_KEY,
  getReviewConfig,
} from '../constants/review';
import type {
  ReviewActionType,
  ReviewBackendConfig,
  ReviewDismissReason,
  ReviewStatePayload,
  ReviewStoredState,
  ReviewTriggerType,
} from '../types/review';

const listeners = new Set<(state: ReviewStoredState) => void>();
const openListeners = new Set<() => void>();

function normalizeTimestamp(value?: number): number {
  if (typeof value !== 'number' || !Number.isFinite(value) || value <= 0) return 0;
  return value < 1e12 ? value * 1000 : value;
}

function createInitialState(now: number): ReviewStoredState {
  return {
    ruleVersion: REVIEW_RULE_VERSION,
    ruleStartedAt: now,
    firstSeenAt: now,
    dismissed: false,
    snoozedUntil: 0,
    triggers: [],
    triggerTimestamps: {},
    lastTriggeredAt: 0,
  };
}

function filterValidTriggers(
  triggers: ReviewTriggerType[],
  timestamps: Partial<Record<ReviewTriggerType, number>>,
  ruleStartedAt: number,
): {
  triggers: ReviewTriggerType[];
  triggerTimestamps: Partial<Record<ReviewTriggerType, number>>;
  lastTriggeredAt: number;
} {
  const validTriggers: ReviewTriggerType[] = [];
  const validTimestamps: Partial<Record<ReviewTriggerType, number>> = {};
  let lastTriggeredAt = 0;

  for (const trigger of triggers) {
    const at = normalizeTimestamp(timestamps[trigger]);
    if (at >= ruleStartedAt) {
      if (!validTriggers.includes(trigger)) validTriggers.push(trigger);
      validTimestamps[trigger] = at;
      if (at > lastTriggeredAt) lastTriggeredAt = at;
    }
  }

  return {
    triggers: validTriggers,
    triggerTimestamps: validTimestamps,
    lastTriggeredAt,
  };
}

function readStoredState(): ReviewStoredState {
  const now = Date.now();
  try {
    const raw = window.localStorage.getItem(REVIEW_STORAGE_KEY);
    if (!raw) {
      const fresh = createInitialState(now);
      writeStoredState(fresh);
      return fresh;
    }
    const parsed = JSON.parse(raw) as Partial<ReviewStoredState>;
    const firstSeenAt = normalizeTimestamp(parsed.firstSeenAt) || now;
    const isCurrentRule =
      typeof parsed.ruleVersion === 'string' &&
      compareVersions(parsed.ruleVersion, REVIEW_RULE_VERSION) >= 0;

    if (!isCurrentRule) {
      const migrated: ReviewStoredState = {
        ruleVersion: REVIEW_RULE_VERSION,
        ruleStartedAt: now,
        firstSeenAt,
        dismissed: Boolean(parsed.dismissed),
        dismissReason: parsed.dismissReason,
        snoozedUntil: normalizeTimestamp(parsed.snoozedUntil),
        triggers: [],
        triggerTimestamps: {},
        lastTriggeredAt: 0,
      };
      writeStoredState(migrated);
      return migrated;
    }

    const ruleStartedAt = normalizeTimestamp(parsed.ruleStartedAt) || now;
    const rawTriggers = Array.isArray(parsed.triggers) ? parsed.triggers : [];
    const rawTimestamps =
      parsed.triggerTimestamps && typeof parsed.triggerTimestamps === 'object'
        ? parsed.triggerTimestamps
        : {};
    const valid = filterValidTriggers(rawTriggers, rawTimestamps, ruleStartedAt);

    const state: ReviewStoredState = {
      ruleVersion: parsed.ruleVersion as string,
      ruleStartedAt,
      firstSeenAt,
      dismissed: Boolean(parsed.dismissed),
      dismissReason: parsed.dismissReason,
      snoozedUntil: normalizeTimestamp(parsed.snoozedUntil),
      triggers: valid.triggers,
      triggerTimestamps: valid.triggerTimestamps,
      lastTriggeredAt: valid.lastTriggeredAt,
    };
    if (!parsed.firstSeenAt || !parsed.ruleStartedAt) writeStoredState(state);
    return state;
  } catch {
    return createInitialState(now);
  }
}

function writeStoredState(state: ReviewStoredState): void {
  try {
    window.localStorage.setItem(REVIEW_STORAGE_KEY, JSON.stringify(state));
  } catch {
    return;
  }
}

let cachedState: ReviewStoredState | null = null;

function getState(): ReviewStoredState {
  if (!cachedState) cachedState = readStoredState();
  return cachedState;
}

function updateState(next: ReviewStoredState): void {
  cachedState = next;
  writeStoredState(next);
  listeners.forEach((listener) => listener(next));
}

function syncStateToBackend(
  action: ReviewActionType,
  state: ReviewStoredState,
  config: ReviewBackendConfig,
): void {
  const payload: ReviewStatePayload = {
    action,
    dismissed: state.dismissed,
    dismissReason: state.dismissReason,
    snoozedUntil: state.snoozedUntil,
    triggers: state.triggers,
  };

  rtmkit.hooks.actions.doAction('review:state-changed', payload);
  rtmkit.events.emit('review:state-changed', payload);

  if (config.endpoint) {
    api.saveReviewState(payload, config.endpoint).catch(() => undefined);
  }
}

export function isReviewEligible(
  state: ReviewStoredState,
  config: ReviewBackendConfig,
  now = Date.now(),
): boolean {
  if (FORCE_SHOW_RATE_US_BTN) return true;

  if (state.dismissed || config.dismissed) return false;

  const snoozedUntil = Math.max(
    state.snoozedUntil,
    normalizeTimestamp(config.snoozedUntil),
  );
  if (snoozedUntil > now) return false;

  const minRuleVersion = config.ruleVersion ?? REVIEW_RULE_VERSION;
  if (!state.ruleVersion || compareVersions(state.ruleVersion, minRuleVersion) < 0) {
    return false;
  }

  const minActiveDays = config.minActiveDays ?? REVIEW_MIN_ACTIVE_DAYS;
  const activatedAt = normalizeTimestamp(config.activatedAt) || state.firstSeenAt;
  if (now - activatedAt < minActiveDays * DAY_MS) return false;

  const localRuleStart = normalizeTimestamp(state.ruleStartedAt);
  const hasLocalPostLaunchTrigger =
    localRuleStart > 0 &&
    state.triggers.some((trigger) => {
      const at = normalizeTimestamp(state.triggerTimestamps?.[trigger]);
      return at >= localRuleStart;
    });

  const backendRuleStart = normalizeTimestamp(config.ruleLaunchedAt);
  const backendActionAt = normalizeTimestamp(config.lastSuccessActionAt);
  const minWidgetPages = config.minWidgetPages ?? REVIEW_MIN_WIDGET_PAGES;
  const hasBackendPostLaunchTrigger =
    backendRuleStart > 0 &&
    backendActionAt >= backendRuleStart &&
    (Boolean(config.hasSuccessAction) ||
      (config.widgetPagesCount ?? 0) >= minWidgetPages);

  return hasLocalPostLaunchTrigger || hasBackendPostLaunchTrigger;
}

export function recordReviewSuccess(trigger: ReviewTriggerType): void {
  const current = getState();
  const config = getReviewConfig();
  if (current.dismissed || config.dismissed) return;

  const now = Date.now();
  const triggers = current.triggers.includes(trigger)
    ? current.triggers
    : [...current.triggers, trigger];

  const next: ReviewStoredState = {
    ...current,
    triggers,
    triggerTimestamps: {
      ...current.triggerTimestamps,
      [trigger]: now,
    },
    lastTriggeredAt: now,
  };

  updateState(next);
  syncStateToBackend('triggered', next, config);

  if (isReviewEligible(next, config, now)) {
    window.setTimeout(() => {
      openListeners.forEach((listener) => listener());
    }, REVIEW_AUTO_OPEN_DELAY_MS);
  }
}

export function useReviewPrompt() {
  const [state, setState] = useState(() => getState()) as [
    ReviewStoredState,
    (next: ReviewStoredState) => void,
  ];
  const [open, setOpen] = useState(false) as [boolean, (next: boolean) => void];
  const [teaserVisible, setTeaserVisible] = useState(false) as [
    boolean,
    (next: boolean) => void,
  ];

  useEffect(() => {
    const onAutoOpen = () => setOpen(true);
    listeners.add(setState);
    openListeners.add(onAutoOpen);
    setState(getState());

    const unsubscribe = rtmkit.events.on('review:success-action', (payload: any) => {
      const trigger = payload?.trigger as ReviewTriggerType | undefined;
      if (trigger) recordReviewSuccess(trigger);
    });

    return () => {
      listeners.delete(setState);
      openListeners.delete(onAutoOpen);
      unsubscribe();
    };
  }, []);

  const config = getReviewConfig();
  const visible = isReviewEligible(state, config);

  useEffect(() => {
    if (!visible || open) {
      setTeaserVisible(false);
      return;
    }

    if (FORCE_SLIDING_TEXT_SHOW) {
      const rafId = window.requestAnimationFrame(() => setTeaserVisible(true));
      return () => window.cancelAnimationFrame(rafId);
    }

    let hideTimer = 0;
    const triggerShow = () => {
      setTeaserVisible(true);
      window.clearTimeout(hideTimer);
      hideTimer = window.setTimeout(() => {
        setTeaserVisible(false);
      }, REVIEW_SLIDING_TEXT_DURATION_MS);
    };

    const intervalId = window.setInterval(triggerShow, REVIEW_SLIDING_TEXT_INTERVAL_MS);

    return () => {
      window.clearInterval(intervalId);
      window.clearTimeout(hideTimer);
    };
  }, [visible, open]);

  const dismiss = (reason: ReviewDismissReason) => {
    const next: ReviewStoredState = {
      ...getState(),
      dismissed: true,
      dismissReason: reason,
    };
    setOpen(false);
    updateState(next);
    syncStateToBackend(reason, next, config);
  };

  const snooze = () => {
    const days = config.snoozeDays ?? REVIEW_SNOOZE_DAYS;
    const next: ReviewStoredState = {
      ...getState(),
      snoozedUntil: Date.now() + days * DAY_MS,
    };
    setOpen(false);
    updateState(next);
    syncStateToBackend('snoozed', next, config);
  };

  return {
    visible,
    teaserVisible,
    open,
    openModal: () => setOpen(true),
    closeModal: () => setOpen(false),
    markReviewed: () => dismiss('reviewed'),
    snooze,
    decline: () => dismiss('declined'),
  };
}
