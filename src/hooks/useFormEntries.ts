import { useState, __, sprintf } from '../wp';
import * as api from '../api';
import { useCachedResource } from './useCachedResource';
import { POST_BULK_MESSAGES } from '../constants/posts';
import { downloadCsv } from '../utils/csv';
import type { ToastTone } from './useToast';
import type { FormEntryData, FormEntryDetail } from '../types/forms';
import type { PostBulkAction } from '../types/posts';

type Notify = (tone: ToastTone, text: string) => void;

export function useFormEntries(notify: Notify) {
  const { data, setData, error, loading, reload } = useCachedResource<FormEntryData>('forms:entries', api.getFormEntries);
  const [bulking, setBulking] = useState(false);
  const [detail, setDetail] = useState(null as FormEntryDetail | null);
  const [opening, setOpening] = useState(0);
  const [exporting, setExporting] = useState(false);

  const patchRead = (id: number, read: boolean) =>
    setData((prev: FormEntryData | null) =>
      prev ? { ...prev, items: prev.items.map((item) => (item.id === id ? { ...item, read } : item)) } : prev
    );

  const bulk = async (action: PostBulkAction, ids: number[]) => {
    if (!ids.length) return false;
    setBulking(true);
    try {
      const res = await api.bulkFormEntries(action, ids);
      setData(res);
      notify('success', sprintf(__(POST_BULK_MESSAGES[action], 'my-plugin'), res.processed ?? ids.length));
      if (detail && ids.includes(detail.id)) setDetail(null);
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setBulking(false);
    }
  };

  const open = async (id: number) => {
    setOpening(id);
    try {
      const entry = await api.getFormEntry(id);
      setDetail(entry);
      if (!entry.read) {
        patchRead(id, true);
        api.markFormEntryRead(id, true).catch(() => patchRead(id, false));
      }
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setOpening(0);
    }
  };

  const exportAll = async (formId = 0) => {
    setExporting(true);
    try {
      const res = await api.exportAllFormEntries(formId);
      if (!res.rows.length) {
        notify('error', __('There are no submissions to export.', 'my-plugin'));
        return;
      }
      downloadCsv(res.filename, res.headers, res.rows);
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setExporting(false);
    }
  };

  return {
    data,
    error,
    loading,
    bulking,
    detail,
    opening,
    exporting,
    reload,
    bulk,
    open,
    exportAll,
    close: () => setDetail(null),
  };
}
