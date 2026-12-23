import { useCallback, useEffect, useMemo, useRef, useState, __ } from "../wp";
import { Joyride } from "react-joyride";
import type { Step } from "react-joyride";
import * as api from "../api";
import { TOURS } from "../constants/tours";
import type { TourId } from "../constants/tours";
import {
  hasSeenTourVersion,
  saveSeenTourVersion,
  TourContext,
} from "../hooks/useTour";
import type { TourPersistence, TourStartOptions } from "../types/tours";
import { navigateToPath } from "../router";
import TourIntroModal from "./TourIntroModal";
import TourArrow from "./TourArrow";
import ChangelogModal from "./ChangelogModal";
import type { ChangelogVersion } from "../types/changelog";

const TOUR_ACCENT_COLOR = "#00cea7";
const CHANGELOG_DISMISSED_VERSION_KEY = "rtmkit-changelog-dismissed-version";

function readDismissedChangelogVersion(): string {
  try {
    return window.localStorage.getItem(CHANGELOG_DISMISSED_VERSION_KEY) ?? "";
  } catch (error) {
    console.error("Unable to read changelog preference from localStorage.", error);
    return "";
  }
}

function saveDismissedChangelogVersion(version: string): void {
  try {
    window.localStorage.setItem(CHANGELOG_DISMISSED_VERSION_KEY, version);
  } catch (error) {
    console.error("Unable to save changelog preference to localStorage.", error);
  }
}

