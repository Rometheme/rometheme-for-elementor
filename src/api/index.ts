import { apiFetch } from "../wp";
import type { DashboardData } from "../types/dashboard";
import type { FeatureList, FeatureStatusMap } from "../types/features";
import type {
  KitDetail,
  KitTemplate,
  TemplateKitData,
} from "../types/templatekits";
import type {
  LookupOption,
  ThemeBuilderData,
  ThemeBuilderPayload,
} from "../types/themebuilder";
import type { PostBulkAction } from "../types/posts";
import type { MegaMenuData, MegaMenuPayload } from "../types/megamenu";
import type { PopupData, PopupPayload } from "../types/popup";
import type {
  McpData,
  RecaptchaField,
  RecaptchaSaveResult,
  SettingsData,
  SmoothScrollValues,
  SystemData,
} from "../types/manager";
import type {
  FormEntryData,
  FormEntryDetail,
  FormExport,
  FormListData,
  FormPayload,
} from "../types/forms";

import type {
  ChangelogData, ChangelogParams
} from "../types/changelog";
import type { ReviewStatePayload } from "../types/review";

const NAMESPACE = "/rtmkit/v1";

export interface AiProviderModel {
  value: string;
  label: string;
}

export interface AiProviderInfo {
  label: string;
  default_model: string;
  models: AiProviderModel[];
}

export interface AiSettingsData {
  enabled: boolean;
  provider: string;
  model: string;
  hasApiKey: boolean;
  maskedApiKey: string;
  allowEdit: boolean;
  providers: Record<string, AiProviderInfo>;
}

export interface AiSettingsPayload {
  enabled?: boolean;
  provider?: string;
  model?: string;
  apiKey?: string;
  clearApiKey?: boolean;
  allowEdit?: boolean;
}

export const getAiSettings = (): Promise<AiSettingsData> =>
  apiFetch({ path: `${NAMESPACE}/ai/settings` });

export const saveAiSettings = (
  data: AiSettingsPayload,
): Promise<AiSettingsData> =>
  apiFetch({
    path: `${NAMESPACE}/ai/settings`,
    method: "POST",
    data,
  });

export const testAiConnection = (data: {
  provider: string;
  model: string;
  apiKey?: string;
}): Promise<{ ok: boolean; provider: string; model: string; reply: string }> =>
  apiFetch({
    path: `${NAMESPACE}/ai/test`,
    method: "POST",
    data,
  });

export const getDashboard = (): Promise<DashboardData> =>
  apiFetch({ path: `${NAMESPACE}/dashboard` });

export const getWidgets = (): Promise<FeatureList> =>
  apiFetch({ path: `${NAMESPACE}/widgets` });

export const saveWidgets = (
  items: FeatureStatusMap,
): Promise<{ items: FeatureStatusMap }> =>
  apiFetch({ path: `${NAMESPACE}/widgets`, method: "POST", data: { items } });

export const getExtensions = (): Promise<FeatureList> =>
  apiFetch({ path: `${NAMESPACE}/extensions` });

export const saveExtensions = (
  items: FeatureStatusMap,
): Promise<{ items: FeatureStatusMap }> =>
  apiFetch({
    path: `${NAMESPACE}/extensions`,
    method: "POST",
    data: { items },
  });

export const getTemplateKits = (): Promise<TemplateKitData> =>
  apiFetch({ path: `${NAMESPACE}/templatekits` });

export const installTemplateKit = (id: string): Promise<{ hash: string }> =>
  apiFetch({
    path: `${NAMESPACE}/templatekits/install`,
    method: "POST",
    data: { id },
  });

export const uploadTemplateKit = (file: File): Promise<{ hash: string }> => {
  const body = new FormData();
  body.append("file", file);
  return apiFetch({
    path: `${NAMESPACE}/templatekits/upload`,
    method: "POST",
    body,
  });
};

