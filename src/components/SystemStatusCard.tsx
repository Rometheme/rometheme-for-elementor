import { __, forwardRef } from '../wp';
import { Card, CardHeader, Badge, Button } from './ui';
import { Icon } from './icons';
import type { SystemCheck } from '../types/dashboard';

interface SystemStatusCardProps {
  systems: SystemCheck[];
  reportHref?: string;
  onReport?: (e: MouseEvent) => void;
  className?: string;
}

const SystemStatusCard = forwardRef(
  (
    { systems, reportHref, onReport, className = '' }: SystemStatusCardProps,
    ref: ((element: HTMLElement | null) => void) | { current: HTMLElement | null } | null
  ) => {
    const allOk = systems.every((s) => s.ok);

    return (
      <Card ref={ref} className={`rtm-status ${className}`}>
        <CardHeader
          title={__('System', 'my-plugin')}
          action={
            <Badge tone={allOk ? 'accent' : 'warning'}>
              {allOk ? __('Everything looks Good!', 'my-plugin') : __('Needs attention', 'my-plugin')}
            </Badge>
          }
        />

        <ul className="rtm-status__list">
          {systems.map((item) => (
            <li key={item.title} className={item.ok ? '' : 'is-fail'}>
              <span className="rtm-status__label">{item.title}</span>
              <span className="rtm-status__value">{item.desc}</span>
              <span className="rtm-status__icon">
                <Icon name={item.ok ? 'check' : 'x'} size={10} />
              </span>
            </li>
          ))}
        </ul>

        {reportHref && (
          <Button variant="secondary" iconEnd="arrow-right" href={reportHref} onClick={onReport} block>
            {__('View Full System Report', 'my-plugin')}
          </Button>
        )}
      </Card>
    );
  }
);

export default SystemStatusCard;
