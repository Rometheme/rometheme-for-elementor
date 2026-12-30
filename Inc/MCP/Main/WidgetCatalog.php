<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Curated recognition catalog for all RTMKit widgets.
 *
 * Supplies rich UI/Figma use-cases, search synonyms, Header/Footer roles,
 * core-widget replacement hints, and fuzzy slug/key suggestions so MCP
 * clients pick the exact RTMKit widget slug with minimal guesswork.
 */
final class WidgetCatalog
{
    /**
     * Curated recognition metadata keyed by exact RTMKit widgetType slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            /* ----------------------------- Header & Footer widgets */
            'site-logo' => [
                'summary' => 'Displays the WordPress site logo or custom brand logo image with optional link and caption.',
                'use_cases' => ['navbar brand logo', 'header logo', 'footer logo', 'site identity'],
                'aliases' => ['logo', 'brand', 'site identity', 'header logo', 'footer logo', 'navbar logo'],
                'replaces_core' => ['image'],
                'template_roles' => ['header', 'footer'],
                'usage_notes' => 'Set logo_type="custom" when providing a custom brand logo image URL/ID, or leave default to pull WordPress Site Logo.',
            ],
            'rtm-navmenu' => [
                'summary' => 'Responsive WordPress navigation menu with desktop dropdowns, active states, and mobile hamburger toggle.',
                'use_cases' => ['primary header navigation bar', 'top navbar menu', 'footer links menu', 'dropdown navigation'],
                'aliases' => ['navbar', 'nav', 'navigation', 'menu', 'header menu', 'nav menu', 'top menu', 'dropdown menu', 'hamburger'],
                'template_roles' => ['header', 'footer'],
                'usage_notes' => 'ALWAYS call rtmkit-list-nav-menus first and pass an existing WordPress menu "slug" to the "menu-select" control (not the menu title or ID).',
            ],
            'rtm-offcanvas' => [
                'summary' => 'Slide-out offcanvas drawer triggered by a button/icon, displaying an Elementor template or sidebar content.',
                'use_cases' => ['header slide-out drawer', 'mobile sidebar menu', 'slide-in contact panel', 'hamburger drawer'],
                'aliases' => ['offcanvas', 'drawer', 'sidebar', 'slide menu', 'mobile drawer', 'slideout'],
                'template_roles' => ['header'],
            ],
            'header-info' => [
                'summary' => 'Horizontal or vertical icon+text contact info list (phone, email, address, business hours) for headers and footers.',
                'use_cases' => ['header topbar contact info', 'footer contact details', 'phone email address list', 'business hours bar'],
                'aliases' => ['header info', 'topbar', 'contact info', 'phone', 'email', 'address', 'info list', 'footer contact'],
                'replaces_core' => ['icon-list'],
                'template_roles' => ['header', 'footer'],
                'usage_notes' => 'Use the repeater control for multiple contact rows (icon + text + optional link). Ideal for header topbars and footer contact columns.',
            ],
            'rkit-search' => [
                'summary' => 'Site search input bar or icon-triggered search box for headers and content pages.',
                'use_cases' => ['header search bar', 'search icon trigger', 'site search input'],
                'aliases' => ['search', 'search bar', 'search box', 'search icon', 'find'],
                'template_roles' => ['header', 'footer', 'page'],
            ],
            'rkit-language-switcher' => [
                'summary' => 'Language switcher dropdown/list with flags and labels for multilingual headers/footers.',
                'use_cases' => ['header language selector', 'footer locale switcher', 'multilingual toggle'],
                'aliases' => ['language', 'locale', 'translate', 'i18n', 'wpml', 'polylang', 'flag switcher'],
                'template_roles' => ['header', 'footer'],
            ],
            'rtm-social_icon' => [
                'summary' => 'Styled social media profile icon links with custom colors, borders, shapes, and hover effects.',
                'use_cases' => ['footer social media links', 'header social icons', 'follow us icon row'],
                'aliases' => ['social', 'social icons', 'social links', 'social media', 'follow us', 'instagram', 'facebook', 'twitter', 'linkedin'],
                'template_roles' => ['header', 'footer', 'page'],
            ],
            'rkit-back-to-top' => [
                'summary' => 'Floating or inline scroll-to-top button with icon and smooth scroll behavior.',
                'use_cases' => ['footer back to top button', 'scroll to top trigger'],
                'aliases' => ['back to top', 'scroll top', 'scroll up', 'go top'],
                'template_roles' => ['footer', 'page'],
            ],

