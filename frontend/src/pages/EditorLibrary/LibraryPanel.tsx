import { useMemo, useState, __ } from '../../wp';
import { Button } from '../../components/ui';
import ResourceState from '../../components/ResourceState';
import QuickStartSidebar from './QuickStartSidebar';
import QuickStartToolbar from './QuickStartToolbar';
import QuickStartTemplateCard from './QuickStartTemplateCard';
import { useLayoutLibrary } from '../../hooks/useLayoutLibrary';
import { QUICKSTART_FIXED_CATEGORIES, QUICKSTART_LIBRARY_CATEGORIES } from '../../constants/quickstart';
import { categoryLabel, closestCategory, isProLayout, matchesCategory } from '../../utils/quickstart';
import type { LayoutTemplate, QuickStartCategory, QuickStartConfig, QuickStartLibraryTab, QuickStartTier } from '../../types/quickstart';

interface LibraryPanelProps {
  tab: QuickStartLibraryTab;
  category: string;
  config: QuickStartConfig;
  importing: string;
  onCategory: (category: string) => void;
  onImport: (template: LayoutTemplate) => void;
}

export default function LibraryPanel({ tab, category, config, importing, onCategory, onImport }: LibraryPanelProps) {
  const { data, error, loading, reload } = useLayoutLibrary(config);
  const [tier, setTier] = useState('all' as QuickStartTier);
  const [search, setSearch] = useState('');
  const [preview, setPreview] = useState(null as LayoutTemplate | null);

  const roots = QUICKSTART_LIBRARY_CATEGORIES[tab];

  const pool = useMemo(
    () => (data ?? []).filter((item: LayoutTemplate) => roots.some((root) => matchesCategory(String(item.template_category), root))),
    [data, tab]
  );

  const categories: QuickStartCategory[] = useMemo(() => {
    const all = { value: 'all', label: __('All Templates', 'my-plugin') };
    const fixed = QUICKSTART_FIXED_CATEGORIES[tab];
    if (fixed) {
      return [all, ...fixed.map((item) => ({ value: item.value, label: __(item.label, 'my-plugin') }))];
    }
    const root = roots[0];
    const slugs: string[] = Array.from(new Set(pool.map((item: LayoutTemplate) => String(item.template_category))));
    const children = slugs
      .filter((slug) => slug !== root)
      .map((slug) => ({ value: slug, label: categoryLabel(slug.slice(root.length + 1)) }));
    return [all, ...children];
  }, [pool, tab]);

  const visible = useMemo(() => {
    const term = search.trim().toLowerCase();
    return pool.filter((item: LayoutTemplate) => {
      const slug = String(item.template_category);
      const inCategory = QUICKSTART_FIXED_CATEGORIES[tab] ? closestCategory(slug, roots) === category : matchesCategory(slug, category);
      if (category !== 'all' && !inCategory) return false;
      if (tier !== 'all' && isProLayout(item) !== (tier === 'pro')) return false;
      return !term || item.post_title.toLowerCase().includes(term);
    });
  }, [pool, category, tier, search]);

  let body;
  if (!data) {
    body = (
      <ResourceState
        error={error}
        loading={loading}
        label={__('Loading templates…', 'my-plugin')}
        skeleton="editor-grid"
        onRetry={reload}
      />
    );
  } else if (!visible.length) {
    body = (
      <p className="rtm-quickstart__empty">
        {pool.length ? __('No templates match your filter.', 'my-plugin') : __('No templates are available yet. Please check back soon.', 'my-plugin')}
      </p>
    );
  } else {
    body = (
      <div className="rtm-quickstart__grid">
        {visible.map((item: LayoutTemplate) => {
          const pro = isProLayout(item);
          return (
            <QuickStartTemplateCard
              key={item.template_id}
              title={item.post_title}
              image={item.preview_image}
              isPro={pro}
              locked={pro && !config.isPro}
              upgradeUrl={config.upgradeUrl}
              importing={importing === `layout-${item.template_id}`}
              disabled={!!importing}
              onPreview={item.preview_image ? () => setPreview(item) : undefined}
              onImport={() => onImport(item)}
            />
          );
        })}
      </div>
    );
  }

  if (preview) {
    return (
      <div className="rtm-quickstart__preview">
        <Button icon="arrow-left" variant="ghost" size="sm" onClick={() => setPreview(null)}>
          {__('Back to templates', 'my-plugin')}
        </Button>
        <img src={preview.preview_image} alt={preview.post_title} />
      </div>
    );
  }

  return (
    <div className="rtm-quickstart__layout">
      <QuickStartSidebar caption={__('Categories', 'my-plugin')} items={categories} value={category} onChange={onCategory} />
      <div className="rtm-quickstart__main">
        <QuickStartToolbar
          tier={tier}
          search={search}
          placeholder={__('Search Template...', 'my-plugin')}
          onTier={setTier}
          onSearch={setSearch}
        />
        <div className="rtm-quickstart__scroll">{body}</div>
      </div>
    </div>
  );
}
