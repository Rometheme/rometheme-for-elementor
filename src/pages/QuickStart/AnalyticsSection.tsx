import { forwardRef } from '../../wp';
import StatCard from '../../components/StatCard';
import { useDashboardStats } from '../../hooks/useDashboardStats';
import type { DashboardInfo } from '../../types/store';

interface AnalyticsSectionProps {
  data: DashboardInfo;
  onNavigate: (path: string) => void;
}

const AnalyticsSection = forwardRef(
  (
    { data, onNavigate }: AnalyticsSectionProps,
    ref: ((element: HTMLElement | null) => void) | { current: HTMLElement | null } | null
  ) => {
    const stats = useDashboardStats(data, onNavigate);

    return (
      <div ref={ref} className="rtm-grid rtm-grid--quad rtm-analytics">
        {stats.map(({ key, ...stat }) => (
          <StatCard key={key} {...stat} />
        ))}
      </div>
    );
  }
);

export default AnalyticsSection;