export default function TourProvider({ children }: { children?: any }) {
  const [steps, setSteps] = useState([] as Step[]);
  const [running, setRunning] = useState(false);
  const [introOpen, setIntroOpen] = useState(false);
  const [introTitle, setIntroTitle] = useState(__("Meet The New RTMKit 3.0", "my-plugin"));
  const [introDescription, setIntroDescription] = useState(
    __("Take a quick tour to discover the new features and get started with RTMKit 3.0.", "my-plugin"),
  );
  const [persistence, setPersistence] = useState(
    null as TourPersistence | null,
  );
  const [currentPage, setCurrentPage] = useState(null as string | null);
  const [latestChangelog, setLatestChangelog] =
    useState(null as ChangelogVersion | null);
  const [changelogOpen, setChangelogOpen] = useState(false);
  const [dismissedChangelogVersion, setDismissedChangelogVersion] = useState(
    readDismissedChangelogVersion,
  );
  const autoToursStarted = useRef(new Set<TourId>());
  const changelogRequestStarted = useRef(false);
  const tourIsActive = useRef(false);
  tourIsActive.current = running || introOpen;

  useEffect(() => {
    if (currentPage !== "" || changelogRequestStarted.current) return;
    changelogRequestStarted.current = true;
    api
      .getChangelog()
      .then((data) => setLatestChangelog(data.versions[0] ?? null))
      .catch((error) => {
        console.error("Unable to load the latest changelog.", error);
      });
  }, [currentPage]);

  useEffect(() => {
    if (
      currentPage !== "" ||
      !latestChangelog ||
      introOpen ||
      running ||
      changelogOpen ||
      dismissedChangelogVersion === latestChangelog.version
    ) {
      return;
    }

    setChangelogOpen(true);
  }, [
    currentPage,
    latestChangelog,
    introOpen,
    running,
    changelogOpen,
    dismissedChangelogVersion,
  ]);

  useEffect(() => {
    if (currentPage !== "" && changelogOpen) {
      setChangelogOpen(false);
    }
  }, [currentPage, changelogOpen]);

  const dismissChangelog = useCallback(() => {
    if (latestChangelog) {
      saveDismissedChangelogVersion(latestChangelog.version);
      setDismissedChangelogVersion(latestChangelog.version);
    }
    setChangelogOpen(false);
  }, [latestChangelog]);

  const seeMoreChangelog = useCallback(() => {
    dismissChangelog();
    navigateToPath("changelog");
  }, [dismissChangelog]);

  const hasSeenTour = useCallback(hasSeenTourVersion, []);
  const navigateToPage = useCallback(
    (path: string, targetSelector: string, timeoutMs = 10000) =>
      new Promise<void>((resolve, reject) => {
        const currentPath =
          new URLSearchParams(window.location.search).get("path") ?? "";
        const isTargetReady = () =>
          (new URLSearchParams(window.location.search).get("path") ?? "") ===
            path && Boolean(document.querySelector(targetSelector));

        if (isTargetReady()) {
          resolve();
          return;
        }

        let timeout: number | undefined;
        const observer = new MutationObserver(() => {
          if (!isTargetReady()) return;
          cleanup();
          resolve();
        });
        const cleanup = () => {
          observer.disconnect();
          if (timeout !== undefined) {
            window.clearTimeout(timeout);
          }
        };

        observer.observe(document.body, { childList: true, subtree: true });
        timeout = window.setTimeout(() => {
          cleanup();
          reject(
            new Error(
              `Tour target "${targetSelector}" was not found on page "${path}".`,
            ),
          );
        }, timeoutMs);

        if (currentPath !== path) {
          try {
            navigateToPath(path);
          } catch (error) {
            cleanup();
            reject(error);
          }
        }
      }),
    [],
  );
  const startTour = useCallback(
    (tourId: TourId, options?: TourStartOptions) => {
      const definition = TOURS[tourId];
      if (!definition) {
        throw new Error(`Tour "${tourId}" is not registered.`);
      }

      const nextPersistence = definition.persistence;
      if (options?.automatic) {
        if (
          autoToursStarted.current.has(tourId) ||
          (nextPersistence && hasSeenTourVersion(nextPersistence))
        ) {
          return;
        }
        autoToursStarted.current.add(tourId);
      }

      const nextSteps: Step[] = definition.steps.map(
        ({ page, tourKey, content }) => {
          const target = `[data-tour="${tourKey}"]`;
          return {
            target,
            content,
            before: () => navigateToPage(page, target),
            beforeTimeout: 12000,
          };
        },
      );

      setSteps(nextSteps);
      setIntroTitle(
        definition.introTitle ?? __("Meet The New RTMKit 3.0", "my-plugin"),
      );
      setIntroDescription(
        definition.introDescription ??
          __("Take a quick tour to discover the new features and get started with RTMKit 3.0.", "my-plugin"),
      );
      setPersistence(nextPersistence || null);
      setChangelogOpen(false);
      setRunning(false);
      setIntroOpen(true);
    },
    [navigateToPage],
  );
  const startTourForPage = useCallback(
    (page: string) => {
      setCurrentPage(page);
      if (tourIsActive.current) return;

      const tourId = page || "dashboard";
      if (!Object.prototype.hasOwnProperty.call(TOURS, tourId)) return;

      startTour(tourId, { automatic: true });
    },
    [startTour],
  );
  const stopTour = useCallback(() => {
    setRunning(false);
    setIntroOpen(false);
    setPersistence(null);
  }, []);
  const beginTour = useCallback(() => {
    setIntroOpen(false);
    setRunning(true);
  }, []);
  const closeIntro = useCallback(() => {
    setIntroOpen(false);
    setPersistence(null);
  }, []);
  const passTour = useCallback(() => {
    if (persistence) {
      saveSeenTourVersion(persistence);
    }
    setIntroOpen(false);
    setPersistence(null);
  }, [persistence]);
  const context = useMemo(
    () => ({
      hasSeenTour,
      navigateToPage,
      startTour,
      startTourForPage,
      stopTour,
    }),
    [hasSeenTour, navigateToPage, startTour, startTourForPage, stopTour],
  );

  return (
    <TourContext.Provider value={context}>
      {children}
      <TourIntroModal
        open={introOpen}
        title={introTitle}
        description={introDescription}
        onStart={beginTour}
        onPass={passTour}
        onClose={closeIntro}
      />
      {latestChangelog && (
        <ChangelogModal
          open={changelogOpen}
          version={latestChangelog}
          onDismiss={dismissChangelog}
          onSeeMore={seeMoreChangelog}
        />
      )}
      <Joyride
        arrowComponent={TourArrow}
        run={running}
        steps={steps}
        continuous
        scrollToFirstStep
        options={{
          arrowColor: "#1f2630",
          backgroundColor: "#1f2630",
          buttons: ["skip", "back", "primary"],
          overlayColor: "rgba(4, 9, 15, 0.78)",
          primaryColor: TOUR_ACCENT_COLOR,
          skipBeacon: true,
          showProgress: true,
          spotlightPadding: 8,
          spotlightRadius: 12,
          textColor: "#e6eaee",
          zIndex: 100002,
        }}
        styles={{
          buttonBack: {
            color: TOUR_ACCENT_COLOR,
            fontFamily: '"Bricolage Grotesque", sans-serif',
            fontSize: 12,
          },
          buttonPrimary: {
            borderRadius: 6,
            color: "#04090f",
            fontFamily: '"Bricolage Grotesque", sans-serif',
            fontSize: 12,
            fontWeight: 600,
          },
          buttonSkip: {
            color: "#8f9ba7",
            fontFamily: '"Bricolage Grotesque", sans-serif',
            fontSize: 12,
            marginRight: "auto",
          },
          spotlight: {
            filter: "drop-shadow(0 0 8px rgba(0, 206, 167, 0.45))",
            stroke: TOUR_ACCENT_COLOR,
            strokeWidth: 2,
          },
          tooltip: {
            border: "none",
            borderRadius: 12,
            boxShadow: "0 16px 40px rgba(0, 0, 0, 0.45)",
            fontFamily: '"Bricolage Grotesque", sans-serif',
            fontSize: 14,
            padding: 16,
          },
          tooltipContainer: {
            textAlign: "left",
          },
          tooltipContent: {
            paddingTop: 0,
          },
        }}
        locale={{
          back: __("Back", "my-plugin"),
          close: __("Close", "my-plugin"),
          last: __("Finish", "my-plugin"),
          next: __("Next", "my-plugin"),
          nextWithProgress: __("Next ({current} of {total})", "my-plugin"),
          open: __("Start Tour", "my-plugin"),
          skip: __("Skip", "my-plugin"),
        }}
        onEvent={({ status }) => {
          if (status === "finished" || status === "skipped") {
            setRunning(false);
            if (persistence) {
              saveSeenTourVersion(persistence);
              setPersistence(null);
            }
          }
        }}
      />
    </TourContext.Provider>
  );
}
