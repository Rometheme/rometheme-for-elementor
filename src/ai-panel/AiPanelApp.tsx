import { useEffect, useRef, useState } from '../wp';
import {
  countTree,
  detectSelectionFromElementor,
  readLivePageStructure,
  subscribeElementorSelection,
  triggerCleanEditorReload,
} from './elementorBridge';
import type {
  AiChatResponse,
  AiModelCapabilities,
  ChatMessage,
  PageNode,
  PendingAttachment,
  RtmkitAiConfig,
  SelectedElement,
} from './types';

interface AiPanelAppProps {
  config: RtmkitAiConfig;
}

/* ----------------------------------------------------- Minimal Line SVG Icons */

const IconSparkle = ({ size = 15 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z" />
    <path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z" />
  </svg>
);

const IconBot = ({ size = 18 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <rect x="4" y="8" width="16" height="12" rx="3" />
    <path d="M12 4v4" />
    <circle cx="12" cy="3" r="1" />
    <circle cx="9" cy="14" r="1" fill="currentColor" />
    <circle cx="15" cy="14" r="1" fill="currentColor" />
  </svg>
);

const IconTarget = ({ size = 14 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <circle cx="12" cy="12" r="8" />
    <circle cx="12" cy="12" r="3" />
    <path d="M12 2v3M12 19v3M2 12h3M19 12h3" />
  </svg>
);

const IconDoc = ({ size = 13 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
    <polyline points="14 2 14 8 20 8" />
  </svg>
);

const IconSearch = () => (
  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <circle cx="11" cy="11" r="7" />
    <line x1="21" y1="21" x2="16.65" y2="16.65" />
  </svg>
);

const IconEdit = () => (
  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <path d="M12 20h9" />
    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z" />
  </svg>
);

const IconPalette = () => (
  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <circle cx="13.5" cy="6.5" r=".5" fill="currentColor" />
    <circle cx="17.5" cy="10.5" r=".5" fill="currentColor" />
    <circle cx="8.5" cy="7.5" r=".5" fill="currentColor" />
    <circle cx="6.5" cy="12.5" r=".5" fill="currentColor" />
    <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.9 0 1.6-.7 1.6-1.6 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.7-1.6 1.6-1.6H16c3.3 0 6-2.7 6-6 0-4.9-4.5-8.6-10-8.6z" />
  </svg>
);

const IconImage = ({ size = 14 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <rect x="3" y="3" width="18" height="18" rx="2" />
    <circle cx="8.5" cy="8.5" r="1.5" />
    <polyline points="21 15 16 10 5 21" />
  </svg>
);

const IconPaperclip = ({ size = 14 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48" />
  </svg>
);

const IconWand = ({ size = 14 }: { size?: number }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <path d="M15 4V2M15 16v-2M8 9h2M20 9h2M17.8 11.8L19 13M17.8 6.2L19 5M3 21l9-9M12.2 6.2L11 5" />
  </svg>
);

const IconGear = () => (
  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <circle cx="12" cy="12" r="3" />
    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
  </svg>
);

const IconClose = () => (
  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round">
    <line x1="18" y1="6" x2="6" y2="18" />
    <line x1="6" y1="6" x2="18" y2="18" />
  </svg>
);

const IconMobile = () => (
  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <rect x="6" y="2" width="12" height="20" rx="2" />
    <line x1="12" y1="18" x2="12.01" y2="18" />
  </svg>
);

const IconZap = () => (
  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
  </svg>
);

const UNIFIED_CHIPS = [
  {
    key: 'analyze',
    label: 'Analyze Page',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconSearch />,
    prompt: 'Analyze this page structure and suggest layout improvements.',
  },
  {
    key: 'inspect',
    label: 'Inspect Selected',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconTarget size={13} />,
    prompt: 'Inspect the currently selected block and check its settings, spacing, and styling.',
  },
  {
    key: 'copy',
    label: 'Improve Copy',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconEdit />,
    prompt: 'Improve the copywriting and headline on the currently selected widget to be clearer and more persuasive.',
  },
  {
    key: 'design',
    label: 'Design Tips',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconPalette />,
    prompt: 'Recommend design, typography, and color improvements matching the active Global Kit.',
  },
  {
    key: 'rewrite_all',
    label: 'Rewrite All Copy',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconSparkle size={13} />,
    prompt: 'Rewrite and polish all copywriting across this entire page to sound modern, clear, and high-converting.',
  },
  {
    key: 'gen_img',
    label: 'Generate Image',
    requires: 'image_generation' as keyof AiModelCapabilities,
    icon: <IconImage size={13} />,
    prompt: 'Generate a high-resolution modern image that fits the currently selected block and apply it.',
  },
  {
    key: 'mobile',
    label: 'Mobile Check',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconMobile />,
    prompt: 'Check mobile responsiveness issues on this page.',
  },
  {
    key: 'optimize',
    label: 'Optimize Layout',
    requires: 'text' as keyof AiModelCapabilities,
    icon: <IconZap />,
    prompt: 'Suggest ways to simplify and optimize this page structure for better performance and clarity.',
  },
];

const WELCOME_MESSAGE: ChatMessage = {
  id: 'welcome',
  role: 'assistant',
  content:
    "Hi! Click any widget or container on the Elementor canvas to select a target block, or ask directly about this active page's structure.",
};

function uid(): string {
  return Math.random().toString(36).slice(2, 10);
}

export default function AiPanelApp({ config }: AiPanelAppProps) {
  const storageKey = `rtmkit_ai_state_${config.postId || 0}`;

  const [open, setOpen] = useState(false) as [
    boolean,
    (next: boolean | ((p: boolean) => boolean)) => void,
  ];
  const [viewMode, setViewMode] = useState('full' as 'full' | 'tree') as [
    'full' | 'tree',
    (next: 'full' | 'tree') => void,
  ];
  const [selected, setSelected] = useState(null as SelectedElement | null) as [
    SelectedElement | null,
    (next: SelectedElement | null) => void,
  ];
  const [tree, setTree] = useState(null as PageNode[] | null) as [
    PageNode[] | null,
    (next: PageNode[] | null) => void,
  ];
  const [messages, setMessages] = useState([WELCOME_MESSAGE] as ChatMessage[]) as [
    ChatMessage[],
    (next: ChatMessage[] | ((prev: ChatMessage[]) => ChatMessage[])) => void,
  ];
  const [input, setInput] = useState('') as [string, (next: string) => void];
  const [busy, setBusy] = useState(false) as [boolean, (next: boolean) => void];
  const [attachments, setAttachments] = useState([] as PendingAttachment[]) as [
    PendingAttachment[],
    (next: PendingAttachment[] | ((prev: PendingAttachment[]) => PendingAttachment[])) => void,
  ];

  const bodyRef = useRef(null as HTMLDivElement | null);
  const imgInputRef = useRef(null as HTMLInputElement | null);
  const fileInputRef = useRef(null as HTMLInputElement | null);

  const caps: AiModelCapabilities = {
    text: true,
    vision: !!config.capabilities?.vision,
    image_generation: !!config.capabilities?.image_generation,
    files: !!config.capabilities?.files,
  };

  const capList = ['Text'];
  if (caps.vision) capList.push('Vision');
  if (caps.image_generation) capList.push('Image Gen');
  if (caps.files) capList.push('Files');
  const capTooltip = `Capabilities: ${capList.join(', ')}`;

  const handleFilesSelected = (fileList: FileList | null, asImage: boolean) => {
    if (!fileList || fileList.length === 0) return;
    Array.from(fileList)
      .slice(0, Math.max(0, 3 - attachments.length))
      .forEach((file) => {
        if (file.size > 4 * 1024 * 1024) {
          setMessages((prev) => [
            ...prev,
            {
              id: uid(),
              role: 'error',
              content: `File "${file.name}" is too large (max 4 MB).`,
            },
          ]);
          return;
        }
        const reader = new FileReader();
        reader.onload = () => {
          const result = typeof reader.result === 'string' ? reader.result : '';
          if (!result) return;
          setAttachments((prev) => [
            ...prev.slice(0, 2),
            {
              id: uid(),
              name: file.name,
              mime_type: file.type || (asImage ? 'image/png' : 'text/plain'),
              data_base64: result,
              preview_url: asImage ? result : undefined,
              is_image: asImage,
            },
          ]);
        };
        reader.readAsDataURL(file);
      });
  };

  useEffect(() => {
    try {
      const raw = sessionStorage.getItem(storageKey);
      if (raw) {
        sessionStorage.removeItem(storageKey);
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed?.messages) && parsed.messages.length > 0) {
          setMessages(parsed.messages);
        }
        if (parsed?.reopen) {
          setOpen(true);
        }
      }
    } catch {
      // Ignore storage errors.
    }
  }, [storageKey]);

  useEffect(() => {
    setTree(readLivePageStructure());
    const unsubscribe = subscribeElementorSelection((next) => {
      setSelected(next);
      setTree(readLivePageStructure());
    });
    return unsubscribe;
  }, []);

  useEffect(() => {
    if (bodyRef.current) {
      bodyRef.current.scrollTop = bodyRef.current.scrollHeight;
    }
  }, [messages, busy, open]);

  const toggleOpen = () => {
    setOpen((prev) => {
      const next = !prev;
      if (next) {
        const liveSel = detectSelectionFromElementor();
        if (liveSel) setSelected(liveSel);
        setTree(readLivePageStructure());
      }
      return next;
    });
  };

  const sendPrompt = async (overridePrompt?: string) => {
    if (busy) return;
    const text = (overridePrompt !== undefined ? overridePrompt : input).trim();
    if (!text && attachments.length === 0) return;
    const effectivePrompt = text || 'Analyze the attached file/image and suggest how to apply it to this page.';

    const currentSelection = detectSelectionFromElementor() || selected;
    const liveTree = readLivePageStructure();
    const pendingAtts = attachments.slice();
    setSelected(currentSelection);
    setTree(liveTree);
    setInput('');
    setAttachments([]);

    const userMsg: ChatMessage = {
      id: uid(),
      role: 'user',
      content: effectivePrompt,
      attachmentNames: pendingAtts.length > 0 ? pendingAtts.map((a) => a.name) : undefined,
    };

    const historyPayload = messages
      .filter((m) => m.role === 'user' || m.role === 'assistant')
      .slice(-6)
      .map((m) => ({ role: m.role, content: m.content }));

    setMessages((prev) => [...prev, userMsg]);
    setBusy(true);

    try {
      const res = await fetch(config.chatEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': config.nonce,
        },
        body: JSON.stringify({
          post_id: config.postId,
          prompt: effectivePrompt,
          selected_element: currentSelection,
          page_structure: liveTree,
          attachments: pendingAtts.map((a) => ({
            name: a.name,
            mime_type: a.mime_type,
            data_base64: a.data_base64,
          })),
          history: historyPayload,
        }),
      });

      const data: AiChatResponse = await res.json();
      if (!res.ok) {
        throw new Error(data?.message || `HTTP ${res.status}`);
      }

      const assistantMsg: ChatMessage = {
        id: uid(),
        role: 'assistant',
        content: data.reply || '(No response)',
        generatedImages: Array.isArray(data.generated_images)
          ? data.generated_images
          : undefined,
        appliedCount: data.refresh_required
          ? data.applied_actions?.length || 1
          : 0,
        actionErrors: Array.isArray(data.action_errors)
          ? data.action_errors
          : undefined,
      };

      setMessages((prev) => {
        const nextList = [...prev, assistantMsg];
        if (data.refresh_required) {
          try {
            sessionStorage.setItem(
              storageKey,
              JSON.stringify({ reopen: true, messages: nextList.slice(-10) }),
            );
          } catch {
            // Ignore storage errors.
          }
        }
        return nextList;
      });

      if (data.refresh_required) {
        setTimeout(triggerCleanEditorReload, 900);
      }
    } catch (err) {
      setMessages((prev) => [
        ...prev,
        {
          id: uid(),
          role: 'error',
          content: `Error: ${err instanceof Error ? err.message : String(err)}`,
        },
      ]);
    } finally {
      setBusy(false);
    }
  };

  const renderTree = (nodes: PageNode[], depth = 0): any[] => {
    const items: any[] = [];
    nodes.forEach((n) => {
      const isSel = selected?.id === n.id;
      const label =
        (n.widget || n.elType) +
        (n.title ? ` — ${n.title.slice(0, 24)}` : '') +
        ` #${n.id}`;

      items.push(
        <div
          key={n.id}
          className={`rtm-ai-tree-item${isSel ? ' is-selected' : ''}`}
          style={{ paddingLeft: `${6 + depth * 12}px` }}
          onClick={() =>
            setSelected({
              id: n.id,
              elType: n.elType,
              widgetType: n.widget || null,
              title: n.title || null,
              settings: {},
            })
          }
        >
          {(n.elType === 'widget' ? '◆ ' : '▸ ') + label}
        </div>,
      );

      if (n.children && n.children.length > 0) {
        items.push(...renderTree(n.children, depth + 1));
      }
    });
    return items;
  };

  const counts = countTree(tree);
  const selectedLabel = selected
    ? selected.widgetType || selected.elType
    : null;
  const thinkingLabel = selected
    ? `Thinking & inspecting ${selectedLabel}...`
    : 'Thinking & analyzing active page...';
  const showStarterChips = messages.length <= 1;

  return (
    <>
      <button
        type="button"
        className="rtm-ai-fab"
        onClick={toggleOpen}
        aria-expanded={open}
      >
        <span className="rtm-ai-dot" />
        <span>RTMKit AI</span>
        <span className="rtm-ai-teal">
          <IconSparkle size={15} />
        </span>
      </button>

      {open && (
        <div
          className="rtm-ai-drawer"
          role="dialog"
          aria-label="RTMKit AI Assistant"
        >
          {/* Header */}
          <div className="rtm-ai-header">
            <div className="rtm-ai-header-left">
              <span className="rtm-ai-header-title">RTMKit AI Assistant</span>
              <span className="rtm-ai-teal">
                <IconSparkle size={14} />
              </span>
              <span className="rtm-ai-model-pill" title={capTooltip}>
                {config.model || config.provider || 'AI'}
              </span>
            </div>
            <div className="rtm-ai-header-actions">
              <a
                className="rtm-ai-icon-btn"
                href={config.settingsUrl}
                target="_blank"
                rel="noopener noreferrer"
                title="AI Settings"
              >
                <IconGear />
              </a>
              <button
                type="button"
                className="rtm-ai-icon-btn"
                title="Close"
                onClick={() => setOpen(false)}
              >
                <IconClose />
              </button>
            </div>
          </div>

          {/* Scope Bar */}
          <div className="rtm-ai-scope-bar">
            <div className="rtm-ai-scope-info">
              <span className="rtm-ai-scope-label">
                <IconDoc />
                <span>
                  {selected
                    ? `Scope: ${selectedLabel} (#${selected.id})`
                    : `Scope: Full Page (#${config.postId})`}
                </span>
              </span>
              <span className="rtm-ai-page-meta">
                <span className="rtm-ai-green-dot" />
                <span>
                  {tree
                    ? `Active: #${config.postId} · ${counts.containers} containers, ${counts.widgets} widgets`
                    : `Active: #${config.postId}`}
                </span>
              </span>
            </div>

            <div className="rtm-ai-segmented">
              <button
                type="button"
                className={`rtm-ai-seg-btn${viewMode === 'full' ? ' is-active' : ''}`}
                onClick={() => {
                  setViewMode('full');
                  setSelected(null);
                }}
              >
                Full Page
              </button>
              <button
                type="button"
                className={`rtm-ai-seg-btn${viewMode === 'tree' ? ' is-active' : ''}`}
                onClick={() => {
                  setTree(readLivePageStructure());
                  setViewMode(viewMode === 'tree' ? 'full' : 'tree');
                }}
              >
                Page Tree
              </button>
            </div>
          </div>

          {/* Main Chat Body */}
          <div className="rtm-ai-body" ref={bodyRef}>
            {!config.hasApiKey && (
              <div className="rtm-ai-banner">
                API Key is not configured yet. Open{' '}
                <a
                  href={config.settingsUrl}
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  RTMKit &rarr; Settings &rarr; Integrations
                </a>{' '}
                to add your Gemini, OpenAI, or Claude API key.
              </div>
            )}

            {viewMode === 'tree' && tree && (
              <div className="rtm-ai-tree">{renderTree(tree)}</div>
            )}

            <div className="rtm-ai-messages">
              {messages.map((m) => (
                <div key={m.id} className={`rtm-ai-msg-row ${m.role}`}>
                  {m.role !== 'user' && (
                    <span className="rtm-ai-bot-icon">
                      <IconBot />
                    </span>
                  )}
                  <div className={`rtm-ai-msg ${m.role}`}>
                    <div>{m.content}</div>
                    {m.attachmentNames && m.attachmentNames.length > 0 && (
                      <div className="rtm-ai-user-atts">
                        Attached: {m.attachmentNames.join(', ')}
                      </div>
                    )}
                    {m.generatedImages &&
                      m.generatedImages.map((img, i) => (
                        <div key={`${img.id}-${i}`} className="rtm-ai-img-card">
                          <img src={img.url} alt={img.prompt || ''} />
                          <div className="rtm-ai-img-meta">
                            Saved to Media Library (ID #{img.id})
                            {img.applied_to ? ` · Applied to #${img.applied_to}` : ''}
                          </div>
                        </div>
                      ))}
                    {m.appliedCount && m.appliedCount > 0 ? (
                      <div className="rtm-ai-applied-note">
                        ✓ Applied {m.appliedCount} change(s) — reloading editor
                        automatically...
                      </div>
                    ) : null}
                    {m.actionErrors && m.actionErrors.length > 0 && (
                      <div className="rtm-ai-warn-note">
                        Warning: {m.actionErrors.join('; ')}
                      </div>
                    )}
                  </div>
                </div>
              ))}

              {showStarterChips && !busy && (
                <div className="rtm-ai-chips-group">
                  {UNIFIED_CHIPS.filter((c) => caps[c.requires]).map((c) => (
                    <button
                      key={c.key}
                      type="button"
                      className="rtm-ai-chip"
                      disabled={busy}
                      onClick={() => sendPrompt(c.prompt)}
                    >
                      {c.icon}
                      <span>{c.label}</span>
                    </button>
                  ))}
                </div>
              )}

              {busy && (
                <div className="rtm-ai-msg-row assistant">
                  <span className="rtm-ai-bot-icon is-thinking">
                    <IconBot />
                  </span>
                  <div className="rtm-ai-msg assistant">
                    <div className="rtm-ai-thinking-bubble">
                      <span>{thinkingLabel}</span>
                      <span className="rtm-ai-dots">
                        <span />
                        <span />
                        <span />
                      </span>
                    </div>
                  </div>
                </div>
              )}
            </div>
          </div>

          {/* Docked Target Block + Composer */}
          <div className="rtm-ai-dock">
            <div
              className={`rtm-ai-target-strip${selected ? ' has-selection' : ''}`}
            >
              <div className="rtm-ai-target-left">
                <span className="rtm-ai-target-icon">
                  <IconTarget size={14} />
                </span>
                {selected ? (
                  <span>
                    <strong>Target Block:</strong> {selectedLabel}{' '}
                    <small style={{ opacity: 0.75 }}>#{selected.id}</small>
                  </span>
                ) : (
                  <span>
                    <strong>Target Block:</strong> No block selected — Click an
                    element on canvas
                  </span>
                )}
              </div>
              {selected && (
                <button
                  type="button"
                  className="rtm-ai-clear-link"
                  onClick={() => setSelected(null)}
                >
                  Clear
                </button>
              )}
            </div>

            <div className="rtm-ai-composer">
              {attachments.length > 0 && (
                <div className="rtm-ai-attachments">
                  {attachments.map((att) => (
                    <span key={att.id} className="rtm-ai-att-chip">
                      {att.preview_url && <img src={att.preview_url} alt="" />}
                      <span title={att.name}>{att.name}</span>
                      <button
                        type="button"
                        aria-label="Remove attachment"
                        onClick={() =>
                          setAttachments((prev) =>
                            prev.filter((item) => item.id !== att.id),
                          )
                        }
                      >
                        &times;
                      </button>
                    </span>
                  ))}
                </div>
              )}

              {caps.vision && (
                <input
                  ref={imgInputRef}
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/gif"
                  style={{ display: 'none' }}
                  onChange={(e: any) => {
                    handleFilesSelected(e.target.files, true);
                    e.target.value = '';
                  }}
                />
              )}
              {caps.files && (
                <input
                  ref={fileInputRef}
                  type="file"
                  accept=".pdf,.txt,.md,.json,.csv"
                  style={{ display: 'none' }}
                  onChange={(e: any) => {
                    handleFilesSelected(e.target.files, false);
                    e.target.value = '';
                  }}
                />
              )}

              <textarea
                className="rtm-ai-input"
                rows={1}
                value={input}
                disabled={busy}
                placeholder="Ask AI or edit the selected block..."
                onChange={(e: any) => setInput(e.target.value)}
                onKeyDown={(e: any) => {
                  if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendPrompt();
                  }
                }}
              />
              <div className="rtm-ai-composer-bar">
                <div className="rtm-ai-composer-tools">
                  {caps.files && (
                    <button
                      type="button"
                      className="rtm-ai-tool-btn"
                      title="Attach File (PDF, TXT, MD, JSON, CSV)"
                      disabled={busy || attachments.length >= 3}
                      onClick={() => fileInputRef.current?.click()}
                    >
                      <IconPaperclip />
                    </button>
                  )}
                  {caps.vision && (
                    <button
                      type="button"
                      className="rtm-ai-tool-btn"
                      title="Attach Reference Image (Vision)"
                      disabled={busy || attachments.length >= 3}
                      onClick={() => imgInputRef.current?.click()}
                    >
                      <IconImage />
                    </button>
                  )}
                  {caps.image_generation && (
                    <button
                      type="button"
                      className="rtm-ai-tool-btn"
                      title="Generate AI Image"
                      disabled={busy}
                      onClick={() =>
                        setInput(
                          'Generate a high-resolution modern image for the selected block: ',
                        )
                      }
                    >
                      <IconWand />
                    </button>
                  )}
                  <button
                    type="button"
                    className="rtm-ai-tool-btn"
                    title="Rewrite All Page Copy"
                    disabled={busy}
                    onClick={() =>
                      sendPrompt(
                        'Rewrite and polish all copywriting across this entire page to sound modern, clear, and high-converting.',
                      )
                    }
                  >
                    <IconSparkle size={14} />
                  </button>
                </div>

                <button
                  type="button"
                  className="rtm-ai-send"
                  disabled={busy || (!input.trim() && attachments.length === 0)}
                  onClick={() => sendPrompt()}
                >
                  <svg
                    width="13"
                    height="13"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2.2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                  >
                    <line x1="22" y1="2" x2="11" y2="13" />
                    <polygon points="22 2 15 22 11 13 2 9 22 2" />
                  </svg>
                  <span>Send</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
