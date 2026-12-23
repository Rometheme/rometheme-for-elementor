export type ChangelogType = "new" | "update" | "fix" | "other";

export interface ChangelogEntry {
  type: ChangelogType;
  text: string;
}

export interface ChangelogData {
  versions: ChangelogVersion[];
}

export interface ChangelogVersion {
  version: string;
  date: string;
  dateLabel: string;
  entries: ChangelogEntry[];
  counts: Record<ChangelogType, number>;
}

export interface ChangelogParams {
  version?: string;
  limit?: number;
}
