import { useEffect, useState, __ } from "../../wp";
import {
  Badge,
  Button,
  Select,
  SwitchField,
  TextField,
  Toast,
} from "../../components/ui";
import ResourceState from "../../components/ResourceState";
import { useToast } from "../../hooks/useToast";
import {
  getAiSettings,
  saveAiSettings,
  testAiConnection,
  type AiSettingsData,
} from "../../api";

const PROVIDER_LINKS: Record<string, { label: string; url: string }> = {
  gemini: {
    label: "Google AI Studio",
    url: "https://aistudio.google.com/app/apikey",
  },
  openai: {
    label: "OpenAI Platform",
    url: "https://platform.openai.com/api-keys",
  },
  anthropic: {
    label: "Anthropic Console",
    url: "https://console.anthropic.com/settings/keys",
  },
};

export default function AiSettingsForm() {
  const { toast, show, dismiss } = useToast();

  const [data, setData] = useState(null as AiSettingsData | null) as [
    AiSettingsData | null,
    (next: AiSettingsData | null) => void,
  ];
  const [loading, setLoading] = useState(true) as [
    boolean,
    (next: boolean) => void,
  ];
  const [error, setError] = useState("") as [string, (next: string) => void];

  const [enabled, setEnabled] = useState(true) as [
    boolean,
    (next: boolean) => void,
  ];
  const [allowEdit, setAllowEdit] = useState(true) as [
    boolean,
    (next: boolean) => void,
  ];
  const [provider, setProvider] = useState("gemini") as [
    string,
    (next: string) => void,
  ];
  const [model, setModel] = useState("gemini-3.5-flash-lite") as [
    string,
    (next: string) => void,
  ];
  const [apiKeyInput, setApiKeyInput] = useState("") as [
    string,
    (next: string) => void,
  ];

  const [saving, setSaving] = useState(false) as [
    boolean,
    (next: boolean) => void,
  ];
  const [testing, setTesting] = useState(false) as [
    boolean,
    (next: boolean) => void,
  ];

  const load = async () => {
    setLoading(true);
    setError("");
    try {
      const res = await getAiSettings();
      setData(res);
      setEnabled(!!res.enabled);
      setAllowEdit(!!res.allowEdit);
      setProvider(res.provider || "gemini");
      setModel(res.model || "gemini-3.5-flash-lite");
      setApiKeyInput("");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Failed to load AI settings.");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, []);

  if (!data) {
    return (
      <ResourceState
        error={error}
        loading={loading}
        label={__("Loading AI settings", "rometheme-for-elementor")}
        skeleton="settings-form"
        onRetry={load}
      />
    );
  }

  const providers = data.providers || {};
  const providerOptions = Object.keys(providers).map((key) => ({
    value: key,
    label: providers[key].label,
  }));

  const currentProvider = providers[provider];
  const modelOptions = currentProvider ? currentProvider.models : [];

  const handleProviderChange = (nextProvider: string) => {
    setProvider(nextProvider);
    const info = providers[nextProvider];
    if (info && info.default_model) {
      setModel(info.default_model);
    }
  };

  const dirty =
    enabled !== data.enabled ||
    allowEdit !== data.allowEdit ||
    provider !== data.provider ||
    model !== data.model ||
    apiKeyInput.trim() !== "";

  const busy = saving || testing;

  const handleSave = async () => {
    if (busy) return;
    setSaving(true);
    try {
      const saved = await saveAiSettings({
        enabled,
        allowEdit,
        provider,
        model,
        ...(apiKeyInput.trim() ? { apiKey: apiKeyInput.trim() } : {}),
      });
      setData(saved);
      setApiKeyInput("");
      show(
        "success",
        __("RTMKit AI settings saved successfully.", "rometheme-for-elementor"),
      );
    } catch (e) {
      show(
        "error",
        e instanceof Error
          ? e.message
          : __("Failed to save AI settings.", "rometheme-for-elementor"),
      );
    } finally {
      setSaving(false);
    }
  };

  const handleClearKey = async () => {
    if (busy) return;
    setSaving(true);
    try {
      const saved = await saveAiSettings({ clearApiKey: true });
      setData(saved);
      setApiKeyInput("");
      show("success", __("API key removed.", "rometheme-for-elementor"));
    } catch (e) {
      show(
        "error",
        e instanceof Error
          ? e.message
          : __("Failed to remove API key.", "rometheme-for-elementor"),
      );
    } finally {
      setSaving(false);
    }
  };

  const handleTest = async () => {
    if (busy) return;
    setTesting(true);
    try {
      const res = await testAiConnection({
        provider,
        model,
        ...(apiKeyInput.trim() ? { apiKey: apiKeyInput.trim() } : {}),
      });
      show(
        "success",
        `${__("Connection successful", "rometheme-for-elementor")} (${res.provider} / ${res.model}).`,
      );
    } catch (e) {
      show(
        "error",
        e instanceof Error
          ? e.message
          : __("AI connection test failed.", "rometheme-for-elementor"),
      );
    } finally {
      setTesting(false);
    }
  };

  const docLink = PROVIDER_LINKS[provider] || PROVIDER_LINKS.gemini;

  return (
    <section>
      <p className="rtm-field__description rtm-text-muted mb-3">
        {__(
          "Configure the built-in Elementor In-Editor AI Panel (BYOK). The panel reads the active page structure and detects whichever widget or container you select inside Elementor.",
          "rometheme-for-elementor",
        )}
      </p>

      <div className="d-flex flex-column gap-3 mb-3">
        <SwitchField
          label={__("Enable In-Editor AI Panel", "rometheme-for-elementor")}
          description={__(
            "Show the floating RTMKit AI Assistant inside the Elementor Editor.",
            "rometheme-for-elementor",
          )}
          checked={enabled}
          disabled={busy}
          onChange={setEnabled}
        />

        <SwitchField
          label={__("Allow AI to Edit Page & Widgets", "rometheme-for-elementor")}
          description={__(
            "Allow the AI panel to apply validated widget/container updates with automatic undo snapshots. Turn off for read-only analysis.",
            "rometheme-for-elementor",
          )}
          checked={allowEdit}
          disabled={busy || !enabled}
          onChange={setAllowEdit}
        />
      </div>

      <div className="row g-3">
        <div className="col-12 col-lg-3">
          <label className="form-label">
            {__("AI Provider", "rometheme-for-elementor")}
          </label>
          <Select
            className="w-100"
            value={provider}
            options={providerOptions}
            disabled={busy}
            onChange={handleProviderChange}
          />
        </div>

        <div className="col-12 col-lg-4">
          <label className="form-label">
            {__("Model", "rometheme-for-elementor")}
          </label>
          <Select
            className="w-100"
            value={model}
            options={modelOptions}
            disabled={busy}
            onChange={setModel}
          />
        </div>

        <div className="col-12 col-lg-5">
          <TextField
            label={__("API Key", "rometheme-for-elementor")}
            type="password"
            value={apiKeyInput}
            placeholder={
              data.hasApiKey
                ? `${data.maskedApiKey} (${__("saved", "rometheme-for-elementor")})`
                : __("Paste your API key here", "rometheme-for-elementor")
            }
            disabled={busy}
            onChange={(v) => setApiKeyInput(v)}
          />
        </div>
      </div>

      <div className="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
        <p className="rtm-field__description rtm-text-muted m-0">
          {data.hasApiKey ? (
            <Badge tone="accent">
              {__("API Key Configured", "rometheme-for-elementor")}
            </Badge>
          ) : (
            <Badge tone="warning">
              {__("No API Key", "rometheme-for-elementor")}
            </Badge>
          )}{" "}
          {__("Need a key? Get one from", "rometheme-for-elementor")}{" "}
          <a
            className="rtm-btn rtm-btn--link rtm-key-field__link"
            href={docLink.url}
            target="_blank"
            rel="noopener noreferrer"
          >
            {docLink.label}
          </a>
          .
        </p>

        <div className="d-flex align-items-center gap-2">
          {data.hasApiKey && (
            <Button variant="ghost" disabled={busy} onClick={handleClearKey}>
              {__("Remove Key", "rometheme-for-elementor")}
            </Button>
          )}
          <Button
            variant="secondary"
            disabled={busy || (!data.hasApiKey && !apiKeyInput.trim())}
            onClick={handleTest}
          >
            {testing
              ? __("Testing...", "rometheme-for-elementor")
              : __("Test Connection", "rometheme-for-elementor")}
          </Button>
          <Button
            variant="primary"
            disabled={!dirty || busy}
            onClick={handleSave}
          >
            {saving
              ? __("Saving...", "rometheme-for-elementor")
              : __("Save Changes", "rometheme-for-elementor")}
          </Button>
        </div>
      </div>

      <Toast toast={toast} onDismiss={dismiss} />
    </section>
  );
}
