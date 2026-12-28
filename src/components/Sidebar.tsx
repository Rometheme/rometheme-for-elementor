import { useState, __, useWpFilter } from '../wp';
import { useMenu, MenuGroup, isMenuLocked } from '../data/menu';
import { linkTo } from '../router';
import { prefetchPage } from '../api/prefetch';
import { useLockedMenus } from '../hooks/useLockedMenus';
import { Icon } from './icons';
import Collapse from '../motion/Collapse';
import BrandLogo from './BrandLogo';
import LockedTypeModal from '../pages/SiteBuilder/LockedTypeModal';
import { useDashboard } from '../hooks/useDashboard';

interface SidebarProps {
  currentPath: string;
  onNavigate: (path: string) => void;
}

/**
 * Sidebar navigation component for the RTMKit dashboard.
 *
 * @param props - Sidebar properties.
 */
export default function Sidebar({ currentPath, onNavigate }: SidebarProps) {
  const { version = '' } = window.MY_PLUGIN ?? {};
  const data = useDashboard();
  /** Title of the currently opened locked-menu modal (empty string closes the modal). */
  const [lockedTitle, setLockedTitle] = useState('');

  const menu = useMenu();
  const sidebarBadge = useWpFilter<any>('rtmkit.sidebarBadge', null);
  const isPro = data?.data?.isPro ?? false;
  const upgradeUrl = data?.data?.upgradeUrls?.addon ?? '';

  return (
    <aside className="rtm-sidebar">
      <div className="rtm-sidebar__head">
        <div className="rtm-sidebar__brand">
          <BrandLogo />
          {version && <span className="rtm-sidebar__version">v{version}</span>}
        </div>
        {sidebarBadge}
      </div>

      <nav className="rtm-sidebar__nav" aria-label={__('RTMKit menu', 'my-plugin')}>
        {menu.map((group) => (
          <SidebarGroup
            key={group.id}
            group={group}
            currentPath={currentPath}
            onNavigate={onNavigate}
            onLockedClick={setLockedTitle}
          />
        ))}
      </nav>

      <LockedTypeModal
        title={lockedTitle}
        isPro={isPro}
        upgradeUrl={upgradeUrl}
        onClose={() => setLockedTitle('')}
      />
    </aside>
  );
}

interface SidebarGroupProps extends SidebarProps {
  group: MenuGroup;
  onLockedClick: (title: string) => void;
}

function SidebarGroup({ group, currentPath, onNavigate, onLockedClick }: SidebarGroupProps) {
  const [open, setOpen] = useState(true);
  const listId = `rtm-sidebar-group-${group.id}`;

  const lockedMenus = useLockedMenus();

  return (
    <div className={`rtm-sidebar__group${open ? ' is-open' : ''}`}>
      <button
        type="button"
        className="rtm-sidebar__group-toggle"
        aria-expanded={open}
        aria-controls={listId}
        onClick={() => setOpen(!open)}
      >
        <span className="rtm-sidebar__group-icon">
          <Icon name={group.icon} />
        </span>
        <span className="rtm-sidebar__group-title">{group.title}</span>
        <Icon name="chevron-down" className="rtm-sidebar__chevron" />
      </button>

      <Collapse open={open} id={listId}>
        <ul className="rtm-sidebar__items">
          {group.items.map((item) => {
            const active = item.path === currentPath;
            const locked = isMenuLocked(item, lockedMenus);

            if (locked) {
              return (
                <li key={item.path}>
                  <a
                    type="button"
                    className="rtm-sidebar__item is-locked"
                    aria-haspopup="dialog"
                    onClick={() => onLockedClick(item.title)}
                  >
                    {item.title}
                    <span className="rtm-sidebar__lock" aria-label={__('Locked', 'my-plugin')}>
                      <Icon name="lock" size={12} />
                    </span>
                  </a>
                </li>
              );
            }

            return (
              <li key={item.path}>
                <a
                  {...linkTo(item.path, onNavigate)}
                  className={`rtm-sidebar__item${active ? ' is-active' : ''}`}
                  aria-current={active ? 'page' : undefined}
                  onMouseEnter={() => prefetchPage(item.path)}
                  onFocus={() => prefetchPage(item.path)}
                >
                  {item.title}
                </a>
              </li>
            );
          })}
        </ul>
      </Collapse>
    </div>
  );
}