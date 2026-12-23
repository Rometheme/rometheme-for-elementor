interface BrandLogoProps {
  size?: 'md' | 'lg';
}

export default function BrandLogo({ size = 'lg' }: BrandLogoProps) {
  const { pluginUrl = '' } = window.MY_PLUGIN ?? {};

  return (
    <span className={`rtm-brand rtm-brand--${size}`}>
      <img className="rtm-brand__mark" src={`${pluginUrl}assets/images/logo.svg`} alt="" />
      <span className="rtm-brand__text">
        RTM<span>kit</span>
      </span>
    </span>
  );
}
