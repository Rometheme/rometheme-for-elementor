import { __ } from '../wp';
import { Card } from '../components/ui';

interface EmptyPageProps {
  title: string;
}

export default function EmptyPage({ title }: EmptyPageProps) {
  return (
    <div className="rtm-page">
      <Card>
        <h1 className="rtm-page__title">{title}</h1>
        <p className="rtm-page__muted">{__('Halaman ini belum dibuat.', 'my-plugin')}</p>
      </Card>
    </div>
  );
}