export const getTemplateKit = (hash: string): Promise<KitDetail> =>
  apiFetch({
    path: `${NAMESPACE}/templatekits/kit?hash=${encodeURIComponent(hash)}`,
  });

export const importKitTemplate = (
  hash: string,
  index: number,
  asPage: boolean,
  images: boolean,
): Promise<KitTemplate> =>
  apiFetch({
    path: `${NAMESPACE}/templatekits/import`,
    method: "POST",
    data: { hash, index, asPage, images },
  });

export const deleteKitTemplate = (
  hash: string,
  id: number,
): Promise<{ deleted: number }> =>
  apiFetch({
    path: `${NAMESPACE}/templatekits/template/delete`,
    method: "POST",
    data: { hash, id },
  });

export const deleteTemplateKit = (hash: string): Promise<{ deleted: string }> =>
  apiFetch({
    path: `${NAMESPACE}/templatekits/delete`,
    method: "POST",
    data: { hash },
  });

export const saveGlobalKit = (kit: number): Promise<{ activeKit: number }> =>
  apiFetch({
    path: `${NAMESPACE}/templatekits/global`,
    method: "POST",
    data: { kit },
  });

export const clearCache = (): Promise<{ message?: string }> =>
  apiFetch({ path: `${NAMESPACE}/cache/clear`, method: "POST" });

export const getThemeBuilder = (page: string): Promise<ThemeBuilderData> =>
  apiFetch({
    path: `${NAMESPACE}/themebuilder?page=${encodeURIComponent(page)}`,
  });

export const saveThemeBuilder = (
  page: string,
  data: ThemeBuilderPayload,
): Promise<ThemeBuilderData> =>
  apiFetch({
    path: `${NAMESPACE}/themebuilder/save`,
    method: "POST",
    data: { ...data, page },
  });

export const setThemeBuilderActive = (
  id: number,
  active: boolean,
): Promise<{ id: number; active: boolean }> =>
  apiFetch({
    path: `${NAMESPACE}/themebuilder/active`,
    method: "POST",
    data: { id, active },
  });

export const bulkThemeBuilder = (
  page: string,
  action: PostBulkAction,
  ids: number[],
): Promise<ThemeBuilderData> =>
  apiFetch({
    path: `${NAMESPACE}/themebuilder/bulk`,
    method: "POST",
    data: { page, action, ids },
  });

export const lookupThemeBuilder = (kind: string): Promise<LookupOption[]> =>
  apiFetch({
    path: `${NAMESPACE}/themebuilder/lookup?kind=${encodeURIComponent(kind)}`,
  });

export const getForms = (): Promise<FormListData> =>
  apiFetch({ path: `${NAMESPACE}/forms` });

export const saveForm = (data: FormPayload): Promise<FormListData> =>
  apiFetch({ path: `${NAMESPACE}/forms/save`, method: "POST", data });

export const bulkForms = (
  action: PostBulkAction,
  ids: number[],
): Promise<FormListData> =>
  apiFetch({
    path: `${NAMESPACE}/forms/bulk`,
    method: "POST",
    data: { action, ids },
  });

export const exportFormEntries = (id: number): Promise<FormExport> =>
  apiFetch({ path: `${NAMESPACE}/forms/${id}/export` });

export const getFormEntries = (): Promise<FormEntryData> =>
  apiFetch({ path: `${NAMESPACE}/forms/entries` });

export const getFormEntry = (id: number): Promise<FormEntryDetail> =>
  apiFetch({ path: `${NAMESPACE}/forms/entries/${id}` });

export const exportAllFormEntries = (formId = 0): Promise<FormExport> =>
  apiFetch({
    path: `${NAMESPACE}/forms/entries/export${formId ? `?form=${formId}` : ""}`,
  });

export const markFormEntryRead = (
  id: number,
  read = true,
): Promise<{ id: number; read: boolean }> =>
  apiFetch({
    path: `${NAMESPACE}/forms/entries/${id}/read`,
    method: "POST",
    data: { read },
  });

