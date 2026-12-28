import { Icon, IconName } from '../icons';
import type { ButtonAs, ButtonVariant, ControlSize } from '../../types/ui';

interface ButtonProps {
  as?: ButtonAs;
  variant?: ButtonVariant;
  size?: ControlSize;
  icon?: IconName;
  iconEnd?: IconName;
  href?: string;
  external?: boolean;
  type?: 'button' | 'submit' | 'reset';
  block?: boolean;
  underline?: boolean;
  disabled?: boolean;
  loading?: boolean;
  progress?: number;
  title?: string;
  ariaLabel?: string;
  className?: string;
  onClick?: (e: MouseEvent) => void;
  children?: any;
  [prop: string]: any;
}

export default function Button({
  as,
  variant = 'secondary',
  size = 'md',
  icon,
  iconEnd,
  href,
  external,
  type = 'button',
  block,
  underline,
  disabled,
  loading,
  progress,
  title,
  ariaLabel,
  className = '',
  onClick,
  children,
  ...rest
}: ButtonProps) {
  const classes = [
    'rtm-btn',
    `rtm-btn--${variant}`,
    size === 'sm' ? 'rtm-btn--sm' : '',
    block ? 'rtm-btn--block' : '',
    underline ? 'rtm-btn--underline' : '',
    loading ? 'is-loading' : '',
    progress !== undefined ? 'has-progress' : '',
    disabled ? 'is-disabled' : '',
    className,
  ]
    .filter(Boolean)
    .join(' ');

  const fill = progress === undefined ? undefined : Math.min(100, Math.max(0, progress * 100));
  const content = (
    <>
      {icon && <Icon name={icon} />}
      {children && <span>{children}</span>}
      {iconEnd && <Icon name={iconEnd} className="rtm-btn__icon-end" />}
    </>
  );

  const Tag = as || (href && !disabled ? 'a' : 'button');
  const inactive = disabled || loading;

  const elementProps =
    Tag === 'button'
      ? { type, disabled: inactive }
      : Tag === 'a'
        ? {
            href: inactive ? undefined : href,
            target: external ? '_blank' : undefined,
            rel: external ? 'noreferrer' : undefined,
            'aria-disabled': inactive || undefined,
          }
        : typeof Tag === 'string'
          ? { 'aria-disabled': inactive || undefined }
          : { href, external, disabled: inactive };

  return (
    <Tag
      {...rest}
      {...elementProps}
      className={classes}
      title={title}
      aria-label={ariaLabel}
      onClick={inactive && Tag !== 'button' ? undefined : onClick}
    >
      {fill !== undefined && <span className="rtm-btn__progress" style={{ width: `${fill}%` }} />}
      {content}
      {fill !== undefined && (
        <span className="rtm-btn__progress-label" aria-hidden="true" style={{ clipPath: `inset(0 ${100 - fill}% 0 0)` }}>
          {content}
        </span>
      )}
    </Tag>
  );
}
