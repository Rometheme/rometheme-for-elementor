import { useMemo, useState, __ } from '../../wp';
import { Button } from '../../components/ui';
import ResourceState from '../../components/ResourceState';
import QuickStartSidebar from './QuickStartSidebar';
import QuickStartToolbar from './QuickStartToolbar';
import QuickStartTemplateCard from './QuickStartTemplateCard';
import { useTemplateKits } from '../../hooks/useTemplateKits';
import { useKitTemplates } from '../../hooks/useKitTemplates';
import { KIT_GLOBAL_STYLE_TYPE } from '../../constants/templatekits';
import type { ToastTone } from '../../hooks/useToast';
import type { KitTemplate, TemplateKit } from '../../types/templatekits';
import type { QuickStartConfig } from '../../types/quickstart';

interface InstalledPanelProps {
  config: QuickStartConfig;
  kit: string;
  importing: string;
  notify: (tone: ToastTone, text: string) => void;
  onKit: (hash: string) => void;
  onBrowse: () => void;
  onImport: (hash: string, template: KitTemplate) => void;
}

export default function InstalledPanel({ config, kit, importing, notify, onKit, onBrowse, onImport }: InstalledPanelProps) {
  const kits = useTemplateKits(notify);
  const [search, setSearch] = useState('');

  const installed: TemplateKit[] = useMemo(() => (kits.data?.kits ?? []).filter((item: TemplateKit) => item.installed && item.hash), [kits.data]);
  const active = installed.some((item) => item.hash === kit) ? kit : installed[0]?.hash ?? '';
  const detail = useKitTemplates(active, notify);

  const visible = useMemo(() => {
    const term = search.trim().toLowerCase();
    return (detail.data?.templates ?? []).filter(
      (item: KitTemplate) => item.type !== KIT_GLOBAL_STYLE_TYPE && (!term || item.name.toLowerCase().includes(term))
    );
  }, [detail.data, search]);

  if (!kits.data) {
    return (
      <ResourceState
        error={kits.error}
        loading={kits.loading}
        label={__('Loading template kits…', 'my-plugin')}
        skeleton="editor-panel"
        onRetry={kits.reload}
      />
    );
  }

  if (!installed.length) {
    return (
      <div className="rtm-quickstart__blank">
        <p className="rtm-quickstart__empty">{__('No template kit installed yet.', 'my-plugin')}</p>
        <Button variant="primary" icon="plus" onClick={() => onBrowse()}>
          {__('Browse Template Kits', 'my-plugin')}
        </Button>
      </div>
    );
  }

  let body;
  if (!detail.data) {
    body = (
      <ResourceState
        error={detail.error}
        loading={detail.loading}
        label={__('Loading templates…', 'my-plugin')}
        skeleton="editor-grid"
        onRetry={detail.reload}
      />
    );
  } else if (!visible.length) {
    body = <p className="rtm-quickstart__empty">{__('No templates match your filter.', 'my-plugin')}</p>;
  } else {
    body = (
      <div className="rtm-quickstart__grid">
        {visible.map((item: KitTemplate) => (
          <QuickStartTemplateCard
            key={item.index}
            title={item.name}
            image={item.image}
            imported={item.importedId > 0}
            upgradeUrl={config.upgradeUrl}
            importing={importing === `kit-${active}-${item.index}`}
            disabled={!!importing}
            previewUrl={item.previewUrl}
            onImport={() => onImport(active, item)}
          />
        ))}
      </div>
    );
  }

  return (
    <div className="rtm-quickstart__layout">
      <QuickStartSidebar
        caption={__('Installed Kits', 'my-plugin')}
        items={installed.map((item) => ({ value: item.hash, label: item.name }))}
        value={active}
        onChange={onKit}
      />
      <div className="rtm-quickstart__main">
        <QuickStartToolbar search={search} placeholder={__('Search Template...', 'my-plugin')} onSearch={setSearch}>
          <h3 className="rtm-quickstart__heading">{detail.data?.name ?? installed.find((item) => item.hash === active)?.name}</h3>
        </QuickStartToolbar>
        <div className="rtm-quickstart__scroll">{body}</div>
      </div>
    </div>
  );
}
