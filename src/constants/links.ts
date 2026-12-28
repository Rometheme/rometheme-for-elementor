export const LINKS = {
  support: 'https://my.rometheme.net/ticket',
  roadmap: 'https://rometheme.net/roadmap/',
  documentation: 'https://support.rometheme.net/docs/romethemekit/',
  facebookGroup: 'https://www.facebook.com/groups/rometheme',
  reviewRtmkit: 'https://wordpress.org/support/plugin/rometheme-for-elementor/reviews/#new-post',
  youtubeChannel: 'https://www.youtube.com/@Rometheme_Studio',
  pricing: 'https://store.rometheme.net/pricing',
  storePricing: 'https://store.rometheme.net/pricing',
  rtmform: 'https://wordpress.org/plugins/romethemeform/',
  rtmhub: '',
  templateKits: 'https://kits.rometheme.net/',
  elementorKits: 'https://rometheme.net/elementor-kits/',
  recaptchaAdmin: 'https://www.google.com/recaptcha/admin/create',
  privacyPolicy: 'https://rometheme.net/privacy-policy/',
};


export const pluginSearchUrl = (term: string) =>
  `${window.MY_PLUGIN?.adminUrl ?? '/wp-admin/'}plugin-install.php?s=${encodeURIComponent(term)}&tab=search&type=term`;

export const youtubeUrl = (id: string) => `https://youtu.be/${id}`;

export const youtubeEmbedUrl = (id: string) =>
  `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1`;

export const youtubeThumbnail = (id: string) =>
  `${window.MY_PLUGIN?.pluginUrl ?? ''}assets/images/video-thumbs/${id}.webp`;
