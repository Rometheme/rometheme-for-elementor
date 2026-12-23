(function () {
    'use strict';

    var cfg = window.RTMKitMCPLive;
    if (!cfg || !cfg.endpoint || !cfg.postId) {
        return;
    }

    var state = {
        revision: Number(cfg.initialRevision || 0),
        status: 'idle',
        drawerOpen: false,
        pollTimer: null,
        inFlight: false,
        editorSyncing: false,
        editorSyncPending: false,
        lastData: null,
        hasSeenActivity: false,
    };

    var ui = {
        root: null,
        pill: null,
        pillTitle: null,
        pillSub: null,
        agentChip: null,
        card: null,
        skeleton: null,
        editorBanner: null,
    };

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRelative(ts, nowSec) {
        if (!ts) return '—';
        var diff = Math.max(0, (nowSec || Math.floor(Date.now() / 1000)) - ts);
        if (diff < 5) return 'just now';
        if (diff < 60) return diff + 's ago';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        return Math.floor(diff / 3600) + 'h ago';
    }

    function ensureRootUI() {
        if (ui.root) return;

        var root = document.createElement('div');
        root.className = 'rtm-mcp-live-root';
        root.hidden = true;
        root.setAttribute('aria-live', 'polite');

        root.innerHTML =
            '<div class="rtm-mcp-card" hidden></div>' +
            '<button type="button" class="rtm-mcp-pill" aria-expanded="false">' +
                '<span class="rtm-mcp-dot"></span>' +
                '<span class="rtm-mcp-pill-text">' +
                    '<span class="rtm-mcp-pill-title">AI Agent is working</span>' +
                    '<span class="rtm-mcp-pill-sub">Connected via MCP</span>' +
                '</span>' +
                '<span class="rtm-mcp-agent-chip">AI Agent</span>' +
                '<svg class="rtm-mcp-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">' +
                    '<path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>' +
                '</svg>' +
            '</button>';

        document.body.appendChild(root);

        ui.root = root;
        ui.card = root.querySelector('.rtm-mcp-card');
        ui.pill = root.querySelector('.rtm-mcp-pill');
        ui.pillTitle = root.querySelector('.rtm-mcp-pill-title');
        ui.pillSub = root.querySelector('.rtm-mcp-pill-sub');
        ui.agentChip = root.querySelector('.rtm-mcp-agent-chip');

        ui.pill.addEventListener('click', function () {
            state.drawerOpen = !state.drawerOpen;
            ui.card.hidden = !state.drawerOpen;
            ui.root.classList.toggle('is-open', state.drawerOpen);
            ui.pill.setAttribute('aria-expanded', state.drawerOpen ? 'true' : 'false');
        });

        if (cfg.mode === 'editor') {
            var banner = document.createElement('div');
            banner.className = 'rtm-mcp-editor-banner';
            banner.hidden = true;
            document.body.appendChild(banner);
            ui.editorBanner = banner;
        }
    }

    function getCanvasDocument() {
        if (cfg.mode === 'editor') {
            var iframe = document.getElementById('elementor-preview-iframe');
            try {
                if (iframe && iframe.contentDocument && iframe.contentDocument.body) {
                    return iframe.contentDocument;
                }
            } catch (e) {
                return null;
            }
            return null;
        }
        return document;
    }

    function getCanvasContainer() {
        var doc = getCanvasDocument();
        if (!doc) return null;
        return (
            doc.querySelector('.elementor-' + cfg.postId) ||
            doc.querySelector('[data-elementor-id="' + cfg.postId + '"]')
        );
    }

    function ensureIframeSkeletonStyles(doc) {
        if (doc === document || doc.getElementById('rtm-mcp-iframe-sk-style')) {
            return;
        }
        var style = doc.createElement('style');
        style.id = 'rtm-mcp-iframe-sk-style';
        style.textContent =
            '.rtm-mcp-skeleton{position:relative;margin:24px auto;max-width:1200px;padding:28px;border-radius:16px;background:#0D131B;border:1.5px dashed rgba(0,206,166,.55);box-shadow:0 12px 32px rgba(4,9,16,.28);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Inter,sans-serif;}' +
            '.rtm-mcp-skeleton.is-compact{padding:16px 22px;}' +
            '.rtm-mcp-skeleton-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;}' +
            '.rtm-mcp-skeleton.is-compact .rtm-mcp-skeleton-header{margin-bottom:0;}' +
            '.rtm-mcp-skeleton-badge{display:inline-flex;align-items:center;gap:8px;padding:5px 12px;border-radius:999px;background:rgba(0,206,166,.14);color:#00cea6;border:1px solid rgba(0,206,166,.35);font-size:12px;font-weight:600;}' +
            '.rtm-mcp-skeleton-agent{font-size:12px;color:#b0b0b0;font-weight:500;}' +
            '.rtm-mcp-skeleton-grid{display:grid;grid-template-columns:1.1fr 1fr;gap:24px;align-items:center;}' +
            '.rtm-mcp-shimmer{position:relative;overflow:hidden;background:#171D26;border-radius:8px;}' +
            '.rtm-mcp-shimmer::after{content:"";position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(0,206,166,.16),transparent);animation:rtmMcpShim 1.5s infinite;}' +
            '.rtm-mcp-sk-img{height:180px;border-radius:12px;}' +
            '.rtm-mcp-sk-lines{display:flex;flex-direction:column;gap:12px;}' +
            '.rtm-mcp-sk-tag{width:110px;height:22px;border-radius:999px;}' +
            '.rtm-mcp-sk-title{width:78%;height:28px;}' +
            '.rtm-mcp-sk-text{width:100%;height:14px;}' +
            '.rtm-mcp-sk-text.short{width:65%;}' +
            '.rtm-mcp-sk-btn{width:130px;height:36px;margin-top:6px;border-radius:8px;}' +
            '.rtm-mcp-spinner{width:14px;height:14px;border-radius:50%;border:2px solid rgba(0,206,166,.22);border-top-color:#00cea6;display:inline-block;animation:rtmMcpSpin .8s linear infinite;}' +
            '.rtm-mcp-dot{width:8px;height:8px;border-radius:50%;background:#29d697;display:inline-block;}' +
            '@keyframes rtmMcpShim{100%{transform:translateX(100%);}}' +
            '@keyframes rtmMcpSpin{to{transform:rotate(360deg);}}';
        doc.head.appendChild(style);
    }

    function renderSkeleton(data) {
        var showWorking = Boolean(data.working && data.is_target_post);
        var showConnected = Boolean(data.connected && !data.working && data.is_target_post);

        if (!showWorking && !showConnected) {
            if (ui.skeleton && ui.skeleton.parentNode) {
                ui.skeleton.parentNode.removeChild(ui.skeleton);
            }
            ui.skeleton = null;
            return;
        }

        var doc = getCanvasDocument();
        var canvas = getCanvasContainer();
        if (!doc || !canvas) {
            return;
        }
        ensureIframeSkeletonStyles(doc);

        if (!ui.skeleton || !canvas.contains(ui.skeleton)) {
            if (ui.skeleton && ui.skeleton.parentNode) {
                ui.skeleton.parentNode.removeChild(ui.skeleton);
            }
            ui.skeleton = doc.createElement('div');
            ui.skeleton.className = 'rtm-mcp-skeleton';
            canvas.appendChild(ui.skeleton);
        }

        var agentName = (data.agent && data.agent.name) || 'AI Agent';
        var opText = data.current_op || (showWorking ? 'AI Agent is building widget...' : 'MCP connected — waiting for next widget...');

        if (showConnected) {
            ui.skeleton.classList.add('is-compact');
            ui.skeleton.innerHTML =
                '<div class="rtm-mcp-skeleton-header">' +
                    '<span class="rtm-mcp-skeleton-badge">' +
                        '<span class="rtm-mcp-dot"></span>' +
                        '<span>MCP Connected</span>' +
                    '</span>' +
                    '<span class="rtm-mcp-skeleton-agent">' + escapeHtml(agentName) + ' · ' + escapeHtml(opText) + '</span>' +
                '</div>';
            return;
        }

        ui.skeleton.classList.remove('is-compact');
        ui.skeleton.innerHTML =
            '<div class="rtm-mcp-skeleton-header">' +
                '<span class="rtm-mcp-skeleton-badge">' +
                    '<span class="rtm-mcp-spinner"></span>' +
                    '<span>AI Agent is working</span>' +
                '</span>' +
                '<span class="rtm-mcp-skeleton-agent">' + escapeHtml(agentName) + ' · ' + escapeHtml(opText) + '</span>' +
            '</div>' +
            '<div class="rtm-mcp-skeleton-grid">' +
                '<div class="rtm-mcp-shimmer rtm-mcp-sk-img"></div>' +
                '<div class="rtm-mcp-sk-lines">' +
                    '<div class="rtm-mcp-shimmer rtm-mcp-sk-tag"></div>' +
                    '<div class="rtm-mcp-shimmer rtm-mcp-sk-title"></div>' +
                    '<div class="rtm-mcp-shimmer rtm-mcp-sk-text"></div>' +
                    '<div class="rtm-mcp-shimmer rtm-mcp-sk-text short"></div>' +
                    '<div class="rtm-mcp-shimmer rtm-mcp-sk-btn"></div>' +
                '</div>' +
            '</div>';
    }

    function renderUI(data) {
        ensureRootUI();

        var isWorking = Boolean(data.working);
        var isConnected = Boolean(data.connected);
        var hasEvents = Array.isArray(data.recent_events) && data.recent_events.length > 0;

        if (isWorking || isConnected) {
            state.hasSeenActivity = true;
        }

        // Hide widget completely when idle and no MCP session activity occurred during this visit.
        if (!isWorking && !isConnected && !state.hasSeenActivity) {
            ui.root.hidden = true;
            renderSkeleton(data);
            if (ui.editorBanner) ui.editorBanner.hidden = true;
            return;
        }

        ui.root.hidden = false;
        ui.pill.classList.toggle('is-working', isWorking);

        var agent = data.agent || {};
        var agentName = agent.name || 'AI Agent';
        var agentVersion = agent.version ? ' v' + agent.version : '';
        var authLabel = agent.grant_type === 'personal' ? 'Access Token' : (agent.grant_type ? 'OAuth 2.1' : 'MCP');

        if (isWorking) {
            ui.pillTitle.textContent = 'AI Agent is working';
            ui.pillSub.textContent = data.current_op || 'Updating page via MCP...';
        } else if (isConnected) {
            ui.pillTitle.textContent = 'MCP Connected';
            ui.pillSub.textContent = data.current_op || 'Ready for real-time updates';
        } else {
            ui.pillTitle.textContent = 'MCP Synced';
            ui.pillSub.textContent = hasEvents ? data.recent_events[0].label : 'Idle';
        }
        ui.agentChip.textContent = agentName;

        // Build AI Agent Detail Card
        var initials = agentName.slice(0, 2).toUpperCase();
        var badgeClass = isWorking ? 'is-working' : 'is-connected';
        var badgeText = isWorking ? 'Working' : (isConnected ? 'Connected' : 'Synced');

        var eventsHtml = '';
        if (hasEvents) {
            eventsHtml =
                '<div class="rtm-mcp-events-title">Real-time Widget Updates (' + data.recent_events.length + ')</div>' +
                '<ul class="rtm-mcp-events-list">' +
                data.recent_events.map(function (ev) {
                    return (
                        '<li class="rtm-mcp-event-row">' +
                            '<span class="rtm-mcp-event-label">' + escapeHtml(ev.label || ev.op) + '</span>' +
                            '<span class="rtm-mcp-event-time">' + escapeHtml(formatRelative(ev.time, data.server_time)) + '</span>' +
                        '</li>'
                    );
                }).join('') +
                '</ul>';
        } else {
            eventsHtml =
                '<div class="rtm-mcp-events-title">Activity</div>' +
                '<div class="rtm-mcp-card-meta">Waiting for AI agent widget changes on page #' + escapeHtml(cfg.postId) + '...</div>';
        }

        ui.card.innerHTML =
            '<div class="rtm-mcp-card-header">' +
                '<div class="rtm-mcp-card-agent">' +
                    '<div class="rtm-mcp-avatar">' + escapeHtml(initials) + '</div>' +
                    '<div>' +
                        '<div class="rtm-mcp-card-title">' + escapeHtml(agentName + agentVersion) + '</div>' +
                        '<div class="rtm-mcp-card-meta">' + escapeHtml(agent.grant_name || 'MCP Client') + ' · ' + escapeHtml(authLabel) + '</div>' +
                    '</div>' +
                '</div>' +
                '<span class="rtm-mcp-status-badge ' + badgeClass + '">' + badgeText + '</span>' +
            '</div>' +
            '<div class="rtm-mcp-card-body">' +
                (isWorking
                    ? '<div class="rtm-mcp-op-box"><span class="rtm-mcp-spinner"></span><span class="rtm-mcp-op-text">' + escapeHtml(data.current_op || 'AI Agent is working...') + '</span></div>'
                    : '') +
                '<div class="rtm-mcp-detail-grid">' +
                    '<div class="rtm-mcp-detail-item">' +
                        '<div class="rtm-mcp-detail-label">Acting As</div>' +
                        '<div class="rtm-mcp-detail-val">' + escapeHtml(agent.user || 'WordPress User') + '</div>' +
                    '</div>' +
                    '<div class="rtm-mcp-detail-item">' +
                        '<div class="rtm-mcp-detail-label">Last Seen</div>' +
                        '<div class="rtm-mcp-detail-val">' + escapeHtml(formatRelative(agent.last_seen, data.server_time)) + '</div>' +
                    '</div>' +
                    '<div class="rtm-mcp-detail-item">' +
                        '<div class="rtm-mcp-detail-label">Open Page</div>' +
                        '<div class="rtm-mcp-detail-val">#' + escapeHtml(cfg.postId) + (data.is_target_post ? ' (Target)' : '') + '</div>' +
                    '</div>' +
                    '<div class="rtm-mcp-detail-item">' +
                        '<div class="rtm-mcp-detail-label">Live Revision</div>' +
                        '<div class="rtm-mcp-detail-val">rev #' + escapeHtml(data.revision) + '</div>' +
                    '</div>' +
                '</div>' +
                eventsHtml +
            '</div>';

        // Editor top banner
        if (ui.editorBanner) {
            if (isWorking && data.is_target_post) {
                ui.editorBanner.hidden = false;
                ui.editorBanner.innerHTML =
                    '<span class="rtm-mcp-spinner"></span>' +
                    '<span>' + escapeHtml(agentName) + ' is working: ' + escapeHtml(data.current_op || 'Updating page...') + '</span>';
            } else {
                ui.editorBanner.hidden = true;
            }
        }

        renderSkeleton(data);
    }

    function applyFrontendHtmlUpdate(data) {
        if (!data.html) {
            return;
        }

        // Refresh Elementor post stylesheet so newly added widget styles apply immediately.
        if (data.css_url) {
            var cssId = 'elementor-post-' + cfg.postId + '-css';
            var existingLink = document.getElementById(cssId);
            if (existingLink) {
                existingLink.href = data.css_url;
            } else {
                var link = document.createElement('link');
                link.id = cssId;
                link.rel = 'stylesheet';
                link.href = data.css_url;
                document.head.appendChild(link);
            }
        }

        var canvas = getCanvasContainer();
        if (!canvas) {
            return;
        }

        // Parse returned Elementor wrapper and swap inner HTML smoothly.
        var temp = document.createElement('div');
        temp.innerHTML = data.html;
        var freshCanvas = temp.querySelector('.elementor-' + cfg.postId) || temp.firstElementChild;
        if (!freshCanvas) {
            return;
        }

        canvas.innerHTML = freshCanvas.innerHTML;
        ui.skeleton = null;

        // Re-initialize Elementor frontend widget JS handlers (accordions, sliders, etc.).
        if (window.elementorFrontend && window.elementorFrontend.elementsHandler && window.jQuery) {
            try {
                window.jQuery(canvas).find('.elementor-element').each(function () {
                    window.elementorFrontend.elementsHandler.runReadyTrigger(window.jQuery(this));
                });
            } catch (e) {
                // Non-fatal
            }
        }

        // Highlight & scroll to the latest added/updated widget.
        var latestEvent = Array.isArray(data.recent_events) && data.recent_events[0] ? data.recent_events[0] : null;
        if (latestEvent && latestEvent.element_id) {
            var el = canvas.querySelector('[data-id="' + latestEvent.element_id + '"]');
            if (el) {
                el.classList.add('rtm-mcp-just-added');
                try {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } catch (e) {
                    // Ignore
                }
            }
        }
    }

    function applyEditorUpdate(data) {
        var el = window.elementor;
        var $e = window.$e;

        // Primary: Elementor's own live Revisions API (editor.js setEditorData) — resets the
        // live Marionette/Backbone preview collection & Navigator immediately without reloading.
        if (data && Array.isArray(data.elements) && el && typeof el.getPreviewView === 'function') {
            try {
                var pv = el.getPreviewView();
                if (pv && pv.collection && typeof pv.collection.reset === 'function') {
                    // Remove our injected skeleton before reset so Marionette owns the canvas cleanly.
                    if (ui.skeleton && ui.skeleton.parentNode) {
                        ui.skeleton.parentNode.removeChild(ui.skeleton);
                    }
                    ui.skeleton = null;

                    pv.collection.reset(data.elements);

                    if (el.documents && typeof el.documents.getCurrent === 'function') {
                        var cur = el.documents.getCurrent();
                        if (cur && cur.config) {
                            cur.config.elements = data.elements;
                        }
                    }
                    if ($e && typeof $e.internal === 'function') {
                        try {
                            $e.internal('document/save/set-is-modified', { status: false });
                        } catch (e) {
                            // Ignore
                        }
                    }

                    // Highlight & scroll to the latest added widget inside the preview iframe.
                    var latestEvent = Array.isArray(data.recent_events) && data.recent_events[0] ? data.recent_events[0] : null;
                    if (latestEvent && latestEvent.element_id) {
                        var canvas = getCanvasContainer();
                        if (canvas) {
                            var targetEl = canvas.querySelector('[data-id="' + latestEvent.element_id + '"]');
                            if (targetEl) {
                                try {
                                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                } catch (e) {
                                    // Ignore
                                }
                            }
                        }
                    }
                    return;
                }
            } catch (e) {
                // Fall through to reload fallback
            }
        }

        if (el && typeof el.reloadPreview === 'function') {
            el.reloadPreview();
        }
    }

    function scheduleNext(data) {
        if (state.pollTimer) {
            clearTimeout(state.pollTimer);
        }
        var delay = data && (data.working || data.connected) ? 1500 : 4000;
        state.pollTimer = setTimeout(poll, delay);
    }

    function poll() {
        if (document.hidden) {
            state.pollTimer = setTimeout(poll, 3000);
            return;
        }
        if (state.inFlight) {
            return;
        }

        state.inFlight = true;
        var url =
            cfg.endpoint +
            '?post_id=' + encodeURIComponent(cfg.postId) +
            '&since=' + encodeURIComponent(state.revision) +
            (cfg.mode === 'frontend' ? '&include_html=1' : '&include_elements=1');

        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-WP-Nonce': cfg.nonce,
                'Accept': 'application/json',
            },
        })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                state.lastData = data;
                if (typeof data.revision === 'number' && data.revision > state.revision) {
                    state.revision = data.revision;
                    if (cfg.mode === 'frontend') {
                        applyFrontendHtmlUpdate(data);
                    } else if (cfg.mode === 'editor') {
                        applyEditorUpdate(data);
                    }
                }
                renderUI(data);
                scheduleNext(data);
            })
            .catch(function () {
                scheduleNext(null);
            })
            .finally(function () {
                state.inFlight = false;
            });
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            poll();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', poll);
    } else {
        poll();
    }
})();
