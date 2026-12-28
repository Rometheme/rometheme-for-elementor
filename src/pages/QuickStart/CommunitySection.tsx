import { __ } from '../../wp';
import { Card, CardHeader } from '../../components/ui';
import LinkCard from '../../components/LinkCard';
import { COMMUNITY_LINKS } from '../../constants/dashboard';

export default function CommunitySection() {
  return (
    <Card className="rtm-community">
      <CardHeader title={__('Join Our Community', 'my-plugin')} />
      <div className="rtm-community__grid">
        {COMMUNITY_LINKS.map((link) => (
          <LinkCard key={link.title} {...link} />
        ))}
      </div>
    </Card>
  );
}
