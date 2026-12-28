import { __ } from '../wp';
import { Button, Modal } from './ui';
import { Icon } from './icons';
import { LINKS } from '../constants/links';
import { useReviewPrompt } from '../hooks/useReviewPrompt';

const STARS = [0, 1, 2, 3, 4];

export default function ReviewPrompt() {
  const {
    visible,
    teaserVisible,
    open,
    openModal,
    closeModal,
    markReviewed,
    snooze,
    decline,
  } = useReviewPrompt();

  if (!visible) return null;

  return (
    <>
      <div className="rtm-rate-fab">
        <div className="rtm-rate-fab__teaser-mask" aria-hidden={!teaserVisible}>
          <div
            className={`rtm-rate-fab__teaser${teaserVisible ? ' is-visible' : ''}`}
          >
            <span>
              {__('Enjoying RTMKit? Leave a quick review', 'my-plugin')}
            </span>
          </div>
        </div>
        <Button
          variant="secondary"
          icon="star-fill"
          className="rtm-rate-fab__btn"
          ariaLabel={__('Rate RTMKit on WordPress.org', 'my-plugin')}
          aria-haspopup="dialog"
          aria-expanded={open}
          onClick={openModal}
        >
          {__('Rate us', 'my-plugin')}
        </Button>
      </div>

      <Modal
        open={open}
        label={__('Rate RTMKit on WordPress.org', 'my-plugin')}
        onClose={closeModal}
      >
        <div className="rtm-review-modal">
          <div className="rtm-review-modal__stars" aria-hidden="true">
            {STARS.map((index) => (
              <Icon key={index} name="star-fill" size={18} />
            ))}
          </div>

          <h2 className="rtm-review-modal__title">
            {__('Enjoying RTMKit so far?', 'my-plugin')}
          </h2>

          <p className="rtm-review-modal__text">
            {__(
              "We're a small independent team keeping RTMKit fast, modular, and free. If it saved you time, could you spare 30 seconds to leave a quick rating on WordPress.org?",
              'my-plugin',
            )}
          </p>

          <div className="rtm-review-modal__actions">
            <Button
              variant="primary"
              icon="star-fill"
              iconEnd="arrow-up-right"
              href={LINKS.reviewRtmkit}
              external
              block
              onClick={markReviewed}
            >
              {__("Yes, I'd love to leave a review", 'my-plugin')}
            </Button>

            <div className="rtm-review-modal__secondary">
              <Button variant="secondary" block onClick={snooze}>
                {__('Maybe later', 'my-plugin')}
              </Button>
              <Button variant="ghost" block onClick={decline}>
                {__('I already did / No thanks', 'my-plugin')}
              </Button>
            </div>
          </div>

          <div className="rtm-review-modal__footer">
            <Button
              variant="link-muted"
              href={LINKS.support}
              external
              className="rtm-review-modal__support"
            >
              {__('Having an issue? Contact our support team first →', 'my-plugin')}
            </Button>
          </div>
        </div>
      </Modal>
    </>
  );
}
