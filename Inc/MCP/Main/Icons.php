<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

/**
 * Strict Icon Registry & Validator for RTMKit MCP.
 *
 * Ensures AI clients ONLY use real icons from:
 * - RTMKit icon library ("rtmicons" — 555 icons from schemas/rtmicons.json)
 * - Elementor built-in FontAwesome 5 libraries ("fa-solid", "fa-regular", "fa-brands")
 *
 * Rejects hallucinated icon names, third-party libraries (lucide, feather, heroicons, etc.),
 * and custom SVG uploads inside icon controls, while returning closest valid icon suggestions.
 */
final class Icons
{
    public const ALLOWED_LIBRARIES = [
        'rtmicons',
        'fa-solid',
        'fa-regular',
        'fa-brands',
    ];

    private const FA_PREFIX_BY_LIBRARY = [
        'fa-solid' => 'fas',
        'fa-regular' => 'far',
        'fa-brands' => 'fab',
    ];

    private const LIBRARY_BY_FA_PREFIX = [
        'fas' => 'fa-solid',
        'far' => 'fa-regular',
        'fab' => 'fa-brands',
    ];

    /** @var array<string, string[]>|null */
    private static ?array $fa_cache = null;

    /** @var array<string, bool>|null */
    private static ?array $rtm_lookup = null;

