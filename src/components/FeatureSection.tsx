import { __ } from '../wp';
import { Card, CardHeader, Toggle } from './ui';
import FeatureCard from './FeatureCard';
import { isFeatureEditable } from '../hooks/useFeatureToggles';
import type { FeatureCategory, FeatureItem, FeatureLink, FeatureStatusMap } from '../types/features';

interface FeatureSectionProps {
  category: FeatureCategory;
  items: FeatureItem[];
  busy: FeatureStatusMap;
  lockLink: (item: FeatureItem) => FeatureLink;
  onToggle: (item: FeatureItem, active: boolean) => void;
  onToggleMany: (items: FeatureItem[], active: boolean, label: string) => void;
}

export default function FeatureSection({ category, items, busy, lockLink, onToggle, onToggleMany }: FeatureSectionProps) {
  const editable = items.filter(isFeatureEditable);
  const allActive = editable.length > 0 && editable.every((i) => i.active);
  const anyBusy = editable.some((i) => busy[i.key]);

  return (
    <Card className="rtm-features-page__section">
      <CardHeader
        title={category.title}
        count={items.length}
        action={
          <Toggle
            checked={allActive}
            disabled={!editable.length || anyBusy}
            ariaLabel={`${__('Enable all', 'my-plugin')} ${category.title}`}
            onChange={(on) => onToggleMany(editable, on, category.title)}
          />
        }
      />

      {items.length ? (
        <div className="rtm-features-page__grid">
          {items.map((item) => (
            <FeatureCard
              key={item.key}
              item={item}
              busy={busy[item.key]}
              lockLink={lockLink(item)}
              onToggle={onToggle}
            />
          ))}
        </div>
      ) : (
        <p className="rtm-empty">{__('Nothing found.', 'my-plugin')}</p>
      )}
    </Card>
  );
}
