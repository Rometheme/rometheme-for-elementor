import { __, sprintf, useWpFilter } from '../../wp';
import { Modal } from '../../components/ui';
import { Icon } from '../../components/icons';

interface LockedTypeModalProps {
  title: string;
  isPro: boolean;
  upgradeUrl: string;
  onClose: () => void;
}

export default function LockedTypeModal({ title, isPro, upgradeUrl, onClose }: LockedTypeModalProps) {
  const customAction = useWpFilter<any>('rtmkit.lockedModalAction', null, {
    title,
    isPro,
    upgradeUrl,
    onClose,
  });

  return (
    <Modal open={!!title} label={title} onClose={onClose}>
      <div className="rtm-locked">
        <span className="rtm-locked__icon">
          <Icon name="lock" size={22} />
        </span>
        <h2 className="rtm-locked__title">{sprintf(__('%s requires an additional plugin', 'my-plugin'), title)}</h2>
        <p className="rtm-locked__text">
          {__('Install and activate the companion plugin that provides this builder to use it.', 'my-plugin')}
        </p>
        {customAction}
      </div>
    </Modal>
  );
}
