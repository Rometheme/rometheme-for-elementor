import { __ } from '../../wp';
import FeaturePage from '../../components/FeaturePage';
import { getWidgets, saveWidgets } from '../../api';
import { WIDGET_CATEGORIES } from '../../constants/features';
import type { FeatureSource } from '../../types/features';

const SOURCE: FeatureSource = { key: 'widgets', load: getWidgets, save: saveWidgets };

export default function Widgets({ addon, onNavigate }: { addon: string; onNavigate: (path: string) => void }) {
  return (
    <FeaturePage
      title={__('Widgets ✨', 'my-plugin')}
      summaryNoun={__('Widgets', 'my-plugin')}
      source={SOURCE}
      categories={WIDGET_CATEGORIES}
      searchPlaceholder={__('Search Widgets...', 'my-plugin')}
      fullWidthTabs
      addon={addon}
      onClearAddon={() => onNavigate('widgets')}
      onNavigate={onNavigate}
    />
  );
}
