import { useMemo, useRef, useState, __, sprintf } from '../../wp';
import { useThemeBuilder } from '../../hooks/useThemeBuilder';
import { usePagination } from '../../hooks/usePagination';
import { useLanguageFilter } from '../../hooks/useLanguageFilter';
import { useToast } from '../../hooks/useToast';
import { useReveal } from '../../motion/useReveal';
import { Badge, Button, Select, Toast } from '../../components/ui';
import PageHeader from '../../components/PageHeader';
import PageSummary from '../../components/PageSummary';
import ResourceState from '../../components/ResourceState';
import NoticeCard from '../../components/NoticeCard';
import PageTabs from '../../components/PageTabs';
import TablePanel from '../../components/TablePanel';
import DataTable, { DataColumn } from '../../components/DataTable';
import BulkActions from '../../components/BulkActions';
import RowActions from '../../components/RowActions';
import ActiveToggle from '../../components/ActiveToggle';
import PostDateCell from '../../components/PostDateCell';
import TranslationLinks from '../../components/TranslationLinks';
import { POST_BULK_ACTIONS, POST_TRASH_ACTIONS, POST_VIEWS, inPostView } from '../../constants/posts';
import { monthOptions } from '../../utils/posts';
import TemplateModal from './TemplateModal';
import LockedTypeModal from './LockedTypeModal';
import type { SegmentedOption } from '../../types/ui';
import type { PostBulkAction, PostView } from '../../types/posts';
import type { ThemeBuilderData, ThemeBuilderItem } from '../../types/themebuilder';

interface SiteBuilderProps {
  page?: string;
  title?: string;
  builderName?: string;
}

