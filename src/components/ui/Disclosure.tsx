import { useState } from '../../wp';
import { Icon } from '../icons';

interface DisclosureProps {
  label: string;
  className?: string;
  children?: any;
}

let uid = 0;

export default function Disclosure({ label, className = '', children }: DisclosureProps) {
  const [open, setOpen] = useState(false);
  const [id] = useState(() => `rtm-disclosure-${++uid}`);

  return (
    <div className={`rtm-disclosure${open ? ' is-open' : ''} ${className}`.trim()}>
      <button
        type="button"
        className="rtm-disclosure__toggle"
        aria-expanded={open}
        aria-controls={id}
        onClick={() => setOpen(!open)}
      >
        {label}
        <Icon name="chevron-down" size={12} className="rtm-disclosure__chevron" />
      </button>
      <div id={id} className="rtm-disclosure__panel" hidden={!open}>
        {children}
      </div>
    </div>
  );
}
