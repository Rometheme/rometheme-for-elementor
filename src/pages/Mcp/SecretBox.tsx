import CopyField from '../../components/CopyField';

interface SecretBoxProps {
  title: string;
  note: string;
  fields: { label: string; value: string }[];
}

export default function SecretBox({ title, note, fields }: SecretBoxProps) {
  return (
    <div className="rtm-mcp-secret" role="status">
      <h3 className="rtm-mcp-secret__title">{title}</h3>
      <p className="rtm-mcp-secret__note">{note}</p>
      {fields.map((field) => (
        <div key={field.label} className="rtm-mcp-secret__field">
          <span className="rtm-mcp-secret__label">{field.label}</span>
          <CopyField value={field.value} />
        </div>
      ))}
    </div>
  );
}
