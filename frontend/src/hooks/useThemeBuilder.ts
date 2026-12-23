import { useEffect, useState, __, sprintf } from '../wp';
import { useCachedResource } from './useCachedResource';
import { syncMenuLock } from './useLockedMenus';
import { recordReviewSuccess } from './useReviewPrompt';
import * as api from '../api';
import type { ToastTone } from './useToast';
import { POST_BULK_MESSAGES } from '../constants/posts';
import type { ThemeBuilderData, ThemeBuilderItem, ThemeBuilderPayload } from '../types/themebuilder';
import type { PostBulkAction } from '../types/posts';

type Notify = (tone: ToastTone, text: string) => void;

export function useThemeBuilder(page: string, notify: Notify) {
  const { data, setData, error, loading, reload: load } = useCachedResource<ThemeBuilderData>(
    `themebuilder:${page}`,
    () => api.getThemeBuilder(page)
  );
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    const types = (data as ThemeBuilderData | null)?.types;
    if (page === 'woo-builder' && types) syncMenuLock(page, !types.length || types.every((t) => t.locked));
  }, [data, page]);
  const [bulking, setBulking] = useState(false);
  const [toggling, setToggling] = useState([] as number[]);

  const save = async (payload: ThemeBuilderPayload): Promise<ThemeBuilderItem | null> => {
    setSaving(true);
    try {
      const res = await api.saveThemeBuilder(page, payload);
      setData(res);
      notify('success', payload.id ? __('Template updated.', 'my-plugin') : __('Template created.', 'my-plugin'));
      const id = payload.id ?? res.savedId;
      const saved = res.items.find((item) => item.id === id) ?? res.items[0] ?? null;
      if (saved && (saved.active || saved.status === 'publish')) {
        recordReviewSuccess('theme-builder-published');
      }
      return saved;
    } catch (e) {
      notify('error', (e as Error).message);
      return null;
    } finally {
      setSaving(false);
    }
  };

  const patchActive = (id: number, active: boolean) =>
    setData((prev: ThemeBuilderData | null) =>
      prev ? { ...prev, items: prev.items.map((item) => (item.id === id ? { ...item, active } : item)) } : prev
    );

  const setActive = async (id: number, active: boolean) => {
    patchActive(id, active);
    setToggling((prev: number[]) => [...prev, id]);
    try {
      await api.setThemeBuilderActive(id, active);
      if (active) recordReviewSuccess('theme-builder-published');
    } catch (e) {
      patchActive(id, !active);
      notify('error', (e as Error).message);
    } finally {
      setToggling((prev: number[]) => prev.filter((x) => x !== id));
    }
  };

  const bulk = async (action: PostBulkAction, ids: number[]) => {
    if (!ids.length) return false;
    setBulking(true);
    try {
      const res = await api.bulkThemeBuilder(page, action, ids);
      setData(res);
      notify('success', sprintf(__(POST_BULK_MESSAGES[action], 'my-plugin'), res.processed ?? ids.length));
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setBulking(false);
    }
  };

  return { data, error, loading, saving, bulking, toggling, reload: load, save, setActive, bulk };
}
