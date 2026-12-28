import { ActionHooks, FilterHooks } from "./hooks";
import { EventSystem } from "./events";
import * as component from "../components/ui";
import * as wp from "@/wp";

/**
 * React root type.
 */
type ReactRoot = ReturnType<typeof wp.createRoot>;

/**
 * React root registry.
 *
 * Prevents multiple React roots from being mounted
 * into the same DOM container.
 */
const reactRoots = new WeakMap<HTMLElement, ReactRoot>();

/**
 * Mount a React element into an external DOM container.
 *
 * @param container - Target DOM element.
 * @param element - React element to render.
 * @returns Cleanup function.
 */
function mount(
  container: HTMLElement,
  element: Parameters<ReactRoot["render"]>[0],
): () => void {
  if (!(container instanceof HTMLElement)) {
    throw new Error("[RTMKit] Invalid React mount container.");
  }

  if (reactRoots.has(container)) {
    throw new Error(
      "[RTMKit] A React root is already mounted in this container.",
    );
  }

  // Access React runtime only when mount is called.
  const root = wp.createRoot(container);

  reactRoots.set(container, root);

  root.render(element);

  let mounted = true;

  return () => {
    if (!mounted) {
      return;
    }

    mounted = false;

    if (reactRoots.get(container) !== root) {
      return;
    }

    root.unmount();
    reactRoots.delete(container);
  };
}

/**
 * RTMKit React Public API.
 *
 * Uses the existing WordPress React runtime
 * provided by the @/wp wrapper.
 */
/**
 * RTMKit React Public API.
 *
 * Exposes the existing WordPress React runtime
 * to external JavaScript addons.
 */
const react = Object.freeze({
  /**
   * Create React element.
   */
  createElement: (...args: any[]) => {
    return wp.createElement(...args);
  },

  /**
   * React Fragment.
   */
  get Fragment() {
    return wp.Fragment;
  },

  /**
   * Create React root directly.
   */
  createRoot: (...args: any[]) => {
    return wp.createRoot(...args);
  },

  /**
   * Managed React mounting with automatic cleanup.
   */
  mount,

  /**
   * React Hooks.
   */
  useState: (...args: any[]) => {
    return wp.useState(...args);
  },

  useEffect: (...args: any[]) => {
    return wp.useEffect(...args);
  },

  useRef: (...args: any[]) => {
    return wp.useRef(...args);
  },

  useMemo: (...args: any[]) => {
    return wp.useMemo(...args);
  },

  useCallback: (...args: any[]) => {
    return wp.useCallback(...args);
  },
});
/**
 * RTMKit Public API.
 *
 * Provides action hooks, filter hooks, event system,
 * React integration, and UI components.
 */
export const rtmkit = {
  version: "1.0.0",

  hooks: {
    actions: new ActionHooks(),
    filters: new FilterHooks(),
  },

  events: new EventSystem(),

  // Existing public UI components.
  components: component,

  // React integration for external addons.
  react,
};

/**
 * Type definitions for external JavaScript compatibility.
 */
declare global {
  interface Window {
    rtmkit: typeof rtmkit;
  }
}

/**
 * Expose RTMKit globally.
 */
if (typeof window !== "undefined") {
  window.rtmkit = rtmkit;
}
