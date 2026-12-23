export type SettingsTab = 'integrations' | 'performance' | 'smooth-scroll' | string;

export type RecaptchaField = 'siteKey' | 'secretKey';

export interface RecaptchaSettings {
  available: boolean;
  version: string;
  siteKey: string;
  secretKey: string;
}

export interface SmoothScrollValues {
  enabled: number;
  offset: number;
  duration: number;
  speed: number;
  smoothness: number;
}

export interface SmoothScrollSettings extends SmoothScrollValues {
  available: boolean;
}

export interface SettingsData {
  recaptcha: RecaptchaSettings;
  smoothScroll: SmoothScrollSettings;
}

export interface RecaptchaSaveResult {
  field: RecaptchaField;
  value: string;
  valid: boolean | null;
}

export interface AnalyticsState {
  available: boolean;
  enabled: boolean;
  lastReport: number;
}

export interface AccountData {
  available: boolean;
  connected: boolean;
  connectUrl: string;
  myAccountUrl: string;
  email: string;
  plan: string;
  addons: number;
  connectedAt: string;
  analytics: AnalyticsState;
  warning?: string;
}

export type SystemTab = 'server' | 'wordpress' | 'theme' | 'plugins';

export interface InfoRow {
  label: string;
  value: string;
  ok: boolean | null;
}

export type SystemData = Record<SystemTab, InfoRow[]>;

export interface McpRequirement {
  label: string;
  ok: boolean;
}

export interface McpGrant {
  id: string;
  name: string;
  personal: boolean;
  user: string;
  created: string;
  lastUsed: string;
}

export interface McpClient {
  id: string;
  name: string;
  redirectUris: string[];
}

export interface McpData {
  available: boolean;
  license: string;
  write: boolean;
  endpoint: string;
  requirements: McpRequirement[];
  grants: McpGrant[];
  clients: McpClient[];
  newToken?: { token: string; connectorUrl: string };
  newClient?: { clientId: string; clientSecret: string };
}

export type SmoothScrollTuning = Pick<SmoothScrollValues, 'duration' | 'speed' | 'smoothness'>;

export interface SmoothScrollPreset {
  value: string;
  label: string;
  values: SmoothScrollTuning;
}

export interface SmoothScrollField {
  key: Exclude<keyof SmoothScrollValues, 'enabled'>;
  label: string;
  description: string;
  min: number;
  max: number;
  step: number;
  unit: string;
}
