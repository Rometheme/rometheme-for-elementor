import { __ } from "../../wp";
import * as api from "../../api";
import { useCachedResource } from "../../hooks/useCachedResource";
import type { ChangelogData, ChangelogType } from "../../types/changelog";
import PageHeader from "../../components/PageHeader";
import ResourceState from "../../components/ResourceState";
import ChangelogEntries from "../../components/ChangelogEntries";
import { Badge, Card, CardHeader } from "../../components/ui";

const CHANGELOG_SECTIONS: {
  type: ChangelogType;
  title: string;
  tone: "accent" | "neutral" | "danger" | "warning";
}[] = [
  { type: "new", title: "New", tone: "accent" },
  { type: "update", title: "Updates", tone: "neutral" },
  { type: "fix", title: "Fixes", tone: "danger" },
  { type: "other", title: "Other", tone: "warning" },
];

export default function Changelog() {
  const changelog = useCachedResource<ChangelogData>(
    "changelog",
    api.getChangelog,
  );
  const data = changelog.data;

  return (
    <div className="rtm-page rtm-changelog">
      <PageHeader title={__("Changelog", "my-plugin")} />

      {!data ? (
        <ResourceState
          error={changelog.error}
          loading={changelog.loading}
          label={__("Loading changelog", "my-plugin")}
          skeleton="changelog"
          onRetry={() => changelog.reload()}
        />
      ) : (
        <>
          {data.versions.map((version, versionIndex) => (
            <Card
              className="rtm-changelog__version-card"
              key={`${version.version}-${versionIndex}`}
            >
              <CardHeader
                title={`${__("Version", "my-plugin")} ${version.version}`}
                subtitle={version.dateLabel || version.date}
                action={
                  <div className="rtm-changelog__counts">
                    {CHANGELOG_SECTIONS.map(({ type, title, tone }) =>
                      version.counts[type] > 0 ? (
                        <Badge key={type} tone={tone} dot={false}>
                          {__(title, "my-plugin")}: {version.counts[type]}
                        </Badge>
                      ) : null,
                    )}
                  </div>
                }
              />
              <ChangelogEntries entries={version.entries} />
            </Card>
          ))}

          {!data.versions.length && (
            <Card>
              <p>{__("No changelog entries are available.", "my-plugin")}</p>
            </Card>
          )}
        </>
      )}
    </div>
  );
}
