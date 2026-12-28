import type { Addon, DashboardData } from './dashboard';

export type RequestKey = 'dashboard';

export interface RequestStatus {
  loading: boolean;
  loaded: boolean;
  error: string;
}

export type DashboardInfo = Omit<DashboardData, 'addons'>;

export interface StoreState {
  dashboard: DashboardInfo | null;
  addons: Addon[];
  requests: Partial<Record<RequestKey, RequestStatus>>;
}

export type StoreAction =
  | { type: 'REQUEST_START'; key: RequestKey }
  | { type: 'REQUEST_SUCCESS'; key: RequestKey }
  | { type: 'REQUEST_FAILURE'; key: RequestKey; error: string }
  | { type: 'RECEIVE_DASHBOARD'; data: DashboardData }

export interface ThunkArgs {
  dispatch: any;
  select: any;
}
