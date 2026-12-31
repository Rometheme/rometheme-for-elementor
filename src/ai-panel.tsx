import './ai-panel/ai-panel.scss';
import { createElement, createRoot, render } from './wp';
import ErrorBoundary from './components/ErrorBoundary';
import AiPanelApp from './ai-panel/AiPanelApp';

const AI_PANEL_ROOT_ID = 'rtmkit-ai-panel-root';

function mount() {
  const config = window.RTMKitAI;
  if (!config || !config.chatEndpoint || document.getElementById(AI_PANEL_ROOT_ID)) {
    return;
  }

  const el = document.createElement('div');
  el.id = AI_PANEL_ROOT_ID;
  el.className = 'rtm-ai-root';
  document.body.appendChild(el);

  const app = createElement(
    ErrorBoundary,
    null,
    createElement(AiPanelApp, { config }),
  );

  if (typeof createRoot === 'function') {
    createRoot(el).render(app);
  } else {
    render(app, el);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mount);
} else {
  mount();
}
