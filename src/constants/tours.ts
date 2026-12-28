import { __, applyFilters } from "../wp";
import type { TourRegistry } from "../types/tours";

export const TOURS_FILTER = "rtmkit-v3/tours";

export const TOURS: TourRegistry = applyFilters(TOURS_FILTER, {
  dashboard: {
    persistence: {
      key: "rtmkit-dashboard-tour-version",
      version: "3.0.0",
    },
    steps: [
      {
        page: "",
        tourKey: "dashboard-hero",
        content: __(
          "New! Explore our template kits and easily create custom headers and footers, all from one place.",
          "my-plugin",
        ),
      },
      {
        page: "",
        tourKey: "dashboard-systems",
        content: __(
          "Introducing System Monitor! Check your server environment and discover how well your system is equipped to run RTMKit.",
          "my-plugin",
        ),
      },
      {
        page: "",
        tourKey: "dashboard-analytics",
        content: __(
          "Meet your new Activity Overview! Track important activity insights and dive into detailed statistics right from your dashboard.",
          "my-plugin",
        ),
      },
      {
        page: "",
        tourKey: "dashboard-features",
        content: __(
          "Discover what's new in RTMKit! Explore the latest features, manage available addons, and customize your toolkit with just a click.",
          "my-plugin",
        ),
      },
      {
        page: "",
        tourKey: "dashboard-community",
        content: __(
          "Last but not least, become part of the RTMKit community! Connect with fellow creators, share ideas, get inspired, and let's build something amazing together.",
          "my-plugin",
        ),
      },
    ],
  },
  widgets: {
    introTitle: __("Widgets Tour", "my-plugin"),
    introDescription: __(
      "Discover how to explore, manage, and customize your widgets with ease.",
      "my-plugin",
    ),
    persistence: {
      key: "rtmkit-widgets-tour-version",
      version: "3.0.0",
    },
    steps: [
      {
        page: "widgets",
        tourKey: "widgets-explorer",
        content: __(
          "Discover the improved Widget Explorer! Browse neatly organized categories, quickly find your favorite widgets with the new search feature, and easily filter between Free and Pro widgets.",
          "my-plugin",
        ),
      },
      {
        page: "widgets",
        tourKey: "widgets-toggle",
        content: __(
          "Take full control of your widgets! Instantly activate or deactivate any widget with the new toggle switches. Your changes are saved automatically in real time, so there's no need to click Save.",
          "my-plugin",
        ),
      },
    ],
  },
  templates: {
    introTitle: __("Template Kits Tour", "my-plugin"),
    introDescription: __(
      "Meet the new template management screen! Easily upload, organize, and manage your own templates all in one place.",
      "my-plugin",
    ),
    persistence: {
      key: "rtmkit-template-kits-tour-version",
      version: "3.0.0",
    },
    steps: [
      {
        page: "templates",
        tourKey: "template-global-kit",
        content: __(
          "Give your website a consistent look in seconds! Apply your Elementor Global Kit with just one click and instantly bring your global styles into your website.",
          "my-plugin",
        ),
      },
      {
        page: "templates",
        tourKey: "template-kit-import",
        content: __(
          "Importing Template Kits has never been easier! Simply upload your Template Kit ZIP file and import everything with just one click. No complicated steps, just a faster way to get started!",
          "my-plugin",
        ),
      },
    ],
  },
  account: {
    introTitle: __("Account Tour", "my-plugin"),
    introDescription: __(
      "Manage your account and connect with RTMHub in one place to unlock seamless integration with RTMKit Pro and all its addons.",
      "my-plugin",
    ),
    persistence: {
      key: "rtmkit-account-tour-version",
      version: "3.0.0",
    },
    steps: [
      {
        page: "account",
        tourKey: "account-connect",
        content: __(
          "Meet the one-click RTMHub connection! Connect your RTMKit to our server and manage all your addons in one place. Activate your addons effortlessly without complicated setup.",
          "my-plugin",
        ),
      },
      // {
      //   page: "account",
      //   tourKey: "account-sync",
      //   content: __(
      //     "Keep your account up to date with one click! Instantly sync your RTMHub account and refresh your account information without the hassle of manual updates.",
      //     "my-plugin",
      //   ),
      // },
    ],
  },
  mcp: {
    introTitle: __("MCP Tour", "my-plugin"),
    introDescription: __(
      "Unlock AI-powered workflows with MCP integration! Connect your favorite AI assistants to WordPress, manage permissions, and configure secure connections using OAuth or access tokens, all in one place.",
      "my-plugin",
    ),
    persistence: {
      key: "rtmkit-mcp-tour-version",
      version: "3.0.0",
    },
    steps: [
      {
        page: "mcp",
        tourKey: "mcp-integration",
        content: __(
          "Meet the new MCP Integration! Connect AI assistants like Claude and other MCP-compatible clients directly to your WordPress site. Manage permissions, authorize connected apps, generate access tokens, and configure OAuth clients — all from one place. Bring AI-powered workflows closer to your website!",
          "my-plugin",
        ),
      },
      {
        page: "mcp",
        tourKey: "mcp-token",
        content: __(
          "Prefer a simpler way to connect? Generate dedicated access tokens for AI clients that don't support OAuth. Give each connection its own token, manage access easily, and revoke tokens whenever you need. Quick, simple, and secure!",
          "my-plugin",
        ),
      },
      {
        page: "mcp",
        tourKey: "mcp-oauth",
        content: __(
          "Connect your favorite AI assistants with OAuth authentication! Create OAuth clients, configure their credentials, and authorize access securely. Perfect for MCP-compatible apps that support OAuth, making AI integration seamless and effortless.",
          "my-plugin",
        ),
      },
    ],
  },
  addons: {
    introTitle: __("Addons Tour", "my-plugin"),
    introDescription: __(
      "Meet your all-in-one Addon Manager! Easily install, update, and organize your addons, manage extensions, and roll back to previous versions whenever needed. Everything you need to manage your RTMKit ecosystem, all in one place.",
      "my-plugin",
    ),
    persistence: {
      key: "rtmkit-addons-tour-version",
      version: "3.0.0",
    },
    steps: [
      {
        page: "addons",
        tourKey: "addons-overview",
        content: __(
          "Meet your new Addon Manager! Take full control of your RTMKit ecosystem with an easier way to install, update, organize, and manage all your addons from one convenient place.",
          "my-plugin",
        ),
      },
      {
        page: "addons",
        tourKey: "addons-categories",
        content: __(
          "Everything has its place! Explore neatly organized addon categories, including Core, RTM Addons, and Utilities & Advanced Addons, to quickly find and manage the tools you need.",
          "my-plugin",
        ),
      },
      {
        page: "addons",
        tourKey: "addons-updates",
        content: __(
          "Keep everything up to date with less effort! Update addons individually or use Update All to bring your entire addon collection to the latest available versions.",
          "my-plugin",
        ),
      },
      {
        page: "addons",
        tourKey: "addons-install",
        content: __(
          "Addon management just got easier! Install addons individually or all at once, manage extensions, and roll back to previous versions whenever needed — all directly from a single addon card. Everything you need, right at your fingertips!",
          "my-plugin",
        ),
      },
    ],
  },
} satisfies TourRegistry);

export type TourId = keyof typeof TOURS;
