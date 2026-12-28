import { __, useWpFilter } from '../../wp';
import { Modal, Segmented } from '../../components/ui';
import LibraryPanel from './LibraryPanel';
import KitsPanel from './KitsPanel';
import InstalledPanel from './InstalledPanel';
import { useQuickStartImport } from '../../hooks/useQuickStartImport';
import { QUICKSTART_TABS } from '../../constants/quickstart';
import type { ToastTone } from '../../hooks/useToast';
import type { QuickStartConfig, QuickStartLibraryTab, QuickStartTab, QuickStartTarget } from '../../types/quickstart';

interface QuickStartModalProps {
  open: boolean;
  target: QuickStartTarget;
  config: QuickStartConfig;
  notify: (tone: ToastTone, text: string) => void;
  onTarget: (target: QuickStartTarget) => void;
  onClose: () => void;
}

export default function QuickStartModal({ open, target, config, notify, onTarget, onClose }: QuickStartModalProps) {
  const { importing, importLayout, importKitTemplate } = useQuickStartImport(config, notify, onClose);
  const { pluginUrl = '' } = window.MY_PLUGIN ?? {};
  const title = __('Quick-Start Templates', 'my-plugin');

  const baseTabs = QUICKSTART_TABS.filter((item) => item.value !== 'mega-menu' && item.value !== 'popup');
  const visibleTabs = useWpFilter('rtmkit.quickStartTabs', baseTabs);
  const tabs = visibleTabs.map((item) => ({ value: item.value, label: __(item.label, 'my-plugin') }));

  let panel;
  if (target.tab === 'kits') {
    panel = <KitsPanel notify={notify} onOpenKit={(kit) => onTarget({ tab: 'installed', kit })} />;
  } else if (target.tab === 'installed') {
    panel = (
      <InstalledPanel
        config={config}
        kit={target.kit ?? ''}
        importing={importing}
        notify={notify}
        onKit={(kit) => onTarget({ tab: 'installed', kit })}
        onBrowse={() => onTarget({ tab: 'kits' })}
        onImport={importKitTemplate}
      />
    );
  } else {
    panel = (
      <LibraryPanel
        key={target.tab}
        tab={target.tab as QuickStartLibraryTab}
        category={target.category ?? 'all'}
        config={config}
        importing={importing}
        onCategory={(category) => onTarget({ ...target, category })}
        onImport={importLayout}
      />
    );
  }

  return (
    <Modal open={open} size="xl" label={title} dismissible={!importing} onClose={onClose}>
      <div className="rtm-quickstart">
        <header className="rtm-quickstart__head">
          <span className="rtm-quickstart__mark">
            <img src={`${pluginUrl}assets/images/logo.svg`} alt="" />
          </span>
          <div>
            <h2 className="rtm-quickstart__title">{title}</h2>
            <p className="rtm-quickstart__subtitle">
              {__('Start from a ready-made design, then make it yours in Elementor.', 'my-plugin')}
            </p>
          </div>
        </header>

        <Segmented
          className="rtm-quickstart__tabs"
          variant="soft"
          ariaLabel={__('Template library', 'my-plugin')}
          value={target.tab}
          options={tabs}
          onChange={(tab: QuickStartTab) => onTarget({ tab, category: 'all' })}
        />

        <div className="rtm-quickstart__panel">{panel}</div>
      </div>
    </Modal>
  );
}
