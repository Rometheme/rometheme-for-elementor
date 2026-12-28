import { useEffect } from '../wp';

const DESKTOP = '(min-width: 783px)';

const submenuOf = (target: EventTarget | null) => {
  const item = target instanceof Element ? target.closest('li.menu-top') : null;
  const submenu = item?.querySelector<HTMLElement>(':scope > .wp-submenu');
  return item && submenu ? { item, submenu } : null;
};

const reset = (submenu: HTMLElement) => {
  submenu.style.removeProperty('position');
  submenu.style.removeProperty('top');
  submenu.style.removeProperty('left');
};

export function usePinnedAdminMenu() {
  useEffect(() => {
    const menu = document.getElementById('adminmenu');
    if (!menu) return;

    const place = (event: Event) => {
      const found = submenuOf(event.target);
      if (!found) return;
      reset(found.submenu);
      if (!window.matchMedia(DESKTOP).matches || getComputedStyle(found.submenu).position !== 'absolute') return;
      const rect = found.item.getBoundingClientRect();
      found.submenu.style.position = 'fixed';
      found.submenu.style.top = `${rect.top - 1}px`;
      found.submenu.style.left = `${rect.right}px`;
    };

    const release = (event: Event) => {
      const found = submenuOf(event.target);
      const next = (event as MouseEvent | FocusEvent).relatedTarget;
      if (found && !(next instanceof Node && found.item.contains(next))) reset(found.submenu);
    };

    menu.addEventListener('mouseover', place);
    menu.addEventListener('focusin', place);
    menu.addEventListener('mouseout', release);
    menu.addEventListener('focusout', release);
    return () => {
      menu.removeEventListener('mouseover', place);
      menu.removeEventListener('focusin', place);
      menu.removeEventListener('mouseout', release);
      menu.removeEventListener('focusout', release);
    };
  }, []);
}
