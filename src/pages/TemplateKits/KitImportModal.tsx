import { useEffect, useState, __, useWpFilter } from "../../wp";
import { Button, Modal, Select, SwitchField } from "../../components/ui";
import { Icon } from "../../components/icons";
import { KIT_IMPORT_SCOPES } from "../../constants/templatekits";
import { filterKitImport } from "../../utils/kitImport";
import type {
  KitImportOptions,
  KitImportScope,
  KitImportTarget,
} from "../../types/templatekits";

interface KitImportModalProps {
  target: KitImportTarget | null;
  isPro: boolean;
  busy: boolean;
  progress: { done: number; total: number; ratio: number };
  onImport: (options: KitImportOptions) => void;
  onClose: () => void;
}

export default function KitImportModal({
  target,
  isPro,
  busy,
  progress,
  onImport,
  onClose,
}: KitImportModalProps) {
  const [scope, setScope] = useState("all" as KitImportScope);
  const [asPage, setAsPage] = useState(false);
  const [images, setImages] = useState(true);

  useEffect(() => {
    if (!target) return;
    setScope("all");
    setAsPage(false);
    setImages(true);
  }, [target]);

  const multiple = !!target?.scoped && target.templates.length > 1;
  const scopes = KIT_IMPORT_SCOPES.filter(
    (option) =>
      target && filterKitImport(target.templates, option.value).length > 0,
  ).map((option) => ({
    value: option.value,
    label: __(option.label, "my-plugin"),
    description: __(option.description, "my-plugin"),
  }));

  const total = Math.max(progress.total, 1);
  const extraOptions = useWpFilter<any>("rtmkit.kitImportOptions", null, {
    asPage,
    setAsPage,
    busy,
    target,
  });
  const label = busy
    ? `${Math.min(progress.done + 1, total)}/${total} ${__("Importing", "my-plugin")}`
    : __("Import", "my-plugin");

  return (
    <Modal
      open={!!target}
      size="lg"
      label={target?.title ?? ""}
      dismissible={!busy}
      onClose={onClose}
    >
      {target && (
        <div className="rtm-kit-import">
          <header className="rtm-kit-import__head">
            <span className="rtm-kit-import__icon">
              <Icon name="download" size={18} />
            </span>
            <div>
              <h2 className="rtm-kit-import__title">{target.title}</h2>
              <p className="rtm-kit-import__subtitle">{target.subtitle}</p>
            </div>
          </header>

          <div className="rtm-kit-import__body">
            <div className="rtm-kit-import__preview">
              {target.image && <img src={target.image} alt="" />}
            </div>

            <div className="rtm-kit-import__options">
              {multiple && (
                <>
                  <p className="rtm-field__label">
                    {__("Import Type", "my-plugin")}
                  </p>
                  <Select
                    options={scopes}
                    value={scope}
                    ariaLabel={__("Import Type", "my-plugin")}
                    disabled={busy}
                    block
                    onChange={setScope}
                  />
                </>
              )}
              {extraOptions}
              <SwitchField
                className="rtm-kit-import__switch"
                label={__("Include Images", "my-plugin")}
                description={__(
                  "Import media files (images, illustrations, etc.).",
                  "my-plugin",
                )}
                checked={images}
                showState={false}
                disabled={busy}
                onChange={setImages}
              />

              <div className="rtm-kit-import__footer">
                {busy && (
                  <p className="rtm-kit-import__warning" role="status">
                    <Icon name="alert" size={18} />
                    {__(
                      "Please do not refresh or close this page until the process is complete.",
                      "my-plugin",
                    )}
                  </p>
                )}
                <Button
                  variant="primary"
                  icon={busy ? "loader" : "download"}
                  loading={busy}
                  progress={busy ? progress.ratio : undefined}
                  className="rtm-kit-import__submit"
                  onClick={() =>
                    onImport({ scope, asPage, images })
                  }
                >
                  {label}
                </Button>
              </div>
            </div>
          </div>
        </div>
      )}
    </Modal>
  );
}
