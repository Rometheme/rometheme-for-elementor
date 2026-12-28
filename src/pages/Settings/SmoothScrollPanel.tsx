import { useEffect, useState, __ } from '../../wp';
import { Button, Card, RangeField, Select, Toggle } from '../../components/ui';
import { SMOOTH_SCROLL_DEFAULTS, SMOOTH_SCROLL_FIELDS, SMOOTH_SCROLL_PRESETS } from '../../constants/manager';
import SettingRow from './SettingRow';
import type { SmoothScrollSettings, SmoothScrollValues } from '../../types/manager';

interface SmoothScrollPanelProps {
  settings: SmoothScrollSettings;
  saving: boolean;
  onSave: (values: SmoothScrollValues) => void;
}

const pick = ({ enabled, offset, duration, speed, smoothness }: SmoothScrollSettings): SmoothScrollValues => ({
  enabled,
  offset,
  duration,
  speed,
  smoothness,
});

const CUSTOM = 'custom';

export default function SmoothScrollPanel({ settings, saving, onSave }: SmoothScrollPanelProps) {
  const [values, setValues] = useState(pick(settings));

  useEffect(() => setValues(pick(settings)), [settings]);

  const dirty = JSON.stringify(values) !== JSON.stringify(pick(settings));
  const enabled = !!values.enabled;

  const preset =
    SMOOTH_SCROLL_PRESETS.find((p) => (Object.keys(p.values) as (keyof typeof p.values)[]).every((k) => p.values[k] === values[k]))
      ?.value ?? CUSTOM;

  const presetOptions = [
    ...SMOOTH_SCROLL_PRESETS.map((p) => ({ value: p.value, label: __(p.label, 'my-plugin') })),
    { value: CUSTOM, label: __('Custom', 'my-plugin') },
  ];

  const applyPreset = (value: string) => {
    const next = SMOOTH_SCROLL_PRESETS.find((p) => p.value === value);
    if (next) setValues({ ...values, ...next.values });
  };

  return (
    <>
      <Card padding="none" className="rtm-scroll-card">
        <div className="rtm-scroll-card__head">
          <div>
            <h2 className="rtm-scroll-card__title">{__('Smooth Scrolling Settings', 'my-plugin')}</h2>
            <p className="rtm-scroll-card__subtitle">{__('Control optional frontend scrolling behaviors for RTM Motion.', 'my-plugin')}</p>
          </div>
          <Toggle
            checked={enabled}
            label={__('Enable Smooth Scroll', 'my-plugin')}
            onChange={(checked) => setValues({ ...values, enabled: checked ? 1 : 0 })}
          />
        </div>
        <div className="rtm-scroll-card__preset">
          <span className="rtm-scroll-card__preset-label">{__('Preset', 'my-plugin')}</span>
          <Select
            options={presetOptions}
            value={preset}
            ariaLabel={__('Preset', 'my-plugin')}
            disabled={!enabled}
            block
            onChange={applyPreset}
          />
        </div>
      </Card>

      <Card padding="none" className="rtm-scroll-card">
        <div className="rtm-scroll-card__rows">
          {SMOOTH_SCROLL_FIELDS.map((field) => (
            <SettingRow key={field.key} title={__(field.label, 'my-plugin')} description={__(field.description, 'my-plugin')}>
              <RangeField
                value={values[field.key]}
                min={field.min}
                max={field.max}
                step={field.step}
                unit={field.unit}
                ariaLabel={__(field.label, 'my-plugin')}
                disabled={!enabled}
                onChange={(next) => setValues({ ...values, [field.key]: next })}
              />
            </SettingRow>
          ))}
        </div>

        <div className="rtm-scroll-card__footer">
          <Button icon="refresh" onClick={() => setValues({ ...values, ...SMOOTH_SCROLL_DEFAULTS })}>
            {__('Reset Settings', 'my-plugin')}
          </Button>
          <Button variant="primary" icon="save" loading={saving} disabled={!dirty} onClick={() => onSave(values)}>
            {__('Save Settings', 'my-plugin')}
          </Button>
        </div>
      </Card>
    </>
  );
}
