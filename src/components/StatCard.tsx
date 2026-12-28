import { Icon } from './icons';
import type { StatItem } from '../types/dashboard';

export default function StatCard({ icon, value, title, label, href, onClick, external }: Omit<StatItem, 'key'>) {
  return (
    <a
      className="rtm-stat-card"
      href={href}
      onClick={onClick}
      target={external ? '_blank' : undefined}
      rel={external ? 'noreferrer' : undefined}
      data-reveal-item
    >
      <span className="rtm-stat-card__icon">
        <Icon name={icon} size={18} />
      </span>
      <span className="rtm-stat-card__text">
        <strong className="rtm-stat-card__value">{value}</strong>
        <span className="rtm-stat-card__title">{title}</span>
        <span className="rtm-stat-card__label rtm-link-card__label">{label}</span>
      </span>
    </a>
  );
}
