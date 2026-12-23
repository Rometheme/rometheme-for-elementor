import { applyFilters } from '../wp';
import skeletonData from './skeletons.json';
import type { SkeletonConfig, SkeletonNode } from '../types/skeleton';

export const SKELETONS_FILTER = 'rtmkit-v3/skeletons';

export const SKELETON_CONFIG = skeletonData as SkeletonConfig;

export const SKELETON_PARTIALS: Record<string, SkeletonNode> = SKELETON_CONFIG.partials;

export const SKELETON_PAGES: Record<string, SkeletonNode> = SKELETON_CONFIG.pages;

export function getSkeletonConfig(): SkeletonConfig {
  const filtered = applyFilters(SKELETONS_FILTER, {
    partials: { ...SKELETON_CONFIG.partials },
    pages: { ...SKELETON_CONFIG.pages },
  });

  if (!filtered || typeof filtered !== 'object') {
    return SKELETON_CONFIG;
  }

  return {
    partials:
      filtered.partials && typeof filtered.partials === 'object'
        ? filtered.partials
        : SKELETON_CONFIG.partials,
    pages:
      filtered.pages && typeof filtered.pages === 'object'
        ? filtered.pages
        : SKELETON_CONFIG.pages,
  };
}
