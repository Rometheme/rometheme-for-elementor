import { useState, useEffect, __ } from '../../wp';
import { Button, Modal, Segmented, Select, SwitchField, TextField } from '../../components/ui';
import { conditionsToRows, createConditionRow, rowsToConditions } from '../../utils/conditions';
import ModalBrandHeader from '../../components/ModalBrandHeader';
import ConditionField from './ConditionField';
import type { SegmentedOption } from '../../types/ui';
import type {
  ConditionRow,
  ThemeBuilderField,
  ThemeBuilderItem,
  ThemeBuilderPayload,
} from '../../types/themebuilder';

type ModalTab = 'general' | 'condition';

interface TemplateModalProps {
  open: boolean;
  item: ThemeBuilderItem | null;
  defaultType: string;
  title: string;
  types: SegmentedOption[];
  fields: ThemeBuilderField[];
  languages: SegmentedOption[];
  defaultLanguage: string;
  saving: boolean;
  onSave: (payload: ThemeBuilderPayload) => void;
  onClose: () => void;
}

const MODAL_TABS: SegmentedOption<ModalTab>[] = [
  { value: 'general', label: 'General' },
  { value: 'condition', label: 'Conditions' },
];

export default function TemplateModal({
  open,
  item,
  defaultType,
  title: heading,
  types,
  fields,
  languages,
  defaultLanguage,
  saving,
  onSave,
  onClose,
}: TemplateModalProps) {
  const [tab, setTab] = useState('general' as ModalTab);
  const [title, setTitle] = useState('');
  const [type, setType] = useState('');
  const [active, setActive] = useState(true);
  const [meta, setMeta] = useState({} as Record<string, string>);
  const [rows, setRows] = useState([] as ConditionRow[]);
  const [language, setLanguage] = useState('');

  useEffect(() => {
    if (!open) return;
    setTab('general');
    setTitle(item?.title ?? '');
    setType(item?.type ?? defaultType);
    setActive(item ? item.active : true);
    setMeta({ ...(item?.meta ?? {}) });
    setRows(item ? conditionsToRows(item.conditions) : [createConditionRow()]);
    setLanguage(defaultLanguage);
  }, [open, item]);

  const showLanguage = !item && languages.length > 0;

  const typeOptions = types.some((t) => t.value === type) ? types : [{ value: type, label: item?.typeLabel ?? type }, ...types];
  const typeFields = fields.filter((field) => field.types.includes(type));

  const updateRow = (next: ConditionRow) => setRows(rows.map((row: ConditionRow) => (row.key === next.key ? next : row)));
  const removeRow = (key: number) => setRows(rows.filter((row: ConditionRow) => row.key !== key));

  const submit = (e: Event) => {
    e.preventDefault();
    if (!title.trim()) {
      setTab('general');
      return;
    }
    onSave({
      id: item?.id,
      title: title.trim(),
      type,
      active,
      conditions: rowsToConditions(rows),
      meta: Object.fromEntries(typeFields.map((field) => [field.key, meta[field.key] ?? ''])),
      lang: showLanguage ? language : undefined,
    });
  };

  return (
    <Modal open={open} size="lg" label={item ? __('Edit Template', 'my-plugin') : __('Add New Template', 'my-plugin')} onClose={onClose}>
      <form className="rtm-tb-modal" onSubmit={submit}>
        <ModalBrandHeader title={heading} />

        <Segmented
          block
          variant="soft"
          options={MODAL_TABS}
          value={tab}
          ariaLabel={__('Template settings', 'my-plugin')}
          onChange={setTab}
        />

        <div className="rtm-tb-modal__body">
          {tab === 'general' ? (
            <div className="rtm-tb-modal__general">
              <TextField
                label={__('Template Title', 'my-plugin')}
                value={title}
                placeholder={__('e.g. Main Header', 'my-plugin')}
                required
                autoFocus
                onChange={setTitle}
              />

              <div className="rtm-field">
                <span className="rtm-field__label">{__('Type', 'my-plugin')}</span>
                <Select block options={typeOptions} value={type} ariaLabel={__('Type', 'my-plugin')} onChange={setType} />
              </div>

              {typeFields.map((field) => (
                <TextField
                  key={field.key}
                  type={field.type}
                  label={field.label}
                  value={meta[field.key] ?? ''}
                  placeholder={field.placeholder}
                  description={field.description}
                  onChange={(value) => setMeta({ ...meta, [field.key]: value })}
                />
              ))}

              <SwitchField
                label={__('Status', 'my-plugin')}
                description={__('Enable or disable this template.', 'my-plugin')}
                checked={active}
                onChange={setActive}
              />

              {showLanguage && (
                <div className="rtm-field">
                  <span className="rtm-field__label">{__('Language', 'my-plugin')}</span>
                  <Select block options={languages} value={language} ariaLabel={__('Language', 'my-plugin')} onChange={setLanguage} />
                  <p className="rtm-field__description">
                    {__('To add another language version of an existing template, use the flag buttons in the Language column.', 'my-plugin')}
                  </p>
                </div>
              )}
            </div>
          ) : (
            <div className="rtm-tb-modal__conditions">
              <div className="rtm-tb-modal__conditions-head">
                <h3 className="rtm-tb-modal__section-title">{__('Template Display Settings', 'my-plugin')}</h3>
                <p className="rtm-tb-modal__section-text">
                  {__(
                    'Control where this template is rendered on your website by creating include and exclude rules.',
                    'my-plugin'
                  )}
                </p>
              </div>

              {rows.length ? (
                rows.map((row: ConditionRow) => (
                  <ConditionField key={row.key} row={row} onChange={updateRow} onRemove={removeRow} />
                ))
              ) : (
                <p className="rtm-empty">{__('No condition set. The template applies to the entire site.', 'my-plugin')}</p>
              )}

              <Button icon="plus" className="rtm-tb-modal__add" onClick={() => setRows([...rows, createConditionRow()])}>
                {__('Add Condition', 'my-plugin')}
              </Button>
            </div>
          )}
        </div>

        <div className="rtm-tb-modal__footer">
          <Button block onClick={onClose}>
            {__('Cancel', 'my-plugin')}
          </Button>
          <Button block variant="primary" type="submit" loading={saving} disabled={!title.trim() || !type}>
            {item ? __('Save Changes', 'my-plugin') : __('Create', 'my-plugin')}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
