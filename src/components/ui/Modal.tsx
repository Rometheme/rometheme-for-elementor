import { useRef, useEffect, useCallback, createPortal } from '../../wp';
import { prefersFullMotion, EASE_OUT, EASE_IN } from '../../motion/motion';
import IconButton from './IconButton';
import { QUICKSTART_ROOT_ID } from '../../constants/quickstart';
import type { ModalSize } from '../../types/ui';

interface ModalProps {
  open: boolean;
  label: string;
  size?: ModalSize;
  dismissible?: boolean;
  onClose: () => void;
  children?: any;
}

const portalTarget = () =>
  document.getElementById('my-plugin-root') ?? document.getElementById(QUICKSTART_ROOT_ID) ?? document.body;

export default function Modal({ open, label, size = 'md', dismissible = true, onClose, children }: ModalProps) {
  const ref = useRef(null);
  const closeRef = useRef(null);
  const closingRef = useRef(false);

  useEffect(() => {
    if (!open) {
      closingRef.current = false;
      return;
    }
    if (!prefersFullMotion()) return;

    const root = ref.current as HTMLElement | null;
    if (!root) return;

    const backdrop = root.querySelector<HTMLElement>('.rtm-modal__backdrop');
    const dialog = root.querySelector<HTMLElement>('.rtm-modal__dialog');
    const animations: Animation[] = [];

    if (backdrop && typeof backdrop.animate === 'function') {
      animations.push(
        backdrop.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 250, easing: EASE_OUT })
      );
    }
    if (dialog && typeof dialog.animate === 'function') {
      animations.push(
        dialog.animate(
          [
            { opacity: 0, transform: 'translateY(24px) scale(0.96)' },
            { opacity: 1, transform: 'translateY(0) scale(1)' },
          ],
          { duration: 350, easing: EASE_OUT }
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
    if (!dismissible || closingRef.current) return;
    const root = ref.current as HTMLElement | null;
    if (!root || !prefersFullMotion()) {
      onClose();
      return;
    }

    const dialog = root.querySelector<HTMLElement>('.rtm-modal__dialog');
    const backdrop = root.querySelector<HTMLElement>('.rtm-modal__backdrop');
    if (!dialog || typeof dialog.animate !== 'function') {
      onClose();
      return;
    }

    closingRef.current = true;
    const done: Promise<unknown>[] = [];

    done.push(
      dialog.animate(
        [
          { opacity: 1, transform: 'translateY(0) scale(1)' },
          { opacity: 0, transform: 'translateY(16px) scale(0.97)' },
        ],
        { duration: 200, easing: EASE_IN, fill: 'forwards' }
      ).finished
    );

    if (backdrop && typeof backdrop.animate === 'function') {
      done.push(
        backdrop.animate([{ opacity: 1 }, { opacity: 0 }], {
          duration: 150,
          delay: 50,
          easing: 'ease-out',
          fill: 'forwards',
        }).finished
      );
    }

    Promise.allSettled(done).then(() => {
      closingRef.current = false;
      onClose();
    });
  }, [dismissible, onClose]);

  useEffect(() => {
    if (!open) return;
    const previous = document.activeElement as HTMLElement | null;
    const { body, documentElement } = document;
    const overflow = body.style.overflow;
    const paddingRight = body.style.paddingRight;
    const gap = window.innerWidth - documentElement.clientWidth;
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && close();

    if (gap > 0) {
      const current = parseFloat(window.getComputedStyle(body).paddingRight) || 0;
      body.style.paddingRight = `${current + gap}px`;
    }
    body.style.overflow = 'hidden';
    document.addEventListener('keydown', onKey);
    (closeRef.current as HTMLElement | null)?.querySelector('button')?.focus();

    return () => {
      body.style.overflow = overflow;
      body.style.paddingRight = paddingRight;
      document.removeEventListener('keydown', onKey);
      previous?.focus();
    };
  }, [open, dismissible]);

  if (!open) return null;

  return createPortal(
    <div ref={ref} className={`rtm-modal rtm-modal--${size}`}>
      <div className="rtm-modal__backdrop" onClick={() => close()} />
      <div className="rtm-modal__dialog" role="dialog" aria-modal="true" aria-label={label}>
        <span ref={closeRef} className="rtm-modal__close">
          <IconButton icon="x" label="Close" variant="ghost" disabled={!dismissible} onClick={() => close()} />
        </span>
        {children}
      </div>
    </div>,
    portalTarget()
  );
}
