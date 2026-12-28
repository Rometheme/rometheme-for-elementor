import { __, useWpFilter } from '../wp';
import { Card, Button } from './ui';
import { LINKS } from '../constants/links';

interface PageHeaderProps {
  title: any;
  meta?: any;
  action?: any;
  upgradeUrl?: string;
  showUpgrade?: boolean;
}

export default function PageHeader({ title, meta, action, upgradeUrl = 'https://store.rometheme.net/pricing', showUpgrade }: PageHeaderProps) {
  const extraAction = useWpFilter<any>('rtmkit.pageHeaderAction', null, {
    showUpgrade: Boolean(showUpgrade),
    upgradeUrl,
  });

  return (
    <Card className="rtm-page-header">
      <div className="rtm-page-header__heading">
        <h1 className="rtm-page-header__title">{title}</h1>
        {meta}
      </div>

      <div className="rtm-page-header__actions">
        {action}
        <Button icon="headset" href={LINKS.support} external>
          {__('Support', 'my-plugin')}
        </Button>
        <Button icon="book" href={LINKS.documentation} external>
          {__('Documentation', 'my-plugin')}
        </Button>
        {showUpgrade && upgradeUrl && (
          <Button variant="primary" icon="crown" href={upgradeUrl} external>
            {__('Upgrade to Pro', 'my-plugin')}
          </Button>
        )}
        {extraAction}
      </div>
    </Card>
  );
}
