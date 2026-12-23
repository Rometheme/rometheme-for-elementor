import { useEffect, useState, __ } from '../../wp';
import { Button, TextField } from '../../components/ui';
import { Icon } from '../../components/icons';
import { LINKS } from '../../constants/links';

interface RecaptchaKeyFieldProps {
  label: string;
  description: string;
  placeholder: string;
  value: string;
  saving: boolean;
  status?: { ok: boolean; text: string };
  onSave: (value: string) => void;
}

export default function RecaptchaKeyField({ label, description, placeholder, value, saving, status, onSave }: RecaptchaKeyFieldProps) {
  const [draft, setDraft] = useState(value);

  useEffect(() => setDraft(value), [value]);

  return (
    <div className="rtm-key-field">
      <h3 className="rtm-key-field__title">
        <Icon name="shield-check" size={18} />
        {label}
      </h3>
      <p className="rtm-key-field__description">{description}</p>
      <TextField
        label={label}
        hideLabel
        value={draft}
        placeholder={placeholder}
        onChange={setDraft}
        action={
          <Button variant="primary" loading={saving} disabled={draft.trim() === value} onClick={() => onSave(draft)}>
            {__('Save', 'my-plugin')}
          </Button>
        }
      />
      {status && (
        <p className={`rtm-key-field__status${status.ok ? '' : ' is-error'}`} role="status">
          <Icon name={status.ok ? 'check' : 'x'} size={14} />
          {status.text}
        </p>
      )}
      <Button variant="link" iconEnd="external-link" href={LINKS.recaptchaAdmin} external className="rtm-key-field__link">
        {__('Get keys from Google', 'my-plugin')}
      </Button>
    </div>
  );
}