            /* ----------------------------- Headings, Text & Buttons */
            'rkit_advanced_heading' => [
                'summary' => 'Rich heading supporting dual-color/highlighted segments via {{highlight}} syntax, background text, and custom HTML tags.',
                'use_cases' => ['hero display title with accent word', 'dual-color section heading', 'styled H1/H2/H3 heading with highlight'],
                'aliases' => ['heading', 'title', 'headline', 'dual color heading', 'advanced heading', 'hero title', 'section title', 'highlighted text'],
                'replaces_core' => ['heading'],
                'template_roles' => ['page'],
                'usage_notes' => 'Wrap accent words in {{...}} inside "text" (e.g. "A Legacy Built {{Around The Sea}}"). CRITICAL FOR COLORS: this widget uses Background Group Controls (background-clip: text), NOT plain color controls! You MUST explicitly set wrap_headingtext_background_background="classic" + wrap_headingtext_background_color="<hex>" for main text AND headline_background_background="classic" + headline_background_color="<hex>" for {{highlighted}} text (otherwise it falls back to black + default teal!). Set fonts via wrap_head_typography_* and head_typography_*.',
            ],
            'rkit-animated-heading' => [
                'summary' => 'Animated headline with rotating, typing, highlighted, or SVG-underlined dynamic text.',
                'use_cases' => ['animated hero headline', 'rotating words title', 'underlined/circled animated text'],
                'aliases' => ['animated heading', 'rotating text', 'typing headline', 'highlighted heading', 'animated title'],
                'replaces_core' => ['heading'],
                'template_roles' => ['page'],
            ],
            'rkit_dual_button' => [
                'summary' => 'Two side-by-side CTA buttons with optional center divider/badge ("OR") and independent primary/secondary styles.',
                'use_cases' => ['hero dual CTA buttons', 'primary + secondary action buttons', 'two-button banner group'],
                'aliases' => ['dual button', 'two buttons', 'double button', 'cta buttons', 'button group', 'primary secondary button'],
                'replaces_core' => ['button'],
                'template_roles' => ['page', 'header'],
                'usage_notes' => 'Exact slug uses underscore: "rkit_dual_button". Configure primary and secondary button labels, URLs, and icons independently; disable the middle separator badge if Figma shows two plain buttons.',
            ],
            'rkit-running_text' => [
                'summary' => 'Continuous horizontal scrolling text/icon marquee banner.',
                'use_cases' => ['scrolling marquee strip', 'announcement ticker', 'infinite moving text band'],
                'aliases' => ['marquee', 'running text', 'ticker', 'scrolling text', 'infinite scroll text', 'text strip'],
                'template_roles' => ['page'],
                'usage_notes' => 'Exact slug mixes hyphen and underscore: "rkit-running_text". Populate the text items repeater with short repeated marquee phrases.',
            ],
            'rtm_blockquote' => [
                'summary' => 'Styled editorial blockquote with decorative quote icon, author name, and role/source.',
                'use_cases' => ['editorial pull quote', 'founder quote block', 'highlighted citation'],
                'aliases' => ['blockquote', 'quote', 'citation', 'pull quote', 'founder quote'],
                'template_roles' => ['page', 'single_post'],
            ],

