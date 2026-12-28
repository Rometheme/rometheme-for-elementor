import { useEffect } from '../wp';
import { prefersFullMotion, EASE_OUT } from './motion';

interface RevealOptions {
  selector?: string;
  y?: number;
  stagger?: number;
  dependencies?: unknown[];
}

export function useReveal(scope: { current: Element | null }, options: RevealOptions = {}) {
  const { selector = '[data-reveal]', y = 16, stagger = 0.06, dependencies = [] } = options;

  useEffect(() => {
    const root = scope.current;
    if (!root || !prefersFullMotion()) return;

    const targets = Array.from(root.querySelectorAll<HTMLElement>(selector));
    const animations: Animation[] = [];

    targets.forEach((el, idx) => {
      if (typeof el.animate !== 'function') return;
      const anim = el.animate(
        [
          { opacity: 0, transform: `translateY(${y}px)` },
          { opacity: 1, transform: 'translateY(0)' },
        ],
        {
          duration: 600,
          delay: Math.round(idx * stagger * 1000),
          easing: EASE_OUT,
          fill: 'backwards',
        }
      );
      animations.push(anim);
    });

    return () => {
      animations.forEach((anim) => {
        try {
          anim.cancel();
        } catch {
          // ignore
        }
      });
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, dependencies);
}
