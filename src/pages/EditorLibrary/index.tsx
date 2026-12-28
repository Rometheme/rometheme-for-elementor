import { useEffect, useState } from '../../wp';
import { Toast } from '../../components/ui';
import QuickStartModal from './QuickStartModal';
import { useToast } from '../../hooks/useToast';
import { whenElementorReady } from '../../utils/elementor';
import { QUICKSTART_URL_PARAM } from '../../constants/quickstart';
import type { QuickStartConfig, QuickStartTab, QuickStartTarget } from '../../types/quickstart';

const DEFAULT_TARGET: QuickStartTarget = { tab: 'template', category: 'all' };

const VALID_TABS: QuickStartTab[] = ['template', 'form', 'mega-menu', 'popup', 'store', 'kits', 'installed'];

function consumeUrlRequest(): boolean {
  const params = new URLSearchParams(window.location.search);
  if (!params.has(QUICKSTART_URL_PARAM)) return false;
  params.delete(QUICKSTART_URL_PARAM);
  const query = params.toString();
  window.history.replaceState(null, '', `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`);
  return true;
}

export default function EditorLibrary({ config }: { config: QuickStartConfig }) {
  const base = config.target ?? DEFAULT_TARGET;
  const [open, setOpen] = useState(false);
  const [target, setTarget] = useState(base);
  const { toast, show, dismiss } = useToast();

  useEffect(() => {
    window.RTMKitQuickStart = {
      open: (next) => {
        const tab = next?.tab && VALID_TABS.includes(next.tab) ? next.tab : base.tab;
        setTarget({ ...base, ...next, tab, category: next?.category ?? (tab === base.tab ? base.category : 'all') });
        setOpen(true);
      },
      close: () => setOpen(false),
    };
    return () => {
      delete window.RTMKitQuickStart;
    };
  }, []);

  useEffect(() => {
    const requested = consumeUrlRequest();
    if (!requested && !config.autoOpen) return;
    return whenElementorReady(() => {
      setTarget(base);
      setOpen(true);
    });
  }, []);

  return (
    <>
      <QuickStartModal
        open={open}
        target={target}
        config={config}
        notify={show}
        onTarget={setTarget}
        onClose={() => setOpen(false)}
      />
      <Toast toast={toast} onDismiss={dismiss} />
    </>
  );
}
