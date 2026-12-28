import { useEffect, useRef, useState, __ } from '../../wp';
import { Button, Card } from '../../components/ui';
import ResourceState from '../../components/ResourceState';
import { useKitTemplates } from '../../hooks/useKitTemplates';
import { useReveal } from '../../motion/useReveal';
import TemplateKitsToolbar from './TemplateKitsToolbar';
import KitTemplateCard from './KitTemplateCard';
import KitImportModal from './KitImportModal';
import { filterKitImport } from '../../utils/kitImport';
import type { ToastTone } from '../../hooks/useToast';
import type { KitImportOptions, KitImportTarget, KitTemplate, TemplateKit, TemplateKitFilter } from '../../types/templatekits';

interface KitDetailViewProps {
  kit: TemplateKit;
  isPro: boolean;
  notify: (tone: ToastTone, text: string) => void;
  onBack: () => void;
  onFilter: (filter: TemplateKitFilter) => void;
}

export default function KitDetailView({ kit, isPro, notify, onBack, onFilter }: KitDetailViewProps) {
  const detail = useKitTemplates(kit.hash, notify);
  const scope = useRef(null);
  const [query, setQuery] = useState('');
  const [target, setTarget] = useState(null as KitImportTarget | null);
  const [selected, setSelected] = useState([] as number[]);

  const templates: KitTemplate[] = detail.data?.templates ?? [];
  const search = query.trim().toLowerCase();
  const visible = templates.filter((t) => !search || t.name.toLowerCase().includes(search));
  const pending = templates.filter((t) => !t.importedId);
  const imported = templates.filter((t) => t.importedId);
  const chosen = pending.filter((t) => selected.includes(t.index));

  useEffect(() => setSelected([]), [kit.hash]);

  useEffect(() => {
    if (selected.some((index: number) => !pending.some((t) => t.index === index))) {
      setSelected((prev: number[]) => prev.filter((index) => pending.some((t) => t.index === index)));
    }
  }, [templates]);

  const toggleSelect = (template: KitTemplate, checked: boolean) =>
    setSelected((prev: number[]) => (checked ? [...prev, template.index] : prev.filter((index) => index !== template.index)));

  useReveal(scope, { selector: '[data-reveal-item]', stagger: 0.03, dependencies: [!!detail.data] });

  const openImport = (list: KitTemplate[]) =>
    setTarget(
      list.length === 1
        ? {
            title: __('Import Template', 'my-plugin'),
            subtitle: list[0].name,
            image: list[0].image || kit.image,
            templates: list,
          }
        : list === chosen
          ? {
              title: __('Import Selected Templates', 'my-plugin'),
              subtitle: `${list.length} ${__('templates selected.', 'my-plugin')}`,
              image: kit.image || list[0]?.image || '',
              templates: list,
            }
          : {
            title: __('Import All Template', 'my-plugin'),
            subtitle: __('Import all demo pages directly into WordPress.', 'my-plugin'),
            image: kit.image || list[0]?.image || '',
            templates: list,
            scoped: true,
          }
    );

  const runImport = async (options: KitImportOptions) => {
    if (!target) return;
    const list = target.scoped ? filterKitImport(target.templates, options.scope) : target.templates;
    if (!list.length) return;
    if (await detail.importTemplates(list, options)) {
      setTarget(null);
      setSelected([]);
    }
  };

  const remove = (list: KitTemplate[]) => {
    const message =
      list.length === 1
        ? `${__('Delete the imported template', 'my-plugin')} “${list[0].name}”?`
        : __('Delete every imported template from this kit?', 'my-plugin');
    if (window.confirm(message)) detail.removeTemplates(list);
  };

  return (
    <div ref={scope} className="rtm-kits__detail">
      <TemplateKitsToolbar
        categories={[]}
        filter="installed"
        category="all"
        sort="default"
        query={query}
        searchPlaceholder={`${__('Search in', 'my-plugin')} ${kit.name}...`}
        onBack={onBack}
        onFilter={onFilter}
        onCategory={() => undefined}
        onSort={() => undefined}
        onQuery={setQuery}
        actions={
          <>
            <Button variant="danger" icon="trash" disabled={!imported.length || detail.busy} onClick={() => remove(imported)}>
              {__('Delete All', 'my-plugin')}
            </Button>
            <Button
              variant="primary"
              icon="download"
              disabled={!pending.length || detail.busy}
              onClick={() => openImport(chosen.length ? chosen : pending)}
            >
              {chosen.length ? `${__('Import Selected', 'my-plugin')} (${chosen.length})` : __('Import All', 'my-plugin')}
            </Button>
          </>
        }
      />

      <div className="rtm-kits__heading">
        <h2 className="rtm-kits__heading-title">{detail.data?.name ?? kit.name}</h2>
        {detail.data && (
          <span className="rtm-kits__heading-meta">
            {imported.length}/{templates.length} {__('templates imported', 'my-plugin')}
          </span>
        )}
      </div>

      {!detail.data ? (
        <ResourceState
          error={detail.error}
          loading={detail.loading}
          label={__('Loading templates', 'my-plugin')}
          onRetry={() => detail.reload()}
        />
      ) : visible.length ? (
        <div className="rtm-kits__grid rtm-kits__grid--wide">
          {visible.map((template) => (
            <KitTemplateCard
              key={template.index}
              template={template}
              busy={detail.busy}
              deleting={detail.deleting === template.importedId && template.importedId > 0}
              selected={selected.includes(template.index)}
              onSelect={toggleSelect}
              onImport={(t) => openImport([t])}
              onDelete={(t) => remove([t])}
            />
          ))}
        </div>
      ) : (
        <Card>
          <p className="rtm-empty">{__('No template matches your search.', 'my-plugin')}</p>
        </Card>
      )}

      <KitImportModal
        target={target}
        isPro={isPro}
        busy={detail.busy}
        progress={detail.progress}
        onImport={runImport}
        onClose={() => setTarget(null)}
      />
    </div>
  );
}
