import { LINKS } from './links';
import type { CommunityLink } from '../types/ui';

export const TUTORIAL_VIDEO_ID = 'j4AC-g6CPxg';

export const HEADER_FOOTER_VIDEO_ID = 'z27RYQVGaYE';

export const DASHBOARD_ADDON_LIMIT = 4;

export const DASHBOARD_FEATURED_ADDONS = ['rtmform', 'rtm-elements', 'rtm-woo', 'rtm-motion'];

export const ADDON_CARD_FEATURES = ['35+ Premium Widgets', '10+ Premium Extentions', 'Regularly Added New Icons'];

export const UNLOCK_FEATURES = [
  '160+ Powerful Widgets & Growing',
  'Complete RTMKit One Ecosystem',
  'AI-Powered Tools & MCP',
  'GSAP Motion & Animations',
  'Advanced Theme Builder',
  'WooCommerce Builder Integration',
  'Premium Template Kits — Full Access',
  '2,400+ Premium Icons',
];

export const COMMUNITY_LINKS: CommunityLink[] = [
  { icon: 'facebook', title: 'Facebook Group', label: 'Join Community', href: LINKS.facebookGroup, external: true },
  { icon: 'star', title: 'Show Your Love', label: 'Give Feedback', href: LINKS.reviewRtmkit, external: true },
  { icon: 'headset', title: 'Need Any Help?', label: 'Create a Ticket', href: LINKS.support, external: true },
  { icon: 'file-text', title: 'Feature Request', label: 'Send', href: LINKS.roadmap, external: true },
];
