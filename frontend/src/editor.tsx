import './styles/editor.scss';
import { createElement, createRoot, render } from './wp';
import ErrorBoundary from './components/ErrorBoundary';
import EditorLibrary from './pages/EditorLibrary';
import { QUICKSTART_ROOT_ID } from './constants/quickstart';

function mount() {
  const config = window.RTMKIT_QUICKSTART;
  if (!config || document.getElementById(QUICKSTART_ROOT_ID)) return;

  const el = document.createElement('div');
  el.id = QUICKSTART_ROOT_ID;
  el.className = 'rtmkit rtm-quickstart-root';
  document.body.appendChild(el);

  const app = createElement(
    ErrorBoundary,
    null,
    createElement(EditorLibrary, { config }),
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
