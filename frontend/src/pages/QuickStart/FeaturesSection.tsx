import { __, useSelect } from "../../wp";
import { Card, CardHeader, Button } from "../../components/ui";
import AddonCard from "../../components/AddonCard";
import { STORE_NAME } from "../../store";
import {
  ADDON_CARD_FEATURES,
  DASHBOARD_ADDON_LIMIT,
  DASHBOARD_FEATURED_ADDONS,
} from "../../constants/dashboard";
import { ADDON_CONTENT } from "../../constants/addons";
import { linkTo } from "../../router";
import type { Addon } from "../../types/dashboard";

interface FeaturesSectionProps {
  upgradeUrl: string;
  userIsPro: boolean;
  onNavigate: (path: string) => void;
}

export default function FeaturesSection({
  upgradeUrl,
  userIsPro,
  onNavigate,
}: FeaturesSectionProps) {
  const addons: Addon[] = useSelect(
    (select: any) => select(STORE_NAME).getAddons(),
    [],
  );
  const featured = DASHBOARD_FEATURED_ADDONS.map((slug) =>
    addons.find((addon) => addon.slug === slug),
  ).filter((addon): addon is Addon => Boolean(addon));
  const visible = [
    ...featured,
    ...addons.filter((addon) => !featured.includes(addon)),
  ].slice(0, DASHBOARD_ADDON_LIMIT);

  if (visible.length === 0) {
    return null;
  }

  const addonsLink = linkTo("addons", onNavigate);

  return (
    <Card className="rtm-features">
      <CardHeader
        title={__("RTM Features", "my-plugin")}
        action={
          <Button variant="link" iconEnd="chevron-right" {...addonsLink}>
            {__("Addons Manager", "my-plugin")}
          </Button>
        }
      />

      {visible.length ? (
        <div className="rtm-features__grid">
          {visible.map((addon) => {
            const content = ADDON_CONTENT[addon.slug];
            const locked = !!addon.isPro && !userIsPro;
            return (
              <AddonCard
                key={addon.slug}
                name={content?.name ?? addon.name}
                description={
                  content
                    ? __(content.description, "my-plugin")
                    : addon.description
                }
                image={addon.image}
                comingSoon={addon.comingSoon}
                pro={locked}
                features={(content?.features ?? ADDON_CARD_FEATURES).map(
                  (feature) => __(feature, "my-plugin"),
                )}
              >
                {locked && !addon.comingSoon ? (
                  <Button
                    variant="primary"
                    icon="crown"
                    block
                    href={upgradeUrl}
                    external
                  >
                    {__("Learn More", "my-plugin")}
                  </Button>
                ) : (
                  <Button
                    icon={addon.installed ? "settings" : "download"}
                    block
                    disabled={addon.comingSoon}
                    href={addonsLink.href}
                    onClick={addonsLink.onClick}
                  >
                    {addon.comingSoon
                      ? __("Coming Soon", "my-plugin")
                      : addon.installed
                        ? __("Manage", "my-plugin")
                        : __("Install", "my-plugin")}
                  </Button>
                )}
              </AddonCard>
            );
          })}
        </div>
      ) : (
        <p className="rtm-empty">
          {__("Addon list is not available right now.", "my-plugin")}
        </p>
      )}
    </Card>
  );
}