            /* ----------------------------- Hero, CTA & Showcase */
            'rkit-cta' => [
                'summary' => 'Call-to-action banner combining background/side image, ribbon, title, description, and CTA button.',
                'use_cases' => ['full-width CTA banner', 'conversion promo box', 'split image+text call to action'],
                'aliases' => ['cta', 'call to action', 'promo banner', 'conversion banner', 'action box'],
                'template_roles' => ['page'],
            ],
            'rkit-home-slider' => [
                'summary' => 'Full-width hero carousel/slider with background images, overlay, titles, subtitles, and CTA buttons per slide.',
                'use_cases' => ['hero image slider', 'multi-slide homepage banner', 'full-width hero carousel'],
                'aliases' => ['hero slider', 'home slider', 'banner slider', 'hero carousel', 'main slider'],
                'template_roles' => ['page'],
            ],
            'rkit_image_box' => [
                'summary' => 'Feature/service card combining image, title, description, icon/badge, and optional link or CTA button.',
                'use_cases' => ['service card with image', 'feature card', 'portfolio preview card', 'image + text + button card'],
                'aliases' => ['image box', 'feature card', 'service card', 'image card', 'info card', 'media card'],
                'replaces_core' => ['image-box'],
                'template_roles' => ['page'],
                'usage_notes' => 'Exact slug uses underscores: "rkit_image_box". Prefer this over Elementor core "image-box" for feature/service cards.',
            ],
            'rkit_image_accordion' => [
                'summary' => 'Interactive expanding/asymmetric horizontal or vertical image cards that reveal title/description on hover or click.',
                'use_cases' => ['expanding image cards', 'asymmetric showcase panels', 'hover-expand gallery cards'],
                'aliases' => ['image accordion', 'expanding cards', 'asymmetric cards', 'hover expand images', 'accordion gallery'],
                'template_roles' => ['page'],
                'usage_notes' => 'Exact slug uses underscores: "rkit_image_accordion". Pass all cards in the repeater and mark one card active by default so the asymmetric expanded state renders on load.',
            ],
            'rkit_image_gallery' => [
                'summary' => 'Multi-column or masonry image gallery with filterable tabs, hover overlays, and lightbox support.',
                'use_cases' => ['portfolio photo gallery', 'filterable project grid', 'masonry image grid'],
                'aliases' => ['gallery', 'image gallery', 'photo grid', 'masonry gallery', 'portfolio gallery', 'filterable gallery'],
                'template_roles' => ['page'],
            ],
            'rkit-imagecomparison' => [
                'summary' => 'Interactive before/after image comparison slider with draggable handle.',
                'use_cases' => ['before and after comparison', 'image diff slider', 'retouch/renovation showcase'],
                'aliases' => ['before after', 'image comparison', 'compare slider', 'diff image'],
                'template_roles' => ['page'],
            ],
            'rkit-card-slider' => [
                'summary' => 'Horizontal carousel of cards with image, title, description, button, arrows, and pagination dots.',
                'use_cases' => ['service card carousel', 'featured items slider', 'scrollable card deck'],
                'aliases' => ['card slider', 'card carousel', 'carousel cards', 'slider cards', 'swipe cards'],
                'template_roles' => ['page'],
            ],
            'rtm_video_button' => [
                'summary' => 'Animated play button icon with pulse effect that opens a YouTube/Vimeo/self-hosted video lightbox.',
                'use_cases' => ['video play trigger button', 'hero watch video button', 'lightbox video play icon'],
                'aliases' => ['video button', 'play button', 'watch video', 'video lightbox', 'video trigger'],
                'replaces_core' => ['video'],
                'template_roles' => ['page'],
            ],

