import { __, useWpFilter } from '../../wp';
import FeaturePage from '../../components/FeaturePage';
import { getExtensions, saveExtensions } from '../../api';
import { EXTENSION_CATEGORIES } from '../../constants/features';
import type { FeatureCategory, FeatureSource } from '../../types/features';

/**
 * Data source descriptor for the Extensions manager page.
 */
const SOURCE: FeatureSource = { key: 'extensions', load: getExtensions, save: saveExtensions };

/**
 * Extensions management page.
 *
 * @param props - Page properties.
 * @param props.onNavigate - Router navigation callback.
 */
export default function Extensions({ onNavigate }: { onNavigate: (path: string) => void }) {
  const categories = useWpFilter<FeatureCategory[]>('rtmkit.extensionCategories', EXTENSION_CATEGORIES);

  return (
    <FeaturePage
      title={__('Extensions ✨', 'my-plugin')}
      summaryNoun={__('Extensions', 'my-plugin')}
      source={SOURCE}
      categories={categories}
      searchPlaceholder={__('Search Extensions...', 'my-plugin')}
      onNavigate={onNavigate}
    />
  );
}
