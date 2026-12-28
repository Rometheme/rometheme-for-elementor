import { __ } from '../../wp';
import { Card, CardHeader, Button, FileDrop } from '../../components/ui';
import { LINKS } from '../../constants/links';
import DataTourInitiate from '@/components/DataTourInitiate';

interface ImportKitCardProps {
  uploading: boolean;
  onUpload: (file: File) => void;
}

export default function ImportKitCard({ uploading, onUpload }: ImportKitCardProps) {
  return (
    <DataTourInitiate tourKey="template-kit-import">
      <Card className="rtm-kits__panel">
        <CardHeader
          level="h3"
          title={__('Import Template', 'my-plugin')}
          subtitle={__('Upload a template or template kit in ZIP format.', 'my-plugin')}
        />

        <div className="rtm-kits__panel-body">
          <FileDrop
            accept=".zip,application/zip"
            title={__('Click to upload', 'my-plugin')}
            subtitle={__('or drag and drop', 'my-plugin')}
            busy={uploading}
            busyLabel={__('Uploading...', 'my-plugin')}
            onFile={onUpload}
          />
          <p className="rtm-kits__note">{__('only ZIP files are allowed', 'my-plugin')}</p>
          <Button variant="primary" icon="external-link" block href={LINKS.elementorKits} external>
            {__('Browse More Template Kits', 'my-plugin')}
          </Button>
        </div>
      </Card>
    </DataTourInitiate>
  );
}
