import { useState, useEffect } from '../wp';
import * as api from '../api';
import type { LookupOption } from '../types/themebuilder';

const cache: Record<string, Promise<LookupOption[]>> = {};

export function useLookupOptions(kind: string) {
  const [options, setOptions] = useState([] as LookupOption[]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (!kind) {
      setOptions([]);
      return;
    }

    let alive = true;
    if (!cache[kind]) {
      cache[kind] = api.lookupThemeBuilder(kind).catch(() => {
        delete cache[kind];
        return [];
      });
    }

    setLoading(true);
    cache[kind].then((list) => {
      if (!alive) return;
      setOptions(list);
      setLoading(false);
    });

    return () => {
      alive = false;
    };
  }, [kind]);

  return { options, loading };
}
