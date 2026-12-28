import { useEffect, useState, __, sprintf } from '../wp';
import * as api from '../api';
import { useCachedResource } from './useCachedResource';
import { syncMenuLock } from './useLockedMenus';
import { POST_BULK_MESSAGES } from '../constants/posts';
import { downloadCsv } from '../utils/csv';
import type { ToastTone } from './useToast';
import type { FormItem, FormListData, FormPayload } from '../types/forms';
import type { PostBulkAction } from '../types/posts';
import { rtmkit } from '../rtmkit';

type Notify = (tone: ToastTone, text: string) => void;

export function useForms(notify: Notify) {
  const { data, setData, error, loading, reload } = useCachedResource<FormListData>('forms', api.getForms);
  const [saving, setSaving] = useState(false);
  const [bulking, setBulking] = useState(false);
  const [toggling, setToggling] = useState([] as number[]);
  const [exporting, setExporting] = useState(0);

  useEffect(() => {
    if (data) syncMenuLock('form-builder', !(data as FormListData).formReady);
  }, [data]);

  const save = async (payload: FormPayload) => {
    rtmkit.hooks.actions.doAction('forms:before-save', { payload });
    setSaving(true);
    try {
      const res = await api.saveForm(payload);
      setData(res);
      rtmkit.hooks.actions.doAction('forms:after-save', { res });
      notify('success', payload.id ? __('Form updated.', 'my-plugin') : __('Form created.', 'my-plugin'));
      return res.items.find((item) => item.id === res.savedId) ?? null;
    } catch (e) {
      notify('error', (e as Error).message);
      return null;
    } finally {
      setSaving(false);
    }
  };

  const bulk = async (action: PostBulkAction, ids: number[]) => {
    if (!ids.length) return false;
    rtmkit.hooks.actions.doAction('forms:before-bulk', { action, ids });
    setBulking(true);
    try {
      const res = await api.bulkForms(action, ids);
      setData(res);
      rtmkit.hooks.actions.doAction('forms:after-bulk', { res });
      notify('success', sprintf(__(POST_BULK_MESSAGES[action], 'my-plugin'), res.processed ?? ids.length));
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setBulking(false);
    }
  };

  const setActive = async (item: FormItem, active: boolean) => {
    rtmkit.hooks.actions.doAction('forms:before-set-active', { item, active });
    setToggling((prev: number[]) => [...prev, item.id]);
    try {
      setData(await api.bulkForms(active ? 'publish' : 'draft', [item.id]));
      rtmkit.hooks.actions.doAction('forms:after-set-active', { item, active });
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setToggling((prev: number[]) => prev.filter((x) => x !== item.id));
    }
  };

  const exportCsv = async (item: FormItem) => {
    rtmkit.hooks.actions.doAction('forms:before-export-csv', { item });
    setExporting(item.id);
    try {
      const res = await api.exportFormEntries(item.id);
      if (!res.rows.length) {
        notify('error', __('This form has no entries to export.', 'my-plugin'));
        return;
      }
      downloadCsv(res.filename, res.headers, res.rows);
      rtmkit.hooks.actions.doAction('forms:after-export-csv', { res });
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setExporting(0);
    }
  };

  return { data, error, loading, saving, bulking, toggling, exporting, reload, save, bulk, setActive, exportCsv };
}
