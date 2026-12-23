import { useState, __, apiFetch } from "../../wp";
import { Button, Toast } from "../../components/ui";
import { useToast } from "../../hooks/useToast";
import { Icon } from "../../components/icons";
import PanelCard from "../../components/PanelCard";

/** Duration (ms) to display the success checkmark icon after clearing cache. */
const SUCCESS_ICON_DURATION = 2000;

/**
 * Cache management panel card for manually clearing RTMKit caches.
 */
export default function CacheManagementCard() {
  const [clearing, setClearing] = useState(false);
  const [cleared, setCleared] = useState(false);
  const { toast, show, dismiss } = useToast();

  const handleClearCache = async () => {
    if (clearing) return;
    setClearing(true);
    setCleared(false);

    try {
      const res = await apiFetch({
        path: "/rtmkit/v1/cache/clear",
        method: "POST",
      });

      show("success", res?.message || __("Cache cleared successfully."));

      // Briefly show the checkmark icon before resetting back to the sync icon.
      setCleared(true);
      setTimeout(() => setCleared(false), SUCCESS_ICON_DURATION);
    } catch (err: any) {
      show("error", err?.message || __("Failed to clear cache. Please try again."));
    } finally {
      setClearing(false);
    }
  };

  return (
    <>
      <PanelCard title={__("Cache Management")}>
        <p className="rtm-cache__intro">
          {__("Manage the cache to ensure your site always shows the latest changes. You can clear the cache or set up automatic cache management.")}
        </p>

        <div className="rtm-cache__item">
          <div className="rtm-cache__icon" aria-hidden="true">
            <span className="rtm-cache__art">
              <i className="fa-solid fa-database rtm-cache__art-db" />
              <span
                className={[
                  "rtm-cache__art-badge",
                  clearing ? "is-rotating" : "",
                  cleared ? "is-success" : "",
                ].filter(Boolean).join(" ")}
              >
                {/* Changing key retriggers the pop animation whenever the icon swaps. */}
                <i
                  key={cleared ? "done" : "sync"}
                  className={`fa-solid ${cleared ? "fa-check" : "fa-arrows-rotate"}`}
                />
              </span>
            </span>
          </div>

          <div className="rtm-cache__body">
            <h3 className="rtm-cache__title">{__("Clear Cache")}</h3>
            <p className="rtm-cache__desc">
              {__("Clear all cached data to apply your latest changes across the site.")}
            </p>
          </div>

          <Button
            variant="primary"
            icon="trash"
            loading={clearing}
            onClick={handleClearCache}
          >
            {clearing ? __("Clearing...") : __("Clear Cache")}
          </Button>
        </div>

        <div className="rtm-cache__note" role="note">
          <i className="fa-solid fa-circle-info" />
          <span>{__("Cache will be automatically refreshed after clearing.")}</span>
        </div>
      </PanelCard>

      <Toast toast={toast} onDismiss={dismiss} />
    </>
  );
}