import { useRef, useEffect } from '../wp';
import { REDUCED_MOTION } from './motion';

interface SlidingIndicatorOptions {
  activeSelector?: string;
  duration?: number;
  ease?: string;
}

export function useSlidingIndicator(
  scope: { current: HTMLElement | null },
  indicator: { current: HTMLElement | null },
  activeKey: unknown,
  options: SlidingIndicatorOptions = {}
) {
  const { activeSelector = '.is-active', duration = 0.3 } = options;
  const ready = useRef(false);

  const place = (animate: boolean) => {
    const root = scope.current;
    const bar = indicator.current;
    if (!root || !bar) return;

    const target = root.querySelector(activeSelector) as HTMLElement | null;
    if (!target) {
      bar.style.transition = 'none';
      bar.style.opacity = '0';
      bar.style.visibility = 'hidden';
      return;
    }

    const reduced = typeof window !== 'undefined' && window.matchMedia?.(REDUCED_MOTION)?.matches;
    if (!animate || reduced) {
      bar.style.transition = 'none';
    } else {
      const dur = `${duration}s`;
      const ease = 'cubic-bezier(0.22, 1, 0.36, 1)';
      bar.style.transition = `transform ${dur} ${ease}, width ${dur} ${ease}, height ${dur} ${ease}, opacity 0.2s ease`;
    }

    bar.style.transform = `translate3d(${target.offsetLeft}px, ${target.offsetTop}px, 0)`;
    bar.style.width = `${target.offsetWidth}px`;
    bar.style.height = `${target.offsetHeight}px`;
    bar.style.opacity = '1';
    bar.style.visibility = 'visible';
  };

  useEffect(() => {
    place(ready.current);
    ready.current = true;
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeKey]);

  useEffect(() => {
    const root = scope.current;
    if (!root || typeof ResizeObserver === 'undefined') return;

    const observer = new ResizeObserver(() => place(false));
    observer.observe(root);
    Array.from(root.children)
      .filter((child) => child !== indicator.current)
      .forEach((child) => observer.observe(child));

    return () => observer.disconnect();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeKey]);
}
