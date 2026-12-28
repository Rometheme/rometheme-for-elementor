import { __ } from "../wp";
import type { ChangelogVersion, ChangelogType } from "../types/changelog";
import BrandLogo from "./BrandLogo";
import ChangelogEntries from "./ChangelogEntries";
import { Badge, Button, Modal } from "./ui";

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

interface ChangelogModalProps {
  open: boolean;
  version: ChangelogVersion;
  onDismiss: () => void;
  onSeeMore: () => void;
}

const MAX_VISIBLE_ENTRIES = 10;

export default function ChangelogModal({
  open,
  version,
  onDismiss,
  onSeeMore,
}: ChangelogModalProps) {
  const visibleEntries = version.entries.slice(0, MAX_VISIBLE_ENTRIES);
  const hasMoreEntries = version.entries.length > MAX_VISIBLE_ENTRIES;

  return (
    <Modal
      open={open}
      label={__("What's new in RTMKit", "my-plugin")}
      size="lg"
      onClose={onDismiss}
    >
      <div className="rtm-changelog-modal">
        <header className="rtm-changelog-modal__header">
          <div className="rtm-changelog-modal__identity">
            <BrandLogo size="md" />
            <span
              className="rtm-changelog-modal__divider"
              aria-hidden="true"
            />
            <div className="rtm-changelog-modal__release">
              <p className="rtm-changelog-modal__eyebrow">
                {__("WHAT'S NEW", "my-plugin")}
              </p>
              <h2 className="rtm-changelog-modal__title">
                {__("Version", "my-plugin")} {version.version}
              </h2>
              <p className="rtm-changelog-modal__date">
                {version.dateLabel || version.date}
              </p>
            </div>
          </div>
          <div className="rtm-changelog-modal__counts">
            {CHANGELOG_SECTIONS.map(({ type, title, tone }) =>
              version.counts[type] > 0 ? (
                <Badge key={type} tone={tone} dot={false}>
                  {__(title, "my-plugin")}: {version.counts[type]}
                </Badge>
              ) : null,
            )}
          </div>
        </header>

        <div className="rtm-changelog-modal__content">
          <ChangelogEntries entries={visibleEntries} />
        </div>

        <div className="rtm-changelog-modal__actions">
          {hasMoreEntries && (
            <Button variant="link" onClick={onSeeMore}>
              {__("See more", "my-plugin")}
            </Button>
          )}
          <Button variant="primary" onClick={onDismiss}>
            {__("Dismiss", "my-plugin")}
          </Button>
        </div>
      </div>
    </Modal>
  );
}
