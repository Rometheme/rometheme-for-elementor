import { useRef, __, useWpFilter } from "../../wp";
import { useDashboard } from "../../hooks/useDashboard";
import { useTour } from "../../hooks/useTour";
import { useReveal } from "../../motion/useReveal";
import { Card, Button, Skeleton } from "../../components/ui";
import DataTourInitiate from "../../components/DataTourInitiate";
import SystemStatusCard from "../../components/SystemStatusCard";
import { linkTo } from "../../router";
import WelcomeHeader from "./WelcomeHeader";
import HeroCard from "./HeroCard";
import AnalyticsSection from "./AnalyticsSection";
import FeaturesSection from "./FeaturesSection";
import CommunitySection from "./CommunitySection";
import type { DashboardInfo } from "../../types/store";

interface QuickStartProps {
  onNavigate: (path: string) => void;
}

export default function QuickStart({ onNavigate }: QuickStartProps) {
  const { data, error, loading, reload } = useDashboard();

  if (!data && !error) {
    return (
      <div className="rtm-page rtm-dashboard">
        <Skeleton
          layout="quickstart"
          label={__("Loading dashboard", "my-plugin")}
        />
      </div>
    );
  }

  if (!data) {
    return (
      <div className="rtm-page">
        <Card className="rtm-error">
          <p>{error || __("Dashboard data is not available.", "my-plugin")}</p>
          <Button loading={loading} onClick={() => reload()}>
            {__("Try again", "my-plugin")}
          </Button>
        </Card>
      </div>
    );
  }

  return <QuickStartContent data={data} onNavigate={onNavigate} />;
}

function QuickStartContent({
  data,
  onNavigate,
}: { data: DashboardInfo } & QuickStartProps) {
  const scope = useRef(null);
  const { startTour } = useTour();

  useReveal(scope, {
    selector: "[data-reveal], [data-reveal-item]",
    stagger: 0.05,
  });

  const report = linkTo("system", onNavigate);
  const quickStartExtra = useWpFilter<any>("rtmkit.quickStartExtra", null, {
    data,
    onNavigate,
  });

  return (
    <div ref={scope} className="rtm-page rtm-dashboard">
      <WelcomeHeader data={data} onStartTour={() => startTour("dashboard")} />

      <div className="rtm-grid rtm-grid--quad rtm-grid--hero">
        <DataTourInitiate tourKey="dashboard-hero">
          <HeroCard onNavigate={onNavigate} />
        </DataTourInitiate>
        <DataTourInitiate tourKey="dashboard-systems">
          <SystemStatusCard
            systems={data.systems}
            reportHref={report.href}
            onReport={report.onClick}
          />
        </DataTourInitiate>
      </div>

      <DataTourInitiate tourKey="dashboard-analytics">
        <AnalyticsSection data={data} onNavigate={onNavigate} />
      </DataTourInitiate>

      <DataTourInitiate tourKey="dashboard-features">
        <FeaturesSection
          upgradeUrl={data.upgradeUrls.addon}
          userIsPro={data.isPro}
          onNavigate={onNavigate}
        />
      </DataTourInitiate>

      <div className={quickStartExtra ? "rtm-grid rtm-grid--split" : "rtm-grid"}>
        <DataTourInitiate tourKey="dashboard-community">
          <CommunitySection />
        </DataTourInitiate>
        {quickStartExtra}
      </div>
    </div>
  );
}
