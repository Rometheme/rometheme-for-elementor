import { useState, __ } from '../wp';
import * as api from '../api';
import { getLayoutContent, getSavedTemplateContent } from '../api/quickstart';
import { insertElementorContent } from '../utils/elementor';
import { recordReviewSuccess } from './useReviewPrompt';
import type { ToastTone } from './useToast';
import type { KitTemplate } from '../types/templatekits';
import type { LayoutTemplate, QuickStartConfig } from '../types/quickstart';

type Notify = (tone: ToastTone, text: string) => void;

export function useQuickStartImport(config: QuickStartConfig, notify: Notify, onDone: () => void) {
  const [importing, setImporting] = useState('');

  const run = async (key: string, title: string, load: () => Promise<unknown[]>) => {
    setImporting(key);
    try {
      insertElementorContent(await load());
      recordReviewSuccess('template-kit-imported');
      notify('success', `${title} ${__('imported.', 'my-plugin')}`);
      onDone();
    } catch (e) {
      notify('error', (e as Error).message || __('This template could not be imported.', 'my-plugin'));
    } finally {
      setImporting('');
    }
  };

  const importLayout = (template: LayoutTemplate) =>
    run(`layout-${template.template_id}`, template.post_title, () => getLayoutContent(config, template.template_id));

  const importKitTemplate = (hash: string, template: KitTemplate) =>
    run(`kit-${hash}-${template.index}`, template.name, async () => {
      const id = template.importedId || (await api.importKitTemplate(hash, template.index, false, true)).importedId;
      return getSavedTemplateContent(config, id);
    });

  return { importing, importLayout, importKitTemplate };
}
