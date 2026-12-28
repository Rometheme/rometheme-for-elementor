import { __ } from '../wp';
import { Badge, Button, IconButton } from './ui';
import { Icon } from './icons';
import type { TemplateKit } from '../types/templatekits';

interface TemplateKitCardProps {
  kit: TemplateKit;
  locked: boolean;
  upgradeUrl: string;
  installing?: boolean;
  disabled?: boolean;
  deleting?: boolean;
  onInstall: (kit: TemplateKit) => void;
  onOpen: (kit: TemplateKit) => void;
  onDelete?: (kit: TemplateKit) => void;
}

export default function TemplateKitCard({
  kit,
  locked,
  upgradeUrl,
  installing,
  disabled,
  deleting,
  onInstall,
  onOpen,
  onDelete,
}: TemplateKitCardProps) {
  return (
    <article className="rtm-kit" data-reveal-item>
      <div className="rtm-kit__media">
        {kit.image && <img src={kit.image} alt="" loading="lazy" />}
        {kit.isPro && (
          <span className="rtm-kit__badge">
            <Badge tone="pro" icon="crown-fill">
              {__('PRO', 'my-plugin')}
            </Badge>
          </span>
        )}
      </div>

      <div className="rtm-kit__body">
        <div className="rtm-kit__meta">
          <h3 className="rtm-kit__title">{kit.name}</h3>
          {!kit.uploaded && (
            <span className="rtm-kit__downloads" title={__('Downloads', 'my-plugin')}>
              <Icon name="download" size={14} />
              {kit.downloads}
            </span>
          )}
        </div>

        <div className="rtm-kit__actions">
          {kit.installed ? (
            <Button icon="eye" block disabled={deleting} onClick={() => onOpen(kit)}>
              {__('View Template', 'my-plugin')}
            </Button>
          ) : locked ? (
            <Button icon="lock" block disabled>
              {__('Unavailable', 'my-plugin')}
            </Button>
          ) : (
            <Button icon="plus" block loading={installing} disabled={disabled && !installing} onClick={() => onInstall(kit)}>
              {installing ? __('Installing...', 'my-plugin') : __('Install', 'my-plugin')}
            </Button>
          )}
          {onDelete ? (
            <IconButton
              icon="trash"
              variant="danger"
              label={`${__('Delete', 'my-plugin')} ${kit.name}`}
              disabled={deleting}
              onClick={() => onDelete(kit)}
            />
          ) : (
            kit.previewUrl && (
              <IconButton icon="eye" label={`${__('Preview', 'my-plugin')} ${kit.name}`} href={kit.previewUrl} external />
            )
          )}
        </div>
      </div>
    </article>
  );
}
