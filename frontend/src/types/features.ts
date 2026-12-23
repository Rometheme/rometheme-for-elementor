export type FeatureLock = '' | 'upgrade' | 'addon' | 'rtmform' | 'formpro' | 'unavailable';

export type FeatureFilter = 'all' | 'free' | 'pro';

export interface FeatureItem {
  key: string;
  name: string;
  icon: string;
  category: string;
  isPro: boolean;
  isNew: boolean;
  isPopular: boolean;
  lock: FeatureLock;
  active: boolean;
  docsUrl: string;
  demoUrl: string;
  addons?: string[];
}

export interface FeatureList {
  isPro: boolean;
  upgradeUrl: string;
  items: FeatureItem[];
  addonNames?: Record<string, string>;
}

export interface FeatureCategory {
  id: string;
  title: string;
}

export type FeatureStatusMap = Record<string, boolean>;

export interface FeatureSource {
  key: string;
  load: () => Promise<FeatureList>;
  save: (items: FeatureStatusMap) => Promise<{ items: FeatureStatusMap }>;
}

export interface FeatureLink {
  href?: string;
  onClick?: (e: MouseEvent) => void;
}