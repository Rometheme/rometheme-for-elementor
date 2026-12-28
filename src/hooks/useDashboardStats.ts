import { __, useSelect } from '../wp';
import { useCachedResource } from './useCachedResource';
import { getExtensions, getWidgets } from '../api';
import { STORE_NAME } from '../store';
import { linkTo } from '../router';
import type { FeatureList } from '../types/features';
import type { Addon, StatItem } from '../types/dashboard';
import type { DashboardInfo } from '../types/store';
import { rtmkit } from '../rtmkit';

const ratio = (list: { active: boolean }[] | undefined) =>
  list ? `${list.filter((i) => i.active).length}/${list.length}` : '–';

export function useDashboardStats(data: DashboardInfo, onNavigate: (path: string) => void): StatItem[] {
  const widgets = useCachedResource<FeatureList>('widgets', getWidgets).data;
  const extensions = useCachedResource<FeatureList>('extensions', getExtensions).data;
  const addons: Addon[] = useSelect((select: any) => select(STORE_NAME).getAddons(), []);
  const version = window.MY_PLUGIN?.version ?? '';

  const stats: StatItem[] = [
    {
      key: 'widgets',
      icon: 'download',
      value: ratio(widgets?.items),
      title: __('Widgets Enabled', 'my-plugin'),
      label: __('Manage Widgets', 'my-plugin'),
      ...linkTo('widgets', onNavigate),
    },
    {
      key: 'extensions',
      icon: 'download',
      value: ratio(extensions?.items),
      title: __('Extensions Enabled', 'my-plugin'),
      label: __('Manage Extensions', 'my-plugin'),
      ...linkTo('modules', onNavigate),
    },
    {
      key: 'addons',
      icon: 'download',
      value: ratio(addons.filter((a) => !a.comingSoon)),
      title: __('Addons Enabled', 'my-plugin'),
      label: __('Manage Addons', 'my-plugin'),
      ...linkTo('addons', onNavigate),
    },
    {
      key: 'version',
      icon: data.isPro ? 'crown' : 'download',
      value: version ? `v${version}` : '–',
      title: data.isPro ? __('Pro Version', 'my-plugin') : __('RTMKit Version', 'my-plugin'),
      label: __('View System Report', 'my-plugin'),
      ...linkTo('system', onNavigate),
    },
  ];

  return rtmkit.hooks.filters.doFilter('dashboard:stats', stats, {
    context: { data },
  });
}
