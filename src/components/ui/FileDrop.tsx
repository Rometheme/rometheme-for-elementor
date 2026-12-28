import { useRef, useState } from '../../wp';
import { Icon } from '../icons';

interface FileDropProps {
  accept?: string;
  title: string;
  subtitle?: string;
  busy?: boolean;
  busyLabel?: string;
  onFile: (file: File) => void;
}

export default function FileDrop({ accept, title, subtitle, busy, busyLabel, onFile }: FileDropProps) {
  const input = useRef(null);
  const [dragging, setDragging] = useState(false);

  const pick = (files: FileList | null) => {
    const file = files?.[0];
    if (file && !busy) onFile(file);
  };

  return (
    <label
      className={`rtm-filedrop${dragging ? ' is-dragging' : ''}${busy ? ' is-busy' : ''}`}
      onDragOver={(e: DragEvent) => {
        e.preventDefault();
        setDragging(true);
      }}
      onDragLeave={() => setDragging(false)}
      onDrop={(e: DragEvent) => {
        e.preventDefault();
        setDragging(false);
        pick(e.dataTransfer?.files ?? null);
      }}
    >
      <input
        ref={input}
        type="file"
        className="rtm-filedrop__input"
        accept={accept}
        disabled={busy}
        onChange={(e: Event) => {
          const target = e.target as HTMLInputElement;
          pick(target.files);
          target.value = '';
        }}
      />
      <Icon name="upload-cloud" size={32} className="rtm-filedrop__icon" />
      <span className="rtm-filedrop__title">{busy && busyLabel ? busyLabel : title}</span>
      {subtitle && !busy && <span className="rtm-filedrop__subtitle">{subtitle}</span>}
    </label>
  );
}
