import { useRef, useState, __ } from '../../wp';
import { Button, Toast } from '../../components/ui';
import PageHeader from '../../components/PageHeader';
import PageSummary from '../../components/PageSummary';
import NoticeCard from '../../components/NoticeCard';
import PageTabs from '../../components/PageTabs';
import ResourceState from '../../components/ResourceState';
import { useForms } from '../../hooks/useForms';
import { useFormEntries } from '../../hooks/useFormEntries';
import { useToast } from '../../hooks/useToast';
import { useReveal } from '../../motion/useReveal';
import { FORM_BUILDER_TABS } from '../../constants/forms';
import { LINKS, pluginSearchUrl } from '../../constants/links';
import { linkTo } from '../../router';
import FormsTab from './FormsTab';
import SubmissionsTab from './SubmissionsTab';
import type { FormBuilderTab, FormListData } from '../../types/forms';

export default function FormBuilder({ onNavigate }: { onNavigate: (path: string) => void }) {
  const { toast, show, dismiss } = useToast();
  const forms = useForms(show);
  const entries = useFormEntries(show);
  const scope = useRef(null);
  const [tab, setTab] = useState('builder' as FormBuilderTab);
  const [addSignal, setAddSignal] = useState(0);
  const [formFilter, setFormFilter] = useState('all');

  const data: FormListData | null = forms.data;

  useReveal(scope, { selector: '[data-reveal-item]', stagger: 0.03, dependencies: [!!data, tab] });

  const header = (
    <PageHeader
      title={__('All Forms ✨', 'my-plugin')}
      meta={
        data?.formReady && (
          <PageSummary
            total={data.items.filter((item) => item.status !== 'trash').length}
            active={data.items.filter((item) => item.status === 'publish').length}
            noun={__('Forms', 'my-plugin')}
          />
        )
      }
      showUpgrade={!!data && !data.isPro}
      upgradeUrl={data?.upgradeUrl}
    />
  );

  if (!data || (!data.formReady && forms.loading)) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <ResourceState
          error={forms.error}
          loading={forms.loading}
          label={__('Loading forms', 'my-plugin')}
          skeleton="form-builder"
          onRetry={() => forms.reload()}
        />
      </div>
    );
  }

  if (!data.formReady) {
    return (
      <div className="rtm-page rtm-builder-page">
        {header}
        <div className="rtm-builder-page__notice">
          <NoticeCard
            title={__('RTM Form is not active', 'my-plugin')}
            text={__('Install and activate the free RTM Form plugin to build forms and collect submissions.', 'my-plugin')}
            actions={
              <>
                <Button variant="primary" icon="download" {...linkTo('addons', onNavigate)}>
                  {__('Open Addons', 'my-plugin')}
                </Button>
                <Button iconEnd="external" href={LINKS.rtmform} external>
                  {__('Learn more', 'my-plugin')}
                </Button>
              </>
            }
          />
        </div>
      </div>
    );
  }

  const viewEntries = (formId: number) => {
    setFormFilter(String(formId));
    setTab('submissions');
  };

  const action =
    tab === 'builder' ? (
      <Button variant="primary" icon="plus" onClick={() => setAddSignal(Date.now())}>
        {__('Add New Form', 'my-plugin')}
      </Button>
    ) : (
      <Button
        variant="primary"
        icon="download"
        loading={entries.exporting}
        disabled={!entries.data}
        onClick={() => entries.exportAll(formFilter === 'all' ? 0 : Number(formFilter))}
      >
        {formFilter === 'all' ? __('Export All to CSV', 'my-plugin') : __('Export to CSV', 'my-plugin')}
      </Button>
    );

  return (
    <div ref={scope} className="rtm-page rtm-builder-page">
      {header}

      <PageTabs
        options={FORM_BUILDER_TABS.map((option) => ({ ...option, label: __(option.label, 'my-plugin') }))}
        value={tab}
        ariaLabel={__('Form Builder sections', 'my-plugin')}
        onChange={(next) => {
          setTab(next);
          if (next === 'submissions') entries.reload();
          if (next === 'builder') forms.reload();
        }}
        action={action}
      />

      {tab === 'builder' && <FormsTab forms={forms} addSignal={addSignal} onViewEntries={viewEntries} />}
      {tab === 'submissions' && <SubmissionsTab entries={entries} formFilter={formFilter} onFormFilter={setFormFilter} />}

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}
