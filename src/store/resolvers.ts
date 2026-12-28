import type { ThunkArgs } from '../types/store';

const loadDashboard =
  () =>
  ({ dispatch }: ThunkArgs) =>
    dispatch.fetchDashboard();

export const getDashboard = loadDashboard;

export const getAddons = loadDashboard;
