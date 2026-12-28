import './styles/main.scss';
import { createElement, createRoot, render } from './wp';
import TourProvider from './components/TourProvider';
import ErrorBoundary from './components/ErrorBoundary';
import { rtmkit } from "./rtmkit";
import "./rtmkit/dashboardBridge";
import App from './App';

function mount() {
  const el = document.getElementById("my-plugin-root");
  if (!el) return;

  const app = createElement(
    ErrorBoundary,
    null,
    createElement(TourProvider, null, createElement(App, null)),
  );
  if (typeof createRoot === 'function') {
    createRoot(el).render(app);
  } else {
    render(app, el);
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", mount);
} else {
  mount();
}
