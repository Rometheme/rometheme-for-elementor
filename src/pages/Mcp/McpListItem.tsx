import { Badge, Button } from '../../components/ui';

interface McpListItemProps {
  title: string;
  meta: string;
  badge?: string;
  actionLabel: string;
  busy: boolean;
  onAction: () => void;
}

export default function McpListItem({ title, meta, badge, actionLabel, busy, onAction }: McpListItemProps) {
  return (
    <li className="rtm-mcp-list__item" data-reveal-item>
      <div className="rtm-mcp-list__text">
        <h3 className="rtm-mcp-list__title">
          {title}
          {badge && <Badge tone="neutral" dot={false}>{badge}</Badge>}
        </h3>
        <p className="rtm-mcp-list__meta">{meta}</p>
      </div>
      <Button variant="danger" size="sm" loading={busy} onClick={onAction}>
        {actionLabel}
      </Button>
    </li>
  );
}
