import { useState } from '../wp';
import { Icon } from './icons';
import VideoModal from './VideoModal';
import { youtubeThumbnail } from '../constants/links';

interface VideoThumbProps {
  videoId: string;
  label: string;
  className?: string;
}

export default function VideoThumb({ videoId, label, className = '' }: VideoThumbProps) {
  const [open, setOpen] = useState(false);

  return (
    <>
      <button
        type="button"
        className={`rtm-video ${className}`}
        aria-label={label}
        aria-haspopup="dialog"
        onClick={() => setOpen(true)}
      >
        <img className="rtm-video__img" src={youtubeThumbnail(videoId)} alt="" loading="lazy" />
        <span className="rtm-video__play">
          <Icon name="play" size={22} />
        </span>
      </button>
      <VideoModal videoId={videoId} title={label} open={open} onClose={() => setOpen(false)} />
    </>
  );
}
