import type { SegmentedOption } from '../types/ui';
import type { PopupTab } from '../types/popup';

export const POPUP_TABS: SegmentedOption<PopupTab>[] = [
  { value: 'templates', label: 'All Templates' },
  { value: 'analytics', label: 'Analytics' },
];
