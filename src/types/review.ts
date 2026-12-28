export type ReviewTriggerType =
  | 'template-kit-imported'
  | 'theme-builder-published'
  | 'widget-pages-threshold';

export type ReviewDismissReason = 'reviewed' | 'declined';

export type ReviewActionType = 'reviewed' | 'snoozed' | 'declined' | 'triggered';

export interface ReviewBackendConfig {
  activatedAt?: number;
  ruleVersion?: string;
  ruleLaunchedAt?: number;
  lastSuccessActionAt?: number;
  minActiveDays?: number;
  snoozeDays?: number;
  widgetPagesCount?: number;
  minWidgetPages?: number;
  hasSuccessAction?: boolean;
  dismissed?: boolean;
  dismissReason?: ReviewDismissReason;
  snoozedUntil?: number;
  endpoint?: string;
}

export interface ReviewStoredState {
  ruleVersion: string;
  ruleStartedAt: number;
  firstSeenAt: number;
  dismissed: boolean;
  dismissReason?: ReviewDismissReason;
  snoozedUntil: number;
  triggers: ReviewTriggerType[];
  triggerTimestamps: Partial<Record<ReviewTriggerType, number>>;
  lastTriggeredAt: number;
}

export interface ReviewStatePayload {
  action: ReviewActionType;
  dismissed: boolean;
  dismissReason?: ReviewDismissReason;
  snoozedUntil: number;
  triggers: ReviewTriggerType[];
}
