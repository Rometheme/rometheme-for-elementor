import { useEffect } from '../wp';
import type { AddonBridgeInitial, AddonBridgeName } from '../types/bridge';

export function useAddonBridge(name: AddonBridgeName, onChange: () => void, savedMessage?: string) {
  useEffect(() => {
    if (!savedMessage) return;
    const onMessage = (event: MessageEvent) => {
      if (event.origin === window.location.origin && event.data?.type === savedMessage) onChange();
    };
    window.addEventListener('message', onMessage);
    return () => window.removeEventListener('message', onMessage);
  }, [onChange, savedMessage]);

  const openCreate = (): boolean => {
    const bridge = window[name];
    if (!bridge?.openCreate) return false;
    bridge.openCreate({ onCreated: onChange });
    return true;
  };

  const openEdit = (id: number, initial?: AddonBridgeInitial): boolean => {
    const bridge = window[name];
    if (!bridge?.openEdit) return false;
    bridge.openEdit(id, { onSaved: onChange, initial });
    return true;
  };

  const openSettings = (id: number): boolean => {
    const bridge = window[name];
    if (!bridge?.openSettings) return false;
    bridge.openSettings(id, { onSaved: onChange });
    return true;
  };

  const canOpenSettings = (): boolean => !!window[name]?.openSettings;

  return { openCreate, openEdit, openSettings, canOpenSettings };
}
