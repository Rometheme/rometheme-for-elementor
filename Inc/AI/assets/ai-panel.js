(function ($) {
  'use strict';

  const cfg = window.RTMKitAI || {};
  if (!cfg.chatEndpoint) return;

  const state = {
    open: false,
    viewMode: 'full', // 'full' | 'tree'
    busy: false,
    selected: null, // { id, elType, widgetType, title, settings }
    history: [],
    thinkingEl: null,
  };

  /* ------------------------------------------------ Elementor Live Readers */

  function compactNode(model) {
    if (!model) return null;
    const raw = typeof model.toJSON === 'function' ? model.toJSON({ remove: ['default'] }) : model;
    if (!raw || !raw.elType) return null;

    const settings = raw.settings && typeof raw.settings.toJSON === 'function'
      ? raw.settings.toJSON({ remove: ['default'] })
      : (raw.settings || {});

    const kids = Array.isArray(raw.elements)
      ? raw.elements.map(compactNode).filter(Boolean)
      : (raw.elements && typeof raw.elements.map === 'function'
        ? raw.elements.map(compactNode).filter(Boolean)
        : []);

    const item = {
      id: raw.id || '',
      elType: raw.elType,
      widget: raw.widgetType || null,
      title: settings._title || settings.title || settings.text || settings.imagebox_title || null,
      children: kids.length ? kids : null,
    };

    Object.keys(item).forEach((k) => {
      if (item[k] === null || item[k] === '') delete item[k];
    });
    return item;
  }

  function readLivePageStructure() {
    try {
      if (window.elementor && window.elementor.elements && typeof window.elementor.elements.toJSON === 'function') {
        const list = window.elementor.elements.toJSON({ remove: ['default'] });
        return Array.isArray(list) ? list.map(compactNode).filter(Boolean) : [];
      }
    } catch (_e) {
      // Fallback to server-side saved structure when Elementor model is unavailable.
    }
    return null;
  }

  function countTree(nodes) {
    let containers = 0;
    let widgets = 0;
    const walk = (arr) => {
      (arr || []).forEach((n) => {
        if (n.elType === 'container' || n.elType === 'section') containers++;
        else if (n.elType === 'widget') widgets++;
        if (n.children) walk(n.children);
      });
    };
    walk(nodes);
    return { containers, widgets };
  }

  function extractSelectedFromModel(model) {
    if (!model) return null;
    const id = typeof model.get === 'function' ? model.get('id') : model.id;
    const elType = typeof model.get === 'function' ? model.get('elType') : model.elType;
    const widgetType = typeof model.get === 'function' ? model.get('widgetType') : model.widgetType;
    const settingsModel = typeof model.get === 'function' ? model.get('settings') : model.settings;
    const rawSettings = settingsModel && typeof settingsModel.toJSON === 'function'
      ? settingsModel.toJSON({ remove: ['default'] })
      : (settingsModel || {});

    const settings = {};
    Object.keys(rawSettings).forEach((k) => {
      const v = rawSettings[k];
      if (v === '' || v === null || v === undefined) return;
      if (typeof v === 'object' && !Array.isArray(v)) {
        if ('size' in v && v.size === '') return;
        if ('url' in v && v.url === '' && !v.id) return;
        if ('top' in v && v.top === '' && v.right === '' && v.bottom === '' && v.left === '') return;
      }
      settings[k] = v;
    });

    if (!id || !elType) return null;
    return {
      id: String(id),
      elType: String(elType),
      widgetType: widgetType ? String(widgetType) : null,
      title: settings._title || settings.title || settings.text || settings.imagebox_title || null,
      settings: settings,
    };
  }

  function detectSelectionFromElementor() {
    try {
      if (window.elementor && window.elementor.selection && typeof window.elementor.selection.getElements === 'function') {
        const els = window.elementor.selection.getElements();
        if (Array.isArray(els) && els.length > 0 && els[0] && els[0].model) {
          return extractSelectedFromModel(els[0].model);
        }
      }
      if (window.elementor && window.elementor.getPanelView) {
        const panel = window.elementor.getPanelView();
        const page = panel && panel.getCurrentPageView ? panel.getCurrentPageView() : null;
        if (page && page.model && page.model.get && page.model.get('elType')) {
          return extractSelectedFromModel(page.model);
        }
      }
    } catch (_e) {
      // Ignore transient editor states.
    }
    return null;
  }

  function bindElementorSelectionHooks() {
    const sync = (explicitModel) => {
      const next = explicitModel ? extractSelectedFromModel(explicitModel) : detectSelectionFromElementor();
      state.selected = next;
      renderContext();
    };

    if (window.elementor && window.elementor.hooks) {
      ['widget', 'container', 'section', 'column'].forEach((kind) => {
        window.elementor.hooks.addAction('panel/open_editor/' + kind, function (_panel, model) {
          sync(model);
        });
      });
    }

    if (window.$e && window.$e.commands && typeof window.$e.commands.on === 'function') {
      window.$e.commands.on('run:after', function (_component, command) {
        if (
          command === 'document/elements/select' ||
          command === 'document/elements/deselect-all' ||
          command === 'panel/editor/open'
        ) {
          setTimeout(() => sync(null), 50);
        }
      });
    }
  }

  /* --------------------------------------------------- Session & AutoReload */

  const STORAGE_KEY = 'rtmkit_ai_state_' + (cfg.postId || 0);

  function saveSessionState(reopen) {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
        reopen: !!reopen,
        history: state.history.slice(-8),
      }));
    } catch (_e) {
      // Ignore storage errors.
    }
  }

  function restoreSessionState() {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY);
      if (!raw) return null;
      sessionStorage.removeItem(STORAGE_KEY);
      return JSON.parse(raw);
    } catch (_e) {
      return null;
    }
  }

  function triggerAutoReload() {
    saveSessionState(true);
    try {
      if (window.elementor && window.elementor.saver && typeof window.elementor.saver.setFlagEditorChange === 'function') {
        window.elementor.saver.setFlagEditorChange(false);
      }
      window.onbeforeunload = null;
    } catch (_e) {
      // Proceed anyway.
    }
    window.location.reload();
  }

  /* -------------------------------------------------------------- UI Render */

  function buildUI() {
    if (document.getElementById('rtmkit-ai-fab')) return;

    const fab = document.createElement('button');
    fab.id = 'rtmkit-ai-fab';
    fab.type = 'button';
    fab.innerHTML = '<span class="rtm-ai-dot"></span><span>RTMKit AI ✨</span>';
    fab.addEventListener('click', () => {
      state.open = !state.open;
      if (state.open) {
        state.selected = detectSelectionFromElementor() || state.selected;
        renderContext();
      }
      document.getElementById('rtmkit-ai-drawer').classList.toggle('is-open', state.open);
    });

    const drawer = document.createElement('div');
    drawer.id = 'rtmkit-ai-drawer';
    drawer.innerHTML =
      '<div class="rtm-ai-header">' +
        '<div class="rtm-ai-header-left">' +
          '<span class="rtm-ai-header-title">RTMKit AI Assistant</span>' +
          '<span class="rtm-ai-sparkle">✦</span>' +
          '<span class="rtm-ai-model-pill">' + escapeHtml(cfg.model || cfg.provider || 'AI') + '</span>' +
        '</div>' +
        '<div class="rtm-ai-header-actions">' +
          '<button type="button" class="rtm-ai-icon-btn" id="rtmkit-ai-minimize" title="Minimize">&minus;</button>' +
          '<a class="rtm-ai-icon-btn" href="' + escapeHtml(cfg.settingsUrl) + '" target="_blank" rel="noopener" title="AI Settings">&#9881;</a>' +
          '<button type="button" class="rtm-ai-icon-btn" id="rtmkit-ai-close" title="Close">&times;</button>' +
        '</div>' +
      '</div>' +
      '<div class="rtm-ai-scope-bar">' +
        '<div class="rtm-ai-scope-top">' +
          '<span id="rtm-ai-scope-pill" class="rtm-ai-scope-pill">📄 Scope: Full Page (#' + escapeHtml(cfg.postId) + ')</span>' +
          '<div class="rtm-ai-segmented">' +
            '<button type="button" class="rtm-ai-seg-btn is-active" id="rtm-ai-tab-full">Full Page</button>' +
            '<button type="button" class="rtm-ai-seg-btn" id="rtm-ai-tab-tree">Page Tree</button>' +
          '</div>' +
        '</div>' +
        '<div class="rtm-ai-page-meta">' +
          '<span class="rtm-ai-green-dot"></span>' +
          '<span id="rtm-ai-page-stats">Active Page ID: #' + escapeHtml(cfg.postId) + '</span>' +
        '</div>' +
      '</div>' +
      '<div class="rtm-ai-body" id="rtm-ai-body">' +
        (!cfg.hasApiKey
          ? '<div class="rtm-ai-banner">API Key is not configured yet. Open <a href="' + escapeHtml(cfg.settingsUrl) + '" target="_blank" rel="noopener">RTMKit &rarr; Settings &rarr; Integrations</a> to add your Gemini, OpenAI, or Claude API key.</div>'
          : '') +
        '<div class="rtm-ai-target-card">' +
          '<div class="rtm-ai-target-title">🎯 Target Block: <span class="muted">Click any Elementor widget or container to inspect</span></div>' +
          '<div id="rtm-ai-target-box" class="rtm-ai-target-box">No block selected — Click any element on the Elementor canvas</div>' +
        '</div>' +
        '<div class="rtm-ai-tree" id="rtm-ai-tree"></div>' +
        '<div class="rtm-ai-action-grid">' +
          '<button type="button" class="rtm-ai-action-card" data-prompt="Analyze this page structure and suggest layout improvements.">' +
            '<span class="rtm-ai-action-icon">🔍</span>' +
            '<span class="rtm-ai-action-text"><strong>Analyze Page</strong><small>Evaluate structure &amp; layout</small></span>' +
          '</button>' +
          '<button type="button" class="rtm-ai-action-card" data-prompt="Inspect the currently selected block and check its settings, spacing, and styling.">' +
            '<span class="rtm-ai-action-icon">🎯</span>' +
            '<span class="rtm-ai-action-text"><strong>Inspect Selected</strong><small>Detect issues &amp; spacing</small></span>' +
          '</button>' +
          '<button type="button" class="rtm-ai-action-card" data-prompt="Improve the copywriting and headline on the currently selected widget to be clearer and more persuasive.">' +
            '<span class="rtm-ai-action-icon">✍️</span>' +
            '<span class="rtm-ai-action-text"><strong>Improve Copy</strong><small>Optimize text &amp; headline</small></span>' +
          '</button>' +
          '<button type="button" class="rtm-ai-action-card" data-prompt="Recommend design, typography, and color improvements matching the active Global Kit.">' +
            '<span class="rtm-ai-action-icon">🎨</span>' +
            '<span class="rtm-ai-action-text"><strong>Design Tips</strong><small>Style &amp; layout suggestions</small></span>' +
          '</button>' +
        '</div>' +
        '<div class="rtm-ai-messages" id="rtm-ai-messages"></div>' +
        '<div class="rtm-ai-suggestions">' +
          '<button type="button" class="rtm-ai-pill-chip" data-prompt="Rewrite and polish all copywriting across this entire page to sound modern, clear, and high-converting.">✍️ Rewrite all page copy</button>' +
          '<button type="button" class="rtm-ai-pill-chip" data-prompt="Generate a high-resolution modern image that fits the currently selected block and apply it.">🖼️ Generate image</button>' +
          '<button type="button" class="rtm-ai-pill-chip" data-prompt="Check mobile responsiveness issues on this page.">📱 Check mobile responsiveness</button>' +
        '</div>' +
      '</div>' +
      '<div class="rtm-ai-footer">' +
        '<textarea id="rtm-ai-input" class="rtm-ai-input" rows="1" placeholder="Ask AI or edit the selected block..."></textarea>' +
        '<button type="button" id="rtm-ai-send" class="rtm-ai-send">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>' +
          '<span>Send</span>' +
        '</button>' +
      '</div>';

    document.body.appendChild(fab);
    document.body.appendChild(drawer);

    const closeDrawer = () => {
      state.open = false;
      drawer.classList.remove('is-open');
    };
    document.getElementById('rtmkit-ai-close').addEventListener('click', closeDrawer);
    document.getElementById('rtmkit-ai-minimize').addEventListener('click', closeDrawer);

    document.getElementById('rtm-ai-tab-full').addEventListener('click', () => {
      state.viewMode = 'full';
      state.selected = null;
      renderContext();
    });

    document.getElementById('rtm-ai-tab-tree').addEventListener('click', () => {
      state.viewMode = state.viewMode === 'tree' ? 'full' : 'tree';
      renderContext();
    });

    drawer.querySelectorAll('[data-prompt]').forEach((el) => {
      el.addEventListener('click', () => {
        const input = document.getElementById('rtm-ai-input');
        input.value = el.getAttribute('data-prompt') || '';
        sendPrompt();
      });
    });

    const inputEl = document.getElementById('rtm-ai-input');
    inputEl.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendPrompt();
      }
    });
    document.getElementById('rtm-ai-send').addEventListener('click', sendPrompt);

    const restored = restoreSessionState();
    if (restored && Array.isArray(restored.history) && restored.history.length > 0) {
      state.history = restored.history;
      restored.history.forEach((m) => {
        if (m && m.role && m.content) appendMessage(m.role, m.content);
      });
      if (restored.reopen) {
        state.open = true;
        drawer.classList.add('is-open');
      }
    } else {
      appendMessage(
        'assistant',
        'Hi! Click any widget or container on the Elementor canvas to select a target block, or ask directly about this active page\'s structure.',
        '<div class="rtm-ai-tip-box">💡 Tip: Click any element in Elementor to interact directly with AI.</div>'
      );
    }
    renderContext();
  }

  function renderContext() {
    const scopePill = document.getElementById('rtm-ai-scope-pill');
    const targetBox = document.getElementById('rtm-ai-target-box');
    const statsEl = document.getElementById('rtm-ai-page-stats');
    const treeEl = document.getElementById('rtm-ai-tree');
    const tabFull = document.getElementById('rtm-ai-tab-full');
    const tabTree = document.getElementById('rtm-ai-tab-tree');
    if (!scopePill || !targetBox || !statsEl || !treeEl) return;

    tabFull.classList.toggle('is-active', state.viewMode === 'full');
    tabTree.classList.toggle('is-active', state.viewMode === 'tree');

    if (state.selected) {
      const label = state.selected.widgetType || state.selected.elType;
      scopePill.textContent = '🎯 Scope: ' + label + ' (#' + state.selected.id + ')';
      scopePill.title = scopePill.textContent;
      targetBox.className = 'rtm-ai-target-box has-selection';
      targetBox.innerHTML =
        '<span>' + escapeHtml(label) + ' <small style="opacity:.75;">#' + escapeHtml(state.selected.id) + '</small></span>' +
        '<button type="button" class="rtm-ai-clear-link" id="rtm-ai-clear-btn">Clear</button>';
      const clearBtn = document.getElementById('rtm-ai-clear-btn');
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          state.selected = null;
          renderContext();
        });
      }
    } else {
      scopePill.textContent = '📄 Scope: Full Page (#' + cfg.postId + ')';
      targetBox.className = 'rtm-ai-target-box';
      targetBox.textContent = 'No block selected — Click any element on the Elementor canvas';
    }

    const tree = readLivePageStructure();
    if (tree) {
      const c = countTree(tree);
      statsEl.textContent = 'Active Page ID: #' + cfg.postId + ' · ' + c.containers + ' containers, ' + c.widgets + ' widgets';
      treeEl.classList.toggle('is-open', state.viewMode === 'tree');
      if (state.viewMode === 'tree') {
        treeEl.innerHTML = '';
        renderTreeItems(tree, 0, treeEl);
      }
    } else {
      statsEl.textContent = 'Active Page ID: #' + cfg.postId;
      treeEl.classList.remove('is-open');
    }
  }

  function renderTreeItems(nodes, depth, container) {
    (nodes || []).forEach((n) => {
      const row = document.createElement('div');
      const isSel = state.selected && state.selected.id === n.id;
      row.className = 'rtm-ai-tree-item' + (isSel ? ' is-selected' : '');
      row.style.paddingLeft = (6 + depth * 12) + 'px';
      const label = (n.widget || n.elType) + (n.title ? ' — ' + String(n.title).slice(0, 24) : '') + ' #' + n.id;
      row.textContent = (n.elType === 'widget' ? '◆ ' : '▸ ') + label;
      row.addEventListener('click', () => {
        state.selected = {
          id: n.id,
          elType: n.elType,
          widgetType: n.widget || null,
          title: n.title || null,
          settings: {},
        };
        renderContext();
      });
      container.appendChild(row);
      if (n.children) renderTreeItems(n.children, depth + 1, container);
    });
  }

  function scrollBodyBottom() {
    const body = document.getElementById('rtm-ai-body');
    if (body) body.scrollTop = body.scrollHeight;
  }

  function appendMessage(role, text, extraHtml) {
    const box = document.getElementById('rtm-ai-messages');
    if (!box) return;

    const row = document.createElement('div');
    row.className = 'rtm-ai-msg-row ' + role;

    if (role !== 'user') {
      const avatar = document.createElement('span');
      avatar.className = 'rtm-ai-avatar';
      avatar.textContent = '🤖';
      row.appendChild(avatar);
    }

    const bubble = document.createElement('div');
    bubble.className = 'rtm-ai-msg ' + role;
    bubble.textContent = text;
    if (extraHtml) {
      const wrap = document.createElement('div');
      wrap.innerHTML = extraHtml;
      bubble.appendChild(wrap);
    }
    row.appendChild(bubble);
    box.appendChild(row);
    scrollBodyBottom();
  }

  function showThinkingIndicator() {
    removeThinkingIndicator();
    const box = document.getElementById('rtm-ai-messages');
    if (!box) return;

    const row = document.createElement('div');
    row.className = 'rtm-ai-msg-row assistant';
    row.id = 'rtm-ai-thinking-row';

    const label = state.selected
      ? 'Thinking & inspecting ' + (state.selected.widgetType || state.selected.elType) + '...'
      : 'Thinking & analyzing active page...';

    row.innerHTML =
      '<span class="rtm-ai-avatar is-thinking">🤖</span>' +
      '<div class="rtm-ai-msg assistant">' +
        '<div class="rtm-ai-thinking-bubble">' +
          '<span>' + escapeHtml(label) + '</span>' +
          '<span class="rtm-ai-dots"><span></span><span></span><span></span></span>' +
        '</div>' +
      '</div>';

    box.appendChild(row);
    state.thinkingEl = row;
    scrollBodyBottom();
  }

  function removeThinkingIndicator() {
    if (state.thinkingEl && state.thinkingEl.parentNode) {
      state.thinkingEl.parentNode.removeChild(state.thinkingEl);
    }
    state.thinkingEl = null;
  }

  async function sendPrompt() {
    if (state.busy) return;
    const input = document.getElementById('rtm-ai-input');
    const sendBtn = document.getElementById('rtm-ai-send');
    const prompt = (input.value || '').trim();
    if (!prompt) return;

    state.selected = detectSelectionFromElementor() || state.selected;
    renderContext();

    input.value = '';
    appendMessage('user', prompt);
    state.busy = true;
    sendBtn.disabled = true;
    showThinkingIndicator();

    try {
      const res = await fetch(cfg.chatEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': cfg.nonce,
        },
        body: JSON.stringify({
          post_id: cfg.postId,
          prompt: prompt,
          selected_element: state.selected,
          page_structure: readLivePageStructure(),
          history: state.history.slice(-6),
        }),
      });

      const data = await res.json();
      removeThinkingIndicator();

      if (!res.ok) {
        throw new Error((data && data.message) || 'HTTP ' + res.status);
      }

      const reply = data.reply || '(No response)';
      state.history.push({ role: 'user', content: prompt });
      state.history.push({ role: 'assistant', content: reply });

      let extra = '';
      if (Array.isArray(data.generated_images) && data.generated_images.length > 0) {
        data.generated_images.forEach((img) => {
          if (!img || !img.url) return;
          extra +=
            '<div style="margin-top:8px;border:1px solid #283546;border-radius:8px;overflow:hidden;background:#0e141c;">' +
              '<img src="' + escapeHtml(img.url) + '" alt="" style="display:block;width:100%;max-height:170px;object-fit:cover;" />' +
              '<div style="padding:6px 8px;font-size:10.5px;color:#94a3b8;">' +
                'Saved to Media Library (ID #' + escapeHtml(img.id) + ')' +
                (img.applied_to ? ' · Applied to #' + escapeHtml(img.applied_to) : '') +
              '</div>' +
            '</div>';
        });
      }
      if (data.refresh_required) {
        const count = data.applied_actions ? data.applied_actions.length : 1;
        extra +=
          '<div style="margin-top:8px;color:#2ce4be;font-size:11px;font-weight:600;">' +
          '✓ Applied ' + count + ' change(s) — reloading editor automatically...' +
          '</div>';
      }
      if (Array.isArray(data.action_errors) && data.action_errors.length > 0) {
        extra += '<div style="margin-top:6px;color:#fca5a5;font-size:11px;">Warning: ' + escapeHtml(data.action_errors.join('; ')) + '</div>';
      }

      appendMessage('assistant', reply, extra);

      if (data.refresh_required) {
        setTimeout(triggerAutoReload, 900);
      }
    } catch (err) {
      removeThinkingIndicator();
      appendMessage('error', 'Error: ' + (err && err.message ? err.message : String(err)));
    } finally {
      state.busy = false;
      sendBtn.disabled = false;
    }
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  $(window).on('elementor:init', function () {
    buildUI();
    bindElementorSelectionHooks();
  });

  $(function () {
    if (window.elementor) {
      buildUI();
      bindElementorSelectionHooks();
    }
  });
})(jQuery);
