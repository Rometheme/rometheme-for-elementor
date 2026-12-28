import { __ } from '../wp';
import { Badge, Button, Toggle } from './ui';
import type { FeatureItem, FeatureLink } from '../types/features';

interface FeatureCardProps {
  item: FeatureItem;
  busy?: boolean;
  lockLink?: FeatureLink;
  onToggle: (item: FeatureItem, active: boolean) => void;
}

function LockBadge({ item }: { item: FeatureItem }) {
  if (item.isPro && item.lock !== 'rtmform') {
    return (
      <Badge tone="pro" icon="crown-fill">
        {__('PRO', 'my-plugin')}
      </Badge>
    );
  }

  return (
    <Badge tone="neutral" icon="lock">
      {item.lock === 'rtmform' ? __('RTMForm', 'my-plugin') : __('Locked', 'my-plugin')}
    </Badge>
  );
}

export default function FeatureCard({ item, busy, lockLink, onToggle }: FeatureCardProps) {
  const locked = item.lock !== '';
  const lockTitle = `${item.name} ${__('is locked', 'my-plugin')}`;

  return (
    <article className={`rtm-feature${locked ? ' is-locked' : ''}`} data-reveal-item>
      <span className="rtm-feature__icon" aria-hidden="true">
        {item.icon && <i className={item.icon} />}
      </span>

      <div className="rtm-feature__body">
        <h3 className="rtm-feature__title">{item.name}</h3>
        {(item.docsUrl || item.demoUrl) && (
          <div className="rtm-feature__links">
            {item.docsUrl && (
              <Button variant="link-muted" href={item.docsUrl} external>
                {__('Docs', 'my-plugin')}
              </Button>
            )}
            {item.demoUrl && (
              <Button variant="link-muted" href={item.demoUrl} external>
                {__('Demo', 'my-plugin')}
              </Button>
            )}
          </div>
        )}
      </div>

      {!locked ? (
        <Toggle checked={item.active} disabled={busy} ariaLabel={item.name} onChange={(on) => onToggle(item, on)} />
      ) : lockLink?.href ? (
        <Button
          variant="ghost"
          className="rtm-feature__lock"
          href={lockLink.href}
          external={!lockLink.onClick}
          onClick={lockLink.onClick}
          title={lockTitle}
        >
          <LockBadge item={item} />
        </Button>
      ) : (
        <span className="rtm-feature__lock" title={lockTitle}>
          <LockBadge item={item} />
        </span>
      )}
    </article>
  );
}
