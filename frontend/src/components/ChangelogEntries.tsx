import { __, useState } from "../wp";
import type { ChangelogEntry, ChangelogType } from "../types/changelog";
import { Segmented } from "./ui";
import type { SegmentedOption } from "../types/ui";

const ENTRY_TYPES: { value: ChangelogType; label: string }[] = [
  { value: "new", label: "New" },
  { value: "update", label: "Updates" },
  { value: "fix", label: "Fixes" },
  { value: "other", label: "Other" },
];

interface ChangelogEntriesProps {
  entries: ChangelogEntry[];
}

export default function ChangelogEntries({
  entries,
}: ChangelogEntriesProps) {
  const [activeType, setActiveType] = useState(
    () => entries.find((entry) => entry.type)?.type ?? "new",
  );
  const options: SegmentedOption<ChangelogType>[] = ENTRY_TYPES.map(
    ({ value, label }) => ({
      value,
      label: `${__(label, "my-plugin")} (${entries.filter((entry) => entry.type === value).length})`,
    }),
  );
  const activeEntries = entries.filter((entry) => entry.type === activeType);

  return (
    <div className="rtm-changelog-entries">
      <Segmented
        options={options}
        value={activeType}
        ariaLabel={__("Changelog entry type", "my-plugin")}
        onChange={setActiveType}
      />
      {activeEntries.length ? (
        <ul className="rtm-changelog-entries__list">
          {activeEntries.map((entry, index) => (
            <li
              className="rtm-changelog-entries__item"
              key={`${activeType}-${index}`}
            >
              {entry.text}
            </li>
          ))}
        </ul>
      ) : (
        <p className="rtm-changelog-entries__empty">
          {__("No entries in this category.", "my-plugin")}
        </p>
      )}
    </div>
  );
}
