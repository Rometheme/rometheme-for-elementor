import { __, sprintf } from '../wp';
import { Icon } from './icons';
import LanguageFlag from './LanguageFlag';
import type { Language, Translation } from '../types/languages';

interface TranslationLinksProps {
  translations: Translation[];
  languages: Language[];
}

export default function TranslationLinks({ translations, languages }: TranslationLinksProps) {
  return (
    <span className="rtm-translations">
      {translations.map((translation) => {
        const language = languages.find((item) => item.code === translation.lang);
        if (!language || !translation.url) return null;
        const exists = translation.id > 0;
        const label = exists
          ? sprintf(__('Edit %s version', 'my-plugin'), language.name)
          : sprintf(__('Add %s version', 'my-plugin'), language.name);

        return (
          <a
            key={translation.lang}
            className={`rtm-translations__link${exists ? '' : ' is-missing'}`}
            href={translation.url}
            aria-label={label}
            title={label}
          >
            <LanguageFlag language={language} />
            <span className="rtm-translations__badge">
              <Icon name={exists ? 'pencil' : 'plus'} size={10} />
            </span>
          </a>
        );
      })}
    </span>
  );
}
