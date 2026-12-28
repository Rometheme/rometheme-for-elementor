import { __, useWpFilter } from '../../wp';
import { Card, IconButton, Segmented, SearchInput, Select } from '../../components/ui';
import { TEMPLATE_KIT_FILTERS, TEMPLATE_KIT_SORTS } from '../../constants/templatekits';
import type { TemplateKitCategory, TemplateKitFilter, TemplateKitSort } from '../../types/templatekits';

interface TemplateKitsToolbarProps {
  categories: TemplateKitCategory[];
  filter: TemplateKitFilter;
  category: string;
  sort: TemplateKitSort;
  query: string;
  searchPlaceholder?: string;
  actions?: any;
  onBack?: () => void;
  onFilter: (filter: TemplateKitFilter) => void;
  onCategory: (category: string) => void;
  onSort: (sort: TemplateKitSort) => void;
  onQuery: (query: string) => void;
}

export default function TemplateKitsToolbar({
  categories,
  filter,
  category,
  sort,
  query,
  searchPlaceholder,
  actions,
  onBack,
  onFilter,
  onCategory,
  onSort,
  onQuery,
}: TemplateKitsToolbarProps) {
  const categoryOptions = [
    { value: 'all', label: __('All', 'my-plugin') },
    ...categories.map((c) => ({ value: c.id, label: c.title })),
  ];

  const rawFilters = useWpFilter('rtmkit.templateKitFilters', TEMPLATE_KIT_FILTERS);
  const filterOptions = rawFilters.map((option) => ({ ...option, label: __(option.label, 'my-plugin') }));

  return (
    <div className="rtm-features-page__sticky">
      <Card className="rtm-kits__toolbar">
        <div className="rtm-kits__filters">
          {onBack && <IconButton icon="arrow-left" label={__('Back to installed kits', 'my-plugin')} onClick={onBack} />}
          <SearchInput
            value={query}
            placeholder={searchPlaceholder ?? __('Search Template...', 'my-plugin')}
            className="rtm-kits__search"
            onChange={onQuery}
          />
          <Segmented size="sm" options={filterOptions} value={filter} ariaLabel={__('Template kit type', 'my-plugin')} onChange={onFilter} />
        </div>

        <div className="rtm-kits__filters">
          {actions ?? (
            <>
              <Select
                prefix={__('Category:', 'my-plugin')}
                options={categoryOptions}
                value={category}
                onChange={onCategory}
              />
              <Select prefix={__('Sort by:', 'my-plugin')} options={TEMPLATE_KIT_SORTS} value={sort} onChange={onSort} />
            </>
          )}
        </div>
      </Card>
    </div>
  );
}
