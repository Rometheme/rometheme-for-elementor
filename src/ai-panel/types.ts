export interface AiModelCapabilities {
  text: boolean;
  vision: boolean;
  image_generation: boolean;
  files: boolean;
}

export interface PendingAttachment {
  id: string;
  name: string;
  mime_type: string;
  data_base64: string;
  preview_url?: string;
  is_image: boolean;
}

export interface RtmkitAiConfig {
  postId: number;
  chatEndpoint: string;
  nonce: string;
  hasApiKey: boolean;
  provider: string;
  model: string;
  allowEdit: boolean;
  capabilities?: AiModelCapabilities;
  settingsUrl: string;
}

export interface SelectedElement {
  id: string;
  elType: string;
  widgetType: string | null;
  title: string | null;
  settings: Record<string, any>;
}

export interface PageNode {
  id: string;
  elType: string;
  widget?: string;
  title?: string;
  children?: PageNode[];
}

export interface GeneratedImage {
  id: number;
  url: string;
  prompt?: string;
  applied_to?: string | null;
}

export interface ChatMessage {
  id: string;
  role: 'user' | 'assistant' | 'error';
  content: string;
  tip?: string;
  attachmentNames?: string[];
  generatedImages?: GeneratedImage[];
  appliedCount?: number;
  actionErrors?: string[];
}

export interface AiChatResponse {
  ok?: boolean;
  reply?: string;
  message?: string;
  applied_actions?: Array<{ type: string; result: any }>;
  action_errors?: string[];
  generated_images?: GeneratedImage[];
  refresh_required?: boolean;
  provider?: string;
  model?: string;
}

declare global {
  interface Window {
    RTMKitAI?: RtmkitAiConfig;
    elementor?: any;
    $e?: any;
    jQuery?: any;
  }
}
