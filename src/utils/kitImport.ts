import { KIT_GLOBAL_STYLE_TYPE } from '../constants/templatekits';
import type { KitImportScope, KitTemplate } from '../types/templatekits';

export function filterKitImport(templates: KitTemplate[], type: KitImportScope): KitTemplate[] {
  if (type === 'content') return templates.filter((t) => t.type !== KIT_GLOBAL_STYLE_TYPE);
  if (type === 'global-only') return templates.filter((t) => t.type === KIT_GLOBAL_STYLE_TYPE);
  return templates;
}
