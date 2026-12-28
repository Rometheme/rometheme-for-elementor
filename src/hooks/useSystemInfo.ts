import { useCachedResource } from './useCachedResource';
import * as api from '../api';
import type { SystemData } from '../types/manager';

export function useSystemInfo() {
  return useCachedResource<SystemData>('system', api.getSystemInfo);
}
