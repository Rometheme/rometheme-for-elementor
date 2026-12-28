interface ElementorNode {
  id?: string;
  elements?: ElementorNode[];
  [key: string]: unknown;
}

interface ElementorWindow extends Window {
  elementor?: {
    loaded?: boolean;
    elementsModel?: unknown;
  };
  elementorCommon?: { helpers?: { getUniqueId?: () => string } };
  $e?: { run: (command: string, args?: Record<string, unknown>) => unknown };
  rkitLO?: { modelOps?: { at?: number } };
}

const editor = () => window as ElementorWindow;

const fallbackId = () => Math.random().toString(16).slice(2, 9);

const withFreshIds = (nodes: ElementorNode[], makeId: () => string): ElementorNode[] =>
  nodes.map((node) => ({
    ...node,
    id: makeId(),
    elements: Array.isArray(node.elements) ? withFreshIds(node.elements, makeId) : node.elements,
  }));

export function isElementorReady(): boolean {
  const win = editor();
  return Boolean(win.elementor?.loaded && win.$e && win.elementor.elementsModel);
}

export function insertElementorContent(content: unknown[]): void {
  const win = editor();
  if (!win.$e || !win.elementor) throw new Error('Elementor is not ready');
  const makeId = () => win.elementorCommon?.helpers?.getUniqueId?.() ?? fallbackId();
  const at = win.rkitLO?.modelOps?.at;
  win.$e.run('document/elements/import', {
    model: win.elementor.elementsModel,
    data: { content: withFreshIds(content as ElementorNode[], makeId) },
    options: typeof at === 'number' ? { at } : {},
  });
  if (win.rkitLO) win.rkitLO.modelOps = {};
}

export function whenElementorReady(callback: () => void): () => void {
  if (isElementorReady()) {
    callback();
    return () => undefined;
  }
  const timer = window.setInterval(() => {
    if (!isElementorReady()) return;
    window.clearInterval(timer);
    callback();
  }, 300);
  return () => window.clearInterval(timer);
}
