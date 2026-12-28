import { useRef, useState, __ } from '../../wp';
import PageHeader from '../../components/PageHeader';
import PageTabs from '../../components/PageTabs';
import PanelCard from '../../components/PanelCard';
import InfoTable from '../../components/InfoTable';
import ResourceState from '../../components/ResourceState';
import { useSystemInfo } from '../../hooks/useSystemInfo';
import { useReveal } from '../../motion/useReveal';
import { SYSTEM_TABS } from '../../constants/manager';
import type { SystemTab } from '../../types/manager';

export default function SystemInfo() {
  const system = useSystemInfo();
  const scope = useRef(null);
  const [tab, setTab] = useState('server' as SystemTab);
  const active: SystemTab = tab;
  const data = system.data;

  useReveal(scope, { selector: '[data-reveal-item]', stagger: 0.02, dependencies: [!!data, tab] });

  const tabs = SYSTEM_TABS.map((option) => ({ ...option, label: __(option.label, 'my-plugin') }));
  const current = tabs.find((option) => option.value === tab);
  const issues = data ? data[active].filter((row) => row.ok === false).length : 0;

  return (
    <div ref={scope} className="rtm-page rtm-system">
      <PageHeader title={__('System Info ✨', 'my-plugin')} />

      <PageTabs options={tabs} value={tab} ariaLabel={__('System info sections', 'my-plugin')} onChange={setTab} />

      {!data ? (
        <ResourceState
          error={system.error}
          loading={system.loading}
          label={__('Loading system info', 'my-plugin')}
          skeleton="system"
          onRetry={() => system.reload()}
        />
      ) : (
        <PanelCard
          title={current?.label}
          subtitle={
            issues
              ? `${issues} ${__('item(s) below the recommended value for RTMKit.', 'my-plugin')}`
              : tab === 'server' || tab === 'wordpress'
                ? __('Everything meets the recommended values for RTMKit.', 'my-plugin')
                : undefined
          }
        >
          <InfoTable rows={data[active]} emptyText={__('Nothing to show.', 'my-plugin')} />
        </PanelCard>
      )}
    </div>
  );
}
