import { useState, __ } from "../../wp";
import { Button, Select, TextField, Toast } from "../../components/ui";
import ResourceState from "../../components/ResourceState";
import { useSettings } from "../../hooks/useSettings";
import { useToast } from "../../hooks/useToast";

export type RecaptchaVersion = "v2" | "v3";
export type RecaptchaKeyField = "siteKey" | "secretKey";

export interface RecaptchaKeyPair {
  siteKey: string;
  secretKey: string;
}

export interface RecaptchaSettings {
  available: boolean;
  version: RecaptchaVersion;
  keys: Record<RecaptchaVersion, RecaptchaKeyPair>;
}

type Draft = RecaptchaSettings | null;

interface Change {
  /** Field identifier: `"v2.siteKey"`, `"v3.secretKey"`, or `"version"`. */
  field: string;
  value: string;
}

const KEY_FIELDS: RecaptchaKeyField[] = ["siteKey", "secretKey"];

const VERSION_OPTIONS = [
  { value: "v2", label: "reCAPTCHA v2" },
  { value: "v3", label: "reCAPTCHA v3" },
];

/**
 * Ensures reCAPTCHA settings always have a complete shape (v2 and v3 string keys),
 * even when the server returns empty or missing fields.
 *
 * @param value - Raw settings from the API.
 * @returns Normalized reCAPTCHA settings.
 */
function normalize(value?: RecaptchaSettings | null): RecaptchaSettings {
  const keys = (value?.keys ?? {}) as Partial<RecaptchaSettings["keys"]>;

  const pair = (version: RecaptchaVersion): RecaptchaKeyPair => ({
    siteKey: keys[version]?.siteKey ?? "",
    secretKey: keys[version]?.secretKey ?? "",
  });

  return {
    available: !!value?.available,
    version: value?.version === "v2" ? "v2" : "v3",
    keys: { v2: pair("v2"), v3: pair("v3") },
  };
}

/**
 * Self-contained reCAPTCHA settings form that loads data via `useSettings`,
 * tracks local draft state, and persists changes.
 */
export default function RecaptchaSettingsForm() {
  // All hooks must run before any early return.
  const { toast, show, dismiss } = useToast();
  const settings = useSettings(show);

  type SaveKeyField = Parameters<typeof settings.saveKey>[0];

  // Assert concrete state tuple types because the `../../wp` wrapper is loosely typed.
  const [draft, setDraft] = useState(null as Draft) as [
    Draft,
    (next: Draft) => void,
  ];
  const [saving, setSaving] = useState(false) as [
    boolean,
    (next: boolean) => void,
  ];

  if (!settings.data) {
    return (
      <ResourceState
        error={settings.error}
        loading={settings.loading}
        label={__("Loading settings", "my-plugin")}
        skeleton="settings-form"
        onRetry={() => settings.reload()}
      />
    );
  }

  const saved = normalize(settings.data.recaptcha as RecaptchaSettings);

  if (!saved.available) return null;

  const current = draft ?? saved;
  const currentKeys = current.keys[current.version];

  // Persist only changes for the currently selected version.
  const changes: Change[] = [];

  if (draft) {
    const version = draft.version;

    // 1. Save version first.
    if (version !== saved.version) {
      changes.push({ field: "version", value: version });
    }

    // 2. Save keys for the selected version.
    for (const key of KEY_FIELDS) {
      const next = draft.keys[version][key];

      if (next !== saved.keys[version][key]) {
        changes.push({ field: key, value: next });
      }
    }
  }

  const dirty = changes.length > 0;
  const busy = saving || !!settings.savingKey;

  const setVersion = (version: RecaptchaVersion) => {
    setDraft({
      ...current,
      version,
    });
  };

  const setKeys = (patch: Partial<RecaptchaKeyPair>) => {
    setDraft({
      ...current,
      keys: {
        ...current.keys,
        [current.version]: {
          ...currentKeys,
          ...patch,
        },
      },
    });
  };

  const handleSave = async () => {
    if (!dirty || busy) {
      return;
    }

    setSaving(true);

    try {
      for (const change of changes) {
        const result: unknown = await settings.saveKey(
          change.field as SaveKeyField,
          change.value,
        );

        if (result === false) {
          throw new Error(`Failed to save ${change.field}`);
        }
      }

      await settings.reload();

      setDraft(null);

      show(
        "success",
        __("reCAPTCHA settings saved successfully.", "my-plugin"),
      );
    } catch (error) {
      console.error("[RecaptchaSettingsForm] Failed to save", error);

      try {
        await settings.reload();
      } catch {
        // Ignore reload error; keep the current draft intact.
      }

      show(
        "error",
        error instanceof Error
          ? error.message
          : __("Failed to save reCAPTCHA settings.", "my-plugin"),
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <section>
      <p className="rtm-field__description rtm-text-muted mb-3">
        reCAPTCHA is a free service that protects your website from spam and abuse. It uses advanced risk analysis techniques to tell humans and bots apart.
      </p>
      <div className="row g-3">
        <div className="col-12 col-lg-2">
          <label className="form-label">reCaptcha Version</label>
          <Select
            className="w-100"
            value={current.version}
            options={VERSION_OPTIONS}
            disabled={busy}
            onChange={(v: string) => setVersion(v as RecaptchaVersion)}
          />
        </div>

        <div className="col-12 col-lg-5">
          <TextField
            label="Site Key"
            type="password"
            value={currentKeys.siteKey}
            disabled={busy}
            onChange={(v) => setKeys({ siteKey: v.trim() })}
          />
        </div>

        <div className="col-12 col-lg-5">
          <TextField
            label="Secret Key"
            type="password"
            value={currentKeys.secretKey}
            disabled={busy}
            onChange={(v) => setKeys({ secretKey: v.trim() })}
          />
        </div>
      </div>

      <p className="rtm-field__description rtm-text-muted mt-2">
        Configure your Google reCAPTCHA keys via the admin panel. Don&apos;t
        have one yet?{" "}
        <a
          className="rtm-btn rtm-btn--link rtm-key-field__link"
          href="https://www.google.com/recaptcha/admin/create"
          target="_blank"
          rel="noopener noreferrer"
        >
          Create from here.
        </a>
      </p>

      <div className="d-flex justify-content-end mt-3">
        <Button
          variant="primary"
          disabled={!dirty || busy}
          onClick={handleSave}
        >
          {saving
            ? __("Saving...", "my-plugin")
            : __("Save changes", "my-plugin")}
        </Button>
      </div>

      <Toast toast={toast} onDismiss={dismiss} />
    </section>
  );
}
