import { useMemo, useRef, useState, __ } from '../../wp';
import { Button, Toast } from '../../components/ui';
import PageHeader from '../../components/PageHeader';
import PageSummary from '../../components/PageSummary';
import PageToolbar from '../../components/PageToolbar';
import TablePanel from '../../components/TablePanel';
import DataTable, { DataColumn } from '../../components/DataTable';
import BulkActions from '../../components/BulkActions';
import RowActions from '../../components/RowActions';
import PostDateCell from '../../components/PostDateCell';
import ResourceState from '../../components/ResourceState';
import NoticeCard from '../../components/NoticeCard';
import ActiveToggle from '../../components/ActiveToggle';
import { useMegaMenus } from '../../hooks/useMegaMenus';
import { useAddonBridge } from '../../hooks/useAddonBridge';
import { usePagination } from '../../hooks/usePagination';
import { useToast } from '../../hooks/useToast';
import { useReveal } from '../../motion/useReveal';
import { POST_BULK_ACTIONS, POST_TRASH_ACTIONS, POST_VIEWS, inPostView } from '../../constants/posts';
import { linkTo } from '../../router';
import MegaMenuModal from './MegaMenuModal';
import type { SegmentedOption } from '../../types/ui';
import type { MegaMenuData, MegaMenuItem, MegaMenuPayload } from '../../types/megamenu';
import type { PostBulkAction, PostView } from '../../types/posts';

interface MegaMenuBuilderProps {
  onNavigate: (path: string) => void;
}

