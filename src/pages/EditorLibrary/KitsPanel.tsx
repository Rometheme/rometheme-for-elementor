import { useMemo, useState, __ } from '../../wp';
import ResourceState from '../../components/ResourceState';
import TemplateKitCard from '../../components/TemplateKitCard';
import QuickStartSidebar from './QuickStartSidebar';
import QuickStartToolbar from './QuickStartToolbar';
import { useTemplateKits } from '../../hooks/useTemplateKits';
import type { ToastTone } from '../../hooks/useToast';
import type { TemplateKit, TemplateKitCategory } from '../../types/templatekits';
import type { QuickStartTier } from '../../types/quickstart';

interface KitsPanelProps {
  notify: (tone: ToastTone, text: string) => void;
  onOpenKit: (hash: string) => void;
}

export default function KitsPanel({ notify, onOpenKit }: KitsPanelProps) {
  const { data, error, loading, installing, reload, install } = useTemplateKits(notify);
  const [category, setCategory] = useState('all');
  const [tier, setTier] = useState('all' as QuickStartTier);
  const [search, setSearch] = useState('');

  const categories = useMemo(
    () => [
      { value: 'all', label: __('All Templates', 'my-plugin') },
      ...(data?.categories ?? []).map((item: TemplateKitCategory) => ({ value: item.id, label: item.title })),
    ],
    [data]
  );

  const visible = useMemo(() => {
    const term = search.trim().toLowerCase();
    return (data?.kits ?? []).filter(
      (kit: TemplateKit) =>
        !kit.uploaded &&
        (tier === 'all' || kit.isPro === (tier === 'pro')) &&
        (category === 'all' || kit.category === category) &&
        (!term || kit.name.toLowerCase().includes(term))
    );
  }, [data, tier, category, search]);

  const installKit = async (kit: TemplateKit) => {
    const hash = await install(kit);
    if (hash) onOpenKit(hash);
  };

  let body;
  if (!data) {
    body = (
      <ResourceState
        error={error}
        loading={loading}
        label={__('Loading template kits…', 'my-plugin')}
        skeleton="editor-grid"
        onRetry={reload}
      />
    );
  } else if (!visible.length) {
    body = <p className="rtm-quickstart__empty">{__('No template kits match your filter.', 'my-plugin')}</p>;
  } else {
    body = (
      <div className="rtm-quickstart__grid">
        {visible.map((kit: TemplateKit) => (
          <TemplateKitCard
            key={kit.id}
            kit={kit}
            locked={kit.isPro && !data.isPro}
            upgradeUrl={data.upgradeUrl}
            installing={installing === kit.id}
            disabled={!!installing}
            onInstall={installKit}
            onOpen={(item) => onOpenKit(item.hash)}
          />
        ))}
      </div>
    );
  }

  return (
    <div className="rtm-quickstart__layout">
      <QuickStartSidebar caption={__('Categories', 'my-plugin')} items={categories} value={category} onChange={setCategory} />
      <div className="rtm-quickstart__main">
        <QuickStartToolbar
          tier={tier}
          search={search}
          placeholder={__('Search Template Kits...', 'my-plugin')}
          onTier={setTier}
          onSearch={setSearch}
        />
        <div className="rtm-quickstart__scroll">{body}</div>
      </div>
    </div>
  );
}
