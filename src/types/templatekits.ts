export type TemplateKitFilter = 'all' | 'free' | 'pro' | 'installed';

export type TemplateKitSort = 'default' | 'popular' | 'name';

export interface TemplateKit {
  id: string;
  hash: string;
  name: string;
  category: string;
  isPro: boolean;
  downloads: number;
  image: string;
  previewUrl: string;
  installed: boolean;
  uploaded: boolean;
  order: number;
}

export interface GlobalKit {
  id: number;
  title: string;
}

export interface TemplateKitCategory {
  id: string;
  title: string;
}

export type KitImportScope = 'all' | 'content' | 'global-only';

export interface KitImportOptions {
  scope: KitImportScope;
  asPage: boolean;
  images: boolean;
}

export interface KitTemplate {
  index: number;
  name: string;
  type: string;
  image: string;
  previewUrl: string;
  importedId: number;
  editUrl: string;
}

export interface KitDetail {
  hash: string;
  name: string;
  templates: KitTemplate[];
}

export interface KitImportTarget {
  title: string;
  subtitle: string;
  image: string;
  templates: KitTemplate[];
  scoped?: boolean;
}

export interface TemplateKitData {
  isPro: boolean;
  upgradeUrl: string;
  categories: TemplateKitCategory[];
  kits: TemplateKit[];
  globalKits: GlobalKit[];
  activeKit: number;
}
