import { __ } from '../../wp';
import { Badge, Button, Checkbox, IconButton } from '../../components/ui';
import type { KitTemplate } from '../../types/templatekits';

interface KitTemplateCardProps {
  template: KitTemplate;
  busy: boolean;
  deleting: boolean;
  selected?: boolean;
  onSelect?: (template: KitTemplate, checked: boolean) => void;
  onImport: (template: KitTemplate) => void;
  onDelete: (template: KitTemplate) => void;
}

export default function KitTemplateCard({ template, busy, deleting, selected, onSelect, onImport, onDelete }: KitTemplateCardProps) {
  const imported = template.importedId > 0;

  return (
    <article className={`rtm-kit rtm-kit--template${selected ? ' is-selected' : ''}`} data-reveal-item>
      <div className="rtm-kit__media">
        {!imported && onSelect && (
          <span className="rtm-kit__select">
            <Checkbox
              checked={!!selected}
              disabled={busy}
              ariaLabel={`${__('Select', 'my-plugin')} ${template.name}`}
              onChange={(checked) => onSelect(template, checked)}
            />
          </span>
        )}
        {template.image && <img src={template.image} alt="" loading="lazy" />}
        {imported && (
          <span className="rtm-kit__badge">
            <Badge>{__('Imported', 'my-plugin')}</Badge>
          </span>
        )}
      </div>

      <div className="rtm-kit__body">
        <div className="rtm-kit__meta">
          <h3 className="rtm-kit__title">{template.name}</h3>
        </div>

        <div className="rtm-kit__actions">
          {imported ? (
            <>
              <Button icon="external-link" block href={template.editUrl}>
                {__('View Template', 'my-plugin')}
              </Button>
              <IconButton
                icon="trash"
                variant="danger"
                label={`${__('Delete', 'my-plugin')} ${template.name}`}
                disabled={busy || deleting}
                onClick={() => onDelete(template)}
              />
            </>
          ) : (
            <>
              <Button icon="plus" block disabled={busy} onClick={() => onImport(template)}>
                {__('Import', 'my-plugin')}
              </Button>
              {template.previewUrl && (
                <IconButton icon="eye" label={`${__('Preview', 'my-plugin')} ${template.name}`} href={template.previewUrl} external />
              )}
            </>
          )}
        </div>
      </div>
    </article>
  );
}
