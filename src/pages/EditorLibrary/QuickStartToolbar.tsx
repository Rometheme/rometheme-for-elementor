import { __, useWpFilter } from '../../wp';
import { SearchInput, Segmented } from '../../components/ui';
import type { QuickStartTier } from '../../types/quickstart';

interface QuickStartToolbarProps {
  tier?: QuickStartTier;
  search: string;
  placeholder: string;
  onTier?: (tier: QuickStartTier) => void;
  onSearch: (search: string) => void;
  children?: any;
}

export default function QuickStartToolbar({ tier, search, placeholder, onTier, onSearch, children }: QuickStartToolbarProps) {
  const tiers = useWpFilter<{ value: QuickStartTier; label: string }[]>('rtmkit.quickStartTiers', []);

  return (
    <div className="rtm-quickstart__toolbar">
      {tier && onTier && tiers.length > 0 ? (
        <Segmented
          size="sm"
          ariaLabel={__('Plan', 'my-plugin')}
          value={tier}
          options={tiers.map((item) => ({ value: item.value, label: __(item.label, 'my-plugin') }))}
          onChange={onTier}
        />
      ) : (
        <div className="rtm-quickstart__toolbar-start">{children}</div>
      )}
      <SearchInput className="rtm-quickstart__search" value={search} placeholder={placeholder} onChange={onSearch} />
    </div>
  );
}
