import { __, forwardRef } from '../../wp';
import { Card, Badge, Button } from '../../components/ui';
import VideoThumb from '../../components/VideoThumb';
import { TUTORIAL_VIDEO_ID } from '../../constants/dashboard';
import { linkTo } from '../../router';

interface HeroCardProps {
  onNavigate: (path: string) => void;
}

const HeroCard = forwardRef(
  (
    { onNavigate }: HeroCardProps,
    ref: ((element: HTMLElement | null) => void) | { current: HTMLElement | null } | null
  ) => (
    <Card className="rtm-hero">
      <div className="rtm-hero__content">
        <div className="rtm-hero__copy">
          <Badge>{__('For elementor users by elementor user', 'my-plugin')}</Badge>
          <h2 className="rtm-hero__title">
            {__('Build Complete Elementor Sites', 'my-plugin')}
            <br />
            {__('Without Stacking Plugins', 'my-plugin')}
          </h2>
          <p className="rtm-hero__text">
            {__(
              'Create stunning WordPress websites with advanced motion, interactive elements, and creative tools — all within the Elementor workflow you already know.',
              'my-plugin'
            )}
          </p>
        </div>
        <div className="rtm-hero__actions">
          <Button variant="primary" icon="arrow-up-right" {...linkTo('templates', onNavigate)}>
            {__('Browse Template Kits', 'my-plugin')}
          </Button>
          <Button icon="arrow-up-right" {...linkTo('themebuilder', onNavigate)}>
            {__('Create Header & Footer', 'my-plugin')}
          </Button>
        </div>
      </div>
      <VideoThumb videoId={TUTORIAL_VIDEO_ID} label={__('Watch tutorial video', 'my-plugin')} className="rtm-hero__video" />
    </Card>
  )
);

export default HeroCard;
