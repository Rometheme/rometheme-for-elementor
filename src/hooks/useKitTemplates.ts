import { useEffect, useState, __ } from '../wp';
import * as api from '../api';
import { recordReviewSuccess } from './useReviewPrompt';
import type { ToastTone } from './useToast';
import type { KitDetail, KitImportOptions, KitTemplate } from '../types/templatekits';

type Notify = (tone: ToastTone, text: string) => void;

export function useKitTemplates(hash: string, notify: Notify) {
  const [data, setData] = useState(null as KitDetail | null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const [busy, setBusy] = useState(false);
  const [progress, setProgress] = useState({ done: 0, total: 0 });
  const [deleting, setDeleting] = useState(0);
  const [creep, setCreep] = useState(0);

  useEffect(() => {
    setCreep(0);
    if (!busy) return;
    const id = window.setInterval(() => setCreep((c: number) => c + (0.9 - c) * 0.06), 250);
    return () => window.clearInterval(id);
  }, [busy, progress.done]);

  const ratio = progress.total ? Math.min(1, (progress.done + creep) / progress.total) : 0;

  const load = async () => {
    if (!hash) return;
    setLoading(true);
    setError('');
    try {
      setData(await api.getTemplateKit(hash));
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    setData(null);
    load();
  }, [hash]);

  const replace = (item: KitTemplate) =>
    setData((prev: KitDetail | null) =>
      prev ? { ...prev, templates: prev.templates.map((t) => (t.index === item.index ? item : t)) } : prev
    );

  const importTemplates = async (templates: KitTemplate[], options: KitImportOptions) => {
    setBusy(true);
    setProgress({ done: 0, total: templates.length });
    let done = 0;
    try {
      for (const template of templates) {
        replace(await api.importKitTemplate(hash, template.index, options.asPage, options.images));
        done += 1;
        setProgress({ done, total: templates.length });
      }
      if (done > 0) recordReviewSuccess('template-kit-imported');
      notify(
        'success',
        templates.length === 1
          ? `${templates[0].name} ${__('imported.', 'my-plugin')}`
          : `${done} ${__('templates imported.', 'my-plugin')}`
      );
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setBusy(false);
      setProgress({ done: 0, total: 0 });
    }
  };

  const removeTemplates = async (templates: KitTemplate[]) => {
    setBusy(true);
    let removed = 0;
    try {
      for (const template of templates) {
        setDeleting(template.importedId);
        await api.deleteKitTemplate(hash, template.importedId);
        replace({ ...template, importedId: 0, editUrl: '' });
        removed += 1;
      }
      notify(
        'success',
        templates.length === 1
          ? `${templates[0].name} ${__('deleted.', 'my-plugin')}`
          : `${removed} ${__('templates deleted.', 'my-plugin')}`
      );
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setDeleting(0);
      setBusy(false);
    }
  };

  return { data, error, loading, busy, progress: { ...progress, ratio }, deleting, reload: load, importTemplates, removeTemplates };
}
