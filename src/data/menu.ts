import type { IconName } from '../components/icons';
import { applyFilters, useWpFilter } from '../wp';
import { rtmkit } from '../rtmkit';

export interface MenuItem {
  path: string;
  title: string;
  locked?: boolean;
  free?: boolean;
}

export interface MenuGroup {
  id: string;
  title: string;
  icon: IconName;
  items: MenuItem[];
}

export const MENU_BASE: MenuGroup[] = [
  {
    id: 'dashboard',
    title: 'Dashboard',
    icon: 'grid',
    items: [
      { path: '', title: 'Quick Start' },
      { path: 'changelog', title: 'Changelog' },
    ],
  },
  {
    id: 'core',
    title: 'Core',
    icon: 'box',
    items: [
      { path: 'widgets', title: 'Widgets' },
      { path: 'modules', title: 'Extensions' },
      { path: 'templates', title: 'Template Kits' },
    ],
  },
  {
    id: 'theme-builder',
    title: 'Theme Builder',
    icon: 'layout',
    items: [
      { path: 'themebuilder', title: 'Site Builder' },
      { path: 'form-builder', title: 'Form Builder', free: true },
    ],
  },
  {
    id: 'manager',
    title: 'Manages',
    icon: 'headset',
    items: [
      { path: 'settings', title: 'Settings' },
      { path: 'mcp', title: 'MCP' },
      { path: 'system', title: 'System' },
    ],
  },
];

function cloneBaseMenu(): MenuGroup[] {
  return MENU_BASE.map((group) => ({
    ...group,
    items: [...group.items],
  }));
}

export function getMenu(): MenuGroup[] {
  const viaWpHooks = applyFilters<MenuGroup[]>('rtmkit.menuItems', cloneBaseMenu());
  return rtmkit.hooks.filters.doFilter('menu_items', viaWpHooks);
}

export function useMenu(): MenuGroup[] {
  const base = useWpFilter<MenuGroup[]>('rtmkit.menuItems', cloneBaseMenu());
  return rtmkit.hooks.filters.doFilter('menu_items', base);
}

export const MENU: MenuGroup[] = getMenu();

export function isMenuLocked(item: MenuItem, lockedMenus: string[]): boolean {
  return !item.free && (!!item.locked || lockedMenus.includes(item.path));
}

export function findMenuItem(path: string, menu: MenuGroup[] = getMenu()): MenuItem | undefined {
  for (const group of menu) {
    const item = group.items.find((i) => i.path === path);
    if (item) return item;
  }
  return undefined;
}
