import { useState, useEffect, useCallback } from './wp';
import { rtmkit } from './rtmkit';

const ROUTE_PARAMS = ['addon'];

function readLocation(): string {
  const params = new URLSearchParams(window.location.search);
  const path = params.get('path') ?? '';
  const query = new URLSearchParams();
  ROUTE_PARAMS.forEach((key) => {
    const value = params.get(key);
    if (value) query.set(key, value);
  });
  const rest = query.toString();
  return rest ? `${path}?${rest}` : path;
}

function splitPath(full: string): [string, URLSearchParams] {
  const index = full.indexOf('?');
  return index < 0 ? [full, new URLSearchParams()] : [full.slice(0, index), new URLSearchParams(full.slice(index + 1))];
}

export function pathToUrl(full: string): string {
  const [path, params] = splitPath(full);
  const url = new URL(window.location.href);
  ROUTE_PARAMS.forEach((key) => url.searchParams.delete(key));
  if (path) {
    url.searchParams.set('path', path);
  } else {
    url.searchParams.delete('path');
  }
  params.forEach((value, key) => {
    if (ROUTE_PARAMS.includes(key)) url.searchParams.set(key, value);
  });
  return url.toString();
}

export function navigateToPath(path: string): void {
  window.history.pushState({}, '', pathToUrl(path));
  window.dispatchEvent(new PopStateEvent('popstate'));
}

export function usePath(): [string, (path: string) => void, URLSearchParams] {
  const [location, setLocation] = useState(readLocation);

  useEffect(() => {
    const onPop = () => {
      const next = readLocation();
      setLocation(next);
      const [newPath] = splitPath(next);
      rtmkit.events.emit('routeChanged', { path: newPath });
      rtmkit.hooks.actions.doAction('routeChanged', { path: newPath });
    };
    window.addEventListener('popstate', onPop);
    return () => window.removeEventListener('popstate', onPop);
  }, []);

    const navigate = useCallback((next: string) => {
    window.history.pushState({}, '', pathToUrl(next));
    setLocation(readLocation());
    const [nextPath] = splitPath(next);
    rtmkit.events.emit('routeChanged', { path: nextPath });
    rtmkit.hooks.actions.doAction('routeChanged', { path: nextPath });
  }, []);

  const [path, params] = splitPath(location);

  return [path, navigate, params];
}

export function linkTo(path: string, navigate: (path: string) => void) {
  return {
    href: pathToUrl(path),
    onClick: (e: MouseEvent) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
      e.preventDefault();
      navigate(path);
    },
  };
}
