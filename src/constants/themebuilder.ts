import type { SegmentedOption } from '../types/ui';
import type { ConditionGroup, ConditionPage, ConditionSubOption } from '../types/themebuilder';

export const CONDITION_GROUPS: SegmentedOption<ConditionGroup>[] = [
  { value: 'include', label: 'Include' },
  { value: 'exclude', label: 'Exclude' },
];

export const CONDITION_PAGES: SegmentedOption<ConditionPage>[] = [
  { value: 'entire', label: 'Entire Site' },
  { value: 'archives', label: 'Archives' },
  { value: 'singular', label: 'Singular' },
  { value: 'woocommerce', label: 'WooCommerce' },
  { value: 'error_404', label: '404' },
];

export const CONDITION_SUBS: Partial<Record<ConditionPage, ConditionSubOption[]>> = {
  archives: [
    { value: 'all', label: 'All Archives' },
    { value: 'author', label: 'Author Archive', specific: 'author' },
    { value: 'search', label: 'Search Results' },
    { value: 'post_archive', label: 'Post Archive' },
    { value: 'categories', label: 'Categories', specific: 'category' },
    { value: 'tags', label: 'Tags', specific: 'tag' },
  ],
  singular: [
    { value: 'all', label: 'All Singular' },
    { value: 'front_page', label: 'Front Page' },
    { value: 'posts', label: 'Posts', specific: 'post' },
    { value: 'post_category', label: 'Post Category', specific: 'category' },
    { value: 'post_tag', label: 'Post Tag', specific: 'tag' },
    { value: 'pages', label: 'Pages', specific: 'page' },
    { value: 'author', label: 'By Author', specific: 'author' },
  ],
  woocommerce: [
    { value: 'shop', label: 'Shop Page' },
    { value: 'product_archive', label: 'Product Archive' },
    { value: 'single_product', label: 'Single Product', specific: 'product' },
    { value: 'product_categories', label: 'Product Categories', specific: 'product_cat' },
    { value: 'product_tags', label: 'Product Tags', specific: 'product_tag' },
    { value: 'product_author', label: 'Product by Author', specific: 'author' },
  ],
};
