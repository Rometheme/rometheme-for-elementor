import { useRef, useEffect, useCallback, createPortal, __ } from '../../wp';
import { prefersFullMotion, EASE_OUT, EASE_IN } from '../../motion/motion';
import IconButton from './IconButton';

interface DrawerProps {
  open: boolean;
  title: string;
  footer?: any;
  onClose: () => void;
  children?: any;
}

const portalTarget = () => document.getElementById('my-plugin-root') ?? document.body;

export default function Drawer({ open, title, footer, onClose, children }: DrawerProps) {
  const ref = useRef(null);
  const closingRef = useRef(false);

  useEffect(() => {
    if (!open) {
      closingRef.current = false;
      return;
    }
    if (!prefersFullMotion()) return;

    const root = ref.current as HTMLElement | null;
    if (!root) return;

    const backdrop = root.querySelector<HTMLElement>('.rtm-drawer__backdrop');
    const panel = root.querySelector<HTMLElement>('.rtm-drawer__panel');
    const animations: Animation[] = [];

    if (backdrop && typeof backdrop.animate === 'function') {
      animations.push(
        backdrop.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 250, easing: EASE_OUT })
      );
    }
    if (panel && typeof panel.animate === 'function') {
      animations.push(
        panel.animate(
          [{ transform: 'translateX(100%)' }, { transform: 'translateX(0)' }],
          { duration: 450, easing: EASE_OUT }
        )
      );
    }

    return () => {
      animations.forEach((a) => {
        try {
          a.cancel();
        } catch {
          // ignore
        }
      });
    };
  }, [open]);

  const close = useCallback(() => {
    if (closingRef.current) return;
    const root = ref.current as HTMLElement | null;
    if (!root || !prefersFullMotion()) {
      onClose();
      return;
    }

    const panel = root.querySelector<HTMLElement>('.rtm-drawer__panel');
    const backdrop = root.querySelector<HTMLElement>('.rtm-drawer__backdrop');
    if (!panel || typeof panel.animate !== 'function') {
      onClose();
      return;
    }

    closingRef.current = true;
    const done: Promise<unknown>[] = [];

    done.push(
      panel.animate(
        [{ transform: 'translateX(0)' }, { transform: 'translateX(100%)' }],
        { duration: 300, easing: EASE_IN, fill: 'forwards' }
      ).finished
    );

    if (backdrop && typeof backdrop.animate === 'function') {
      done.push(
        backdrop.animate([{ opacity: 1 }, { opacity: 0 }], {
          duration: 200,
          delay: 100,
          easing: 'ease-out',
          fill: 'forwards',
        }).finished
      );
    }

    Promise.allSettled(done).then(() => {
      closingRef.current = false;
      onClose();
    });
  }, [onClose]);

  useEffect(() => {
    if (!open) return;
    const previous = document.activeElement as HTMLElement | null;
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && close();
    document.addEventListener('keydown', onKey);
    (ref.current as HTMLElement | null)?.querySelector<HTMLElement>('.rtm-drawer__panel')?.focus();

    return () => {
      document.removeEventListener('keydown', onKey);
      previous?.focus();
    };
  }, [open]);

  if (!open) return null;

  return createPortal(
    <div ref={ref} className="rtm-drawer">
      <div className="rtm-drawer__backdrop" onClick={() => close()} />
      <aside className="rtm-drawer__panel" role="dialog" aria-modal="true" aria-label={title} tabIndex={-1}>
        <header className="rtm-drawer__head">
          <h2 className="rtm-drawer__title">{title}</h2>
          <IconButton icon="x" label={__('Close', 'my-plugin')} onClick={() => close()} />
        </header>
        <div className="rtm-drawer__body">{children}</div>
        {footer && <footer className="rtm-drawer__foot">{footer}</footer>}
      </aside>
    </div>,
    portalTarget()
  );
}
