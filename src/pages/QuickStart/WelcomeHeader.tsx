import { __ } from '../../wp';
import PageHeader from '../../components/PageHeader';
import { Button } from '../../components/ui';
import type { DashboardInfo } from '../../types/store';

export default function WelcomeHeader({ data, onStartTour }: { data: DashboardInfo; onStartTour: () => void }) {
  return (
    <PageHeader
      action={
        <Button onClick={onStartTour}>
          {__('Start dashboard tour', 'my-plugin')}
        </Button>
      }
      showUpgrade={!data.isPro}
      upgradeUrl={data.upgradeUrls.header}
      title={
        <>
          {__('Welcome to RTMKit', 'my-plugin')} <span className="rtm-text-accent">{__('Dashboard', 'my-plugin')}</span>,{' '}
          {data.userName}{' '}
          <span className="rtm-page-header__emoji rtm-page-header__emoji--wave" aria-hidden="true">
            👋
          </span>
        </>
      }
    />
  );
}
