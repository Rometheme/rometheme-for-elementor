import { useState, __ } from '../wp';
import { useCachedResource } from './useCachedResource';
import * as api from '../api';
import { rtmkit } from '../rtmkit';
import type { ToastTone } from './useToast';
import type { TemplateKit, TemplateKitData } from '../types/templatekits';

type Notify = (tone: ToastTone, text: string) => void;

export function useTemplateKits(notify: Notify) {
  const { data, setData, error, loading, reload: load } = useCachedResource<TemplateKitData>('templatekits', api.getTemplateKits);
  const [installing, setInstalling] = useState('');
  const [uploading, setUploading] = useState(false);
  const [savingGlobal, setSavingGlobal] = useState(false);
  const [removing, setRemoving] = useState('');

  const install = async (kit: TemplateKit): Promise<string> => {
    rtmkit.hooks.actions.doAction('templatekits:before-install', { kit });
    setInstalling(kit.id);
    try {
      const res = await api.installTemplateKit(kit.id);
      const hash = res?.hash || kit.hash;
      setData((prev: TemplateKitData | null) =>
        prev
          ? {
              ...prev,
              kits: prev.kits.map((k) =>
                k.id === kit.id ? { ...k, hash, installed: true, downloads: k.downloads + 1 } : k
              ),
            }
          : prev
      );
      rtmkit.hooks.actions.doAction('templatekits:after-install', { kit });
      notify('success', `${kit.name} ${__('installed.', 'my-plugin')}`);
      return hash;
    } catch (e) {
      notify('error', (e as Error).message);
      return '';
    } finally {
      setInstalling('');
    }
  };

  const upload = async (file: File): Promise<string> => {
    if (!file.name.toLowerCase().endsWith('.zip')) {
      notify('error', __('Only ZIP files are allowed.', 'my-plugin'));
      return '';
    }
    rtmkit.hooks.actions.doAction('templatekits:before-upload', { file });
    setUploading(true);
    try {
      const res = await api.uploadTemplateKit(file);
      rtmkit.hooks.actions.doAction('templatekits:after-upload', { file });
      notify('success', `${file.name} ${__('uploaded and extracted.', 'my-plugin')}`);
      await load();
      return res?.hash ?? '';
    } catch (e) {
      notify('error', (e as Error).message);
      return '';
    } finally {
      setUploading(false);
    }
  };

  const saveGlobal = async (kit: number) => {
    rtmkit.hooks.actions.doAction('templatekits:before-save-global', { kit });
    setSavingGlobal(true);
    try {
      const res = await api.saveGlobalKit(kit);
      setData((prev: TemplateKitData | null) => (prev ? { ...prev, activeKit: res.activeKit } : prev));
      rtmkit.hooks.actions.doAction('templatekits:after-save-global', { kit, result: res });
      notify('success', __('Global kit updated.', 'my-plugin'));
    } catch (e) {
      notify('error', (e as Error).message);
    } finally {
      setSavingGlobal(false);
    }
  };

  const removeKit = async (kit: TemplateKit) => {
    rtmkit.hooks.actions.doAction('templatekits:before-remove', { kit });
    setRemoving(kit.hash);
    try {
      await api.deleteTemplateKit(kit.hash);
      setData((prev: TemplateKitData | null) =>
        prev
          ? {
              ...prev,
              kits: prev.kits
                .filter((k) => !(k.hash === kit.hash && k.uploaded))
                .map((k) => (k.hash === kit.hash ? { ...k, installed: false } : k)),
            }
          : prev
      );
      rtmkit.hooks.actions.doAction('templatekits:after-remove', { kit });
      notify('success', `${kit.name} ${__('deleted.', 'my-plugin')}`);
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setRemoving('');
    }
  };

  return {
    data,
    error,
    loading,
    installing,
    uploading,
    savingGlobal,
    removing,
    reload: load,
    install,
    upload,
    saveGlobal,
    removeKit,
  };
}
