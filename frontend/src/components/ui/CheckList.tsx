import { Icon } from '../icons';

type CheckItem = string | { label: string; ok: boolean };

interface CheckListProps {
  items: CheckItem[];
  columns?: 1 | 2;
  numbered?: boolean;
}

export default function CheckList({ items, columns = 1, numbered = false }: CheckListProps) {
  const List = numbered ? 'ol' : 'ul';

  return (
    <List className={`rtm-checklist rtm-checklist--cols-${columns}${numbered ? ' rtm-checklist--numbered' : ''}`}>
      {items.map((item, index) => {
        const label = typeof item === 'string' ? item : item.label;
        const ok = typeof item === 'string' ? true : item.ok;
        return (
          <li key={label} className={ok ? undefined : 'is-failed'}>
            {numbered ? (
              <span className="rtm-checklist__num">{index + 1}</span>
            ) : (
              <Icon name={ok ? 'check' : 'x'} className="rtm-checklist__icon" />
            )}
            {label}
          </li>
        );
      })}
    </List>
  );
}
