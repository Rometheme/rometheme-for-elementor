import { useRef, useEffect } from '../wp';
import { prefersReducedMotion, EASE_IN_OUT } from './motion';

interface CollapseProps {
  open: boolean;
  id?: string;
  className?: string;
  children?: any;
}

const DURATION_MS = 350;

export default function Collapse({ open, id, className, children }: CollapseProps) {
  const ref = useRef(null);
  const first = useRef(true);

  useEffect(() => {
    const el = ref.current as HTMLElement | null;
    if (!el) return;

    if (first.current || prefersReducedMotion()) {
      first.current = false;
      el.style.transition = 'none';
      el.style.height = open ? 'auto' : '0px';
      el.style.opacity = open ? '1' : '0';
      el.style.visibility = open ? 'visible' : 'hidden';
      return;
    }

    const transition = `height ${DURATION_MS}ms ${EASE_IN_OUT}, opacity ${DURATION_MS}ms ${EASE_IN_OUT}`;

    const onEnd = (e: TransitionEvent) => {
      if (e.target !== el || e.propertyName !== 'height') return;
      el.removeEventListener('transitionend', onEnd);
      el.style.transition = '';
      if (open) {
        el.style.height = 'auto';
      } else {
        el.style.visibility = 'hidden';
      }
    };

    el.addEventListener('transitionend', onEnd);

    if (open) {
      el.style.visibility = 'visible';
      const currentH = el.getBoundingClientRect().height;
      el.style.transition = 'none';
      el.style.height = `${currentH}px`;
      void el.offsetHeight;
      el.style.transition = transition;
      el.style.height = `${el.scrollHeight}px`;
      el.style.opacity = '1';
    } else {
      const currentH = el.scrollHeight;
      el.style.transition = 'none';
      el.style.height = `${currentH}px`;
      void el.offsetHeight;
      el.style.transition = transition;
      el.style.height = '0px';
      el.style.opacity = '0';
    }

    return () => {
      el.removeEventListener('transitionend', onEnd);
    };
  }, [open]);

  return (
    <div ref={ref} id={id} className={className} style={{ overflow: 'hidden' }} aria-hidden={!open}>
      {children}
    </div>
  );
}
