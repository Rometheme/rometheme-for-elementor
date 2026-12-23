import { rtmkit } from "./rtmkit";
// import { wp } from "./types/wp";

export const {
  createElement,
  cloneElement,
  isValidElement,
  forwardRef,
  createContext,
  Fragment,
  useState,
  useEffect,
  useMemo,
  useCallback,
  useRef,
  useContext,
  createRoot,
  render,
  createPortal,
  Component,
  React,
} = wp.element;

export const {
  Button,
  Card,
  CardHeader,
  CardBody,
  CardFooter,
  TextControl,
  ToggleControl,
  SelectControl,
  Spinner,
  Notice,
  Panel,
  PanelBody,
  Flex,
  FlexItem,
  Slot
} = wp.components;

export const {
  createReduxStore,
  register,
  select,
  dispatch,
  useSelect,
  useDispatch,
} = wp.data;
/**
 * Wrapped apiFetch to support RTMKit request and response filters.
 */
export const apiFetch = (options: any): Promise<any> => {
  const context = {
    path: options.path,
    method: options.method,
  };

  // Apply request filters
  let args = { ...options };
  const filteredArgs = rtmkit.hooks.filters.doFilter(
    "api:request:args",
    args,
    context,
  );
  if (filteredArgs !== args) {
    args = filteredArgs;
  }

  return wp.apiFetch(args).then((response: unknown) => {
    // Apply response filters
    const filteredResponse = rtmkit.hooks.filters.doFilter(
      "api:response:data",
      response,
      context,
    );
    return filteredResponse !== undefined ? filteredResponse : response;
  });
};

export const { __, _n, sprintf } = wp.i18n;

export const applyFilters = (wp.hooks?.applyFilters ?? ((_h: string, v: any) => v)) as <T>(
  hookName: string,
  value: T,
  ...args: any[]
) => T;

export const addFilter = (wp.hooks?.addFilter ?? (() => {})) as (
  hookName: string,
  namespace: string,
  callback: (...args: any[]) => any,
  priority?: number,
) => void;

export const removeFilter = (wp.hooks?.removeFilter ?? (() => {})) as (
  hookName: string,
  namespace: string,
) => number | undefined;

export const addAction = (wp.hooks?.addAction ?? (() => {})) as (
  hookName: string,
  namespace: string,
  callback: (...args: any[]) => void,
  priority?: number,
) => void;

export const removeAction = (wp.hooks?.removeAction ?? (() => {})) as (
  hookName: string,
  namespace: string,
) => number | undefined;

export const doAction = (wp.hooks?.doAction ?? (() => {})) as (
  hookName: string,
  ...args: any[]
) => void;

let wpFilterListenerSeq = 0;

/**
 * React hook that evaluates a wp.hooks filter and re-evaluates whenever
 * a plugin dynamically registers or removes a filter on the same hook name.
 */
export function useWpFilter<T>(hookName: string, initialValue: T, ...args: any[]): T {
  const [tick, setTick] = useState(0);

  useEffect(() => {
    const ns = `rtmkit/useWpFilter/${++wpFilterListenerSeq}`;
    const onHookChange = (changedHook: string) => {
      if (changedHook === hookName) {
        setTick((n: number) => n + 1);
      }
    };

    addAction("hookAdded", ns, onHookChange);
    addAction("hookRemoved", ns, onHookChange);

    return () => {
      removeAction("hookAdded", ns);
      removeAction("hookRemoved", ns);
    };
  }, [hookName]);

  return useMemo(
    () => applyFilters(hookName, initialValue, ...args),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [hookName, initialValue, tick, ...args],
  );
}

export const blocks = wp.blocks;

export const wpApi = wp.api;
