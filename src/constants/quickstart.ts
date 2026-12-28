import type { QuickStartCategory, QuickStartLibraryTab, QuickStartTabOption, QuickStartTier } from '../types/quickstart';

export const QUICKSTART_TEMPLATE_CATEGORIES: QuickStartCategory[] = [
  { value: 'header', label: 'Header' },
  { value: 'footer', label: 'Footer' },
  { value: '404-pages', label: '404 Page' },
  { value: 'blogs', label: 'Blogs' },
  { value: 'single', label: 'Single' },
  { value: 'archive', label: 'Archive' },
  { value: 'heading-page', label: 'Heading Page' },
  { value: 'inner-pages', label: 'Inner Page' },
  { value: 'faqs', label: 'FAQ' },
];

export const QUICKSTART_STORE_CATEGORIES: QuickStartCategory[] = [
  { value: 'single-product', label: 'Single Product' },
  { value: 'archive-product', label: 'Archive Product' },
  { value: 'cart', label: 'Cart Page' },
  { value: 'checkout', label: 'Checkout Page' },
  { value: 'thank-you', label: 'Thank You Page' },
  { value: 'my-account', label: 'My Account' },
  { value: 'my-account-login', label: 'My Account Login' },
  { value: 'product-loop-item', label: 'Product Loop Item' },
];

export const QUICKSTART_FIXED_CATEGORIES: Partial<Record<QuickStartLibraryTab, QuickStartCategory[]>> = {
  template: QUICKSTART_TEMPLATE_CATEGORIES,
  store: QUICKSTART_STORE_CATEGORIES,
};

export const QUICKSTART_LIBRARY_CATEGORIES: Record<QuickStartLibraryTab, string[]> = {
  template: QUICKSTART_TEMPLATE_CATEGORIES.map((category) => category.value),
  form: ['forms'],
  'mega-menu': ['mega-menu'],
  popup: ['popup'],
  store: QUICKSTART_STORE_CATEGORIES.map((category) => category.value),
};

export const QUICKSTART_TABS: QuickStartTabOption[] = [
  { value: 'template', label: 'Template' },
  { value: 'form', label: 'Form' },
  { value: 'mega-menu', label: 'Mega Menu' },
  { value: 'popup', label: 'Popup' },
  { value: 'store', label: 'Store' },
  { value: 'kits', label: 'Template Kits' },
  { value: 'installed', label: 'Installed' },
];

export const QUICKSTART_TIERS: { value: QuickStartTier; label: string }[] = [
  { value: 'all', label: 'All' },
  { value: 'free', label: 'Free' },
  { value: 'pro', label: 'Pro' },
];

export const QUICKSTART_ROOT_ID = 'rtm-quickstart-root';

export const QUICKSTART_URL_PARAM = 'rtm_library';
