import { rtmkit } from "./index";
import { apiFetch } from "../wp";
import { getExtensions, saveExtensions } from "../api";
import { useCachedResource, prefetchResource } from "../hooks/useCachedResource";
import { setLockedMenus, useLockedMenus } from "../hooks/useLockedMenus";
import { useToast } from "../hooks/useToast";
import { useTour } from "../hooks/useTour";
import { useFeatureToggles } from "../hooks/useFeatureToggles";
import { useReveal } from "../motion/useReveal";
import { compareVersions } from "../utils/version";
import { Icon } from "../components/icons";
import PageHeader from "../components/PageHeader";
import PageSummary from "../components/PageSummary";
import PageTabs from "../components/PageTabs";
import ResourceState from "../components/ResourceState";
import NoticeCard from "../components/NoticeCard";
import AddonCard from "../components/AddonCard";
import FeatureCard from "../components/FeatureCard";
import InfoTable from "../components/InfoTable";
import DataTourInitiate from "../components/DataTourInitiate";
import {
  ADDON_AUTO_CHECK_SECONDS,
  ADDON_CONTENT,
  ADDON_GROUP_OVERRIDES,
  ADDON_SECTIONS,
} from "../constants/addons";
import {
  ANALYTICS_ANONYMOUS_SENT,
  ANALYTICS_NEVER_SENT,
  ANALYTICS_SENT,
} from "../constants/manager";
import { LINKS } from "../constants/links";

export const dashboardBridge = {
  apiFetch,
  getExtensions,
  saveExtensions,
  useCachedResource,
  prefetchResource,
  setLockedMenus,
  useLockedMenus,
  useToast,
  useTour,
  useFeatureToggles,
  useReveal,
  compareVersions,
  Icon,
  PageHeader,
  PageSummary,
  PageTabs,
  ResourceState,
  NoticeCard,
  AddonCard,
  FeatureCard,
  InfoTable,
  DataTourInitiate,
  constants: {
    ADDON_AUTO_CHECK_SECONDS,
    ADDON_CONTENT,
    ADDON_GROUP_OVERRIDES,
    ADDON_SECTIONS,
    ANALYTICS_ANONYMOUS_SENT,
    ANALYTICS_NEVER_SENT,
    ANALYTICS_SENT,
    LINKS,
  },
};

if (typeof window !== "undefined") {
  const target = ((window as any).rtmkit ?? rtmkit) as Record<string, any>;
  target.dashboard = dashboardBridge;
  (window as any).rtmkit = target;
}
