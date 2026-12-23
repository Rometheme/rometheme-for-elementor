import type { IconName } from '../components/icons';

export interface SystemCheck {
  title: string;
  desc: string;
  ok: boolean;
}

export interface Addon {
  slug: string;
  name: string;
  description: string;
  image: string;
  comingSoon: boolean;
  locked?: boolean;
  lockMessage?: string;
  available: boolean;
  installed: boolean;
  active: boolean;
  hasSettings: boolean;
  isPro?: boolean;
}

export interface AddonCardContent {
  name?: string;
  description: string;
  features: string[];
}

export interface UpgradeUrls {
  header: string;
  card: string;
  addon: string;
}

export interface DashboardData {
  userName: string;
  license: string;
  isPro: boolean;
  legacyActive: boolean;
  account: string;
  upgradeUrls: UpgradeUrls;
  addons: Addon[];
  systems: SystemCheck[];
}

export interface StatItem {
  key: string;
  icon: IconName;
  value: string;
  title: string;
  label: string;
  href?: string;
  onClick?: (e: MouseEvent) => void;
  external?: boolean;
}
