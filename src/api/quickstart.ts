import type { LayoutTemplate, QuickStartConfig } from '../types/quickstart';

const ajaxUrl = (config: QuickStartConfig, params: Record<string, string>) =>
  `${config.ajaxUrl}?${new URLSearchParams(params).toString()}`;

export async function getLayoutLibrary(config: QuickStartConfig): Promise<LayoutTemplate[]> {
  const response = await fetch(ajaxUrl(config, { action: 'rtmkit_fetch_layout_lib', wpnonce: config.templateNonce }), {
    credentials: 'same-origin',
  });
  const json = await response.json();
  const list = json?.template ?? [];
  return (Array.isArray(list) ? list : Object.values(list)) as LayoutTemplate[];
}

export async function getLayoutContent(config: QuickStartConfig, id: number): Promise<unknown[]> {
  const response = await fetch(
    ajaxUrl(config, { action: 'rtmkit_fetch_layout_lib', wpnonce: config.templateNonce, id: String(id) }),
    { credentials: 'same-origin' }
  );
  const json = await response.json();
  if (!Array.isArray(json?.content)) throw new Error('Template content is empty');
  return json.content;
}

export async function getSavedTemplateContent(config: QuickStartConfig, id: number): Promise<unknown[]> {
  const body = new URLSearchParams({ action: 'rtmkit_get_template_content', template: String(id), wpnonce: config.templateNonce });
  const response = await fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
  const json = await response.json();
  if (!json?.success || !Array.isArray(json?.data?.content)) throw new Error('Template content is empty');
  return json.data.content;
}