    /**
     * Common FontAwesome 5 icon slugs used as fallback when Elementor's JSON files
     * are unavailable (e.g. unit tests outside WordPress).
     */
    private const FALLBACK_FA_ICONS = [
        'fa-solid' => [
            'address-book', 'address-card', 'adjust', 'align-center', 'align-justify', 'align-left', 'align-right',
            'anchor', 'angle-double-down', 'angle-double-left', 'angle-double-right', 'angle-double-up',
            'angle-down', 'angle-left', 'angle-right', 'angle-up', 'archive', 'arrow-alt-circle-down',
            'arrow-alt-circle-left', 'arrow-alt-circle-right', 'arrow-alt-circle-up', 'arrow-circle-down',
            'arrow-circle-left', 'arrow-circle-right', 'arrow-circle-up', 'arrow-down', 'arrow-left',
            'arrow-right', 'arrow-up', 'arrows-alt', 'at', 'award', 'ban', 'bars', 'bell', 'binoculars',
            'bolt', 'book', 'book-open', 'bookmark', 'box', 'briefcase', 'building', 'bullhorn', 'bullseye',
            'calendar', 'calendar-alt', 'calendar-check', 'camera', 'car', 'caret-down', 'caret-left',
            'caret-right', 'caret-up', 'cart-plus', 'certificate', 'chart-bar', 'chart-line', 'chart-pie',
            'check', 'check-circle', 'check-double', 'check-square', 'chevron-circle-down', 'chevron-circle-left',
            'chevron-circle-right', 'chevron-circle-up', 'chevron-down', 'chevron-left', 'chevron-right',
            'chevron-up', 'circle', 'clipboard', 'clock', 'cloud', 'code', 'coffee', 'cog', 'cogs', 'comment',
            'comment-alt', 'comments', 'compass', 'copy', 'credit-card', 'crown', 'cube', 'cubes', 'database',
            'desktop', 'directions', 'dollar-sign', 'download', 'edit', 'ellipsis-h', 'ellipsis-v', 'envelope',
            'envelope-open', 'exclamation', 'exclamation-circle', 'exclamation-triangle', 'external-link-alt',
            'eye', 'file', 'file-alt', 'file-pdf', 'filter', 'fire', 'flag', 'folder', 'folder-open', 'gem',
            'gift', 'globe', 'graduation-cap', 'handshake', 'headphones', 'heart', 'history', 'home', 'hotel',
            'hourglass', 'id-card', 'image', 'images', 'inbox', 'info', 'info-circle', 'key', 'landmark',
            'laptop', 'layer-group', 'leaf', 'life-ring', 'lightbulb', 'link', 'list', 'list-ul', 'location-arrow',
            'lock', 'long-arrow-alt-down', 'long-arrow-alt-left', 'long-arrow-alt-right', 'long-arrow-alt-up',
            'magic', 'mail-bulk', 'map', 'map-marked-alt', 'map-marker', 'map-marker-alt', 'map-pin', 'medal',
            'minus', 'minus-circle', 'mobile-alt', 'money-bill-wave', 'moon', 'newspaper', 'palette',
            'paper-plane', 'paperclip', 'pause', 'pen', 'pencil-alt', 'percent', 'phone', 'phone-alt',
            'phone-volume', 'play', 'play-circle', 'plus', 'plus-circle', 'plus-square', 'print', 'question',
            'question-circle', 'quote-left', 'quote-right', 'redo', 'reply', 'rocket', 'rss', 'ruler-combined',
            'save', 'search', 'search-plus', 'server', 'share', 'share-alt', 'shield-alt', 'ship', 'shopping-bag',
            'shopping-cart', 'sign-in-alt', 'sign-out-alt', 'sliders-h', 'smile', 'sort', 'sparkles', 'spinner',
            'square', 'star', 'star-half-alt', 'store', 'suitcase', 'sun', 'sync', 'sync-alt', 'table', 'tablet-alt',
            'tag', 'tags', 'tasks', 'th', 'th-large', 'th-list', 'thumbs-up', 'ticket-alt', 'times', 'times-circle',
            'tools', 'trash', 'trash-alt', 'trophy', 'truck', 'tv', 'umbrella', 'umbrella-beach', 'undo', 'unlock',
            'upload', 'user', 'user-check', 'user-circle', 'user-friends', 'user-plus', 'user-shield', 'user-tie',
            'users', 'utensils', 'video', 'volume-up', 'wallet', 'water', 'wifi', 'window-maximize', 'wine-glass',
            'wrench',
        ],
        'fa-regular' => [
            'address-book', 'address-card', 'bell', 'bookmark', 'building', 'calendar', 'calendar-alt',
            'calendar-check', 'chart-bar', 'check-circle', 'check-square', 'circle', 'clipboard', 'clock',
            'clone', 'comment', 'comment-alt', 'comment-dots', 'comments', 'compass', 'copy', 'copyright',
            'credit-card', 'edit', 'envelope', 'envelope-open', 'eye', 'file', 'file-alt', 'file-image',
            'file-pdf', 'flag', 'folder', 'folder-open', 'gem', 'handshake', 'heart', 'hourglass', 'id-badge',
            'id-card', 'image', 'images', 'life-ring', 'lightbulb', 'list-alt', 'map', 'minus-square', 'moon',
            'newspaper', 'paper-plane', 'pause-circle', 'play-circle', 'plus-square', 'question-circle',
            'registered', 'save', 'share-square', 'smile', 'square', 'star', 'star-half', 'sun', 'thumbs-down',
            'thumbs-up', 'times-circle', 'trash-alt', 'user', 'user-circle', 'window-close', 'window-maximize',
        ],
        'fa-brands' => [
            'android', 'apple', 'behance', 'bitbucket', 'codepen', 'discord', 'dribbble', 'dropbox', 'facebook',
            'facebook-f', 'facebook-messenger', 'figma', 'flickr', 'github', 'gitlab', 'google', 'google-play',
            'instagram', 'line', 'linkedin', 'linkedin-in', 'medium', 'medium-m', 'paypal', 'pinterest',
            'pinterest-p', 'reddit', 'reddit-alien', 'shopify', 'skype', 'slack', 'snapchat', 'snapchat-ghost',
            'soundcloud', 'spotify', 'stripe', 'telegram', 'telegram-plane', 'threads', 'tiktok', 'tripadvisor',
            'tumblr', 'twitch', 'twitter', 'vimeo', 'vimeo-v', 'vk', 'whatsapp', 'wordpress', 'wordpress-simple',
            'x-twitter', 'xing', 'yelp', 'youtube',
        ],
    ];

