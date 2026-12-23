import type { RequestKey, RequestStatus, StoreState } from '../types/store';

const IDLE: RequestStatus = { loading: false, loaded: false, error: '' };

export const getDashboard = (state: StoreState) => state.dashboard;

export const getAddons = (state: StoreState) => state.addons;


export const getRequest = (state: StoreState, key: RequestKey): RequestStatus => state.requests[key] ?? IDLE;

export const isRequesting = (state: StoreState, key: RequestKey) => getRequest(state, key).loading;
