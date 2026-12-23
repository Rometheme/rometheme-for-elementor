import Badge from './Badge';
import type { IconName } from '../icons';
import type { BadgeTone, SegmentedOption } from '../../types/ui';

interface ChoiceOption<T extends string> extends SegmentedOption<T> {
  disabled?: boolean;
  badge?: string;
  badgeTone?: BadgeTone;
  badgeIcon?: IconName;
  description?: string;
}

interface ChoiceCardsProps<T extends string> {
  name: string;
  options: ChoiceOption<T>[];
  value: T;
  stacked?: boolean;
  onChange: (value: T) => void;
}

export default function ChoiceCards<T extends string>({ name, options, value, stacked, onChange }: ChoiceCardsProps<T>) {
  return (
    <div className={`rtm-choice-cards${stacked ? ' rtm-choice-cards--stacked' : ''}`} role="radiogroup">
      {options.map((option) => {
        const checked = option.value === value;
        return (
          <label
            key={option.value}
            className={`rtm-choice-card${checked ? ' is-checked' : ''}${option.disabled ? ' is-disabled' : ''}`}
          >
            <input
              type="radio"
              className="rtm-choice-card__input"
              name={name}
              value={option.value}
              checked={checked}
              disabled={option.disabled}
              onChange={() => onChange(option.value)}
            />
            <span className="rtm-choice-card__radio" aria-hidden="true" />
            <span className="rtm-choice-card__label">
              {option.label}
              {option.description && <span className="rtm-choice-card__description">{option.description}</span>}
            </span>
            {option.badge && (
              <Badge tone={option.badgeTone ?? 'neutral'} icon={option.badgeIcon} dot={false}>
                {option.badge}
              </Badge>
            )}
          </label>
        );
      })}
    </div>
  );
}
