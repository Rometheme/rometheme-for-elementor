export type QuickStartLibraryTab = 'template' | 'form' | 'mega-menu' | 'popup' | 'store';

export type QuickStartTab = QuickStartLibraryTab | 'kits' | 'installed';

export type QuickStartTier = 'all' | 'free' | 'pro';

export interface QuickStartTarget {
  tab: QuickStartTab;
  category?: string;
  kit?: string;
}

export interface QuickStartConfig {
  ajaxUrl: string;
  templateNonce: string;
  isPro: boolean;
  upgradeUrl: string;
  target: QuickStartTarget | null;
  autoOpen: boolean;
}

export interface QuickStartCategory {
  value: string;
  label: string;
}

export interface QuickStartTabOption {
  value: QuickStartTab;
  label: string;
  categories?: string[];
}

export interface LayoutTemplate {
  template_id: number;
  post_title: string;
  preview_image: string;
  template_type: string;
  template_category: string;
  post_date?: string;
  is_pro?: boolean | string | number;
  pro?: boolean | string | number;
}

export interface QuickStartApi {
  open: (target?: Partial<QuickStartTarget>) => void;
  close: () => void;
}
