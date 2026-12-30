<?php
namespace RTMKit\MCP\Main;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

/**
 * Strict MCP abilities for slicing/uploading Figma images into the WordPress
 * Media Library, generating exact Elementor placement presets (width, height,
 * object-fit, focal point/position, border-radius, absolute x/y offsets), and
 * auditing pages/templates so every image matches the Figma design 1:1.
 */
final class Media
{
    public const FIGMA_NODE_META = '_rtmkit_figma_node_id';

    /**
     * Forbidden temporary/placeholder URL patterns that must never be saved
     * into Elementor pages instead of real sliced Figma assets.
     */
    private const FORBIDDEN_URL_PATTERNS = [
        '/figma-alpha-cmc\./i',
        '/s3-alpha-sig\.figma\.com/i',
        '/https?:\/\/(www\.)?figma\.com\/(file|design)\//i',
        '/via\.placeholder\.com/i',
        '/placehold\.co/i',
        '/placekitten\.com/i',
        '/dummyimage\.com/i',
        '/picsum\.photos/i',
        '/loremflickr\.com/i',
        '/elementor\/assets\/images\/placeholder\.png/i',
    ];

    public static function register_read(): void
    {
        $meta = [
            'annotations' => ['readonly' => true, 'destructive' => false, 'idempotent' => true],
            'show_in_rest' => true,
            'mcp' => ['public' => true],
        ];

        wp_register_ability('rtmkit/list-media', [
            'label' => 'List WordPress Media Library images',
            'category' => 'rtmkit',
            'description' => 'List images already uploaded in the WordPress Media Library (id, url, alt, width, height, aspect_ratio, figma_node_id). Use this to reuse already-uploaded Figma slices by figma_node_id or search keyword.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'figma_node_id' => [
                        'type' => 'string',
                        'description' => 'Optional exact Figma node ID to check if that slice was already uploaded.',
                    ],
                    'search' => [
                        'type' => 'string',
                        'description' => 'Optional search keyword matched against attachment title or filename.',
                    ],
                    'limit' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 100,
                        'default' => 30,
                        'description' => 'Maximum number of media items to return (1-100, default 30).',
                    ],
                ],
            ],
            'execute_callback' => static fn($in = []) => Abilities::for_mcp(self::list_media((array) $in), 'media'),
            'permission_callback' => static fn() => current_user_can('upload_files') || current_user_can('edit_posts'),
            'meta' => $meta,
        ]);

        wp_register_ability('rtmkit/audit-page-images', [
            'label' => 'Audit all images on an Elementor page/template',
            'category' => 'rtmkit',
            'description' => 'STRICT IMAGE AUDIT: Inspect every image (inline image widgets, container background images, RTMKit widget media/repeaters, galleries) on a WordPress page or RTMKit Header/Footer template (post_id). Flags any forbidden placeholder, temporary Figma URL, missing Media Library attachment ID (id=0), or missing object-fit/background-size/position settings. ALWAYS call this after building a page, header, or footer to verify 100% image accuracy.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['post_id'],
                'properties' => [
                    'post_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'description' => 'WordPress page, post, or RTMKit Header/Footer template post ID to audit.',
                    ],
                ],
            ],
            'execute_callback' => [self::class, 'audit_page_images'],
            'permission_callback' => static fn($in) => current_user_can('edit_post', (int) ($in['post_id'] ?? 0)),
            'meta' => $meta,
        ]);
    }

    public static function register_write(): void
    {
        $meta = static fn(array $a) => ['annotations' => $a, 'show_in_rest' => false, 'mcp' => ['public' => true]];

        wp_register_ability('rtmkit/upload-figma-image', [
            'label' => 'Upload sliced Figma image & compute exact Elementor placement',
            'category' => 'rtmkit',
            'description' => 'STRICT FIGMA IMAGE PIPELINE: Upload a sliced/exported Figma image (from image_url OR base64_data) permanently into the WordPress Media Library and compute exact Elementor settings matching the image\'s Figma geometry (width, height, fit/object-fit, focal point/position, border_radius, and absolute x/y offsets when applicable). '
                . 'MANDATORY RULE: NEVER use placeholder images, random stock URLs, or temporary Figma URLs directly in Elementor. ALWAYS slice EVERY image/illustration/photo/background from Figma, upload it through this tool with its exact placement_json from Figma, and apply the returned elementor_media + elementor_settings_preset so the image position and framing match Figma 1:1.',
            'input_schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['filename'],
                'properties' => [
                    'filename' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Clean descriptive filename with extension (png, jpg, jpeg, webp, gif, svg), e.g. "hero-main-photo.webp" or "brand-logo.png".',
                    ],
                    'image_url' => [
                        'type' => 'string',
                        'description' => 'Direct HTTP/HTTPS URL of the sliced/exported Figma image to sideload into WordPress Media Library. Provide either image_url or base64_data.',
                    ],
                    'base64_data' => [
                        'type' => 'string',
                        'description' => 'Base64-encoded image bytes (raw base64 or data:image/...;base64,... URI) of the sliced Figma image. Provide either base64_data or image_url.',
                    ],
                    'figma_node_id' => [
                        'type' => 'string',
                        'description' => 'Exact Figma node ID of this image layer (e.g. "12:345"). Stored as attachment meta so repeated calls reuse the same uploaded attachment.',
                    ],
                    'alt_text' => [
                        'type' => 'string',
                        'description' => 'Accessible alt text describing the image.',
                    ],
                    'title' => [
                        'type' => 'string',
                        'description' => 'Optional WordPress Media Library title. Defaults to cleaned filename.',
                    ],
                    'post_id' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'default' => 0,
                        'description' => 'Optional parent page/template post ID to attach the media item to.',
                    ],
                    'reuse_if_exists' => [
                        'type' => 'boolean',
                        'default' => true,
                        'description' => 'If true (default) and figma_node_id was already uploaded, return the existing Media Library attachment instead of duplicating it.',
                    ],
                    'placement_json' => [
                        'type' => 'string',
                        'description' => 'Optional JSON object specifying the image\'s EXACT Figma placement so this tool returns a ready-to-apply elementor_settings_preset: {"role":"inline_widget"|"container_background"|"absolute_overlay"|"widget_media","full_width":true|false,"width":540,"width_unit":"%"|"px","height":620,"fit":"cover"|"contain"|"fill"|"none","position":"center center"|"top center"|"bottom center"|"center left"|"center right"|"50% 20%","border_radius":16 or {"top":16,"right":16,"bottom":16,"left":16},"x":120,"y":40,"x_anchor":"start"|"end","y_anchor":"start"|"end","z_index":2,"align":"left"|"center"|"right"}. Set full_width=true (or width_unit="%" with width=100) for full-bleed edge-to-edge banners or images filling their column width.',
                    ],
                    'dry_run' => [
                        'type' => 'boolean',
                        'default' => false,
                        'description' => 'If true, validates inputs and previews elementor_settings_preset without uploading anything. Defaults to false.',
                    ],
                ],
            ],
            'execute_callback' => [self::class, 'upload_figma_image'],
            'permission_callback' => static fn() => current_user_can('upload_files'),
            'meta' => $meta(['readonly' => false, 'destructive' => false, 'idempotent' => false]),
        ]);
    }

    /**
     * Check whether a media URL is a forbidden temporary Figma URL or stock/placeholder URL.
     *
     * @param string $url       Media URL.
     * @param int    $media_id  WordPress attachment ID (0 if external).
     * @return string|null Error message if forbidden, null if allowed.
     */
    public static function check_forbidden_url(string $url, int $media_id = 0): ?string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        foreach (self::FORBIDDEN_URL_PATTERNS as $pattern) {
            if (preg_match($pattern, $trimmed)) {
                return "Forbidden temporary Figma or placeholder image URL ('$trimmed'). Slice/export the exact image from Figma, upload it via rtmkit-upload-figma-image, and use the returned WordPress Media Library {id, url}.";
            }
        }

        // External stock photo URLs without a local WordPress attachment ID are also rejected to enforce real Figma slices.
        if ($media_id <= 0 && preg_match('/https?:\/\/(images\.)?(unsplash|pexels|pixabay)\.com\//i', $trimmed)) {
            return "External stock URL ('$trimmed') without a WordPress Media Library attachment is not allowed. Slice the exact image from Figma and upload it via rtmkit-upload-figma-image.";
        }

        return null;
    }

    /**
     * List existing Media Library images.
     *
     * @param array $in Optional filter parameters.
     * @return array<int, array<string, mixed>>
     */
    public static function list_media(array $in = []): array
    {
        $limit = isset($in['limit']) ? max(1, min(100, (int) $in['limit'])) : 30;
        $figma_node_id = isset($in['figma_node_id']) ? sanitize_text_field((string) $in['figma_node_id']) : '';
        $search = isset($in['search']) ? sanitize_text_field((string) $in['search']) : '';

        $args = [
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'post_status' => 'inherit',
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'DESC',
        ];
        if ($search !== '') {
            $args['s'] = $search;
        }
        if ($figma_node_id !== '') {
            $args['meta_key'] = self::FIGMA_NODE_META;
            $args['meta_value'] = $figma_node_id;
        }

        $posts = get_posts($args);
        $out = [];
        foreach ((array) $posts as $post) {
            $out[] = self::format_attachment((int) $post->ID);
        }

        return $out;
    }

    /**
     * Upload a sliced Figma image into WordPress Media Library and return exact Elementor placement presets.
     *
     * @param array $in Tool arguments.
     * @return array|WP_Error
     */
    public static function upload_figma_image($in)
    {
        $filename = sanitize_file_name((string) ($in['filename'] ?? ''));
        if ($filename === '' || !preg_match('/\.(png|jpe?g|webp|gif|svg)$/i', $filename)) {
            return new WP_Error(
                'rtmkit_invalid_filename',
                'filename must end with a valid image extension (.png, .jpg, .jpeg, .webp, .gif, or .svg).'
            );
        }

        $image_url = isset($in['image_url']) ? trim((string) $in['image_url']) : '';
        $base64_data = isset($in['base64_data']) ? trim((string) $in['base64_data']) : '';
        if ($image_url === '' && $base64_data === '') {
            return new WP_Error('rtmkit_missing_image_source', 'Provide either image_url or base64_data from the sliced Figma export.');
        }

        $figma_node_id = isset($in['figma_node_id']) ? sanitize_text_field((string) $in['figma_node_id']) : '';
        $alt_text = isset($in['alt_text']) ? sanitize_text_field((string) $in['alt_text']) : '';
        $title = isset($in['title']) && trim((string) $in['title']) !== ''
            ? sanitize_text_field((string) $in['title'])
            : preg_replace('/\.[^.]+$/', '', $filename);
        $parent_post_id = isset($in['post_id']) ? max(0, (int) $in['post_id']) : 0;
        $reuse_if_exists = array_key_exists('reuse_if_exists', $in) ? (bool) $in['reuse_if_exists'] : true;
        $dry_run = !empty($in['dry_run']);

        // Validate placement_json up front if provided.
        $placement = null;
        if (isset($in['placement_json']) && trim((string) $in['placement_json']) !== '') {
            $decoded = json_decode((string) $in['placement_json'], true);
            if (!is_array($decoded)) {
                return new WP_Error('rtmkit_bad_placement_json', 'placement_json must be a valid JSON object.');
            }
            $placement = $decoded;
        }

        if ($dry_run) {
            $preview_media = [
                'id' => 0,
                'url' => 'https://example.local/wp-content/uploads/' . $filename,
                'alt' => $alt_text,
                'source' => 'library',
            ];
            return array_filter([
                'dry_run' => true,
                'preview' => [
                    'filename' => $filename,
                    'title' => $title,
                    'figma_node_id' => $figma_node_id !== '' ? $figma_node_id : null,
                    'source_type' => $base64_data !== '' ? 'base64' : 'url',
                    'elementor_settings_preset' => $placement ? self::build_placement_preset($placement, $preview_media) : null,
                ],
            ], static fn($v) => $v !== null);
        }

        // Reuse existing uploaded slice if figma_node_id matches.
        if ($reuse_if_exists && $figma_node_id !== '') {
            $existing = get_posts([
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_key' => self::FIGMA_NODE_META,
                'meta_value' => $figma_node_id,
            ]);
            if (!empty($existing[0])) {
                $att = self::format_attachment((int) $existing[0]);
                return self::build_upload_response($att, $placement, true);
            }
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $tmp_file = null;
        if ($base64_data !== '') {
            $raw_b64 = preg_replace('/^data:image\/[a-zA-Z0-9.+-]+;base64,/', '', $base64_data);
            $bytes = base64_decode((string) $raw_b64, true);
            if ($bytes === false || $bytes === '') {
                return new WP_Error('rtmkit_bad_base64', 'base64_data is not valid base64-encoded image data.');
            }
            $tmp_file = wp_tempnam($filename);
            if (!$tmp_file || file_put_contents($tmp_file, $bytes) === false) {
                return new WP_Error('rtmkit_temp_write_failed', 'Failed to write temporary image file.');
            }
        } else {
            $clean_url = esc_url_raw($image_url);
            if ($clean_url === '' || !preg_match('/^https?:\/\//i', $clean_url)) {
                return new WP_Error('rtmkit_invalid_image_url', 'image_url must be a valid http/https URL.');
            }
            $tmp_file = download_url($clean_url, 30);
            if (is_wp_error($tmp_file)) {
                return new WP_Error('rtmkit_download_failed', 'Failed to download Figma image: ' . $tmp_file->get_error_message());
            }
        }

        $is_svg = (bool) preg_match('/\.svg$/i', $filename);
        if ($is_svg) {
            $raw_svg = @file_get_contents($tmp_file);
            if (!is_string($raw_svg) || trim($raw_svg) === '') {
                if (is_string($tmp_file) && file_exists($tmp_file)) {
                    wp_delete_file($tmp_file);
                }
                return new WP_Error('rtmkit_invalid_svg', 'Uploaded SVG file is empty or unreadable.');
            }
            $clean_svg = self::sanitize_svg($raw_svg);
            if (is_wp_error($clean_svg)) {
                if (is_string($tmp_file) && file_exists($tmp_file)) {
                    wp_delete_file($tmp_file);
                }
                return $clean_svg;
            }
            file_put_contents($tmp_file, $clean_svg);
        }

        $file_array = [
            'name' => $filename,
            'tmp_name' => $tmp_file,
        ];

        $allow_svg_mime = static function ($mimes) {
            $mimes['svg'] = 'image/svg+xml';
            return $mimes;
        };
        $allow_svg_ext = static function ($data, $file, $fname) {
            if (preg_match('/\.svg$/i', (string) $fname)) {
                $data['ext'] = 'svg';
                $data['type'] = 'image/svg+xml';
                $data['proper_filename'] = $fname;
            }
            return $data;
        };

        if ($is_svg) {
            add_filter('upload_mimes', $allow_svg_mime);
            add_filter('wp_check_filetype_and_ext', $allow_svg_ext, 10, 3);
        }

        try {
            $attachment_id = media_handle_sideload($file_array, $parent_post_id, $title);
        } finally {
            if ($is_svg) {
                remove_filter('upload_mimes', $allow_svg_mime);
                remove_filter('wp_check_filetype_and_ext', $allow_svg_ext, 10);
            }
        }
        if (is_wp_error($attachment_id)) {
            if (is_string($tmp_file) && file_exists($tmp_file)) {
                wp_delete_file($tmp_file);
            }
            return new WP_Error('rtmkit_sideload_failed', 'Failed to save image to WordPress Media Library: ' . $attachment_id->get_error_message());
        }

        $attachment_id = (int) $attachment_id;
        if ($alt_text !== '') {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt_text);
        }
        if ($figma_node_id !== '') {
            update_post_meta($attachment_id, self::FIGMA_NODE_META, $figma_node_id);
        }

        $att = self::format_attachment($attachment_id);
        return self::build_upload_response($att, $placement, false);
    }

    /**
     * Build exact Elementor settings preset from Figma placement geometry so the image
     * size, aspect/fit, focal point, radius, and x/y position match Figma 1:1.
     *
     * @param array $placement Figma placement specification.
     * @param array $media     Elementor media object {id, url, alt, source}.
     * @return array<string, mixed>
     */
    public static function build_placement_preset(array $placement, array $media): array
    {
        $role = sanitize_key((string) ($placement['role'] ?? 'inline_widget'));
        $fit = strtolower(trim((string) ($placement['fit'] ?? 'cover')));
        $fit_map = [
            'fill' => 'cover',
            'cover' => 'cover',
            'crop' => 'cover',
            'fit' => 'contain',
            'contain' => 'contain',
            'stretch' => 'fill',
            'none' => 'none',
        ];
        $object_fit = $fit_map[$fit] ?? 'cover';

        $position = strtolower(trim((string) ($placement['position'] ?? 'center center')));
        $bg_position_map = [
            'center' => 'center center',
            'center center' => 'center center',
            'top' => 'top center',
            'top center' => 'top center',
            'bottom' => 'bottom center',
            'bottom center' => 'bottom center',
            'left' => 'center left',
            'center left' => 'center left',
            'right' => 'center right',
            'center right' => 'center right',
            'top left' => 'top left',
            'top right' => 'top right',
            'bottom left' => 'bottom left',
            'bottom right' => 'bottom right',
        ];

        $settings = [];

        if ($role === 'container_background') {
            $settings['background_background'] = 'classic';
            $settings['background_image'] = $media;
            $settings['background_repeat'] = 'no-repeat';
            $settings['background_size'] = in_array($object_fit, ['cover', 'contain'], true) ? $object_fit : 'cover';

            if (isset($bg_position_map[$position])) {
                $settings['background_position'] = $bg_position_map[$position];
            } else {
                $settings['background_position'] = 'center center';
            }

            if (isset($placement['height']) && is_numeric($placement['height'])) {
                $settings['min_height'] = ['unit' => 'px', 'size' => (float) $placement['height'], 'sizes' => []];
            }
            if (isset($placement['border_radius'])) {
                $settings['border_radius'] = self::normalize_radius($placement['border_radius']);
            }
            return [
                'target_elType' => 'container',
                'settings' => $settings,
            ];
        }

        // Default inline_widget / absolute_overlay targets Elementor "image" widget (or media key for RTMKit widgets).
        $settings['image'] = $media;
        $settings['image_size'] = 'full';

        $is_full_width = !empty($placement['full_width'])
            || (isset($placement['width']) && is_numeric($placement['width']) && (float) $placement['width'] >= 1200 && empty($placement['width_unit']));

        if (isset($placement['align']) && in_array($placement['align'], ['left', 'center', 'right'], true)) {
            $settings['align'] = $placement['align'];
        }
        if ($is_full_width) {
            $settings['width'] = ['unit' => '%', 'size' => 100, 'sizes' => []];
        } elseif (isset($placement['width']) && is_numeric($placement['width'])) {
            $raw_unit = (string) ($placement['width_unit'] ?? 'px');
            $w_unit = in_array($raw_unit, ['px', '%', 'vw'], true) ? $raw_unit : 'px';
            $settings['width'] = ['unit' => $w_unit, 'size' => (float) $placement['width'], 'sizes' => []];
        } else {
            // Default to 100% of its parent flex column so images never shrink unexpectedly to a tiny box.
            $settings['width'] = ['unit' => '%', 'size' => 100, 'sizes' => []];
        }

        if (isset($placement['height']) && is_numeric($placement['height'])) {
            $settings['height'] = ['unit' => 'px', 'size' => (float) $placement['height'], 'sizes' => []];
            $settings['object-fit'] = $object_fit;
            $settings['object-position'] = $bg_position_map[$position] ?? 'center center';
        }
        if (isset($placement['border_radius'])) {
            $settings['image_border_radius'] = self::normalize_radius($placement['border_radius']);
        }

        if ($role === 'absolute_overlay') {
            $settings['_position'] = 'absolute';
            $x_anchor = (($placement['x_anchor'] ?? 'start') === 'end') ? 'end' : 'start';
            $y_anchor = (($placement['y_anchor'] ?? 'start') === 'end') ? 'end' : 'start';
            $settings['_offset_orientation_h'] = $x_anchor;
            $settings['_offset_orientation_v'] = $y_anchor;

            if (isset($placement['x']) && is_numeric($placement['x'])) {
                $x_key = $x_anchor === 'end' ? '_offset_x_end' : '_offset_x';
                $settings[$x_key] = ['unit' => 'px', 'size' => (float) $placement['x'], 'sizes' => []];
            }
            if (isset($placement['y']) && is_numeric($placement['y'])) {
                $y_key = $y_anchor === 'end' ? '_offset_y_end' : '_offset_y';
                $settings[$y_key] = ['unit' => 'px', 'size' => (float) $placement['y'], 'sizes' => []];
            }
            if (isset($placement['z_index']) && is_numeric($placement['z_index'])) {
                $settings['_z_index'] = (int) $placement['z_index'];
            }
        }

        $out = [
            'target_elType' => $role === 'widget_media' ? 'rtmkit_widget' : 'widget:image',
            'settings' => $settings,
            'note' => $role === 'absolute_overlay'
                ? 'Ensure the parent container has clean relative sizing (min_height/width) so absolute x/y offsets match Figma coordinates 1:1.'
                : ($is_full_width
                    ? 'Full-bleed image: place this widget inside a top-level container with content_width="full" and padding={"top":"0","right":"0","bottom":"0","left":"0","unit":"px","isLinked":true} so it spans 100% edge-to-edge like Figma.'
                    : 'Apply these exact dimensions, object-fit, object-position, and border_radius so image framing matches Figma 1:1.'),
        ];

        if ($is_full_width && $role === 'inline_widget') {
            $out['parent_container_preset'] = [
                'content_width' => 'full',
                'padding' => ['top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true],
            ];
        }

        return $out;
    }

    /**
     * Audit every image in an Elementor page or Header/Footer template.
     *
     * @param array $in Tool arguments (post_id).
     * @return array|WP_Error
     */
    public static function audit_page_images($in)
    {
        $post_id = (int) ($in['post_id'] ?? 0);
        if (!class_exists('\Elementor\Plugin')) {
            return new WP_Error('rtmkit_no_elementor', 'Elementor is not active.');
        }

        $doc = \Elementor\Plugin::$instance->documents->get($post_id);
        if (!$doc || !$doc->is_built_with_elementor()) {
            return new WP_Error('rtmkit_not_elementor', "Post $post_id is not built with Elementor.");
        }

        $images = [];
        $issues = [];
        $tree = $doc->get_elements_data();
        self::walk_audit($tree, $images, $issues);

        return [
            'post_id' => $post_id,
            'passed' => count($issues) === 0,
            'total_images' => count($images),
            'issues_count' => count($issues),
            'issues' => $issues,
            'images' => $images,
            'next_step_hint' => count($issues) === 0
                ? 'All images passed strict Media Library and placement checks.'
                : 'Fix every listed image issue by slicing the exact image from Figma, uploading it with rtmkit-upload-figma-image, and updating the element with its returned {id, url} and placement settings.',
        ];
    }

    private static function walk_audit(array $nodes, array &$images, array &$issues): void
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $el_id = (string) ($node['id'] ?? '');
            $el_type = (string) ($node['elType'] ?? '');
            $widget = (string) ($node['widgetType'] ?? '');
            $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];

            self::scan_settings_for_images($settings, $el_id, $el_type, $widget, '', $images, $issues);

            // Check exact placement completeness for inline image widgets & container backgrounds.
            if ($el_type === 'container' && !empty($settings['background_image']['url'])) {
                if (empty($settings['background_size'])) {
                    $issues[] = [
                        'element_id' => $el_id,
                        'elType' => 'container',
                        'field' => 'background_size',
                        'severity' => 'warning',
                        'message' => 'Container background_image is set without background_size ("cover"|"contain") — framing may not match Figma.',
                    ];
                }
                if (empty($settings['background_position'])) {
                    $issues[] = [
                        'element_id' => $el_id,
                        'elType' => 'container',
                        'field' => 'background_position',
                        'severity' => 'warning',
                        'message' => 'Container background_image is set without background_position — focal point may not match Figma.',
                    ];
                }
            }

            if ($el_type === 'widget' && $widget === 'image' && !empty($settings['image']['url'])) {
                if (!empty($settings['height']['size']) && empty($settings['object-fit'])) {
                    $issues[] = [
                        'element_id' => $el_id,
                        'elType' => 'widget',
                        'widget' => 'image',
                        'field' => 'object-fit',
                        'severity' => 'warning',
                        'message' => 'Image widget has explicit height without object-fit ("cover"|"contain") — image may stretch instead of matching Figma crop.',
                    ];
                }
            }

            if (!empty($node['elements']) && is_array($node['elements'])) {
                self::walk_audit($node['elements'], $images, $issues);
            }
        }
    }

    private static function scan_settings_for_images(array $data, string $el_id, string $el_type, string $widget, string $path, array &$images, array &$issues): void
    {
        foreach ($data as $k => $v) {
            if (!is_array($v)) {
                continue;
            }
            $field = $path === '' ? (string) $k : "$path.$k";

            // Detect Elementor media object: {url: "...", id: ...}
            if (array_key_exists('url', $v) && is_string($v['url']) && array_key_exists('id', $v)) {
                $url = trim($v['url']);
                $id = (int) $v['id'];
                if ($url === '' && $id === 0) {
                    continue;
                }

                $images[] = array_filter([
                    'element_id' => $el_id,
                    'elType' => $el_type,
                    'widget' => $widget !== '' ? $widget : null,
                    'field' => $field,
                    'id' => $id,
                    'url' => $url,
                ], static fn($val) => $val !== null);

                $forbidden = self::check_forbidden_url($url, $id);
                if ($forbidden !== null) {
                    $issues[] = [
                        'element_id' => $el_id,
                        'elType' => $el_type,
                        'widget' => $widget !== '' ? $widget : null,
                        'field' => $field,
                        'severity' => 'error',
                        'message' => $forbidden,
                    ];
                } elseif ($id <= 0 && $url !== '') {
                    $issues[] = [
                        'element_id' => $el_id,
                        'elType' => $el_type,
                        'widget' => $widget !== '' ? $widget : null,
                        'field' => $field,
                        'severity' => 'error',
                        'message' => "Image URL '$url' has attachment id=0 (not uploaded to WordPress Media Library). Upload it via rtmkit-upload-figma-image first.",
                    ];
                }
                continue;
            }

            // Recurse into repeaters / galleries.
            self::scan_settings_for_images($v, $el_id, $el_type, $widget, $field, $images, $issues);
        }
    }

    private static function normalize_radius($val): array
    {
        if (is_numeric($val)) {
            $s = (string) ($val + 0);
            return ['top' => $s, 'right' => $s, 'bottom' => $s, 'left' => $s, 'unit' => 'px', 'isLinked' => true];
        }
        if (is_array($val)) {
            return [
                'top' => (string) ($val['top'] ?? '0'),
                'right' => (string) ($val['right'] ?? '0'),
                'bottom' => (string) ($val['bottom'] ?? '0'),
                'left' => (string) ($val['left'] ?? '0'),
                'unit' => sanitize_text_field((string) ($val['unit'] ?? 'px')),
                'isLinked' => !empty($val['isLinked']),
            ];
        }
        return ['top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true];
    }

    private static function format_attachment(int $attachment_id): array
    {
        $url = (string) wp_get_attachment_url($attachment_id);
        $meta = wp_get_attachment_metadata($attachment_id);
        $width = is_array($meta) && !empty($meta['width']) ? (int) $meta['width'] : null;
        $height = is_array($meta) && !empty($meta['height']) ? (int) $meta['height'] : null;
        $alt = (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
        $figma_node = (string) get_post_meta($attachment_id, self::FIGMA_NODE_META, true);

        return array_filter([
            'id' => $attachment_id,
            'url' => $url,
            'title' => html_entity_decode(get_the_title($attachment_id), ENT_QUOTES),
            'alt' => $alt,
            'mime_type' => (string) get_post_mime_type($attachment_id),
            'width' => $width,
            'height' => $height,
            'aspect_ratio' => ($width && $height) ? round($width / $height, 4) : null,
            'figma_node_id' => $figma_node !== '' ? $figma_node : null,
        ], static fn($v) => $v !== null);
    }

    /**
     * Sanitize raw SVG markup before saving to WordPress Media Library.
     * Strips DOCTYPE/ENTITY declarations, executable tags, inline event handlers,
     * and javascript:/vbscript: URIs while preserving all vector shapes and styling.
     *
     * @param string $svg Raw SVG content.
     * @return string|WP_Error
     */
    public static function sanitize_svg(string $svg)
    {
        $clean = trim($svg);
        if (!preg_match('/<svg\b/i', $clean)) {
            return new WP_Error('rtmkit_invalid_svg', 'File does not contain a valid <svg> root element.');
        }

        // Remove DOCTYPE and ENTITY declarations (XXE prevention).
        $clean = (string) preg_replace('/<!DOCTYPE[^>]*(\[[^\]]*\])?\s*>/is', '', $clean);
        $clean = (string) preg_replace('/<!ENTITY[^>]*>/is', '', $clean);

        // Remove dangerous tags and their contents.
        $dangerous_tags = ['script', 'foreignObject', 'iframe', 'object', 'embed', 'link', 'meta', 'base'];
        foreach ($dangerous_tags as $tag) {
            $clean = (string) preg_replace('/<' . $tag . '\b[^>]*>.*?<\/' . $tag . '\s*>/is', '', $clean);
            $clean = (string) preg_replace('/<' . $tag . '\b[^>]*\/?>/is', '', $clean);
        }

        // Remove inline JS event handlers (onload, onclick, onerror, etc.).
        $clean = (string) preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

        // Neutralize javascript:, vbscript:, and data:text/html URIs in href/xlink:href/src attributes.
        $clean = (string) preg_replace(
            '/\s+(xlink:href|href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data\s*:\s*text\/html)\s*:.*?\2/is',
            '',
            $clean
        );

        $clean = trim($clean);
        if (!preg_match('/<svg\b/i', $clean)) {
            return new WP_Error('rtmkit_invalid_svg', 'Sanitized SVG is empty or missing <svg> element.');
        }

        return $clean;
    }

    private static function build_upload_response(array $att, ?array $placement, bool $reused): array
    {
        $elementor_media = [
            'id' => $att['id'],
            'url' => $att['url'],
            'alt' => $att['alt'] ?? '',
            'source' => 'library',
        ];

        $is_svg = (($att['mime_type'] ?? '') === 'image/svg+xml')
            || (bool) preg_match('/\.svg(\?.*)?$/i', (string) ($att['url'] ?? ''));

        return array_filter([
            'ok' => true,
            'reused' => $reused,
            'attachment' => $att,
            'elementor_media' => $elementor_media,
            'elementor_icon_svg' => $is_svg ? [
                'value' => [
                    'id' => $att['id'],
                    'url' => $att['url'],
                ],
                'library' => 'svg',
            ] : null,
            'elementor_settings_preset' => $placement ? self::build_placement_preset($placement, $elementor_media) : null,
        ], static fn($v) => $v !== null);
    }
}
