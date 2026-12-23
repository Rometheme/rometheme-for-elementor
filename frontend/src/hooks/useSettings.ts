import { useState, __ } from '../wp';
import { useCachedResource } from './useCachedResource';
import * as api from '../api';
import { rtmkit } from '../rtmkit';
import type { ToastTone } from './useToast';
import type { RecaptchaField, SettingsData, SmoothScrollValues } from '../types/manager';

type Notify = (tone: ToastTone, text: string) => void;

type KeyStatusMap = Partial<Record<RecaptchaField, { ok: boolean; text: string }>>;

export function useSettings(notify: Notify) {
  const { data, setData, error, loading, reload } = useCachedResource<SettingsData>('settings', api.getSettings);
  const [savingKey, setSavingKey] = useState('' as RecaptchaField | '');
  const [keyStatus, setKeyStatus] = useState({} as KeyStatusMap);
  const [savingScroll, setSavingScroll] = useState(false);

  const saveKey = async (field: RecaptchaField, value: string) => {
    setSavingKey(field);
    rtmkit.hooks.actions.doAction('settings:before-save-key', { field, value });
    try {
      const res = await api.saveRecaptchaKey(field, value.trim());
      setData((prev: SettingsData | null) => (prev ? { ...prev, recaptcha: { ...prev.recaptcha, [field]: res.value } } : prev));
      setKeyStatus((prev: KeyStatusMap) => ({
        ...prev,
        [field]: {
          ok: true,
          text: !res.value
            ? __('Key removed.', 'my-plugin')
            : res.valid
              ? __('API key is valid.', 'my-plugin')
              : __('Key saved.', 'my-plugin'),
        },
      }));
      rtmkit.hooks.actions.doAction('settings:after-save-key', { field, value, result: res });
      rtmkit.events.emit('settings:key-saved', { field, value, result: res });
    } catch (e) {
      setKeyStatus((prev: KeyStatusMap) => ({ ...prev, [field]: { ok: false, text: (e as Error).message } }));
    } finally {
      setSavingKey('');
    }
  };

  const saveScroll = async (values: SmoothScrollValues) => {
    setSavingScroll(true);
    rtmkit.hooks.actions.doAction('settings:before-save-scroll', { values });
    try {
      const saved = await api.saveSmoothScroll(values);
      setData((prev: SettingsData | null) => (prev ? { ...prev, smoothScroll: { ...prev.smoothScroll, ...saved } } : prev));
      notify('success', __('Smooth Scroll settings saved.', 'my-plugin'));
      rtmkit.hooks.actions.doAction('settings:after-save-scroll', { values, result: saved });
      rtmkit.events.emit('settings:scroll-saved', { values, result: saved });
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setSavingScroll(false);
    }
  };

  const filteredData = rtmkit.hooks.filters.doFilter('settings:config', data, {
    path: '/settings',
    method: 'GET',
  });
  return { data: filteredData, error, loading, reload, savingKey, keyStatus, saveKey, savingScroll, saveScroll };
}
