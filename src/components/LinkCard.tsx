import { Icon } from './icons';
import type { CommunityLink } from '../types/ui';

export default function LinkCard({ icon, title, label, href, external }: CommunityLink) {
  return (
    <a
      className="rtm-link-card"
      href={href}
      target={external ? '_blank' : undefined}
      rel={external ? 'noreferrer' : undefined}
      data-reveal-item
    >
      <span className="rtm-link-card__icon">
        <Icon name={icon} size={20} />
      </span>
      <span className="rtm-link-card__text">
        <strong>{title}</strong>
        <span className="rtm-link-card__label">{label}</span>
      </span>
    </a>
  );
}
