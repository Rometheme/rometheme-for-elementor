import { applyFilters } from '../wp';
import { prefetchResource } from '../hooks/useCachedResource';
import {
  getExtensions,
  getForms,
  getMegaMenus,
  getPopups,
  getTemplateKits,
  getThemeBuilder,
  getWidgets,
  getSettings,
  getSystemInfo,
  getMcp,
} from './index';

export type PrefetchResourceMap = Record<string, [string, () => Promise<unknown>]>;

const PAGE_RESOURCES: PrefetchResourceMap = {
  widgets: ['widgets', getWidgets],
  modules: ['extensions', getExtensions],
  templates: ['templatekits', getTemplateKits],
  themebuilder: ['themebuilder:themebuilder', () => getThemeBuilder('themebuilder')],
  'form-builder': ['forms', getForms],
  'woo-builder': ['themebuilder:woo-builder', () => getThemeBuilder('woo-builder')],
  'mega-menu': ['megamenu', getMegaMenus],
  'popup-builder': ['popups', getPopups],
  settings: ['settings', getSettings],
  system: ['system', getSystemInfo],
  mcp: ['mcp', getMcp],
};

export function prefetchPage(path: string) {
  const resources = applyFilters<PrefetchResourceMap>('rtmkit.prefetchResources', {
    ...PAGE_RESOURCES,
  });
  const resource = resources[path];
  if (resource) prefetchResource(resource[0], resource[1]);
}
