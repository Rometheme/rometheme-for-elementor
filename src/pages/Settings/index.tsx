import { useRef, useState, __, useEffect, Fragment, useWpFilter } from "../../wp";
import { Toast } from "../../components/ui";
import PageHeader from "../../components/PageHeader";
import PageTabs from "../../components/PageTabs";
import PanelCard from "../../components/PanelCard";
import ResourceState from "../../components/ResourceState";
import { useSettings } from "../../hooks/useSettings";
import { useDashboard } from "../../hooks/useDashboard";
import { useToast } from "../../hooks/useToast";
import { useReveal } from "../../motion/useReveal";
import { SETTINGS_TABS } from "../../constants/manager";
import RecaptchaSettingsForm from "./RecaptchaSettingsForm";
import AiSettingsForm from "./AiSettingsForm";
import CacheManagementCard from "./CacheManagementCard";
import type { SettingsTab } from "../../types/manager";
import { rtmkit } from "@/rtmkit";
import { SegmentedOption } from "@/types/ui";
import SettingsExtensionSlot from "@/slots/SettingsExtensionSlot";

interface SettingsProps {
  onNavigate: (path: string) => void;
}

/**
 * Re-evaluates the settings_tab filter and normalizes its result before
 * passing it to PageTabs.
 */
function getSettingsTabs(): SegmentedOption<SettingsTab>[] {
  const filtered = rtmkit.hooks.filters.applyFilters(
    "rtmkit/settings_tab",
    SETTINGS_TABS.map((option) => ({ ...option })),
  ) as SegmentedOption<SettingsTab>[];

  const options = Array.isArray(filtered) ? filtered : SETTINGS_TABS;

  return options
    .filter(
      (option): option is SegmentedOption<SettingsTab> =>
        !!option &&
        typeof option.value === "string" &&
        typeof option.label === "string",
    )
    .map((option) => ({
      ...option,
      label: __(option.label, "rometheme-for-elementor"),
    }));
}

/**
 * Settings page container with dynamic extension tabs and panels.
 *
 * @param _props - Page properties (retained for router compatibility).
 */
export default function Settings(_props: SettingsProps) {
  const { toast, show, dismiss } = useToast();
  const settings = useSettings(show);
  const dashboard = useDashboard();
  const scope = useRef(null);

  const [tab, setTab] = useState("general" as SettingsTab);
  const [tabs, setTabs] = useState([] as SegmentedOption<SettingsTab>[]);

  const data = settings.data;

  const isPro = dashboard?.data?.isPro ?? false;
  const upgradeUrl = dashboard?.data?.upgradeUrls?.addon ?? "";

  const extraTabContent = useWpFilter<any>("rtmkit.settingsTabContent", null, {
    tab,
    data,
    isPro,
    upgradeUrl,
    savingScroll: settings.savingScroll,
    saveScroll: settings.saveScroll,
    onNotify: show,
    onBack: () => setTab("general"),
  });

  // --------------------------------------------------
  // Settings tabs
  // --------------------------------------------------

  useEffect(() => {
    const filters = rtmkit.hooks.filters;

    const updateTabs = () => {
      setTabs(getSettingsTabs());
    };

    const unsubscribe = filters.subscribe("rtmkit/settings_tab", updateTabs);

    updateTabs();

    return unsubscribe;
  }, []);

  // Move to a valid tab if an addon tab is unregistered.
  useEffect(() => {
    if (tabs.length > 0 && !tabs.some((option: any) => option.value === tab)) {
      setTab(tabs[0].value);
    }
  }, [tabs, tab]);

  // --------------------------------------------------
  // Reveal animation
  // --------------------------------------------------

  useReveal(scope, {
    selector: "[data-reveal-item]",
    stagger: 0.03,
    dependencies: [!!data, tab],
  });

  // --------------------------------------------------
  // Render
  // --------------------------------------------------

  return (
    <div ref={scope} className="rtm-page rtm-settings">
      <PageHeader title={__("Settings ✨", "rometheme-for-elementor")} />

      <PageTabs
        options={tabs}
        value={tab}
        ariaLabel={__("Settings sections", "rometheme-for-elementor")}
        onChange={setTab}
      />

      {!data ? (
        <ResourceState
          error={settings.error}
          loading={settings.loading}
          label={__("Loading settings", "rometheme-for-elementor")}
          skeleton="settings"
          onRetry={() => settings.reload()}
        />
      ) : (
        <>
          {tab === "integrations" ? (
            <Fragment>
              <PanelCard
                title={__("RTMKit AI Assistant", "rometheme-for-elementor")}
              >
                <AiSettingsForm />
              </PanelCard>
              {data.recaptcha?.available && (
                <PanelCard
                  title={__("Google reCAPTCHA", "rometheme-for-elementor")}
                >
                  <RecaptchaSettingsForm />
                </PanelCard>
              )}
            </Fragment>
          ) : tab === "general" ? (
            <Fragment>
              <CacheManagementCard />
              <SettingsExtensionSlot tab={tab} />
            </Fragment>
          ) : (
            extraTabContent
          )}

          {/*
           * The same slot is rendered for built-in and addon-created tabs.
           */}
          <SettingsExtensionSlot tab={tab} />
        </>
      )}

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}