import { __ } from '../../wp';
import { Badge, Button, IconButton } from '../../components/ui';
import { LINKS } from '../../constants/links';

interface QuickStartTemplateCardProps {
  title: string;
  image?: string;
  isPro?: boolean;
  locked?: boolean;
  imported?: boolean;
  upgradeUrl: string;
  importing?: boolean;
  disabled?: boolean;
  previewUrl?: string;
  onPreview?: () => void;
  onImport: () => void;
}

export default function QuickStartTemplateCard({
  title,
  image,
  isPro,
  locked,
  imported,
  upgradeUrl,
  importing,
  disabled,
  previewUrl,
  onPreview,
  onImport,
}: QuickStartTemplateCardProps) {
  return (
    <article className="rtm-kit rtm-kit--template rtm-quickstart__card">
      <div className="rtm-kit__media">
        {image && <img src={image} alt="" loading="lazy" />}
        {imported && (
          <span className="rtm-kit__badge">
            <Badge>{__('Imported', 'my-plugin')}</Badge>
          </span>
        )}
      </div>

      <div className="rtm-kit__body">
        <div className="rtm-kit__meta">
          <h3 className="rtm-kit__title" title={title}>
            {title}
          </h3>
        </div>

        <div className="rtm-kit__actions">
          {locked ? (
            <Button icon="lock" block disabled>
              {__('Unavailable', 'my-plugin')}
            </Button>
          ) : (
            <Button icon="plus" block loading={importing} disabled={disabled && !importing} onClick={() => onImport()}>
              {importing ? __('Importing...', 'my-plugin') : __('Import', 'my-plugin')}
            </Button>
          )}
          {previewUrl ? (
            <IconButton icon="eye" label={`${__('Preview', 'my-plugin')} ${title}`} href={previewUrl} external />
          ) : (
            onPreview && <IconButton icon="eye" label={`${__('Preview', 'my-plugin')} ${title}`} onClick={() => onPreview()} />
          )}
        </div>
      </div>
    </article>
  );
}
