import { useState, __ } from '../wp';
import type { Language } from '../types/languages';
import type { SegmentedOption } from '../types/ui';

export const ALL_LANGUAGES = 'all';

export function useLanguageFilter(languages: Language[]) {
  const [selected, setSelected] = useState((window.MY_PLUGIN?.language as string | undefined) || ALL_LANGUAGES);

  const enabled = languages.length > 0;
  const language = enabled && languages.some((item) => item.code === selected) ? selected : ALL_LANGUAGES;

  const languageOptions: SegmentedOption[] = languages.map((item) => ({ value: item.code, label: item.name, image: item.flag }));
  const options: SegmentedOption[] = [{ value: ALL_LANGUAGES, label: __('All Languages', 'my-plugin') }, ...languageOptions];

  const matches = (langs: string[]) => !enabled || language === ALL_LANGUAGES || langs.includes(language);

  const label = (title: string, langs: string[]) =>
    enabled && langs.length ? `${title} (${langs.map((code) => code.toUpperCase()).join(' | ')})` : title;

  return {
    enabled,
    language,
    options,
    languageOptions,
    matches,
    label,
    setLanguage: setSelected as (code: string) => void,
    createLanguage: language === ALL_LANGUAGES ? undefined : language,
  };
}