            /* ----------------------------- Business, Interactive & Social Proof */
            'rkit-accordion' => [
                'summary' => 'Collapsible accordion list with customizable toggle icons and active/inactive styles.',
                'use_cases' => ['FAQ section', 'Q&A list', 'collapsible feature details', 'expandable specifications'],
                'aliases' => ['accordion', 'faq', 'faqs', 'q&a', 'questions', 'collapsible', 'toggle list'],
                'template_roles' => ['page'],
            ],
            'rkit-tabs' => [
                'summary' => 'Horizontal or vertical tabbed content panels with icons and custom active tab styling.',
                'use_cases' => ['tabbed feature showcase', 'category content tabs', 'horizontal or vertical tabs'],
                'aliases' => ['tabs', 'advanced tabs', 'tabbed panel', 'tab switcher', 'vertical tabs'],
                'template_roles' => ['page'],
            ],
            'rtm-team' => [
                'summary' => 'Team member profile card with portrait photo, name, role/position, bio, and social links.',
                'use_cases' => ['team member card', 'leadership profile', 'staff/doctor/agent bio card'],
                'aliases' => ['team', 'team member', 'staff', 'profile card', 'member card', 'people', 'leadership'],
                'template_roles' => ['page'],
            ],
            'rkit-clientgrid' => [
                'summary' => 'Responsive grid of client, partner, or sponsor logos with hover effects and optional links.',
                'use_cases' => ['trusted by partner logos', 'client logo grid', 'brand sponsors strip'],
                'aliases' => ['client grid', 'partner logos', 'client logos', 'brand logos', 'sponsors', 'trusted by', 'logo wall'],
                'template_roles' => ['page'],
            ],
            'rkit-testimonial-carousel' => [
                'summary' => 'Carousel/slider of customer testimonials with avatar, name, role, star rating, and quote text.',
                'use_cases' => ['customer testimonials slider', 'client reviews carousel', 'social proof quotes'],
                'aliases' => ['testimonial', 'testimonials', 'reviews', 'client feedback', 'customer quotes', 'review slider'],
                'template_roles' => ['page'],
            ],
            'rkit-pricelisttable' => [
                'summary' => 'Pricing plan card/table with badge, price, currency, billing period, feature checklist, and CTA button.',
                'use_cases' => ['pricing plan card', 'subscription tier table', 'package comparison card'],
                'aliases' => ['pricing', 'pricing table', 'price list', 'plan card', 'subscription tier', 'packages'],
                'template_roles' => ['page'],
            ],
            'rkit-countdown' => [
                'summary' => 'Live countdown timer showing days, hours, minutes, and seconds to a target date.',
                'use_cases' => ['event launch countdown', 'limited-time offer timer', 'coming soon countdown'],
                'aliases' => ['countdown', 'timer', 'clock', 'launch timer', 'sale countdown'],
                'template_roles' => ['page'],
            ],
            'rtm-social_share' => [
                'summary' => 'Social sharing buttons allowing visitors to share the current page or post on social networks.',
                'use_cases' => ['blog post share buttons', 'share this article bar'],
                'aliases' => ['social share', 'share buttons', 'share post', 'share links'],
                'template_roles' => ['single_post', 'page'],
            ],

            /* ----------------------------- Infographic & Data */
            'rkit-counter' => [
                'summary' => 'Animated number counter with prefix/suffix, title, and optional icon for KPI stats.',
                'use_cases' => ['KPI statistics counter', 'animated metric number', 'company achievements stats'],
                'aliases' => ['counter', 'stats', 'kpi', 'metrics', 'numbers', 'achievements', 'fun facts'],
                'template_roles' => ['page'],
            ],
            'rkit-progress-bar' => [
                'summary' => 'Animated horizontal/circular progress bar with percentage label and title.',
                'use_cases' => ['skill percentage bar', 'project completion progress', 'metric progress indicator'],
                'aliases' => ['progress', 'progress bar', 'skill bar', 'percentage bar', 'meter'],
                'template_roles' => ['page'],
            ],
            'rkit-bar-chart' => [
                'summary' => 'Interactive vertical/horizontal bar chart powered by Chart.js.',
                'use_cases' => ['bar chart data visualization', 'comparison column graph'],
                'aliases' => ['bar chart', 'column chart', 'graph', 'chart', 'data visualization', 'analytics'],
                'template_roles' => ['page'],
            ],
            'rkit-line-chart' => [
                'summary' => 'Interactive multi-series line/area chart powered by Chart.js.',
                'use_cases' => ['line chart trend graph', 'growth analytics chart'],
                'aliases' => ['line chart', 'area chart', 'trend graph', 'chart', 'data visualization'],
                'template_roles' => ['page'],
            ],
            'rkit-pie-chart' => [
                'summary' => 'Interactive pie or doughnut chart powered by Chart.js.',
                'use_cases' => ['pie chart breakdown', 'doughnut percentage chart'],
                'aliases' => ['pie chart', 'doughnut chart', 'donut chart', 'chart', 'breakdown'],
                'template_roles' => ['page'],
            ],

