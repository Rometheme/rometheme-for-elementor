import { useMemo, useRef, useState, __ } from '../../wp';
import { Button, Toast } from '../../components/ui';
import PageHeader from '../../components/PageHeader';
import PageSummary from '../../components/PageSummary';
import PageTabs from '../../components/PageTabs';
import TablePanel from '../../components/TablePanel';
import DataTable, { DataColumn } from '../../components/DataTable';
import BulkActions from '../../components/BulkActions';
import RowActions, { RowAction } from '../../components/RowActions';
import PostDateCell from '../../components/PostDateCell';
import CopyField from '../../components/CopyField';
import ActiveToggle from '../../components/ActiveToggle';
import ResourceState from '../../components/ResourceState';
import NoticeCard from '../../components/NoticeCard';
import { usePopups } from '../../hooks/usePopups';
import { useAddonBridge } from '../../hooks/useAddonBridge';
import { usePagination } from '../../hooks/usePagination';
import { useToast } from '../../hooks/useToast';
import { useReveal } from '../../motion/useReveal';
import { POST_BULK_ACTIONS, POST_TRASH_ACTIONS, POST_VIEWS, inPostView } from '../../constants/posts';
import { POPUP_TABS } from '../../constants/popup';
import { linkTo } from '../../router';
import PopupModal from './PopupModal';
import type { SegmentedOption } from '../../types/ui';
import type { PopupData, PopupItem, PopupPayload, PopupTab } from '../../types/popup';
import type { PostBulkAction, PostView } from '../../types/posts';

interface PopupBuilderProps {
  onNavigate: (path: string) => void;
}

