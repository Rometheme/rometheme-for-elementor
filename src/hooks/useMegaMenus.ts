import { useEffect, useState, __, sprintf } from '../wp';
import * as api from '../api';
import { useCachedResource } from './useCachedResource';
import { syncMenuLock } from './useLockedMenus';
import { POST_BULK_MESSAGES } from '../constants/posts';
import type { ToastTone } from './useToast';
import type { MegaMenuData, MegaMenuItem, MegaMenuPayload } from '../types/megamenu';
import type { PostBulkAction } from '../types/posts';
import { rtmkit } from '../rtmkit';

type Notify = (tone: ToastTone, text: string) => void;

export function useMegaMenus(notify: Notify) {
  const { data, setData, error, loading, reload } = useCachedResource<MegaMenuData>('megamenu', api.getMegaMenus);
  const [saving, setSaving] = useState(false);
  const [bulking, setBulking] = useState(false);

  useEffect(() => {
    if (data) syncMenuLock('mega-menu', !(data as MegaMenuData).available);
  }, [data]);

  const save = async (payload: MegaMenuPayload): Promise<MegaMenuItem | null> => {
    rtmkit.hooks.actions.doAction('megamenu:before-save', { payload });
    setSaving(true);
    try {
      const res = await api.saveMegaMenu(payload);
      setData(res);
      rtmkit.hooks.actions.doAction('megamenu:after-save', { res });
      rtmkit.events.emit('megamenu:saved', { res });
      notify('success', payload.id ? __('Mega menu updated.', 'my-plugin') : __('Mega menu created.', 'my-plugin'));
      return res.items.find((item) => item.id === res.savedId) ?? null;
    } catch (e) {
      notify('error', (e as Error).message);
      return null;
    } finally {
      setSaving(false);
    }
  };

  const [toggling, setToggling] = useState([] as number[]);

  const patchStatus = (id: number, active: boolean) =>
    setData((prev: MegaMenuData | null) =>
      prev
        ? { ...prev, items: prev.items.map((item) => (item.id === id ? { ...item, status: active ? 'publish' : 'draft' } : item)) }
        : prev
    );

  const setActive = async (item: MegaMenuItem, active: boolean) => {
    patchStatus(item.id, active);
    setToggling((prev: number[]) => [...prev, item.id]);
    try {
      setData(await api.saveMegaMenu({ id: item.id, title: item.title, active }));
    } catch (e) {
      patchStatus(item.id, !active);
      notify('error', (e as Error).message);
    } finally {
      setToggling((prev: number[]) => prev.filter((x) => x !== item.id));
    }
  };

  const bulk = async (action: PostBulkAction, ids: number[]) => {
    const uniqueIds = Array.from(new Set(ids.filter(id => id > 0)));
    if (!uniqueIds.length) return false;
    rtmkit.hooks.actions.doAction('megamenu:before-bulk', { action, ids: uniqueIds });
    setBulking(true);
    try {
      const res = await api.bulkMegaMenus(action, uniqueIds);
      setData(res);
      rtmkit.hooks.actions.doAction('megamenu:after-bulk', { res });
      rtmkit.events.emit('megamenu:bulk-completed', { res });
      
      const processed = res.processed ?? 0;
      const total = uniqueIds.length;
      const unprocessed = total - processed;
      
      let status: 'success' | 'partial' | 'failed' | 'unknown' = 'unknown';
      if (processed === total && total > 0) {
        status = 'success';
      } else if (processed > 0 && processed < total) {
        status = 'partial';
      } else if (processed === 0 && total > 0) {
        status = 'failed';
      }

      if (status === 'success') {
        notify('success', sprintf(__(POST_BULK_MESSAGES[action], 'my-plugin'), processed));
      } else if (status === 'partial') {
        notify('warning', sprintf(__(POST_BULK_MESSAGES[action], 'my-plugin'), processed));
      } else if (status === 'failed') {
        notify('error', sprintf(__(POST_BULK_MESSAGES[action], 'my-plugin'), 0));
      } else {
        notify('error', __('Bulk operation failed.', 'my-plugin'));
      }

      return {
        status,
        total,
        processed,
        unprocessed,
        response: res
      };
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setBulking(false);
    }
  };

  return { data, error, loading, saving, bulking, toggling, reload, save, setActive, bulk };
}
