import { useState, __ } from '../wp';
import { useCachedResource } from './useCachedResource';
import * as api from '../api';
import type { ToastTone } from './useToast';
import type { McpData } from '../types/manager';

type Notify = (tone: ToastTone, text: string) => void;

export function useMcp(notify: Notify) {
  const { data, setData, error, loading, reload } = useCachedResource<McpData>('mcp', api.getMcp);
  const [busy, setBusy] = useState('');

  const run = async (key: string, action: () => Promise<McpData>, success: string) => {
    setBusy(key);
    try {
      setData(await action());
      notify('success', success);
      return true;
    } catch (e) {
      notify('error', (e as Error).message);
      return false;
    } finally {
      setBusy('');
    }
  };

  return {
    data,
    error,
    loading,
    reload,
    busy,
    saveWrite: (enabled: boolean) => run('write', () => api.saveMcpWrite(enabled), __('MCP permissions saved.', 'my-plugin')),
    createToken: (name: string) => run('token', () => api.createMcpToken(name), __('Access token generated.', 'my-plugin')),
    revoke: (grant: string) => run(`revoke:${grant}`, () => api.revokeMcpGrant(grant), __('Access revoked.', 'my-plugin')),
    createClient: (name: string, redirectUri: string) =>
      run('client', () => api.createMcpClient(name, redirectUri), __('OAuth client created.', 'my-plugin')),
    deleteClient: (client: string) =>
      run(`client:${client}`, () => api.deleteMcpClient(client), __('OAuth client deleted.', 'my-plugin')),
  };
}
