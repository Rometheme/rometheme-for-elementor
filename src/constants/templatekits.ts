import type { SegmentedOption } from '../types/ui';
import type { KitImportScope, TemplateKitFilter, TemplateKitSort } from '../types/templatekits';

export const TEMPLATE_KIT_FILTERS: SegmentedOption<TemplateKitFilter>[] = [
  { value: 'all', label: 'All' },
  { value: 'free', label: 'Free' },
  { value: 'installed', label: 'Installed' },
];

export const TEMPLATE_KIT_SORTS: SegmentedOption<TemplateKitSort>[] = [
  { value: 'default', label: 'All' },
  { value: 'popular', label: 'Most Downloaded' },
  { value: 'name', label: 'Name (A–Z)' },
];

export const TEMPLATE_KIT_PAGE_SIZE = 12;

export const KIT_GLOBAL_STYLE_TYPE = 'global-styles';

export const KIT_IMPORT_SCOPES: { value: KitImportScope; label: string; description: string }[] = [
  { value: 'all', label: 'Full Import', description: 'Import all pages, content, and styles.' },
  { value: 'content', label: 'Demo Content Only', description: 'Import all pages and content without the global styles.' },
  { value: 'global-only', label: 'Global Style Only', description: 'Import only the global colors, fonts, and styles.' },
];
