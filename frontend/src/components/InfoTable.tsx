import { __ } from '../wp';
import { Badge } from './ui';
import type { InfoRow } from '../types/manager';

interface InfoTableProps {
  rows: InfoRow[];
  emptyText?: string;
}

export default function InfoTable({ rows, emptyText }: InfoTableProps) {
  if (!rows.length) return <p className="rtm-empty">{emptyText}</p>;

  return (
    <dl className="rtm-info-table">
      {rows.map((row, index) => (
        <div key={`${row.label}-${index}`} className="rtm-info-table__row" data-reveal-item>
          <dt className="rtm-info-table__label">{row.label}</dt>
          <dd className="rtm-info-table__value">
            <span>{row.value || '—'}</span>
            {row.ok !== null && (
              <Badge tone={row.ok ? 'accent' : 'danger'}>
                {row.ok ? __('Compatible', 'my-plugin') : __('Incompatible', 'my-plugin')}
              </Badge>
            )}
          </dd>
        </div>
      ))}
    </dl>
  );
}