export default function PopupBuilder({ onNavigate }: PopupBuilderProps) {
  const { toast, show, dismiss } = useToast();
  const popups = usePopups(show);
  const bridge = useAddonBridge('RTMPopupBuilder', popups.reload, 'rtm-pb:saved');
  const scope = useRef(null);
  const [tab, setTab] = useState('templates' as PopupTab);
  const [view, setView] = useState('all' as PostView);
  const [query, setQuery] = useState('');
  const [selected, setSelected] = useState([] as number[]);
  const [modal, setModal] = useState({ open: false, item: null as PopupItem | null });

  const data: PopupData | null = popups.data;
  const items: PopupItem[] = data?.items ?? [];
  const search = query.trim().toLowerCase();

  const visible: PopupItem[] = useMemo(
    () =>
      items.filter(
        (item) =>
          inPostView(item.status, view) &&
          (!search || item.title.toLowerCase().includes(search) || item.shortcode.includes(search))
      ),
    [items, view, search]
  );

  const pager = usePagination(visible, `${view}|${search}`);

  useReveal(scope, { selector: '[data-reveal-item]', stagger: 0.03, dependencies: [!!data, tab, view, pager.page] });

  const header = (
    <PageHeader
      title={__('Popup Builder ✨', 'my-plugin')}
      meta={
        data?.available &&
        data.isPro && (
          <PageSummary
            total={items.filter((item) => item.status !== 'trash').length}
            active={items.filter((item) => item.status === 'publish').length}
            noun={__('Templates', 'my-plugin')}
          />
        )
      }
      showUpgrade={!!data && !data.isPro}
      upgradeUrl={data?.upgradeUrl}
    />
  );

  if (!data || ((!data.available || !data.isPro) && popups.loading)) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <ResourceState error={popups.error} loading={popups.loading} label={__('Loading popups', 'my-plugin')} onRetry={() => popups.reload()} />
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
              title={__('Popup Builder is locked', 'my-plugin')}
              text={__('Design popups in Elementor and show them with triggers and display rules. Upgrade your plan to unlock Popup Builder.', 'my-plugin')}
              actions={
                <Button variant="primary" icon="crown" href={data.upgradeUrl} external>
                  {__('Learn More', 'my-plugin')}
                </Button>
              }
            />
          ) : (
            <NoticeCard
              title={__('RTM Popup Builder is not active', 'my-plugin')}
              text={__('Install and activate the RTM Popup Builder addon from the Addons page to design popups with Elementor.', 'my-plugin')}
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

  const tabOptions: SegmentedOption<PopupTab>[] = POPUP_TABS.map((option) => ({ ...option, label: __(option.label, 'my-plugin') }));

  const viewOptions: SegmentedOption<PostView>[] = POST_VIEWS.map((option) => ({
    ...option,
    label: `${__(option.label, 'my-plugin')} (${items.filter((item) => inPostView(item.status, option.value)).length})`,
  }));

  const runBulk = async (action: PostBulkAction, ids: number[]) => {
    if (action === 'delete' && !window.confirm(__('Delete the selected popups permanently?', 'my-plugin'))) return;
    if (await popups.bulk(action, ids)) setSelected((prev: number[]) => prev.filter((id) => !ids.includes(id)));
  };

  const closeModal = () => setModal({ open: false, item: null });

  const save = async (payload: PopupPayload) => {
    if (await popups.save(payload)) closeModal();
  };

  const rowActions = (item: PopupItem): RowAction[] =>
    item.status === 'trash'
      ? [
          { label: __('Restore', 'my-plugin'), disabled: popups.bulking, onClick: () => runBulk('restore', [item.id]) },
          { label: __('Delete Permanently', 'my-plugin'), danger: true, disabled: popups.bulking, onClick: () => runBulk('delete', [item.id]) },
        ]
      : [
          { label: __('Edit', 'my-plugin'), onClick: () => bridge.openEdit(item.id, { title: item.title, status: item.status, layout: item.layout, conditions: item.conditions }) || setModal({ open: true, item }) },
          { label: __('Edit with Elementor', 'my-plugin'), href: item.canvasUrl || item.elementorUrl, external: !!item.canvasUrl },
          ...(bridge.canOpenSettings() ? [{ label: __('Settings', 'my-plugin'), onClick: () => bridge.openSettings(item.id) }] : []),
          { label: __('Preview', 'my-plugin'), href: item.previewUrl, external: true },
          { label: __('Analytics', 'my-plugin'), onClick: () => setTab('analytics') },
          { label: __('Duplicate', 'my-plugin'), href: item.duplicateUrl },
          { label: __('Export', 'my-plugin'), href: item.exportUrl },
          { label: __('Trash', 'my-plugin'), danger: true, disabled: popups.bulking, onClick: () => runBulk('trash', [item.id]) },
        ];

  const columns: DataColumn<PopupItem>[] = [
    {
      key: 'title',
      label: __('Title', 'my-plugin'),
      render: (item) => (
        <>
          <div className="rtm-data-table__title">{item.title || __('(no title)', 'my-plugin')}</div>
          <RowActions actions={rowActions(item)} />
        </>
      ),
    },
    {
      key: 'status',
      label: __('Status', 'my-plugin'),
      render: (item) => (
        <ActiveToggle
          active={item.status === 'publish'}
          disabled={item.status === 'trash' || popups.toggling.includes(item.id)}
          onChange={(active) => popups.setActive(item, active)}
        />
      ),
    },
    {
      key: 'instances',
      label: __('Instances', 'my-plugin'),
      className: 'rtm-data-table__truncate',
      render: (item) => <span title={item.instances}>{item.instances}</span>,
    },
    { key: 'author', label: __('Author', 'my-plugin'), render: (item) => item.author },
    { key: 'shortcode', label: __('Shortcode', 'my-plugin'), render: (item) => <CopyField value={item.shortcode} /> },
    { key: 'date', label: __('Date', 'my-plugin'), render: (item) => <PostDateCell status={item.status} date={item.date} /> },
  ];

  const bulkActions = (
    <BulkActions
      options={trash ? POST_TRASH_ACTIONS : POST_BULK_ACTIONS}
      selected={selected.length}
      busy={popups.bulking}
      onApply={(action) => runBulk(action as PostBulkAction, selected)}
    />
  );

  return (
    <div ref={scope} className="rtm-page rtm-builder-page">
      {header}

      <PageTabs
        options={tabOptions}
        value={tab}
        ariaLabel={__('Popup Builder sections', 'my-plugin')}
        onChange={setTab}
        action={
          <Button variant="primary" icon="plus" onClick={() => bridge.openCreate() || setModal({ open: true, item: null })}>
            {__('Add New Popup', 'my-plugin')}
          </Button>
        }
      />

      {tab === 'analytics' ? (
        <NoticeCard
          icon="info"
          title={__('Popup analytics is coming soon', 'my-plugin')}
          text={__('Views, conversions and close rates for each popup will be available here in an upcoming update.', 'my-plugin')}
        />
      ) : (
        <TablePanel
          views={viewOptions}
          view={view}
          query={query}
          searchPlaceholder={__('Search Template...', 'my-plugin')}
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
            emptyText={trash ? __('Trash is empty.', 'my-plugin') : __('No popup found. Create one with â€œAdd New Popupâ€.', 'my-plugin')}
            onSelect={setSelected}
          />
        </TablePanel>
      )}

      <PopupModal
        open={modal.open}
        item={modal.item}
        newUrl={data.newUrl}
        saving={popups.saving}
        onSave={save}
        onClose={closeModal}
      />

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}
