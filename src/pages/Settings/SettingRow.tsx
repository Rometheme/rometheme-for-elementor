interface SettingRowProps {
  title: string;
  description?: string;
  children?: any;
}

export default function SettingRow({ title, description, children }: SettingRowProps) {
  return (
    <div className="rtm-setting-row">
      <div className="rtm-setting-row__text">
        <h3 className="rtm-setting-row__title">{title}</h3>
        {description && <p className="rtm-setting-row__description">{description}</p>}
      </div>
      <div className="rtm-setting-row__control">{children}</div>
    </div>
  );
}
