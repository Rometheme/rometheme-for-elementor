import { createContext, useContext } from '../wp';
import type { TourId } from '../constants/tours';
import type { TourPersistence, TourStartOptions } from '../types/tours';

export function hasSeenTourVersion({ key, version }: TourPersistence): boolean {
  try {
    return window.localStorage.getItem(key) === version;
  } catch (error) {
    console.error('Unable to read tour preference from localStorage.', error);
    return false;
  }
}

export function saveSeenTourVersion({ key, version }: TourPersistence): void {
  try {
    window.localStorage.setItem(key, version);
  } catch (error) {
    console.error('Unable to save tour preference to localStorage.', error);
  }
}

export interface TourContextValue {
  hasSeenTour: (persistence: TourPersistence) => boolean;
  navigateToPage: (path: string, targetSelector: string, timeoutMs?: number) => Promise<void>;
  startTour: (tourId: TourId, options?: TourStartOptions) => void;
  startTourForPage: (page: string) => void;
  stopTour: () => void;
}

export const TourContext = createContext(null);

export function useTour(): TourContextValue {
  const context = useContext(TourContext) as TourContextValue | null;

  if (!context) {
    throw new Error('useTour must be used within TourProvider.');
  }

  return context;
}
