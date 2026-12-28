import { __ } from '../../wp';
import { IconButton, Select } from '../../components/ui';
import { useLookupOptions } from '../../hooks/useLookupOptions';
import { CONDITION_GROUPS, CONDITION_PAGES, CONDITION_SUBS } from '../../constants/themebuilder';
import type { ConditionRow } from '../../types/themebuilder';

interface ConditionFieldProps {
  row: ConditionRow;
  onChange: (row: ConditionRow) => void;
  onRemove: (key: number) => void;
}

export default function ConditionField({ row, onChange, onRemove }: ConditionFieldProps) {
  const subs = CONDITION_SUBS[row.page];
  const sub = subs?.find((s) => s.value === row.sub) ?? subs?.[0];
  const lookup = useLookupOptions(sub?.specific ?? '');

  const specificOptions = [
    { value: '', label: lookup.loading ? __('Loading…', 'my-plugin') : __('All', 'my-plugin') },
    ...lookup.options,
  ];

  return (
    <div className={`rtm-condition rtm-condition--${row.group}`}>
      <div className="rtm-condition__fields">
        <Select
          options={CONDITION_GROUPS}
          value={row.group}
          icon={row.group === 'exclude' ? 'minus' : 'plus'}
          ariaLabel={__('Include or exclude', 'my-plugin')}
          className="rtm-condition__group"
          onChange={(group) => onChange({ ...row, group })}
        />
        <Select
          options={CONDITION_PAGES}
          value={row.page}
          ariaLabel={__('Location', 'my-plugin')}
          className="rtm-condition__select"
          onChange={(page) => onChange({ ...row, page, sub: CONDITION_SUBS[page]?.[0].value ?? '', specific: '' })}
        />
        {subs && sub && (
          <Select
            options={subs}
            value={sub.value}
            ariaLabel={__('Sub location', 'my-plugin')}
            className="rtm-condition__select"
            onChange={(value) => onChange({ ...row, sub: value, specific: '' })}
          />
        )}
        {sub?.specific && (
          <Select
            options={specificOptions}
            value={row.specific}
            disabled={lookup.loading}
            ariaLabel={sub.label}
            className="rtm-condition__select"
            onChange={(specific) => onChange({ ...row, specific })}
          />
        )}
      </div>
      <IconButton icon="trash" variant="danger" label={__('Remove condition', 'my-plugin')} onClick={() => onRemove(row.key)} />
    </div>
  );
}
