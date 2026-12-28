import { useMemo, useRef, useState, __ } from "../../wp";
import { useTemplateKits } from "../../hooks/useTemplateKits";
import { useToast } from "../../hooks/useToast";
import { useReveal } from "../../motion/useReveal";
import { Card, Button, Toast } from "../../components/ui";
import PageHeader from "../../components/PageHeader";
import PageSummary from "../../components/PageSummary";
import ResourceState from "../../components/ResourceState";
import TemplateKitCard from "../../components/TemplateKitCard";
import { TEMPLATE_KIT_PAGE_SIZE } from "../../constants/templatekits";
import TemplateKitsToolbar from "./TemplateKitsToolbar";
import GlobalKitCard from "./GlobalKitCard";
import ImportKitCard from "./ImportKitCard";
import KitDetailView from "./KitDetailView";
import type {
  TemplateKit,
  TemplateKitFilter,
  TemplateKitSort,
} from "../../types/templatekits";
import { useTour } from "@/hooks/useTour";

export default function TemplateKits() {
  const { toast, show, dismiss } = useToast();
  const kits = useTemplateKits(show);
  const scope = useRef(null);
  const [filter, setFilter] = useState("all" as TemplateKitFilter);
  const [category, setCategory] = useState("all");
  const [sort, setSort] = useState("default" as TemplateKitSort);
  const [query, setQuery] = useState("");
  const [limit, setLimit] = useState(TEMPLATE_KIT_PAGE_SIZE);
  const [openHash, setOpenHash] = useState("");
  const { startTour } = useTour();

  const data = kits.data;
  const search = query.trim().toLowerCase();
  const installedTab = filter === "installed";

  const visible: TemplateKit[] = useMemo(() => {
    if (!data) return [];
    const list = data.kits.filter(
      (k: TemplateKit) =>
        (filter === "all"
          ? !k.uploaded
          : installedTab
            ? k.installed
            : !k.uploaded && (filter === "pro") === k.isPro) &&
        (installedTab || category === "all" || k.category === category) &&
        (!search || k.name.toLowerCase().includes(search)),
    );
    if (sort === "popular")
      return [...list].sort((a, b) => b.downloads - a.downloads);
    if (sort === "name")
      return [...list].sort((a, b) => a.name.localeCompare(b.name));
    return list;
  }, [data, filter, category, sort, search]);

  const openKit: TemplateKit | undefined = data?.kits.find(
    (k: TemplateKit) => k.hash === openHash && k.installed,
  );

  useReveal(scope, {
    selector: "[data-reveal-item]",
    stagger: 0.03,
    dependencies: [!!data, filter, category, sort, !!openKit],
  });

  const reset =
    <T,>(set: (value: T) => void) =>
    (value: T) => {
      set(value);
      setLimit(TEMPLATE_KIT_PAGE_SIZE);
    };

  const closeKit = () => {
    setOpenHash("");
    kits.reload();
  };

  const changeFilter = (next: TemplateKitFilter) => {
    if (openHash) closeKit();
    reset(setFilter)(next);
  };

  const openHashInInstalled = (hash: string) => {
    if (!hash) return;
    setQuery("");
    setLimit(TEMPLATE_KIT_PAGE_SIZE);
    setFilter("installed");
    setOpenHash(hash);
  };

  const open = (kit: TemplateKit) => openHashInInstalled(kit.hash);

  const installKit = async (kit: TemplateKit) => openHashInInstalled(await kits.install(kit));

  const uploadKit = async (file: File) => openHashInInstalled(await kits.upload(file));

  const remove = (kit: TemplateKit) => {
    if (
      window.confirm(
        `${__("Delete the template kit", "my-plugin")} “${kit.name}”? ${__("Imported templates stay in your site.", "my-plugin")}`,
      )
    ) {
      kits.removeKit(kit);
    }
  };

  const header = (
    <PageHeader
      action={
        <Button onClick={() => startTour("templates")}>
          {__("Start template kits tour", "my-plugin")}
        </Button>
      }
      title={__("Template Kits ✨", "my-plugin")}
      meta={
        data && (
          <PageSummary
            total={data.kits.filter((k: TemplateKit) => !k.uploaded).length}
            active={data.kits.filter((k: TemplateKit) => k.installed).length}
            noun={__("Template Kits", "my-plugin")}
            activeLabel={__("Installed", "my-plugin")}
          />
        )
      }
      showUpgrade={!!data && !data.isPro}
      upgradeUrl={data?.upgradeUrl}
    />
  );

  if (!data) {
    return (
      <div className="rtm-page rtm-kits">
        {header}
        <ResourceState
          error={kits.error}
          loading={kits.loading}
          label={__("Loading template kits", "my-plugin")}
          skeleton="templates"
          onRetry={() => kits.reload()}
        />
      </div>
    );
  }

  const grid = visible.length ? (
    <div
      className={`rtm-kits__grid${installedTab ? " rtm-kits__grid--wide" : ""}`}
    >
      {visible.slice(0, limit).map((kit) => (
        <TemplateKitCard
          key={kit.hash}
          kit={kit}
          locked={kit.isPro && !data.isPro}
          upgradeUrl={data.upgradeUrl}
          installing={kits.installing === kit.id}
          disabled={kits.installing !== ""}
          deleting={kits.removing === kit.hash}
          onInstall={installKit}
          onOpen={open}
          onDelete={kit.installed ? remove : undefined}
        />
      ))}
    </div>
  ) : (
    <Card>
      <p className="rtm-empty">
        {installedTab
          ? __("No template kit installed yet.", "my-plugin")
          : __("No template kit matches your filter.", "my-plugin")}
      </p>
    </Card>
  );

  const more = visible.length > limit && (
    <div className="rtm-kits__more">
      <Button onClick={() => setLimit(limit + TEMPLATE_KIT_PAGE_SIZE)}>
        {__("Load More", "my-plugin")}
      </Button>
    </div>
  );

  return (
    <div ref={scope} className="rtm-page rtm-kits">
      {header}

      {openKit ? (
        <KitDetailView
          kit={openKit}
          isPro={data.isPro}
          notify={show}
          onBack={closeKit}
          onFilter={changeFilter}
        />
      ) : (
        <>
          <TemplateKitsToolbar
            categories={data.categories}
            filter={filter}
            category={category}
            sort={sort}
            query={query}
            actions={installedTab ? <></> : undefined}
            onFilter={changeFilter}
            onCategory={reset(setCategory)}
            onSort={reset(setSort)}
            onQuery={reset(setQuery)}
          />

          {installedTab ? (
            <div className="rtm-kits__main">
              {grid}
              {more}
            </div>
          ) : (
            <div className="rtm-kits__layout">
              <div className="rtm-kits__main">
                {grid}
                {more}
              </div>

              <aside className="rtm-kits__aside">
                <GlobalKitCard
                  kits={data.globalKits}
                  activeKit={data.activeKit}
                  saving={kits.savingGlobal}
                  onSave={kits.saveGlobal}
                />
                <ImportKitCard
                  uploading={kits.uploading}
                  onUpload={uploadKit}
                />
              </aside>
            </div>
          )}
        </>
      )}

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}
