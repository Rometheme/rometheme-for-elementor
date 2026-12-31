import type { PageNode, SelectedElement } from './types';

function compactNode(model: any): PageNode | null {
  if (!model) return null;
  const raw =
    typeof model.toJSON === 'function'
      ? model.toJSON({ remove: ['default'] })
      : model;
  if (!raw || !raw.elType) return null;

  const settings =
    raw.settings && typeof raw.settings.toJSON === 'function'
      ? raw.settings.toJSON({ remove: ['default'] })
      : raw.settings || {};

  const kids: PageNode[] = Array.isArray(raw.elements)
    ? (raw.elements.map(compactNode).filter(Boolean) as PageNode[])
    : raw.elements && typeof raw.elements.map === 'function'
      ? (raw.elements.map(compactNode).filter(Boolean) as PageNode[])
      : [];

  const item: PageNode = {
    id: String(raw.id || ''),
    elType: String(raw.elType),
  };
  if (raw.widgetType) item.widget = String(raw.widgetType);
  const title =
    settings._title ||
    settings.title ||
    settings.text ||
    settings.imagebox_title;
  if (title) item.title = String(title);
  if (kids.length > 0) item.children = kids;

  return item;
}

export function readLivePageStructure(): PageNode[] | null {
  try {
    const el = window.elementor;
    if (el && el.elements && typeof el.elements.toJSON === 'function') {
      const list = el.elements.toJSON({ remove: ['default'] });
      return Array.isArray(list)
        ? (list.map(compactNode).filter(Boolean) as PageNode[])
        : [];
    }
  } catch {
    // Fallback to server-side saved structure when Elementor model is unavailable.
  }
  return null;
}

export function countTree(nodes: PageNode[] | null): {
  containers: number;
  widgets: number;
} {
  let containers = 0;
  let widgets = 0;
  const walk = (arr: PageNode[] | undefined) => {
    (arr || []).forEach((n) => {
      if (n.elType === 'container' || n.elType === 'section') containers += 1;
      else if (n.elType === 'widget') widgets += 1;
      if (n.children) walk(n.children);
    });
  };
  walk(nodes || []);
  return { containers, widgets };
}

export function extractSelectedFromModel(model: any): SelectedElement | null {
  if (!model) return null;
  const id = typeof model.get === 'function' ? model.get('id') : model.id;
  const elType =
    typeof model.get === 'function' ? model.get('elType') : model.elType;
  const widgetType =
    typeof model.get === 'function'
      ? model.get('widgetType')
      : model.widgetType;
  const settingsModel =
    typeof model.get === 'function' ? model.get('settings') : model.settings;
  const rawSettings =
    settingsModel && typeof settingsModel.toJSON === 'function'
      ? settingsModel.toJSON({ remove: ['default'] })
      : settingsModel || {};

  const settings: Record<string, any> = {};
  Object.keys(rawSettings).forEach((k) => {
    const v = rawSettings[k];
    if (v === '' || v === null || v === undefined) return;
    if (typeof v === 'object' && !Array.isArray(v)) {
      if ('size' in v && v.size === '') return;
      if ('url' in v && v.url === '' && !v.id) return;
      if (
        'top' in v &&
        v.top === '' &&
        v.right === '' &&
        v.bottom === '' &&
        v.left === ''
      ) {
        return;
      }
    }
    settings[k] = v;
  });

  if (!id || !elType) return null;
  const title =
    settings._title ||
    settings.title ||
    settings.text ||
    settings.imagebox_title ||
    null;

  return {
    id: String(id),
    elType: String(elType),
    widgetType: widgetType ? String(widgetType) : null,
    title: title ? String(title) : null,
    settings,
  };
}

export function detectSelectionFromElementor(): SelectedElement | null {
  try {
    const el = window.elementor;
    if (
      el &&
      el.selection &&
      typeof el.selection.getElements === 'function'
    ) {
      const els = el.selection.getElements();
      if (Array.isArray(els) && els.length > 0 && els[0] && els[0].model) {
        return extractSelectedFromModel(els[0].model);
      }
    }
    if (el && typeof el.getPanelView === 'function') {
      const panel = el.getPanelView();
      const page =
        panel && typeof panel.getCurrentPageView === 'function'
          ? panel.getCurrentPageView()
          : null;
      if (page && page.model && page.model.get && page.model.get('elType')) {
        return extractSelectedFromModel(page.model);
      }
    }
  } catch {
    // Ignore transient editor states.
  }
  return null;
}

export function subscribeElementorSelection(
  onChange: (next: SelectedElement | null) => void,
): () => void {
  const boundHandlers: Array<() => void> = [];

  const attach = () => {
    const el = window.elementor;
    if (el && el.hooks) {
      ['widget', 'container', 'section', 'column'].forEach((kind) => {
        const hookName = `panel/open_editor/${kind}`;
        const cb = (_panel: any, model: any) => {
          onChange(extractSelectedFromModel(model));
        };
        el.hooks.addAction(hookName, cb);
        boundHandlers.push(() => {
          if (el.hooks && typeof el.hooks.removeAction === 'function') {
            el.hooks.removeAction(hookName, cb);
          }
        });
      });
    }

    const $e = window.$e;
    if ($e && $e.commands && typeof $e.commands.on === 'function') {
      const cb = (_component: any, command: string) => {
        if (
          command === 'document/elements/select' ||
          command === 'document/elements/deselect-all' ||
          command === 'panel/editor/open'
        ) {
          setTimeout(() => onChange(detectSelectionFromElementor()), 50);
        }
      };
      $e.commands.on('run:after', cb);
      boundHandlers.push(() => {
        if ($e.commands && typeof $e.commands.off === 'function') {
          $e.commands.off('run:after', cb);
        }
      });
    }
  };

  if (window.elementor) {
    attach();
  } else if (window.jQuery) {
    const onInit = () => attach();
    window.jQuery(window).on('elementor:init', onInit);
    boundHandlers.push(() => window.jQuery(window).off('elementor:init', onInit));
  }

  return () => {
    boundHandlers.forEach((fn) => {
      try {
        fn();
      } catch {
        // Ignore cleanup errors.
      }
    });
  };
}

export function triggerCleanEditorReload(): void {
  try {
    if (
      window.elementor &&
      window.elementor.saver &&
      typeof window.elementor.saver.setFlagEditorChange === 'function'
    ) {
      window.elementor.saver.setFlagEditorChange(false);
    }
    window.onbeforeunload = null;
  } catch {
    // Proceed with reload anyway.
  }
  window.location.reload();
}
