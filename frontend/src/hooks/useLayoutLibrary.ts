import { useCachedResource } from './useCachedResource';
import { getLayoutLibrary } from '../api/quickstart';
import type { LayoutTemplate, QuickStartConfig } from '../types/quickstart';

export function useLayoutLibrary(config: QuickStartConfig) {
  return useCachedResource<LayoutTemplate[]>('quickstart-layouts', () => getLayoutLibrary(config));
}
