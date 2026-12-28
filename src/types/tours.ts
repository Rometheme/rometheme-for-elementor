export interface TourStepDefinition {
  page: string;
  tourKey: string;
  content: string;
}

export interface TourPersistence {
  key: string;
  version: string;
}

export interface TourDefinition {
  steps: TourStepDefinition[];
  persistence?: TourPersistence;
  introTitle?: string;
  introDescription?: string;
}

export interface TourStartOptions {
  automatic?: boolean;
}

export type TourRegistry = Record<string, TourDefinition>;
