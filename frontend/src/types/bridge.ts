export interface AddonBridge {
  version: number;
  openCreate: (options?: { onCreated?: () => void }) => void;
  openEdit?: (id: number, options?: { onSaved?: () => void; initial?: AddonBridgeInitial }) => void;
  openSettings?: (id: number, options?: { onSaved?: () => void }) => void;
}

export interface AddonBridgeInitial {
  title?: string;
  status?: string;
  layout?: string;
  conditions?: unknown[];
}

export type AddonBridgeName = 'RTMPopupBuilder' | 'RTMMegaMenu';

declare global {
  interface Window {
    RTMPopupBuilder?: AddonBridge;
    RTMMegaMenu?: AddonBridge;
  }
}
