import { useEffect, useRef } from "@/wp";
import { rtmkit } from "@/rtmkit";
import type { SettingsTab } from "@/types/manager";
export const SETTINGS_TAB_MOUNT_HOOK = "rtmkit/settings_tab_mount";
export const SETTINGS_TAB_UNMOUNT_HOOK = "rtmkit/settings_tab_unmount";

export interface SettingsExtensionContext {
  /** DOM root owned by this extension slot. */
  element: HTMLDivElement;
  /** Currently active Settings tab. */
  tab: SettingsTab;
}

interface SettingsExtensionSlotProps {
  tab: SettingsTab;
  className?: string;
}

/**
 * Provides a DOM extension point for Vanilla JavaScript addons.
 *
 * A mount callback may return a cleanup function. That cleanup is executed
 * when the action is removed or when the user leaves the current tab.
 */
export default function SettingsExtensionSlot({
  tab,
  className = "",
}: SettingsExtensionSlotProps) {
  const elementRef = useRef(null) as { current: HTMLDivElement | null };

  useEffect(() => {
    const element = elementRef.current;

    if (!element) {
      return;
    }

    const actions = rtmkit.hooks.actions;
    const context: SettingsExtensionContext = { element, tab };

    // Map registration IDs to their returned cleanup functions.
    // A null value means the callback has been mounted but returned no cleanup.
    const mounted = new Map<number, (() => void) | null>();

    type ActionRegistration = ReturnType<typeof actions.getActions>[number];

    const mountRegistration = (registration: ActionRegistration) => {
      if (mounted.has(registration.id)) {
        return;
      }

      // Set this before invoking the callback to protect against re-entrant
      // registrations from inside an addon callback.
      mounted.set(registration.id, null);

      const cleanup = actions.runAction(
        SETTINGS_TAB_MOUNT_HOOK,
        registration,
        context,
      );

      if (typeof cleanup === "function") {
        const registrationStillExists = actions
          .getActions(SETTINGS_TAB_MOUNT_HOOK)
          .some((item) => item.id === registration.id);

        if (mounted.has(registration.id) && registrationStillExists) {
          mounted.set(registration.id, cleanup as () => void);
        } else {
          // The addon may unregister itself while its mount callback runs.
          // In that case, immediately release the resources it just created.
          try {
            (cleanup as () => void)();
          } catch (error) {
            console.error("Error cleaning up a Settings extension:", error);
          }
        }
      }
    };

    const unmountRegistration = (registrationId: number) => {
      if (!mounted.has(registrationId)) {
        return;
      }

      const cleanup = mounted.get(registrationId);
      mounted.delete(registrationId);

      if (typeof cleanup === "function") {
        try {
          cleanup();
        } catch (error) {
          console.error("Error cleaning up a Settings extension:", error);
        }
      }
    };

    // Subscribe before taking the initial snapshot. This also supports addons
    // whose scripts register actions after this React component has mounted.
    const unsubscribe = actions.subscribe(SETTINGS_TAB_MOUNT_HOOK, (change) => {
      if (change.type === "added") {
        mountRegistration(change.registration);
      } else {
        unmountRegistration(change.registration.id);
      }
    });

    actions.getActions(SETTINGS_TAB_MOUNT_HOOK).forEach(mountRegistration);

    return () => {
      // Stop receiving registration changes before running teardown actions.
      unsubscribe();

      actions.doAction(SETTINGS_TAB_UNMOUNT_HOOK, context);

      // Clean up in reverse mount order, similar to stack unwinding.
      [...mounted.keys()].reverse().forEach(unmountRegistration);

      // The slot owns this DOM subtree, so it is safe to clear its children.
      element.replaceChildren();
    };
  }, [tab]);

  return (
    <div
      ref={elementRef}
      className={`rtmkit-settings-extension-slot ${className}`.trim()}
      data-settings-tab={tab}
    />
  );
}
