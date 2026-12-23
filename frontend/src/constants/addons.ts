import type { SegmentedOption } from "../types/ui";
import type { AddonSection } from "../types/addons";
import type { AddonCardContent } from "../types/dashboard";

const RTMFORM_CONTENT: AddonCardContent = {
  name: "RTMForm",
  description:
    "Create, manage, and export custom forms directly inside Elementor without code.",
  features: [
    "15+ Advanced Form Fields",
    "Dashboard Entries & CSV Export",
    "Automated Email Notifications",
  ],
};

const FONT_SHOWCASE_CONTENT: AddonCardContent = {
  description:
    "Preview, test, and display custom typography live on your Elementor pages.",
  features: [
    "Live interactive font tester widget",
    "Custom font size & weight controls",
    "Clean specimen grid layouts",
  ],
};

export const ADDON_CONTENT: Record<string, AddonCardContent> = {
  rtmform: RTMFORM_CONTENT,
  rtmfontshowcase: FONT_SHOWCASE_CONTENT,
  "rtm-font-showcase": FONT_SHOWCASE_CONTENT,
  "rtm-templates": {
    description:
      "Launch professional websites in minutes with ready-to-use Elementor templates and blocks.",
    features: [
      "One-click full kit import",
      "100% mobile-responsive layouts",
      "Global Kit Style Included",
    ],
  },
  "rtm-elements": {
    description:
      "Supercharge your Elementor workflow today with essential, fast-loading design elements.",
    features: [
      "60+ Premium Widgets",
      "10+ Premium Extentions",
      "Premium Icons Collections",
    ],
  },
  "rtm-woo": {
    description:
      "Customize shop, product, and checkout pages to build high-converting online stores.",
    features: [
      "Custom Shop & Product Pages",
      "Tailored Cart & Checkout",
      "Conversion-Focused Store Design",
    ],
  },
  "rtm-motion": {
    description:
      "Bring static pages to life easily with scroll and cursor motion effects.",
    features: [
      "GSAP Scroll & Entrance Effects",
      "Interactive Cursor & Hover Motion",
      "100% No-Code Editor",
    ],
  },
  "rtm-blog": {
    description:
      "Turn simple posts into engaging magazines with custom Elementor blog layouts.",
    features: [
      "Custom post grid & list widgets",
      "Smart category & tag filters",
      "Full single-post template control",
    ],
  },
  "rtm-essential": {
    description:
      "Manage theme settings and custom content easily with one powerful WordPress toolkit.",
    features: [
      "Advanced Theme Settings",
      "Custom Post Types & Metaboxes",
      "Preloader & Query Builder",
    ],
  },
  "rtm-mega-menu": {
    description:
      "Guide visitors effortlessly with visual, multi-column navigation menus built for Elementor.",
    features: [
      "Drag-and-drop mega menu builder",
      "Custom icons, badges & layouts",
      "Smooth mobile drawer navigation",
    ],
  },
  "rtm-popup-builder": {
    description:
      "Capture attention and boost conversions with high-impact, no-code Elementor popups.",
    features: [
      "Exit-intent & scroll triggers",
      "Targeted page & user rules",
      "Custom forms, promos & alerts",
    ],
  },
  "rtm-form-pro": {
    description:
      "Unlock advanced multi-step forms, smart logic, and integrations for serious lead generation.",
    features: [
      "Conditional logic & multi-step flows",
      "File uploads & calculation fields",
      "Direct CRM & webhook integrations",
    ],
  },
  "rtm-booking": {
    description:
      "Accept appointments and reservations online automatically without messy third-party booking tools.",
    features: [
      "Real-time calendar & slot availability",
      "Automated booking email reminders",
      "Custom service, staff & pricing rules",
    ],
  },
  "rtm-charts": {
    description:
      "Turn complex numbers into clean, interactive visual charts right inside Elementor.",
    features: [
      "Responsive & interactive data tooltips",
      "Easy manual or CSV data input",
      "Bar, line, pie & donut charts",
    ],
  },
  "rtm-font-showcase-pro": {
    description:
      "Build custom single-product font shops with live variable testing and license options.",
    features: [
      "Custom single-product font shop layouts",
      "Interactive variable font axis controls",
      "Optimized buyer license tier selector",
    ],
  },
};

export const ADDON_AUTO_CHECK_SECONDS = 60 * 60;

export const ADDON_GROUP_OVERRIDES: Record<string, AddonSection> = {
  rtmform: "base",
  "rtm-form": "base",
  "rtm-essential": "other",
  "rtm-booking": "other",
};

export const ADDON_SECTIONS: SegmentedOption<AddonSection>[] = [
  { value: "base", label: "Core" },
  { value: "rtm", label: "RTM Addons" },
  { value: "other", label: "Utilities & Advanced Addons" },
];
