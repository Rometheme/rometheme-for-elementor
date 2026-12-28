import type { FeatureCategory, FeatureFilter } from '../types/features';

/**
 * Available tier filter options for Widgets and Extensions toolbars.
 */
export const FEATURE_FILTERS: { value: FeatureFilter; label: string }[] = [
  { value: 'all', label: 'All' },
  { value: 'free', label: 'Free' },
  { value: 'pro', label: 'Pro' },
];

/**
 * Identifier representing the "All" category tab.
 */
export const ALL_CATEGORY_ID = 'all';

/**
 * Built-in widget categories shown in the Widgets manager.
 */
export const WIDGET_CATEGORIES: FeatureCategory[] = [
  { id: ALL_CATEGORY_ID, title: 'All' },
  { id: 'creative', title: 'Creative' },
  { id: 'showcase', title: 'Showcase' },
  { id: 'bussiness', title: 'Content' },
  { id: 'header', title: 'Navigation' },
  { id: 'marketing', title: 'Marketing' },
  { id: 'infographic', title: 'Infographic' },
  { id: 'form', title: 'Form' },
  { id: 'post', title: 'Post' },
  { id: 'woocommerce', title: 'Woo' },
  { id: 'font-showcase', title: 'Font' },
];

/**
 * Built-in extension categories shown in the Extensions manager.
 * Pro categories (such as GSAP Extensions) are registered via the `rtmkit.extensionCategories` filter.
 */
export const EXTENSION_CATEGORIES: FeatureCategory[] = [
  { id: 'general', title: 'General' },
];