export default function MegaMenuBuilder({ onNavigate }: MegaMenuBuilderProps) {
  const { toast, show, dismiss } = useToast();
  const mega = useMegaMenus(show);
  const bridge = useAddonBridge('RTMMegaMenu', mega.reload);
  const scope = useRef(null);
  const [view, setView] = useState('all' as PostView);
  const [query, setQuery] = useState('');
  const [selected, setSelected] = useState([] as number[]);
  const [modal, setModal] = useState({ open: false, item: null as MegaMenuItem | null });

  const data: MegaMenuData | null = mega.data;
  const items: MegaMenuItem[] = data?.items ?? [];
  const search = query.trim().toLowerCase();

  const visible: MegaMenuItem[] = useMemo(
    () => items.filter((item) => inPostView(item.status, view) && (!search || item.title.toLowerCase().includes(search))),
    [items, view, search]
  );

  const pager = usePagination(visible, `${view}|${search}`);

  useReveal(scope, { selector: '[data-reveal-item]', stagger: 0.03, dependencies: [!!data, view, pager.page] });

  const header = (
    <PageHeader
      title={__('Mega Menu Builder ✨', 'my-plugin')}
      meta={
        data?.available &&
        data.isPro && (
          <PageSummary
            total={items.filter((item) => item.status !== 'trash').length}
            active={items.filter((item) => item.status === 'publish').length}
            noun={__('Mega Menus', 'my-plugin')}
          />
        )
      }
      showUpgrade={!!data && !data.isPro}
      upgradeUrl={data?.upgradeUrl}
    />
  );

  if (!data || ((!data.available || !data.isPro) && mega.loading)) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <ResourceState error={mega.error} loading={mega.loading} label={__('Loading mega menus', 'my-plugin')} onRetry={() => mega.reload()} />
      </div>
    );
  }

  if (!data.available || !data.isPro) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <div className="rtm-builder-page__notice">
          {data.available ? (
            <NoticeCard
              icon="lock"
              title={__('Mega Menu Builder is locked', 'my-plugin')}
              text={__('Build Elementor-powered mega menus for any WordPress menu. Upgrade your plan to unlock Mega Menu Builder.', 'my-plugin')}
              actions={
                <Button variant="primary" icon="crown" href={data.upgradeUrl} external>
                  {__('Learn More', 'my-plugin')}
                </Button>
              }
            />
          ) : (
            <NoticeCard
              title={__('RTM Mega Menu is not active', 'my-plugin')}
              text={__('Install and activate the RTM Mega Menu addon from the Addons page to design mega menus with Elementor.', 'my-plugin')}
              actions={
                <Button variant="primary" icon="download" {...linkTo('addons', onNavigate)}>
                  {__('Open Addons', 'my-plugin')}
                </Button>
              }
            />
          )}
        </div>
      </div>
    );
  }

  const trash = view === 'trash';

  const viewOptions: SegmentedOption<PostView>[] = POST_VIEWS.map((option) => ({
    ...option,
    label: `${__(option.label, 'my-plugin')} (${items.filter((item) => inPostView(item.status, option.value)).length})`,
  }));

  const runBulk = async (action: PostBulkAction, ids: number[]) => {
    if (action === 'delete' && !window.confirm(__('Delete the selected mega menus permanently?', 'my-plugin'))) return;
    if (await mega.bulk(action, ids)) setSelected((prev: number[]) => prev.filter((id) => !ids.includes(id)));
  };

  const closeModal = () => setModal({ open: false, item: null });

  const save = async (payload: MegaMenuPayload) => {
    const saved = await mega.save(payload);
    if (!saved) return;
    closeModal();
    if (!payload.id) window.location.href = saved.elementorUrl;
  };

  const columns: DataColumn<MegaMenuItem>[] = [
    {
      key: 'title',
      label: __('Title', 'my-plugin'),
      render: (item) => (
        <>
          <div className="rtm-data-table__title">{item.title || __('(no title)', 'my-plugin')}</div>
          <RowActions
            actions={
              item.status === 'trash'
                ? [
                    { label: __('Restore', 'my-plugin'), disabled: mega.bulking, onClick: () => runBulk('restore', [item.id]) },
                    { label: __('Delete Permanently', 'my-plugin'), danger: true, disabled: mega.bulking, onClick: () => runBulk('delete', [item.id]) },
                  ]
                : [
                    { label: __('Edit', 'my-plugin'), onClick: () => bridge.openEdit(item.id, { title: item.title, status: item.status }) || setModal({ open: true, item }) },
                    { label: __('Edit with Elementor', 'my-plugin'), href: item.elementorUrl },
                    ...(bridge.canOpenSettings() ? [{ label: __('Settings', 'my-plugin'), onClick: () => bridge.openSettings(item.id) }] : []),
                    { label: __('Trash', 'my-plugin'), danger: true, disabled: mega.bulking, onClick: () => runBulk('trash', [item.id]) },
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
          active={item.status === 'publish'}
          disabled={item.status === 'trash' || mega.toggling.includes(item.id)}
          onChange={(active) => mega.setActive(item, active)}
        />
      ),
    },
    {
      key: 'display',
      label: __('Display', 'my-plugin'),
      className: 'rtm-data-table__truncate',
      render: (item) =>
        item.menus.length ? (
          <span title={item.menus.map((m) => `${m.name}: ${m.items.join(', ')}`).join('\n')}>
            {item.menus.map((m) => m.name).join(', ')}
          </span>
        ) : (
          <span className="rtm-linked-posts__empty">{__('Not attached yet', 'my-plugin')}</span>
        ),
    },
    { key: 'author', label: __('Author', 'my-plugin'), render: (item) => item.author },
    { key: 'date', label: __('Date', 'my-plugin'), render: (item) => <PostDateCell status={item.status} date={item.date} /> },
  ];

  const bulkActions = (
    <BulkActions
      options={trash ? POST_TRASH_ACTIONS : POST_BULK_ACTIONS}
      selected={selected.length}
      busy={mega.bulking}
      onApply={(action) => runBulk(action as PostBulkAction, selected)}
    />
  );

  return (
    <div ref={scope} className="rtm-page rtm-builder-page">
      {header}

      <PageToolbar
        action={
          <Button variant="primary" icon="plus" onClick={() => bridge.openCreate() || setModal({ open: true, item: null })}>
            {__('Add New Mega Menu', 'my-plugin')}
          </Button>
        }
      />

      <TablePanel
        views={viewOptions}
        view={view}
        query={query}
        searchPlaceholder={__('Search Mega Menus...', 'my-plugin')}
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
        toolbar={bulkActions}
        footer={bulkActions}
      >
        <DataTable
          items={pager.pageItems}
          columns={columns}
          getKey={(item) => item.id}
          selected={selected}
          emptyText={trash ? __('Trash is empty.', 'my-plugin') : __('No mega menu found. Create one with â€œAdd New Mega Menuâ€.', 'my-plugin')}
          onSelect={setSelected}
        />
      </TablePanel>

      <MegaMenuModal open={modal.open} item={modal.item} saving={mega.saving} onSave={save} onClose={closeModal} />

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}
