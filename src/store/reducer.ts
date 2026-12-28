import type { StoreAction, StoreState } from '../types/store';

export const DEFAULT_STATE: StoreState = {
  dashboard: null,
  addons: [],
  requests: {},
};

export function reducer(state: StoreState = DEFAULT_STATE, action: StoreAction): StoreState {
  switch (action.type) {
    case 'REQUEST_START':
      return {
        ...state,
        requests: {
          ...state.requests,
          [action.key]: { loaded: false, ...state.requests[action.key], loading: true, error: '' },
        },
      };
    case 'REQUEST_SUCCESS':
      return { ...state, requests: { ...state.requests, [action.key]: { loading: false, loaded: true, error: '' } } };
    case 'REQUEST_FAILURE':
      return {
        ...state,
        requests: { ...state.requests, [action.key]: { loading: false, loaded: false, error: action.error } },
      };
    case 'RECEIVE_DASHBOARD': {
      const { addons, ...dashboard } = action.data;
      return { ...state, dashboard, addons };
    }
    default:
      return state;
  }
}
