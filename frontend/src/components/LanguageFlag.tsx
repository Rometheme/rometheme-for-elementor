import type { Language } from '../types/languages';

interface LanguageFlagProps {
  language: Language;
}

export default function LanguageFlag({ language }: LanguageFlagProps) {
  if (!language.flag) {
    return <span title={language.name}>{language.code.toUpperCase()}</span>;
  }

  return <img className="rtm-lang-flag" src={language.flag} alt={language.name} title={language.name} />;
}