export default function SiteBuilder({
  page = 'themebuilder',
  title = __('Site Builder ✨', 'my-plugin'),
  builderName = __('Site Builder', 'my-plugin'),
}: SiteBuilderProps) {
  const { toast, show, dismiss } = useToast();
  const tb = useThemeBuilder(page, show);
  const scope = useRef(null);
  const [tab, setTab] = useState('all');
  const [view, setView] = useState('all' as PostView);
  const [query, setQuery] = useState('');
  const [month, setMonth] = useState('all');
  const [typeFilter, setTypeFilter] = useState('all');
  const [selected, setSelected] = useState([] as number[]);
  const [modal, setModal] = useState({ open: false, item: null as ThemeBuilderItem | null });
  const [lockedTitle, setLockedTitle] = useState('');

  const data: ThemeBuilderData | null = tb.data;
  const languages = data?.languages ?? [];
  const lang = useLanguageFilter(languages);
  const items: ThemeBuilderItem[] = useMemo(() => (data?.items ?? []).filter((item) => lang.matches(item.langs)), [data, lang.language]);
  const search = query.trim().toLowerCase();

  const tabItems: ThemeBuilderItem[] = useMemo(() => items.filter((item) => tab === 'all' || item.type === tab), [items, tab]);

  const visible: ThemeBuilderItem[] = useMemo(
    () =>
      tabItems.filter(
        (item) =>
          inPostView(item.status, view) &&
          (month === 'all' || item.month === month) &&
          (typeFilter === 'all' || item.type === typeFilter) &&
          (!search || item.title.toLowerCase().includes(search))
      ),
    [tabItems, view, month, typeFilter, search]
  );

  const pager = usePagination(visible, `${lang.language}|${tab}|${view}|${month}|${typeFilter}|${search}`);

  useReveal(scope, { selector: '[data-reveal-item]', stagger: 0.03, dependencies: [!!data, tab, view, pager.page] });

  const header = (
    <PageHeader
      title={title}
      meta={
        data && (
          <PageSummary
            total={items.filter((item) => item.status !== 'trash').length}
            active={items.filter((item) => item.status !== 'trash' && item.active).length}
            noun={__('Templates', 'my-plugin')}
          />
        )
      }
      showUpgrade={!!data && !data.isPro}
      upgradeUrl={data?.upgradeUrl}
    />
  );

  const allLocked = !!data && data.types.length > 0 && data.types.every((t) => t.locked);

  if (!data || (allLocked && tb.loading)) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <ResourceState
          error={tb.error}
          loading={tb.loading}
          label={__('Loading templates', 'my-plugin')}
          skeleton="site-builder"
          onRetry={() => tb.reload()}
        />
      </div>
    );
  }

  if (allLocked) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <div className="rtm-builder-page__notice">
          <NoticeCard
            icon="lock"
            title={sprintf(__('%s is locked', 'my-plugin'), builderName)}
            text={
              data.isPro
                ? __('Activate the addon that provides these template types from the Addons page.', 'my-plugin')
                : __('Upgrade to RTMKit Pro to build these templates.', 'my-plugin')
            }
            actions={
              !data.isPro && (
                <Button variant="primary" icon="crown" href={data.upgradeUrl} external>
                  {__('Learn More', 'my-plugin')}
                </Button>
              )
            }
          />
        </div>
      </div>
    );
  }

  const trash = view === 'trash';
  const unlockedTypes: SegmentedOption[] = data.types.filter((t) => !t.locked).map((t) => ({ value: t.id, label: t.title }));

  const tabOptions: SegmentedOption[] = [
    { value: 'all', label: __('All', 'my-plugin') },
    ...data.types.map((type) => ({ value: type.id, label: type.title, locked: type.locked })),
  ];

  const viewOptions: SegmentedOption<PostView>[] = POST_VIEWS.map((option) => ({
    ...option,
    label: `${__(option.label, 'my-plugin')} (${tabItems.filter((item) => inPostView(item.status, option.value)).length})`,
  }));

  const changeTab = (next: string) => {
    const type = data.types.find((t) => t.id === next);
    if (type?.locked) {
      setLockedTitle(type.title);
      return;
    }
    setTab(next);
    setTypeFilter('all');
    setSelected([]);
  };

  const runBulk = async (action: PostBulkAction, ids: number[]) => {
    if (action === 'delete' && !window.confirm(__('Delete the selected templates permanently?', 'my-plugin'))) return;
    if (await tb.bulk(action, ids)) setSelected((prev: number[]) => prev.filter((id) => !ids.includes(id)));
  };

  const openModal = (item: ThemeBuilderItem | null) => setModal({ open: true, item });
  const closeModal = () => setModal({ open: false, item: null });

  const columns: DataColumn<ThemeBuilderItem>[] = [
    {
      key: 'title',
      label: __('Template', 'my-plugin'),
      render: (item) => (
        <>
          <div className="rtm-data-table__title">{lang.label(item.title || __('(no title)', 'my-plugin'), item.langs)}</div>
          <RowActions
            actions={
              item.status === 'trash'
                ? [
                    { label: __('Restore', 'my-plugin'), disabled: tb.bulking, onClick: () => runBulk('restore', [item.id]) },
                    { label: __('Delete Permanently', 'my-plugin'), danger: true, disabled: tb.bulking, onClick: () => runBulk('delete', [item.id]) },
                  ]
                : [
                    { label: __('Edit', 'my-plugin'), onClick: () => openModal(item) },
                    { label: __('Edit with Elementor', 'my-plugin'), href: item.elementorUrl },
                    { label: __('Trash', 'my-plugin'), danger: true, disabled: tb.bulking, onClick: () => runBulk('trash', [item.id]) },
                  ]
            }
          />
        </>
      ),
    },
    {
      key: 'status',
      label: __('Status', 'my-plugin'),
      render: (item) => (
        <ActiveToggle
          active={item.active}
          disabled={item.status === 'trash' || tb.toggling.includes(item.id)}
          onChange={(active) => tb.setActive(item.id, active)}
        />
      ),
    },
    {
      key: 'type',
      label: __('Type', 'my-plugin'),
      render: (item) => (
        <Badge tone="accent" dot={false}>
          {item.typeLabel}
        </Badge>
      ),
    },
    ...(lang.enabled
      ? [
          {
            key: 'language',
            label: __('Language', 'my-plugin'),
            render: (item: ThemeBuilderItem) => (
              <TranslationLinks translations={item.translations} languages={languages} />
            ),
          },
        ]
      : []),
    {
      key: 'display',
      label: __('Display', 'my-plugin'),
      className: 'rtm-data-table__truncate',
      render: (item) => <span title={item.display.join(', ')}>{item.display.join(', ')}</span>,
    },
    { key: 'author', label: __('Author', 'my-plugin'), className: 'rtm-data-table__muted', render: (item) => item.author },
    { key: 'date', label: __('Date', 'my-plugin'), render: (item) => <PostDateCell status={item.status} date={item.date} /> },
  ];

  const bulkActions = (
    <BulkActions
      options={trash ? POST_TRASH_ACTIONS : POST_BULK_ACTIONS}
      selected={selected.length}
      busy={tb.bulking}
      onApply={(action) => runBulk(action as PostBulkAction, selected)}
    />
  );

  return (
    <div ref={scope} className="rtm-page rtm-builder-page">
      {header}

      <PageTabs
        options={tabOptions}
        value={tab}
        ariaLabel={__('Template types', 'my-plugin')}
        maxVisible={6}
        onChange={changeTab}
        action={
          <Button variant="primary" icon="plus" onClick={() => openModal(null)}>
            {__('Add New Template', 'my-plugin')}
          </Button>
        }
      />

      <TablePanel
        views={viewOptions}
        view={view}
        query={query}
        searchPlaceholder={__('Search Template..', 'my-plugin')}
        shown={pager.pageItems.length}
        total={visible.length}
        page={pager.page}
        pageCount={pager.pageCount}
        onPage={pager.setPage}
        onView={(next) => {
          setView(next);
          setSelected([]);
        }}
        onQuery={setQuery}
        toolbar={
          <>
            {bulkActions}
            {lang.enabled && (
              <Select
                options={lang.options}
                value={lang.language}
                ariaLabel={__('Filter by language', 'my-plugin')}
                className="rtm-table-panel__select"
                onChange={(next) => {
                  lang.setLanguage(next);
                  setSelected([]);
                }}
              />
            )}
            <Select
              options={monthOptions(items)}
              value={month}
              ariaLabel={__('Filter by date', 'my-plugin')}
              className="rtm-table-panel__select"
              onChange={setMonth}
            />
            {tab === 'all' && (
              <Select
                options={[{ value: 'all', label: __('All Type', 'my-plugin') }, ...unlockedTypes]}
                value={typeFilter}
                ariaLabel={__('Filter by type', 'my-plugin')}
                className="rtm-table-panel__select"
                onChange={setTypeFilter}
              />
            )}
          </>
        }
        footer={bulkActions}
      >
        <DataTable
          items={pager.pageItems}
          columns={columns}
          getKey={(item) => item.id}
          selected={selected}
          emptyText={
            trash ? __('Trash is empty.', 'my-plugin') : __('No template found. Create one with â€œAdd New Templateâ€.', 'my-plugin')
          }
          onSelect={setSelected}
        />
      </TablePanel>

      <TemplateModal
        open={modal.open}
        item={modal.item}
        defaultType={unlockedTypes.some((t) => t.value === tab) ? tab : unlockedTypes[0]?.value ?? ''}
        title={builderName}
        types={unlockedTypes}
        fields={data.fields}
        languages={lang.languageOptions}
        defaultLanguage={lang.createLanguage ?? (data.defaultLanguage || languages[0]?.code || '')}
        saving={tb.saving}
        onSave={async (payload) => {
          const editor = payload.id ? null : window.open('', '_blank');
          const saved = await tb.save(payload);
          if (!saved) {
            editor?.close();
            return;
          }
          closeModal();
          if (editor) {
            if (saved.elementorUrl) {
              editor.location.href = `${saved.elementorUrl}${saved.elementorUrl.includes('?') ? '&' : '?'}rtm_library=1`;
            } else {
              editor.close();
            }
          }
        }}
        onClose={closeModal}
      />

      <LockedTypeModal title={lockedTitle} isPro={data.isPro} upgradeUrl={data.upgradeUrl} onClose={() => setLockedTitle('')} />

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}
