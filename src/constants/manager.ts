import type { SegmentedOption } from '../types/ui';
import type { SettingsTab, SmoothScrollField, SmoothScrollPreset, SmoothScrollValues, SystemTab } from '../types/manager';

export const SETTINGS_TABS: SegmentedOption<SettingsTab>[] = [
  { value : 'general' , label: 'General' },
  { value: 'integrations', label: 'Integrations' },
];

export const SYSTEM_TABS: SegmentedOption<SystemTab>[] = [
  { value: 'server', label: 'Server Status' },
  { value: 'wordpress', label: 'WordPress Info' },
  { value: 'theme', label: 'Theme Active' },
  { value: 'plugins', label: 'Plugin Active' },
];

export const SMOOTH_SCROLL_DEFAULTS: Omit<SmoothScrollValues, 'enabled'> = {
  offset: 0,
  duration: 600,
  speed: 100,
  smoothness: 800,
};

export const SMOOTH_SCROLL_PRESETS: SmoothScrollPreset[] = [
  { value: 'default', label: 'Default', values: { duration: 600, speed: 100, smoothness: 800 } },
  { value: 'smooth', label: 'Smooth', values: { duration: 900, speed: 80, smoothness: 1400 } },
  { value: 'snappy', label: 'Snappy', values: { duration: 400, speed: 120, smoothness: 400 } },
];

export const SMOOTH_SCROLL_FIELDS: SmoothScrollField[] = [
  {
    key: 'offset',
    label: 'Scroll Offset',
    description: 'Add a top offset when scrolling to an anchor.',
    min: 0,
    max: 300,
    step: 1,
    unit: 'px',
  },
  {
    key: 'duration',
    label: 'Animation Duration',
    description: 'Duration of the animated jump to an anchor.',
    min: 100,
    max: 2000,
    step: 50,
    unit: 'ms',
  },
  {
    key: 'speed',
    label: 'Scroll Speed',
    description: 'How far each mouse-wheel notch scrolls (higher = faster, 100 is close to native).',
    min: 20,
    max: 300,
    step: 10,
    unit: '%',
  },
  {
    key: 'smoothness',
    label: 'Scroll Smoothness',
    description: 'Controls the smoothness and fluidity of the scroll.',
    min: 100,
    max: 2000,
    step: 50,
    unit: 'ms',
  },
];

export const ANALYTICS_SENT = [
  'Which RTMKit widgets your published pages use, and how many of each — names and counts only.',
  'Which template kits you download through the plugin.',
  'When RTM add-ons are installed or removed, and when RTMKit or its add-ons are activated, deactivated, or uninstalled.',
  'Your RTMKit, WordPress, and Elementor versions, and whether a Pro license is active.',
  'This site address, so the report is attached to your RTMHub account.',
];

export const ANALYTICS_ANONYMOUS_SENT = [
  'Which RTMKit widgets your published pages use, and how many of each — names and counts only.',
  'Your RTMKit, WordPress, and Elementor versions, and whether a Pro license is active.',
  'A random installation ID generated on this site — not your site address, and not tied to any account.',
];

export const ANALYTICS_NEVER_SENT = [
  'Names or email addresses of your visitors or customers',
  'Form submissions collected on your site',
  'Order or payment information',
  'What your visitors browse, or anything about who they are',
  'Your WordPress users, their accounts, or their passwords',
  'The content of your pages, posts, or media',
];
