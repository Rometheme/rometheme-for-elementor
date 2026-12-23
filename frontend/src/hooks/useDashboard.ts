import { useSelect, useDispatch } from '../wp';
import { STORE_NAME } from '../store';
import type { DashboardInfo, RequestStatus } from '../types/store';
import { rtmkit } from '../rtmkit';

export function useDashboard() {
  const { data, request }: { data: DashboardInfo | null; request: RequestStatus } = useSelect(
    (select: any) => ({
      data: select(STORE_NAME).getDashboard(),
      request: select(STORE_NAME).getRequest('dashboard'),
    }),
    []
  );
  const { fetchDashboard } = useDispatch(STORE_NAME);

  const reload = async () => {
    rtmkit.hooks.actions.doAction('dashboard:before-refresh');
    await fetchDashboard();
    rtmkit.hooks.actions.doAction('dashboard:after-refresh', { data });
  };

  // Emit loaded event when data is available
  if (data && request.loading === false) {
    rtmkit.events.emit('dashboard:loaded', { data });
  }

  return { data, loading: request.loading, error: request.error, reload };
}