            /* ----------------------------- Blog, Posts & WooCommerce */
            'rkit-post-grid-post' => [
                'summary' => 'Dynamic WordPress blog post grid displaying featured image, title, excerpt, meta, and read-more button.',
                'use_cases' => ['latest blog posts grid', 'news/journal 3-column grid', 'article cards'],
                'aliases' => ['post grid', 'blog grid', 'blog posts', 'articles', 'news grid', 'journal'],
                'template_roles' => ['page'],
            ],
            'rkit-pos-block' => [
                'summary' => 'Dynamic WordPress post block with magazine/featured layout options (note exact slug: rkit-pos-block).',
                'use_cases' => ['featured blog post block', 'editorial magazine post layout'],
                'aliases' => ['post block', 'pos block', 'blog block', 'magazine posts', 'featured posts'],
                'template_roles' => ['page'],
                'usage_notes' => 'Watch the exact slug spelling: "rkit-pos-block" (missing "t" in "pos").',
            ],
            'rkit-postlist' => [
                'summary' => 'Compact list of WordPress posts with optional thumbnails, dates, and categories.',
                'use_cases' => ['sidebar recent posts list', 'footer latest news list', 'compact article list'],
                'aliases' => ['post list', 'recent posts', 'blog list', 'news list', 'articles list'],
                'template_roles' => ['page', 'footer'],
            ],
            'rkit-woo_product_grid' => [
                'summary' => 'WooCommerce product grid displaying product images, titles, prices, ratings, and add-to-cart buttons.',
                'use_cases' => ['WooCommerce shop grid', 'featured products showcase', 'ecommerce product cards'],
                'aliases' => ['woocommerce', 'product grid', 'products', 'shop grid', 'ecommerce', 'store'],
                'template_roles' => ['page'],
            ],

