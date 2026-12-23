import { Modal } from './ui';
import { youtubeEmbedUrl } from '../constants/links';

interface VideoModalProps {
  videoId: string;
  title: string;
  open: boolean;
  onClose: () => void;
}

export default function VideoModal({ videoId, title, open, onClose }: VideoModalProps) {
  return (
    <Modal open={open} label={title} size="video" onClose={onClose}>
      <div className="rtm-modal__frame">
        <iframe
          src={youtubeEmbedUrl(videoId)}
          title={title}
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
          referrerPolicy="strict-origin-when-cross-origin"
          allowFullScreen
        />
      </div>
    </Modal>
  );
}
