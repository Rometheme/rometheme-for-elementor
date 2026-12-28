import { __ } from '../wp';
import { Button, Card } from './ui';
import { Icon } from './icons';
import { LINKS } from '../constants/links';

export default function HelpNote() {
  return (
    <Card variant="inset" className="rtm-help-note">
      <Icon name="info" size={20} className="rtm-help-note__icon" />
      <p className="rtm-help-note__text">
        {__('Need help? Visit our', 'my-plugin')}{' '}
        <Button variant="link" href={LINKS.documentation} external>
          {__('Documentation', 'my-plugin')}
        </Button>{' '}
        {__('or contact our', 'my-plugin')}{' '}
        <Button variant="link" href={LINKS.support} external>
          {__('Support', 'my-plugin')}
        </Button>
      </p>
    </Card>
  );
}