export const bulkFormEntries = (
  action: PostBulkAction,
  ids: number[],
): Promise<FormEntryData> =>
  apiFetch({
    path: `${NAMESPACE}/forms/entries/bulk`,
    method: "POST",
    data: { action, ids },
  });

export const getMegaMenus = (): Promise<MegaMenuData> =>
  apiFetch({ path: `${NAMESPACE}/megamenu` });

export const saveMegaMenu = (data: MegaMenuPayload): Promise<MegaMenuData> =>
  apiFetch({ path: `${NAMESPACE}/megamenu/save`, method: "POST", data });

export const bulkMegaMenus = (
  action: PostBulkAction,
  ids: number[],
): Promise<MegaMenuData> =>
  apiFetch({
    path: `${NAMESPACE}/megamenu/bulk`,
    method: "POST",
    data: { action, ids },
  });

export const getPopups = (): Promise<PopupData> =>
  apiFetch({ path: `${NAMESPACE}/popups` });

export const savePopup = (data: PopupPayload): Promise<PopupData> =>
  apiFetch({ path: `${NAMESPACE}/popups/save`, method: "POST", data });

export const bulkPopups = (
  action: PostBulkAction,
  ids: number[],
): Promise<PopupData> =>
  apiFetch({
    path: `${NAMESPACE}/popups/bulk`,
    method: "POST",
    data: { action, ids },
  });

export const getSettings = (): Promise<SettingsData> =>
  apiFetch({ path: `${NAMESPACE}/settings` });

export const saveRecaptchaKey = (
  field: RecaptchaField,
  value: string,
): Promise<RecaptchaSaveResult> =>
  apiFetch({
    path: `${NAMESPACE}/settings/recaptcha`,
    method: "POST",
    data: { field, value },
  });

export const saveSmoothScroll = (
  values: SmoothScrollValues,
): Promise<SmoothScrollValues> =>
  apiFetch({
    path: `${NAMESPACE}/settings/smooth-scroll`,
    method: "POST",
    data: { values },
  });

export const getSystemInfo = (): Promise<SystemData> =>
  apiFetch({ path: `${NAMESPACE}/system` });

export const getMcp = (): Promise<McpData> =>
  apiFetch({ path: `${NAMESPACE}/mcp` });

export const saveMcpWrite = (enabled: boolean): Promise<McpData> =>
  apiFetch({
    path: `${NAMESPACE}/mcp/write`,
    method: "POST",
    data: { enabled },
  });

export const createMcpToken = (name: string): Promise<McpData> =>
  apiFetch({ path: `${NAMESPACE}/mcp/token`, method: "POST", data: { name } });

export const revokeMcpGrant = (grant: string): Promise<McpData> =>
  apiFetch({
    path: `${NAMESPACE}/mcp/revoke`,
    method: "POST",
    data: { grant },
  });

export const createMcpClient = (
  name: string,
  redirectUri: string,
): Promise<McpData> =>
  apiFetch({
    path: `${NAMESPACE}/mcp/client`,
    method: "POST",
    data: { name, redirectUri },
  });

export const deleteMcpClient = (client: string): Promise<McpData> =>
  apiFetch({
    path: `${NAMESPACE}/mcp/client/delete`,
    method: "POST",
    data: { client },
  });

export const getChangelog = (
  params: ChangelogParams = {},
): Promise<ChangelogData> => {
  const query = new URLSearchParams();
  if (params.version) query.set("version", params.version);
  if (params.limit) query.set("limit", String(params.limit));

  const qs = query.toString();

  return apiFetch({
    path: `${NAMESPACE}/changelog${qs ? `?${qs}` : ""}`,
  });
};

export const saveReviewState = (
  payload: ReviewStatePayload,
  endpoint?: string,
): Promise<unknown> =>
  apiFetch({
    path: endpoint || `${NAMESPACE}/review`,
    method: "POST",
    data: payload,
  });
