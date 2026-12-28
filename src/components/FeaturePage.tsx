import { useMemo, useRef, useState, __ } from "../wp";
import {
  useFeatureToggles,
  isFeatureEditable,
} from "../hooks/useFeatureToggles";
import { useToast } from "../hooks/useToast";
import { useReveal } from "../motion/useReveal";
import { Card, Button, Skeleton, Toast } from "./ui";
import PageHeader from "./PageHeader";
import PageSummary from "./PageSummary";
import FeatureToolbar from "./FeatureToolbar";
import FeatureSection from "./FeatureSection";
import { ALL_CATEGORY_ID } from "../constants/features";
import type {
  FeatureCategory,
  FeatureFilter,
  FeatureItem,
  FeatureLink,
  FeatureList,
  FeatureSource,
  FeatureStatusMap,
} from "../types/features";
import type { SkeletonLayoutKey } from "../types/skeleton";
import { useTour } from "@/hooks/useTour";
import DataTourInitiate from "./DataTourInitiate";
import { LINKS } from "@/constants/links";

interface FeaturePageProps {
  title: string;
  summaryNoun: string;
  source: FeatureSource;
  categories: FeatureCategory[];
  searchPlaceholder: string;
  fullWidthTabs?: boolean;
  addon?: string;
  skeleton?: SkeletonLayoutKey;
  onClearAddon?: () => void;
  onNavigate: (path: string) => void;
}

export default function FeaturePage({
  title,
  source,
  skeleton,
  onNavigate,
  ...rest
}: FeaturePageProps) {
  const { toast, show, dismiss } = useToast();
  const features = useFeatureToggles(source, show);
  const layoutKey: SkeletonLayoutKey =
    skeleton ?? (source.key === "extensions" ? "extensions" : "widgets");

  if (!features.data) {
    return (
      <div className="rtm-page rtm-features-page">
        <PageHeader title={title} />
        {features.error ? (
          <Card className="rtm-error">
            <p>{features.error}</p>
            <Button
              loading={features.loading}
              onClick={() => features.reload()}
            >
              {__("Try again", "my-plugin")}
            </Button>
          </Card>
        ) : (
          <Skeleton layout={layoutKey} label={__("Loading", "my-plugin")} />
        )}
      </div>
    );
  }

  return (
    <>
      <FeaturePageContent
        {...rest}
        title={title}
        data={features.data}
        busy={features.busy}
        onNavigate={onNavigate}
        onToggle={features.toggle}
        onToggleMany={features.toggleMany}
      />
      <Toast toast={toast} onDismiss={dismiss} />
    </>
  );
}

interface FeaturePageContentProps extends Omit<FeaturePageProps, "source"> {
  data: FeatureList;
  busy: FeatureStatusMap;
  onToggle: (item: FeatureItem, active: boolean) => void;
  onToggleMany: (items: FeatureItem[], active: boolean, label: string) => void;
}

function FeaturePageContent({
  title,
  summaryNoun,
  categories,
  searchPlaceholder,
  fullWidthTabs,
  addon = "",
  onClearAddon,
  data,
  busy,
  onNavigate,
  onToggle,
  onToggleMany,
}: FeaturePageContentProps) {
  const scope = useRef(null);
  const [category, setCategory] = useState(categories[0].id);
  const [filter, setFilter] = useState("all" as FeatureFilter);
  const [query, setQuery] = useState("");
  const { startTour } = useTour();

  const search = query.trim().toLowerCase();

  const scoped: FeatureItem[] = useMemo(
    () =>
      addon
        ? data.items.filter((i) => (i.addons ?? []).includes(addon))
        : data.items,
    [data.items, addon],
  );

  const addonLabel = addon
    ? (data.addonNames?.[addon] ??
      addon
        .replace(/[-_]+/g, " ")
        .replace(/\b\w/g, (c) => c.toUpperCase())
        .replace(/^Rtm\b/, "RTM"))
    : "";

  const visible: FeatureItem[] = useMemo(
    () =>
      scoped.filter(
        (i) =>
          (filter === "all" || (filter === "pro") === i.isPro) &&
          (!search || i.name.toLowerCase().includes(search)),
      ),
    [scoped, filter, search],
  );

  const showAll = !!search || category === ALL_CATEGORY_ID;
  const sections = categories
    .filter((c) => c.id !== ALL_CATEGORY_ID && (showAll || c.id === category))
    .map((c) => ({
      category: c,
      items: visible.filter((i) => i.category === c.id),
    }))
    .filter((s) => !showAll || s.items.length);

  useReveal(scope, {
    selector: "[data-reveal-item]",
    stagger: 0.02,
    dependencies: [category, filter, addon],
  });

  const editable = scoped.filter(isFeatureEditable);
  const allActive = editable.length > 0 && editable.every((i) => i.active);
  const addonsLink: FeatureLink = {};

  const lockLink = (item: FeatureItem): FeatureLink => {
    switch (item.lock) {
      case "addon":
        return addonsLink;
      case "rtmform":
        return addonsLink;
      case "formpro":
      case "upgrade":
        return addonsLink;
      default:
        return {};
    }
  };

  return (
    <div ref={scope} className="rtm-page rtm-features-page">
      <PageHeader
        action={
          <Button onClick={() => startTour("widgets")}>
            {__("Start widgets tour", "my-plugin")}
          </Button>
        }
        title={title}
        meta={
          <PageSummary
            total={scoped.length}
            active={scoped.filter((item) => item.active).length}
            noun={summaryNoun}
          />
        }
        showUpgrade={!data.isPro}
        upgradeUrl={data.upgradeUrl}
      />

      <DataTourInitiate tourKey="widgets-explorer">
        <FeatureToolbar
          categories={categories}
          category={category}
          fullWidthTabs={fullWidthTabs}
          showTierFilter={Boolean(data.isPro)}
          filter={filter}
          query={query}
          searchPlaceholder={searchPlaceholder}
          allActive={allActive}
          bulkDisabled={!editable.length || Object.keys(busy).length > 0}
          onCategory={(id) => {
            setCategory(id);
            setQuery("");
          }}
          onFilter={setFilter}
          onQuery={setQuery}
          onToggleAll={(on) =>
            onToggleMany(editable, on, addonLabel || __("All", "my-plugin"))
          }
        />
      </DataTourInitiate>

      {addonLabel && (
        <Card className="rtm-features-page__scope">
          <p className="rtm-features-page__scope-text">
            {__("Showing widgets from", "my-plugin")}{" "}
            <strong>{addonLabel}</strong>
          </p>
          {onClearAddon && (
            <Button size="sm" icon="x" onClick={onClearAddon}>
              {__("Show All Widgets", "my-plugin")}
            </Button>
          )}
        </Card>
      )}

      {sections.length ? (
        sections.map((section, index) => {
          const el = (
            <FeatureSection
              key={section.category.id}
              category={section.category}
              items={section.items}
              busy={busy}
              lockLink={lockLink}
              onToggle={onToggle}
              onToggleMany={onToggleMany}
            />
          );

          return index === 0 ? (
            <DataTourInitiate
              key={section.category.id}
              tourKey="widgets-toggle"
            >
              {el}
            </DataTourInitiate>
          ) : (
            el
          );
        })
      ) : (
        <Card>
          <p className="rtm-empty">
            {__("Nothing matches your search.", "my-plugin")}
          </p>
        </Card>
      )}
    </div>
  );
}
