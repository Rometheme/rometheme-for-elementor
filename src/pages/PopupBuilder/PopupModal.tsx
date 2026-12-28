import { useEffect, useState, __ } from '../../wp';
import { Button, Modal, SwitchField, TextField } from '../../components/ui';
import ModalBrandHeader from '../../components/ModalBrandHeader';
import type { PopupItem, PopupPayload } from '../../types/popup';

interface PopupModalProps {
  open: boolean;
  item: PopupItem | null;
  newUrl: string;
  saving: boolean;
  onSave: (payload: PopupPayload) => void;
  onClose: () => void;
}

export default function PopupModal({ open, item, newUrl, saving, onSave, onClose }: PopupModalProps) {
  const [title, setTitle] = useState('');
  const [active, setActive] = useState(true);
  const [creating, setCreating] = useState(false);

  useEffect(() => {
    if (!open) return;
    setTitle(item?.title ?? '');
    setActive(item ? item.status === 'publish' : true);
    setCreating(false);
  }, [open, item]);

  const submit = (e: Event) => {
    e.preventDefault();
    const name = title.trim();
    if (!name) return;
    if (item) {
      onSave({ id: item.id, title: name, active });
      return;
    }
    setCreating(true);
    window.location.href = `${newUrl}&title=${encodeURIComponent(name)}`;
  };

  return (
    <Modal open={open} label={item ? __('Edit Popup', 'my-plugin') : __('Add New Popup', 'my-plugin')} onClose={onClose}>
      <form className="rtm-tb-modal" onSubmit={submit}>
        <ModalBrandHeader title={__('Popup Builder', 'my-plugin')} />

        <div className="rtm-tb-modal__body rtm-tb-modal__body--compact">
          <TextField
            label={__('Popup Title', 'my-plugin')}
            value={title}
            placeholder={__('e.g. Newsletter Popup', 'my-plugin')}
            description={item ? undefined : __('You’ll design its content with Elementor in the next step.', 'my-plugin')}
            required
            autoFocus
            onChange={setTitle}
          />
          {item && (
            <SwitchField
              label={__('Status', 'my-plugin')}
              description={__('Only published popups are shown to visitors.', 'my-plugin')}
              checked={active}
              onChange={setActive}
            />
          )}
        </div>

        <div className="rtm-tb-modal__footer">
          <Button block onClick={onClose}>
            {__('Cancel', 'my-plugin')}
          </Button>
          <Button block variant="primary" type="submit" loading={saving || creating} disabled={!title.trim()}>
            {item ? __('Save Changes', 'my-plugin') : __('Create', 'my-plugin')}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
