import { useEffect, useState, __ } from '../../wp';
import { Button, Modal, SwitchField, TextField } from '../../components/ui';
import ModalBrandHeader from '../../components/ModalBrandHeader';
import type { MegaMenuItem, MegaMenuPayload } from '../../types/megamenu';

interface MegaMenuModalProps {
  open: boolean;
  item: MegaMenuItem | null;
  saving: boolean;
  onSave: (payload: MegaMenuPayload) => void;
  onClose: () => void;
}

export default function MegaMenuModal({ open, item, saving, onSave, onClose }: MegaMenuModalProps) {
  const [title, setTitle] = useState('');
  const [active, setActive] = useState(true);

  useEffect(() => {
    if (!open) return;
    setTitle(item?.title ?? '');
    setActive(item ? item.status === 'publish' : true);
  }, [open, item]);

  const submit = (e: Event) => {
    e.preventDefault();
    if (title.trim()) onSave({ id: item?.id, title: title.trim(), active });
  };

  return (
    <Modal open={open} label={item ? __('Edit Mega Menu', 'my-plugin') : __('Add New Mega Menu', 'my-plugin')} onClose={onClose}>
      <form className="rtm-tb-modal" onSubmit={submit}>
        <ModalBrandHeader title={__('Mega Menu Builder', 'my-plugin')} />

        <div className="rtm-tb-modal__body rtm-tb-modal__body--compact">
          <TextField
            label={__('Mega Menu Title', 'my-plugin')}
            value={title}
            placeholder={__('e.g. Shop Mega Menu', 'my-plugin')}
            description={item ? undefined : __('You’ll design its content with Elementor in the next step.', 'my-plugin')}
            required
            autoFocus
            onChange={setTitle}
          />
          <SwitchField
            label={__('Status', 'my-plugin')}
            description={__('Only published mega menus can be attached to a menu item.', 'my-plugin')}
            checked={active}
            onChange={setActive}
          />
          <p className="rtm-field__description">
            {__(
              'Panel width, alignment, open trigger and animation are set on the Mega Menu widget in Elementor.',
              'my-plugin'
            )}
          </p>
        </div>

        <div className="rtm-tb-modal__footer">
          <Button block onClick={onClose}>
            {__('Cancel', 'my-plugin')}
          </Button>
          <Button block variant="primary" type="submit" loading={saving} disabled={!title.trim()}>
            {item ? __('Save Changes', 'my-plugin') : __('Create', 'my-plugin')}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