            /* ----------------------------- Single Post Template widgets */
            'rtmpro-post-title' => [
                'summary' => 'Dynamic current WordPress post title for Single Post templates.',
                'use_cases' => ['single post dynamic title'],
                'aliases' => ['post title', 'single title', 'article title'],
                'template_roles' => ['single_post'],
            ],
            'rtmpro-post-info' => [
                'summary' => 'Dynamic post metadata (author, publish date, categories, comments count) for Single Post templates.',
                'use_cases' => ['single post meta bar', 'author date category info'],
                'aliases' => ['post info', 'post meta', 'author date', 'article meta'],
                'template_roles' => ['single_post'],
            ],
            'rtm-post-image' => [
                'summary' => 'Dynamic featured image of the current WordPress post.',
                'use_cases' => ['single post featured image'],
                'aliases' => ['featured image', 'post image', 'post thumbnail'],
                'template_roles' => ['single_post'],
            ],
            'rtm-post-content' => [
                'summary' => 'Dynamic full body content of the current WordPress post.',
                'use_cases' => ['single post body content'],
                'aliases' => ['post content', 'article body', 'single content'],
                'template_roles' => ['single_post'],
            ],
            'rkit-post-navigation' => [
                'summary' => 'Previous / Next post navigation links for Single Post templates.',
                'use_cases' => ['single post prev/next navigation'],
                'aliases' => ['post navigation', 'prev next post', 'article pagination'],
                'template_roles' => ['single_post'],
            ],
            'rtm-post-comment' => [
                'summary' => 'WordPress comments list and comment submission form for Single Post templates.',
                'use_cases' => ['single post comments section'],
                'aliases' => ['post comments', 'comments form', 'discussion'],
                'template_roles' => ['single_post'],
            ],
        ];
    }

    /**
     * Get curated metadata for a single RTMKit widget slug.
     *
     * @param string $slug Exact widgetType slug.
     * @return array<string, mixed>|null
     */
    public static function for_widget(string $slug): ?array
    {
        $all = self::all();
        return $all[$slug] ?? null;
    }

    /**
     * Return expanded lowercase search terms for a widget slug.
     *
     * @param string $slug Exact widgetType slug.
     * @return string[]
     */
    public static function search_terms(string $slug): array
    {
        $meta = self::for_widget($slug);
        if (!$meta) {
            return [];
        }

        $terms = array_merge(
            (array) ($meta['aliases'] ?? []),
            (array) ($meta['use_cases'] ?? []),
            (array) ($meta['template_roles'] ?? [])
        );

        return array_values(array_unique(array_filter(array_map(
            static fn($t) => strtolower(trim((string) $t)),
            $terms
        ))));
    }

    /**
     * Return a non-blocking hint if a core Elementor widget has a direct RTMKit counterpart.
     *
     * @param string $slug Widget slug.
     * @return string|null
     */
    public static function core_counterpart_hint(string $slug): ?string
    {
        $map = [
            'image-box' => 'Consider using RTMKit "rkit_image_box" instead of Elementor core "image-box" for richer styling and native RTMKit consistency.',
            'video' => 'If this is a play-button lightbox trigger rather than an inline embed, consider RTMKit "rtm_video_button".',
            'icon-list' => 'For header/footer contact info rows (phone/email/address), consider RTMKit "header-info".',
        ];

        return $map[$slug] ?? null;
    }

    /**
     * Suggest closest valid widget slugs when an AI client passes a misspelled or guessed slug
     * (for example "rkit-image-box" -> "rkit_image_box", "rkit-post-block" -> "rkit-pos-block").
     *
     * @param string   $input       Provided slug.
     * @param string[] $valid_slugs Allowed valid slugs.
     * @param int      $limit       Maximum number of suggestions.
     * @return string[]
     */
    public static function suggest_slugs(string $input, array $valid_slugs, int $limit = 5): array
    {
        $norm_in = self::normalize_token($input);
        $stripped_in = self::strip_prefix($norm_in);
        $scored = [];

        foreach ($valid_slugs as $slug) {
            $norm_slug = self::normalize_token($slug);
            $stripped_slug = self::strip_prefix($norm_slug);
            $score = 0;

            if ($norm_in === $norm_slug) {
                $score += 1000;
            } elseif ($stripped_in !== '' && $stripped_in === $stripped_slug) {
                $score += 900;
            } elseif ($stripped_in !== '' && (str_contains($norm_slug, $stripped_in) || str_contains($stripped_in, $stripped_slug))) {
                $score += 500;
            }

            // Check aliases/use-cases for semantic matches as well.
            foreach (self::search_terms($slug) as $term) {
                $nt = self::normalize_token($term);
                if ($nt === $norm_in || ($stripped_in !== '' && $nt === $stripped_in)) {
                    $score += 700;
                    break;
                }
                if ($stripped_in !== '' && strlen($stripped_in) >= 3 && str_contains($nt, $stripped_in)) {
                    $score += 250;
                    break;
                }
            }

            $dist = levenshtein(substr($stripped_in ?: $norm_in, 0, 64), substr($stripped_slug ?: $norm_slug, 0, 64));
            $max_len = max(1, strlen($stripped_in ?: $norm_in), strlen($stripped_slug ?: $norm_slug));
            $sim = (int) round((1 - ($dist / $max_len)) * 300);
            $score += max(0, $sim);

            if ($score >= 160) {
                $scored[$slug] = $score;
            }
        }

        arsort($scored);
        return array_slice(array_keys($scored), 0, max(1, $limit));
    }

    /**
     * Suggest closest valid Elementor control keys when a setting key is unknown.
     *
     * @param string   $unknown_key Unknown setting key.
     * @param string[] $valid_keys  Valid control keys for the widget/container.
     * @param int      $limit       Maximum number of suggestions.
     * @return string[]
     */
    public static function suggest_control_keys(string $unknown_key, array $valid_keys, int $limit = 4): array
    {
        $needle = strtolower(trim($unknown_key));
        if ($needle === '') {
            return [];
        }

        $needle_parts = array_values(array_filter(preg_split('/[_\-]+/', $needle) ?: []));
        $scored = [];

        foreach ($valid_keys as $key) {
            if (!is_string($key) || $key === '' || str_starts_with($key, '_')) {
                continue;
            }
            $kl = strtolower($key);
            $score = 0;

            if (str_contains($kl, $needle) || str_contains($needle, $kl)) {
                $score += 300;
            }

            $key_parts = array_values(array_filter(preg_split('/[_\-]+/', $kl) ?: []));
            $overlap = count(array_intersect($needle_parts, $key_parts));
            if ($overlap > 0) {
                $score += $overlap * 140;
            }

            $dist = levenshtein(substr($needle, 0, 64), substr($kl, 0, 64));
            $max_len = max(1, strlen($needle), strlen($kl));
            $sim = (int) round((1 - ($dist / $max_len)) * 200);
            $score += max(0, $sim);

            if ($score >= 150) {
                $scored[$key] = $score;
            }
        }

        arsort($scored);
        return array_slice(array_keys($scored), 0, max(1, $limit));
    }

    /**
     * Recommend ranked RTMKit widgets for a natural-language UI/Figma description.
     *
     * @param string      $query             Description of the Figma section or UI component.
     * @param string|null $context           Optional template context: "all"|"page"|"header"|"footer"|"single_post".
     * @param int         $limit             Max recommendations to return.
     * @param array       $available_widgets Optional list from Abilities::list_widgets(['source' => 'rtmkit']).
     * @return array<int, array<string, mixed>>
     */
    public static function recommend(string $query, ?string $context = null, int $limit = 6, array $available_widgets = []): array
    {
        $query_lower = strtolower(trim($query));
        $tokens = array_values(array_unique(array_filter(
            preg_split('/[^a-z0-9]+/', $query_lower) ?: [],
            static fn($t) => strlen($t) >= 2 && !in_array($t, ['the', 'and', 'for', 'with', 'from', 'into', 'this', 'that', 'section', 'widget', 'component'], true)
        )));

        $active_map = [];
        foreach ($available_widgets as $w) {
            if (!empty($w['slug'])) {
                $active_map[$w['slug']] = $w;
            }
        }

        $catalog = self::all();
        $declared_index = SchemaRegistry::get_index();
        $context_norm = $context ? strtolower(trim($context)) : 'all';

        $scored = [];
        foreach ($catalog as $slug => $meta) {
            if ($active_map && !isset($active_map[$slug])) {
                continue;
            }

            $roles = (array) ($meta['template_roles'] ?? ['page']);
            if ($context_norm !== '' && $context_norm !== 'all' && !in_array($context_norm, $roles, true)) {
                continue;
            }

            $score = 0;
            $matched_reasons = [];

            $title = (string) ($active_map[$slug]['title'] ?? ($declared_index[$slug]['title'] ?? $slug));
            $title_lower = strtolower($title);
            $slug_norm = self::normalize_token($slug);
            $query_norm = self::normalize_token($query_lower);

            if ($query_norm !== '' && ($slug_norm === $query_norm || self::strip_prefix($slug_norm) === self::strip_prefix($query_norm))) {
                $score += 1000;
                $matched_reasons[] = 'exact slug match';
            }

            if ($query_lower !== '' && str_contains($title_lower, $query_lower)) {
                $score += 500;
                $matched_reasons[] = 'title match';
            }

            foreach ((array) ($meta['aliases'] ?? []) as $alias) {
                $al = strtolower($alias);
                if ($query_lower !== '' && ($al === $query_lower || str_contains($query_lower, $al))) {
                    $score += 420;
                    $matched_reasons[] = "alias: $alias";
                    break;
                }
            }

            foreach ((array) ($meta['use_cases'] ?? []) as $uc) {
                $ucl = strtolower($uc);
                if ($query_lower !== '' && str_contains($ucl, $query_lower)) {
                    $score += 360;
                    $matched_reasons[] = "use_case: $uc";
                    break;
                }
            }

            // Token-level scoring across slug, title, summary, aliases, use_cases, and declared keywords.
            $haystack = strtolower(implode(' ', array_merge(
                [$slug, $title, (string) ($meta['summary'] ?? '')],
                (array) ($meta['aliases'] ?? []),
                (array) ($meta['use_cases'] ?? []),
                (array) ($declared_index[$slug]['keywords'] ?? [])
            )));

            $token_hits = 0;
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $token_hits++;
                    $score += 110;
                }
            }
            if ($token_hits > 0 && count($tokens) > 0) {
                $score += (int) round(($token_hits / count($tokens)) * 180);
            }

            // If no query was provided but a specific template context was (e.g. header/footer), return all role-matching widgets.
            if ($query_lower === '' && $context_norm !== '' && $context_norm !== 'all') {
                $score = 200;
                $matched_reasons[] = "role: $context_norm";
            }

            if ($score > 0) {
                $scored[$slug] = [
                    'score' => $score,
                    'reasons' => array_values(array_unique($matched_reasons)),
                ];
            }
        }

        uasort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);

        $results = [];
        foreach (array_slice($scored, 0, max(1, $limit), true) as $slug => $info) {
            $meta = $catalog[$slug];
            $decl = $declared_index[$slug] ?? [];
            $title = (string) ($active_map[$slug]['title'] ?? ($decl['title'] ?? $slug));

            $results[] = array_filter([
                'slug' => $slug,
                'title' => $title,
                'category' => $active_map[$slug]['category'] ?? ($decl['rtm_category'] ?? null),
                'summary' => $meta['summary'] ?? null,
                'use_cases' => $meta['use_cases'] ?? null,
                'template_roles' => $meta['template_roles'] ?? null,
                'replaces_core' => $meta['replaces_core'] ?? null,
                'usage_notes' => $meta['usage_notes'] ?? null,
                'key_content_controls' => self::extract_key_content_controls($slug),
                'match_score' => $info['score'],
                'match_reasons' => $info['reasons'] ?: null,
            ], static fn($v) => $v !== null);
        }

        return $results;
    }

    /**
     * Extract up to 10 most useful content-tab control IDs (including repeaters) from the declared schema
     * so AI clients immediately see the main data keys before calling rtmkit-get-widget-schema.
     *
     * @param string $slug Exact widgetType slug.
     * @return string[]|null
     */
    private static function extract_key_content_controls(string $slug): ?array
    {
        $map = SchemaRegistry::declared_controls_map($slug);
        if (!$map) {
            return null;
        }

        $keys = [];
        foreach ($map as $id => $ctrl) {
            if (($ctrl['tab'] ?? 'content') !== 'content') {
                continue;
            }
            $type = (string) ($ctrl['type'] ?? '');
            if (in_array($type, ['heading', 'raw_html', 'divider'], true)) {
                continue;
            }
            $keys[] = $type === 'repeater' ? "$id (repeater)" : $id;
            if (count($keys) >= 10) {
                break;
            }
        }

        return $keys ?: null;
    }

    private static function normalize_token(string $s): string
    {
        return strtolower((string) preg_replace('/[^a-z0-9]/i', '', $s));
    }

    private static function strip_prefix(string $norm): string
    {
        return (string) preg_replace('/^(rkit|rtmpro|rtm)/', '', $norm);
    }
}
