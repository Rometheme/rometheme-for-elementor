import { __ } from '../wp';
import { Icon } from './icons';
import { Badge, CheckList } from './ui';

interface AddonCardProps {
  name: string;
  description: string;
  image?: string;
  comingSoon?: boolean;
  locked?: boolean;
  pro?: boolean;
  badge?: any;
  features?: string[];
  children?: any;
}

export default function AddonCard({ name, description, image, comingSoon, locked, pro, badge, features, children }: AddonCardProps) {
  return (
    <article className={`rtm-addon${locked ? ' is-locked' : ''}`} data-reveal-item>
      <div className="rtm-addon__media">
        {image && <img src={image} alt="" loading="lazy" />}
        {locked ? (
          <span className="rtm-addon__flag">
            <Icon name="lock" size={11} /> {__('Locked', 'my-plugin')}
          </span>
        ) : (
          comingSoon && <span className="rtm-addon__flag">{__('Coming Soon', 'my-plugin')}</span>
        )}
      </div>

      <div className="rtm-addon__body">
        <div className="rtm-addon__heading">
          <h3 className="rtm-addon__title">{name}</h3>
          {badge}
          {pro && (
            <span className="rtm-addon__pro">
              <Badge tone="pro" icon="crown-fill">
                {__('PRO', 'my-plugin')}
              </Badge>
            </span>
          )}
        </div>
        <p className="rtm-addon__desc">{description}</p>
      </div>

      {features && features.length > 0 && (
        <div className="rtm-addon__features">
          <CheckList items={features} />
        </div>
      )}

      {children && <div className="rtm-addon__footer">{children}</div>}
    </article>
  );
}
