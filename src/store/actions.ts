import * as api from '../api';
import type { DashboardData } from '../types/dashboard';
import type { RequestKey, ThunkArgs } from '../types/store';

export const requestStart = (key: RequestKey) => ({ type: 'REQUEST_START', key });

export const requestSuccess = (key: RequestKey) => ({ type: 'REQUEST_SUCCESS', key });

export const requestFailure = (key: RequestKey, error: string) => ({ type: 'REQUEST_FAILURE', key, error });

export const receiveDashboard = (data: DashboardData) => ({ type: 'RECEIVE_DASHBOARD', data });

export const fetchDashboard =
  () =>
  async ({ dispatch, select }: ThunkArgs) => {
    if (select.isRequesting('dashboard')) return;
    dispatch.requestStart('dashboard');
    try {
      dispatch.receiveDashboard(await api.getDashboard());
      dispatch.requestSuccess('dashboard');
    } catch (e) {
      dispatch.requestFailure('dashboard', (e as Error).message);
    }
  };
