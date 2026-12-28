import type { SegmentedOption } from './ui';

export type ManagedAddonKind = 'core' | 'addon';

export interface ManagedAddon {
  slug: string;
  kind: ManagedAddonKind;
  group: AddonSection;
  isPro: boolean;
  name: string;
  description: string;
  image: string;
  comingSoon: boolean;
  locked?: boolean;
  lockReason?: string;
  lockMessage?: string;
  available: boolean;
  installed: boolean;
  active: boolean;
  canToggle: boolean;
  canDelete: boolean;
  hasWidgets: boolean;
  hasExtensions: boolean;
  settingsPath: string;
  version: string;
  latest: string;
  versions: SegmentedOption[];
  updateAvailable: boolean;
}

export interface AddonManagerData {
  isPro: boolean;
  upgradeUrl: string;
  checkedAt: number;
  base: ManagedAddon[];
  addons: ManagedAddon[];
  lockedMenus?: string[];
}

export type AddonSection = 'base' | 'rtm' | 'other';
