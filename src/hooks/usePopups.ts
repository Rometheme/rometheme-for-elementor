import { useEffect, useState, __, sprintf } from '../wp';
import * as api from '../api';
import { useCachedResource } from './useCachedResource';
import { syncMenuLock } from './useLockedMenus';
import { POST_BULK_MESSAGES } from '../constants/posts';
import type { ToastTone } from './useToast';
import type { PopupData, PopupItem, PopupPayload } from '../types/popup';
import type { PostBulkAction } from '../types/posts';

type Notify = (tone: ToastTone, text: string) => void;

export function usePopups(notify: Notify) {
  const { data, setData, error, loading, reload } = useCachedResource<PopupData>('popups', api.getPopups);
  const [saving, setSaving] = useState(false);
  const [bulking, setBulking] = useState(false);

  useEffect(() => {
    if (data) syncMenuLock('popup-builder', !(data as PopupData).available);
  }, [data]);

  const save = async (payload: PopupPayload) => {
    setSaving(true);
    try {
      setData(await api.savePopup(payload));
      notify('success', __('Popup updated.', 'my-plugin'));
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setSaving(false);
    }
  };

  const [toggling, setToggling] = useState([] as number[]);

  const patchStatus = (id: number, active: boolean) =>
    setData((prev: PopupData | null) =>
      prev
        ? { ...prev, items: prev.items.map((item) => (item.id === id ? { ...item, status: active ? 'publish' : 'draft' } : item)) }
        : prev
    );

  const setActive = async (item: PopupItem, active: boolean) => {
    patchStatus(item.id, active);
    setToggling((prev: number[]) => [...prev, item.id]);
    try {
      setData(await api.savePopup({ id: item.id, title: item.title, active }));
    } catch (e) {
      patchStatus(item.id, !active);
      notify('error', (e as Error).message);
    } finally {
      setToggling((prev: number[]) => prev.filter((x) => x !== item.id));
    }
  };

  const bulk = async (action: PostBulkAction, ids: number[]) => {
    if (!ids.length) return false;
    setBulking(true);
    try {
      const res = await api.bulkPopups(action, ids);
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

  return { data, error, loading, saving, bulking, toggling, reload, save, setActive, bulk };
}
