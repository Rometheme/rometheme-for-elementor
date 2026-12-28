import { useState, useEffect, __ } from '../../wp';
import { Card, CardHeader, Button, Select } from '../../components/ui';
import type { GlobalKit } from '../../types/templatekits';
import DataTourInitiate from '@/components/DataTourInitiate';

interface GlobalKitCardProps {
  kits: GlobalKit[];
  activeKit: number;
  saving: boolean;
  onSave: (kit: number) => void;
}

export default function GlobalKitCard({ kits, activeKit, saving, onSave }: GlobalKitCardProps) {
  const [selected, setSelected] = useState(String(activeKit || kits[0]?.id || ''));

  useEffect(() => {
    if (activeKit) setSelected(String(activeKit));
  }, [activeKit]);

  const options = kits.map((k) => ({ value: String(k.id), label: k.title }));

  return (
    <DataTourInitiate tourKey="template-global-kit">
      <Card className="rtm-kits__panel">
        <CardHeader
          level="h3"
          title={__('Global Kit Setting', 'my-plugin')}
          subtitle={__('Adjust settings to improve performance and experience.', 'my-plugin')}
        />

        {options.length ? (
          <div className="rtm-kits__panel-body">
            <Select
              block
              options={options}
              value={selected}
              ariaLabel={__('Global kit styles', 'my-plugin')}
              onChange={setSelected}
            />
            <Button
              variant="primary"
              icon="save"
              block
              loading={saving}
              disabled={Number(selected) === activeKit}
              onClick={() => onSave(Number(selected))}
            >
              {__('Save Changes', 'my-plugin')}
            </Button>
          </div>
        ) : (
          <p className="rtm-kits__note">{__('No Elementor global kit found yet.', 'my-plugin')}</p>
        )}
      </Card>
    </DataTourInitiate>
  );
}