    public static function register_read(): void
    {
        $meta = [
            'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ];

        wp_register_ability('rtmkit/list-icons', [
            'label' => 'Search valid RTMKit & Elementor icons',
            'category' => 'rtmkit',
            'description' => 'Search valid icon classes from RTMKit\'s built-in "rtmicons" library (555 icons) and Elementor\'s built-in FontAwesome 5 libraries ("fa-solid", "fa-regular", "fa-brands"). '
                . 'MANDATORY ICON RULE: NEVER invent icon names or use third-party libraries (lucide, feather, heroicons, custom SVG) for icon controls. ALWAYS call this tool to get exact {value, library} objects ready to paste into Elementor/RTMKit icon settings.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'search' => [
                        'type' => 'string',
                        'description' => 'Case-insensitive keyword to search icon names (e.g. "arrow", "chevron", "phone", "mail", "star", "check", "instagram", "ship", "anchor", "play", "quote", "search", "menu", "user", "location").',
                    ],
                    'library' => [
                        'type' => 'string',
                        'enum' => ['all', 'rtmicons', 'fa-solid', 'fa-regular', 'fa-brands'],
                        'default' => 'all',
                        'description' => 'Filter by icon library: "all" (default, searches rtmicons first then Elementor FontAwesome), "rtmicons", "fa-solid", "fa-regular", or "fa-brands".',
                    ],
                    'limit' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 60,
                        'default' => 20,
                        'description' => 'Maximum number of matching icons to return (1-60, default 20).',
                    ],
                ],
            ],
            'execute_callback' => static fn($in = []) => Abilities::for_mcp(self::list_icons((array) $in), 'icons'),
            'permission_callback' => static fn() => current_user_can('edit_posts'),
            'meta' => $meta,
        ]);
    }

    /**
     * Search valid icons from rtmicons and Elementor FontAwesome libraries.
     *
     * @param array $in Optional filter parameters (search, library, limit).
     * @return array<int, array{name: string, value: string, library: string}>
     */
    public static function list_icons(array $in = []): array
    {
        $search = strtolower(trim((string) ($in['search'] ?? '')));
        $library = strtolower(trim((string) ($in['library'] ?? 'all')));
        $limit = isset($in['limit']) ? max(1, min(60, (int) $in['limit'])) : 20;

        $tokens = $search !== ''
            ? array_values(array_filter(preg_split('/[^a-z0-9]+/', $search) ?: []))
            : [];

        $candidates = [];

        if ($library === 'all' || $library === 'rtmicons') {
            foreach (SchemaRegistry::get_icons() as $icon_name) {
                $clean = self::strip_rtm_prefix((string) $icon_name);
                $full = 'rtmicon rtmicon-' . $clean;
                $score = self::match_score($clean, $search, $tokens, true);
                if ($search === '' || $score > 0) {
                    $candidates[] = [
                        'name' => 'rtmicon-' . $clean,
                        'value' => $full,
                        'library' => 'rtmicons',
                        '_score' => $score,
                    ];
                }
            }
        }

        $fa_libs = ($library === 'all')
            ? ['fa-solid', 'fa-regular', 'fa-brands']
            : (isset(self::FA_PREFIX_BY_LIBRARY[$library]) ? [$library] : []);

        if ($fa_libs) {
            $fa_catalog = self::get_elementor_fa_icons();
            foreach ($fa_libs as $fa_lib) {
                $prefix = self::FA_PREFIX_BY_LIBRARY[$fa_lib];
                foreach ($fa_catalog[$fa_lib] ?? [] as $slug) {
                    $score = self::match_score($slug, $search, $tokens, false);
                    if ($search === '' || $score > 0) {
                        $candidates[] = [
                            'name' => 'fa-' . $slug,
                            'value' => $prefix . ' fa-' . $slug,
                            'library' => $fa_lib,
                            '_score' => $score,
                        ];
                    }
                }
            }
        }

        if ($search !== '') {
            usort($candidates, static fn($a, $b) => $b['_score'] <=> $a['_score']);
        }

        $out = [];
        foreach (array_slice($candidates, 0, $limit) as $item) {
            unset($item['_score']);
            $out[] = $item;
        }

        return $out;
    }

    /**
     * Strictly validate and normalize an Elementor "icons" control value.
     * ONLY accepts valid RTMKit "rtmicons" or Elementor FontAwesome ("fa-solid", "fa-regular", "fa-brands"),
     * plus empty icon {value: "", library: ""} to clear an icon.
     *
     * @param mixed $v Raw incoming icon value (string or array).
     * @return array{value: string, library: string}|WP_Error
     */
    public static function validate_and_normalize($v)
    {
        $bad = static fn(string $m) => new WP_Error('rtmkit_invalid_icon', $m);

        // Allow empty / unset icon.
        if ($v === '' || $v === null) {
            return ['value' => '', 'library' => ''];
        }

        $raw_val = '';
        $raw_lib = '';

        if (is_string($v)) {
            $raw_val = trim(sanitize_text_field($v));
        } elseif (is_array($v)) {
            if (array_key_exists('value', $v) && is_array($v['value'])) {
                return $bad(
                    'Custom SVG icons ({value: {url, id}, library: "svg"}) are NOT allowed on icon controls. '
                    . 'Icons MUST come from RTMKit "rtmicons" or Elementor FontAwesome ("fa-solid", "fa-regular", "fa-brands"). '
                    . 'Call rtmkit-list-icons to pick an exact valid icon (or use an "image" / "site-logo" widget for brand logos/illustrations).'
                );
            }
            if (!array_key_exists('value', $v)) {
                return $bad('Icon must be {"value": "<icon_class>", "library": "rtmicons|fa-solid|fa-regular|fa-brands"}.');
            }
            if (!is_string($v['value'])) {
                return $bad('Icon "value" must be a string class from rtmicons or Elementor FontAwesome.');
            }
            $raw_val = trim(sanitize_text_field($v['value']));
            $raw_lib = strtolower(trim(sanitize_text_field((string) ($v['library'] ?? ''))));
        } else {
            return $bad('Icon must be {"value", "library"} or an icon class string.');
        }

        if ($raw_val === '') {
            return ['value' => '', 'library' => ''];
        }

        // Explicitly reject non-Elementor / non-RTMKit libraries.
        if ($raw_lib !== '' && !in_array($raw_lib, array_merge(self::ALLOWED_LIBRARIES, ['font-awesome', 'solid', 'regular', 'brands', 'rtmicon']), true)) {
            return $bad(
                "Unsupported icon library '$raw_lib'. Only RTMKit ('rtmicons') and Elementor FontAwesome ('fa-solid', 'fa-regular', 'fa-brands') are allowed. "
                . 'Call rtmkit-list-icons to get exact valid icons.'
            );
        }

        // Collapse duplicate whitespace.
        $raw_val = (string) preg_replace('/\s+/', ' ', $raw_val);

        // --- Case 1: RTMKit icons (rtmicons) ---
        if ($raw_lib === 'rtmicons' || $raw_lib === 'rtmicon' || str_contains($raw_val, 'rtmicon')) {
            $slug = self::extract_rtm_slug($raw_val);
            if ($slug !== '' && self::is_valid_rtmicon($slug)) {
                return [
                    'value' => 'rtmicon rtmicon-' . $slug,
                    'library' => 'rtmicons',
                ];
            }

            $suggestions = self::suggest_icons($slug !== '' ? $slug : $raw_val, 5);
            $hint = $suggestions
                ? ' Closest valid icons: ' . implode(', ', array_map(static fn($s) => "{$s['value']} ({$s['library']})", $suggestions))
                : ' Call rtmkit-list-icons to browse valid icons.';
            return $bad("Unknown RTMKit icon '$raw_val'.$hint");
        }

        // --- Case 2: Elementor FontAwesome 5 (fa-solid, fa-regular, fa-brands) ---
        $fa = self::parse_fa_class($raw_val, $raw_lib);
        if ($fa !== null) {
            $lib = $fa['library'];
            $slug = $fa['slug'];

            if (self::is_valid_fa_icon($lib, $slug)) {
                return [
                    'value' => self::FA_PREFIX_BY_LIBRARY[$lib] . ' fa-' . $slug,
                    'library' => $lib,
                ];
            }

            // Auto-switch library if the exact FA slug exists in another FA library (e.g. brand icon mistakenly marked fas).
            foreach (['fa-solid', 'fa-brands', 'fa-regular'] as $alt_lib) {
                if ($alt_lib !== $lib && self::is_valid_fa_icon($alt_lib, $slug)) {
                    return [
                        'value' => self::FA_PREFIX_BY_LIBRARY[$alt_lib] . ' fa-' . $slug,
                        'library' => $alt_lib,
                    ];
                }
            }

            $suggestions = self::suggest_icons($slug, 5);
            $hint = $suggestions
                ? ' Closest valid icons: ' . implode(', ', array_map(static fn($s) => "{$s['value']} ({$s['library']})", $suggestions))
                : ' Call rtmkit-list-icons to find exact Elementor FontAwesome or rtmicons values.';
            return $bad("Unknown Elementor FontAwesome icon '$raw_val' (library '$lib').$hint");
        }

        // --- Anything else (lucide, feather, heroicons, material, eicon, random string) ---
        $suggestions = self::suggest_icons($raw_val, 5);
        $hint = $suggestions
            ? ' Closest valid icons: ' . implode(', ', array_map(static fn($s) => "{$s['value']} ({$s['library']})", $suggestions))
            : ' Call rtmkit-list-icons to find exact valid icons.';
        return $bad(
            "Invalid icon '$raw_val'. Icons MUST use RTMKit ('rtmicon rtmicon-<name>', library='rtmicons') "
            . "or Elementor FontAwesome ('fas|far|fab fa-<name>', library='fa-solid|fa-regular|fa-brands').$hint"
        );
    }

    /**
     * Load Elementor's official FontAwesome 5 icon lists from Elementor's installed assets
     * (with curated fallback list if Elementor assets are not available).
     *
     * @return array<string, string[]>
     */
    public static function get_elementor_fa_icons(): array
    {
        if (self::$fa_cache !== null) {
            return self::$fa_cache;
        }

        $catalog = self::FALLBACK_FA_ICONS;

        if (defined('ELEMENTOR_ASSETS_PATH')) {
            $map = [
                'fa-solid' => ELEMENTOR_ASSETS_PATH . 'lib/font-awesome/json/solid.json',
                'fa-regular' => ELEMENTOR_ASSETS_PATH . 'lib/font-awesome/json/regular.json',
                'fa-brands' => ELEMENTOR_ASSETS_PATH . 'lib/font-awesome/json/brands.json',
            ];
            foreach ($map as $lib => $path) {
                if (!is_readable($path)) {
                    continue;
                }
                $decoded = json_decode((string) file_get_contents($path), true);
                if (is_array($decoded) && !empty($decoded['icons']) && is_array($decoded['icons'])) {
                    $catalog[$lib] = array_values(array_unique(array_map('strval', $decoded['icons'])));
                }
            }
        }

        self::$fa_cache = $catalog;
        return self::$fa_cache;
    }

    /**
     * Suggest closest valid icons across rtmicons and Elementor FontAwesome.
     *
     * @return array<int, array{name: string, value: string, library: string}>
     */
    public static function suggest_icons(string $query, int $limit = 5): array
    {
        $clean = strtolower((string) preg_replace('/^(rtmicon|fas|far|fab|fa-solid|fa-regular|fa-brands|fa|lucide|feather|heroicon|eicon)[\s_-]+/i', '', trim($query)));
        $clean = (string) preg_replace('/^(rtmicon-|fa-)/i', '', $clean);

        if ($clean === '') {
            return self::list_icons(['search' => '', 'limit' => $limit]);
        }

        $direct = self::list_icons(['search' => $clean, 'limit' => $limit]);
        if (count($direct) >= $limit) {
            return $direct;
        }

        // Fall back to token or Levenshtein matching across rtmicons & FA.
        $parts = array_values(array_filter(preg_split('/[^a-z0-9]+/', $clean) ?: []));
        $scored = [];

        foreach (SchemaRegistry::get_icons() as $ic) {
            $slug = self::strip_rtm_prefix((string) $ic);
            $score = self::fuzzy_score($clean, $parts, $slug, true);
            if ($score >= 120) {
                $scored[] = ['name' => 'rtmicon-' . $slug, 'value' => 'rtmicon rtmicon-' . $slug, 'library' => 'rtmicons', '_s' => $score];
            }
        }
        foreach (self::get_elementor_fa_icons() as $lib => $slugs) {
            $prefix = self::FA_PREFIX_BY_LIBRARY[$lib];
            foreach ($slugs as $slug) {
                $score = self::fuzzy_score($clean, $parts, $slug, false);
                if ($score >= 120) {
                    $scored[] = ['name' => 'fa-' . $slug, 'value' => $prefix . ' fa-' . $slug, 'library' => $lib, '_s' => $score];
                }
            }
        }

        usort($scored, static fn($a, $b) => $b['_s'] <=> $a['_s']);
        $seen = [];
        $out = [];
        foreach (array_merge($direct, $scored) as $item) {
            unset($item['_s']);
            $k = $item['library'] . ':' . $item['value'];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = $item;
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    private static function is_valid_rtmicon(string $slug): bool
    {
        if (self::$rtm_lookup === null) {
            self::$rtm_lookup = [];
            foreach (SchemaRegistry::get_icons() as $ic) {
                self::$rtm_lookup[self::strip_rtm_prefix((string) $ic)] = true;
            }
        }
        return isset(self::$rtm_lookup[$slug]);
    }

    private static function is_valid_fa_icon(string $lib, string $slug): bool
    {
        $catalog = self::get_elementor_fa_icons();
        return in_array($slug, $catalog[$lib] ?? [], true);
    }

    private static function strip_rtm_prefix(string $raw): string
    {
        $s = strtolower(trim($raw));
        $s = (string) preg_replace('/^rtmicon\s+/i', '', $s);
        $s = (string) preg_replace('/^rtmicon-/i', '', $s);
        return trim($s);
    }

    private static function extract_rtm_slug(string $val): string
    {
        if (preg_match('/rtmicon-([a-z0-9_-]+)/i', $val, $m)) {
            return strtolower($m[1]);
        }
        $clean = strtolower(trim((string) preg_replace('/^rtmicon\s*/i', '', $val)));
        return preg_match('/^[a-z0-9_-]+$/', $clean) ? $clean : '';
    }

    /**
     * Parse FontAwesome 5/6 class variants into normalized {library, slug}.
     *
     * @return array{library: string, slug: string}|null
     */
    private static function parse_fa_class(string $val, string $raw_lib): ?array
    {
        $val_l = strtolower(trim($val));

        // Normalize FA6 style prefixes that AI models often write ("fa-solid fa-star" -> "fas fa-star").
        $val_l = (string) preg_replace('/^fa-solid\s+/', 'fas ', $val_l);
        $val_l = (string) preg_replace('/^fa-regular\s+/', 'far ', $val_l);
        $val_l = (string) preg_replace('/^fa-brands\s+/', 'fab ', $val_l);
        $val_l = (string) preg_replace('/^fa\s+fa-/', 'fas fa-', $val_l);

        if (preg_match('/^(fas|far|fab)\s+fa-([a-z0-9-]+)$/', $val_l, $m)) {
            $prefix = $m[1];
            return [
                'library' => self::LIBRARY_BY_FA_PREFIX[$prefix],
                'slug' => $m[2],
            ];
        }

        // Bare "fa-star" with explicit FA library hint.
        if (preg_match('/^fa-([a-z0-9-]+)$/', $val_l, $m)) {
            $lib = in_array($raw_lib, ['fa-solid', 'fa-regular', 'fa-brands'], true)
                ? $raw_lib
                : ($raw_lib === 'regular' ? 'fa-regular' : ($raw_lib === 'brands' ? 'fa-brands' : 'fa-solid'));
            return [
                'library' => $lib,
                'slug' => $m[1],
            ];
        }

        return null;
    }

    private static function match_score(string $slug, string $search, array $tokens, bool $prefer_rtm): int
    {
        if ($search === '') {
            return $prefer_rtm ? 10 : 5;
        }
        $score = 0;
        if ($slug === $search) {
            $score += 1000;
        } elseif (str_starts_with($slug, $search)) {
            $score += 650;
        } elseif (str_contains($slug, $search)) {
            $score += 450;
        }

        if ($tokens) {
            $hits = 0;
            foreach ($tokens as $tok) {
                if (str_contains($slug, $tok)) {
                    $hits++;
                    $score += 120;
                }
            }
            if ($hits === count($tokens)) {
                $score += 200;
            }
        }

        if ($score > 0 && $prefer_rtm) {
            $score += 40; // Slightly prefer RTMKit native rtmicons on ties.
        }

        return $score;
    }

    private static function fuzzy_score(string $needle, array $parts, string $slug, bool $prefer_rtm): int
    {
        $score = 0;
        foreach ($parts as $p) {
            if (strlen($p) >= 2 && str_contains($slug, $p)) {
                $score += 160;
            }
        }
        $dist = levenshtein(substr($needle, 0, 48), substr($slug, 0, 48));
        $max = max(1, strlen($needle), strlen($slug));
        $score += (int) round((1 - ($dist / $max)) * 220);
        if ($prefer_rtm) {
            $score += 15;
        }
        return $score;
    }
}
