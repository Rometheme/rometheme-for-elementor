interface CardProps {
  className?: string;
  variant?: "default" | "inset" | "glow";
  padding?: "md" | "none";
  style?: Record<string, string>;
  "data-tour"?: string;
  children?: any;
}

export const Card = wp.element.forwardRef(
  (
    {
      className = "",
      variant = "default",
      padding = "md",
      style,
      "data-tour": dataTour,
      children,
    }: CardProps,
    ref:
      | ((element: HTMLElement | null) => void)
      | { current: HTMLElement | null }
      | null
  ) => {
    const classes = [
      "rtm-card",
      `rtm-card--${variant}`,
      padding === "none" ? "rtm-card--flush" : "",
      className,
    ]
      .filter(Boolean)
      .join(" ");

    return (
      <section
        ref={ref}
        className={classes}
        style={style}
        data-reveal
        data-tour={dataTour}
      >
        {children}
      </section>
    );
  }
);

interface CardHeaderProps {
  title: any;
  subtitle?: any;
  action?: any;
  count?: number;
  level?: "h2" | "h3";
}

export function CardHeader({
  title,
  subtitle,
  action,
  count,
  level = "h2",
}: CardHeaderProps) {
  const Heading = level;

  return (
    <header className="rtm-card__header">
      <div className="rtm-card__heading">
        <div className="rtm-card__title-row">
          <Heading className="rtm-card__title">{title}</Heading>
          {count !== undefined && (
            <span className="rtm-card__count">{count}</span>
          )}
        </div>
        {subtitle && <p className="rtm-card__subtitle">{subtitle}</p>}
      </div>
      {action && <div className="rtm-card__action">{action}</div>}
    </header>
  );
}
