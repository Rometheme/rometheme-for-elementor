import { useState, __ } from '../wp';
import { useCachedResource } from './useCachedResource';
import type { ToastTone } from './useToast';
import type { FeatureItem, FeatureList, FeatureSource, FeatureStatusMap } from '../types/features';

type Notify = (tone: ToastTone, text: string) => void;

export const isFeatureEditable = (item: FeatureItem) => item.lock === '';

export function useFeatureToggles(source: FeatureSource, notify: Notify) {
  const { data, setData, error, loading, reload: load } = useCachedResource<FeatureList>(source.key, source.load);
  const [busy, setBusy] = useState({} as FeatureStatusMap);

  const patch = (statuses: FeatureStatusMap) =>
    setData((prev: FeatureList | null) =>
      prev
        ? { ...prev, items: prev.items.map((i) => (i.key in statuses ? { ...i, active: statuses[i.key] } : i)) }
        : prev
    );

  const markBusy = (keys: string[], on: boolean) =>
    setBusy((prev: FeatureStatusMap) => {
      const next = { ...prev };
      keys.forEach((key) => (on ? (next[key] = true) : delete next[key]));
      return next;
    });

  const setStatus = async (items: FeatureItem[], active: boolean, success: string) => {
    const targets = items.filter((i) => isFeatureEditable(i) && i.active !== active);
    if (!targets.length) return;

    const keys = targets.map((i) => i.key);
    const next: FeatureStatusMap = {};
    const previous: FeatureStatusMap = {};
    targets.forEach((i) => {
      next[i.key] = active;
      previous[i.key] = i.active;
    });

    patch(next);
    markBusy(keys, true);
    try {
      const res = await source.save(next);
      patch({ ...previous, ...res.items });
      notify('success', success);
    } catch (e) {
      patch(previous);
      notify('error', (e as Error).message);
    } finally {
      markBusy(keys, false);
    }
  };

  return {
    data,
    error,
    loading,
    busy,
    reload: load,
    toggle: (item: FeatureItem, active: boolean) =>
      setStatus([item], active, `${item.name} ${active ? __('activated.', 'my-plugin') : __('deactivated.', 'my-plugin')}`),
    toggleMany: (items: FeatureItem[], active: boolean, label: string) =>
      setStatus(items, active, `${label} ${active ? __('activated.', 'my-plugin') : __('deactivated.', 'my-plugin')}`),
  };
}
