interface RangeFieldProps {
  value: number;
  min: number;
  max: number;
  step?: number;
  unit?: string;
  ariaLabel: string;
  disabled?: boolean;
  onChange: (value: number) => void;
}

export default function RangeField({ value, min, max, step = 1, unit, ariaLabel, disabled, onChange }: RangeFieldProps) {
  const clamp = (next: number) => Math.min(max, Math.max(min, next));
  const fill = ((clamp(value) - min) / (max - min)) * 100;

  return (
    <div className={`rtm-range${disabled ? ' is-disabled' : ''}`}>
      <input
        type="range"
        className="rtm-range__slider"
        min={min}
        max={max}
        step={step}
        value={clamp(value)}
        disabled={disabled}
        aria-label={ariaLabel}
        style={{ '--rtm-range-fill': `${fill}%` }}
        onChange={(e: Event) => onChange(Number((e.target as HTMLInputElement).value))}
      />
      <label className="rtm-range__box">
        <input
          type="number"
          className="rtm-range__input"
          min={min}
          max={max}
          step={step}
          value={String(value)}
          disabled={disabled}
          aria-label={ariaLabel}
          onChange={(e: Event) => onChange(parseInt((e.target as HTMLInputElement).value, 10) || 0)}
          onBlur={() => onChange(clamp(value))}
        />
        {unit && <span className="rtm-range__unit">{unit}</span>}
      </label>
    </div>
  );
}
