import { __ } from '../wp';
import { Card, Segmented, SearchInput, Toggle } from './ui';
import { FEATURE_FILTERS } from '../constants/features';
import type { FeatureCategory, FeatureFilter } from '../types/features';

interface FeatureToolbarProps {
  categories: FeatureCategory[];
  category: string;
  fullWidthTabs?: boolean;
  showTierFilter?: boolean;
  filter: FeatureFilter;
  query: string;
  searchPlaceholder: string;
  allActive: boolean;
  bulkDisabled: boolean;
  onCategory: (category: string) => void;
  onFilter: (filter: FeatureFilter) => void;
  onQuery: (query: string) => void;
  onToggleAll: (active: boolean) => void;
}

export default function FeatureToolbar({
  categories,
  category,
  fullWidthTabs,
  showTierFilter = false,
  filter,
  query,
  searchPlaceholder,
  allActive,
  bulkDisabled,
  onCategory,
  onFilter,
  onQuery,
  onToggleAll,
}: FeatureToolbarProps) {
  return (
    <div className="rtm-features-page__sticky">
      <Card className="rtm-features-page__toolbar">
        <Segmented
          block={fullWidthTabs}
          options={categories.map((c) => ({ value: c.id, label: c.title }))}
          value={category}
          ariaLabel={__('Categories', 'my-plugin')}
          className="rtm-features-page__tabs"
          onChange={onCategory}
        />

        <div className="rtm-features-page__controls">
          <div className="rtm-features-page__filters">
            <SearchInput
              value={query}
              placeholder={searchPlaceholder}
              className="rtm-features-page__search"
              onChange={onQuery}
            />
            {showTierFilter && (
              <Segmented
                size="sm"
                options={FEATURE_FILTERS}
                value={filter}
                ariaLabel={__('Type', 'my-plugin')}
                onChange={onFilter}
              />
            )}
          </div>

          <Toggle
            checked={allActive}
            disabled={bulkDisabled}
            labelStart={__('Disable All', 'my-plugin')}
            label={__('Enable All', 'my-plugin')}
            ariaLabel={__('Enable all', 'my-plugin')}
            onChange={onToggleAll}
          />
        </div>
      </Card>
    </div>
  );
}
