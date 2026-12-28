import { __ } from '../wp';
import { Icon } from './icons';
import Button from './ui/Button';
import Modal from './ui/Modal';

interface TourIntroModalProps {
  open: boolean;
  title: string;
  description: string;
  onStart: () => void;
  onPass: () => void;
  onClose: () => void;
}

export default function TourIntroModal({
  open,
  title,
  description,
  onStart,
  onPass,
  onClose,
}: TourIntroModalProps) {
  return (
    <Modal open={open} label={__('Dashboard tour introduction', 'my-plugin')} onClose={onClose}>
      <div className="rtm-tour-intro">
        <div className="rtm-tour-intro__art" aria-hidden="true">
          <span className="rtm-tour-intro__spark rtm-tour-intro__spark--one" />
          <span className="rtm-tour-intro__spark rtm-tour-intro__spark--two" />
          <Icon name="tour-guide" size={76} className="rtm-tour-intro__image" />
        </div>
        <div className="rtm-tour-intro__content">
          <span className="rtm-tour-intro__eyebrow">{__('SHORT GUIDE', 'my-plugin')}</span>
          <h2 className="rtm-tour-intro__title">{title}</h2>
          <p className="rtm-tour-intro__text">{description}</p>
          <div className="rtm-tour-intro__actions">
            <Button onClick={onPass}>{__('I\'ll Pass', 'my-plugin')}</Button>
            <Button variant="primary" icon="play" onClick={onStart}>
              {__('Start Tour', 'my-plugin')}
            </Button>
          </div>
        </div>
      </div>
    </Modal>
  );
}
