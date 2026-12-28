import type { PostStatus } from './posts';

export interface NavMenu {
  id: number;
  name: string;
}

export interface MegaMenuUsage extends NavMenu {
  items: string[];
}

export interface MegaMenuItem {
  id: number;
  title: string;
  status: PostStatus;
  menus: MegaMenuUsage[];
  author: string;
  elementorUrl: string;
  date: string;
  month: string;
  monthLabel: string;
}

export interface MegaMenuData {
  available: boolean;
  isPro: boolean;
  upgradeUrl: string;
  menus: NavMenu[];
  items: MegaMenuItem[];
  savedId?: number;
  processed?: number;
}

export interface MegaMenuPayload {
  id?: number;
  title: string;
  active: boolean;
}
