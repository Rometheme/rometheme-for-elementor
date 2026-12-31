<?php
namespace RTMKit\AI\Main;

if (!defined('ABSPATH')) {
    exit;
}

use RTMKit\MCP\Main\Abilities;
use RTMKit\MCP\Main\GlobalKit;
use RTMKit\MCP\Main\Media;
use RTMKit\MCP\Main\Writer;
use WP_Error;
use WP_REST_Request;

/**
 * In-Editor AI Engine: reads the active Elementor page structure + currently selected
 * widget/container context, calls the configured LLM provider (Gemini / OpenAI / Anthropic),
 * and optionally applies validated Elementor changes via RTMKit MCP Writer.
 */
final class Engine
{
    public static function rest_chat(WP_REST_Request $request)
    {
        $cfg = Settings::get_raw();
        if (empty($cfg['enabled'])) {
            return new WP_Error('rtmkit_ai_disabled', 'RTMKit AI Assistant is disabled in Settings > Integrations.', ['status' => 403]);
        }
        if (empty($cfg['api_key'])) {
            return new WP_Error(
                'rtmkit_ai_no_key',
                'No AI API key configured. Please add your API key in RTMKit → Settings → Integrations.',
                ['status' => 400]
            );
        }

        $post_id = (int) $request->get_param('post_id');
        $prompt = trim((string) $request->get_param('prompt'));
        if ($prompt === '') {
            return new WP_Error('rtmkit_ai_empty_prompt', 'Prompt cannot be empty.', ['status' => 400]);
        }

        $selected = $request->get_param('selected_element');
        $selected = is_array($selected) ? self::compact_selected_element($selected) : null;

        $live_tree = $request->get_param('page_structure');
        $live_tree = is_array($live_tree) ? $live_tree : null;

        $history = $request->get_param('history');
        $history = is_array($history) ? array_slice($history, -6) : [];

        $capabilities = Settings::get_model_capabilities($cfg['provider'], $cfg['model']);
        $raw_attachments = $request->get_param('attachments');
        $attachments = is_array($raw_attachments) ? self::sanitize_attachments($raw_attachments, $capabilities) : [];

        // Build rich context: live editor tree (preferred because it includes unsaved edits) + saved structure fallback.
        $page_tree = $live_tree;
        if ($page_tree === null && $post_id > 0) {
            $saved_tree = Abilities::page_structure(['post_id' => $post_id, 'include_settings' => false]);
            if (!is_wp_error($saved_tree)) {
                $page_tree = $saved_tree;
            }
        }

        // Attach compact schema for the currently selected widget/container so the AI uses exact control keys.
        $selected_schema = null;
        if ($selected) {
            $target_slug = ($selected['elType'] ?? '') === 'container'
                ? 'container'
                : sanitize_key((string) ($selected['widgetType'] ?? ''));
            if ($target_slug !== '') {
                $schema = Abilities::controls($target_slug, ['include_group_reference' => false]);
                if (!is_wp_error($schema)) {
                    $selected_schema = [
                        'widgetType' => $schema['widgetType'] ?? $target_slug,
                        'title' => $schema['title'] ?? $target_slug,
                        'usage_notes' => $schema['usage_notes'] ?? null,
                        'control_keys' => array_slice(array_keys((array) ($schema['controls'] ?? [])), 0, 80),
                        'group_control_prefixes' => array_keys((array) ($schema['group_control_prefixes'] ?? [])),
                    ];
                }
            }
        }

        $global_kit = GlobalKit::get_kit([]);
        $kit_summary = is_wp_error($global_kit) ? null : [
            'system_colors' => $global_kit['system_colors'] ?? [],
            'custom_colors' => array_slice((array) ($global_kit['custom_colors'] ?? []), 0, 10),
        ];

        $text_inventory = $post_id > 0 ? self::extract_page_texts($post_id) : [];

        $allow_edit = !empty($cfg['allow_edit']) && $post_id > 0;
        $system_prompt = self::build_system_prompt(
            $post_id,
            $page_tree,
            $selected,
            $selected_schema,
            $kit_summary,
            $text_inventory,
            $allow_edit,
            $cfg['provider'],
            $capabilities
        );

        $user_message = self::format_conversation_prompt($history, $prompt);
        $raw_reply = self::call_provider($cfg['provider'], $cfg['model'], $cfg['api_key'], $system_prompt, $user_message, true, $attachments);
        if (is_wp_error($raw_reply)) {
            return new WP_Error('rtmkit_ai_provider_error', $raw_reply->get_error_message(), ['status' => 502]);
        }

        $parsed = self::parse_structured_reply((string) $raw_reply);
        $applied_actions = [];
        $action_errors = [];
        $generated_images = [];

        if ($allow_edit && !empty($parsed['actions']) && is_array($parsed['actions'])) {
            foreach ($parsed['actions'] as $act) {
                if (!is_array($act) || empty($act['type'])) {
                    continue;
                }
                if ($act['type'] === 'generate_image' && empty($capabilities['image_generation'])) {
                    $action_errors[] = 'Image generation is not supported by the active model (' . $cfg['model'] . ').';
                    continue;
                }
                $res = self::execute_action($post_id, $act, $cfg);
                if (is_wp_error($res)) {
                    $action_errors[] = $res->get_error_message();
                } else {
                    if ($act['type'] === 'generate_image' && !empty($res['image'])) {
                        $generated_images[] = $res['image'];
                    }
                    $applied_actions[] = [
                        'type' => (string) $act['type'],
                        'result' => $res,
                    ];
                }
            }
        }

        return rest_ensure_response([
            'ok' => true,
            'reply' => $parsed['reply'],
            'applied_actions' => $applied_actions,
            'action_errors' => $action_errors,
            'generated_images' => $generated_images,
            'refresh_required' => count($applied_actions) > 0,
            'provider' => $cfg['provider'],
            'model' => $cfg['model'],
        ]);
    }

    private static function build_system_prompt(
        int $post_id,
        ?array $page_tree,
        ?array $selected,
        ?array $selected_schema,
        ?array $kit_summary,
        array $text_inventory,
        bool $allow_edit,
        string $provider,
        array $capabilities = []
    ): string {
        $ctx = [
            'post_id' => $post_id,
            'provider' => $provider,
            'capabilities' => $capabilities,
            'allow_edit' => $allow_edit,
            'selected_element' => $selected,
            'selected_element_schema' => $selected_schema,
            'active_global_kit' => $kit_summary,
            'page_text_inventory' => $text_inventory,
            'active_page_structure' => $page_tree,
        ];

        $img_action_doc = !empty($capabilities['image_generation'])
            ? '5) {"type":"generate_image","prompt":"<detailed visual prompt in English>","filename":"<slug-name.png>","aspect_ratio":"16:9"|"4:3"|"1:1"|"3:4"|"9:16","target_element_id":"<optional selected widget/container id>","target_field":"<optional control key: image|imagebox_image|image_background|background_image>","target_elType":"<optional: widget|container>"} — generates a real AI image, uploads it to the WordPress Media Library, and automatically applies it if target_element_id is set. '
            : '';

        $action_instructions = $allow_edit
            ? 'If the user asks you to MODIFY widgets/containers, REWRITE COPYWRITING across the page, or ADD widgets' . (!empty($capabilities['image_generation']) ? ', or GENERATE IMAGES' : '') . ', return {"reply":"short human explanation","actions":[...]}. Supported actions: '
                . '1) {"type":"update_widget_settings","element_id":"<id>","settings":{...}} '
                . '2) {"type":"bulk_update_widgets","updates":[{"element_id":"<id>","settings":{...}}, ...]} — USE THIS when the user asks to generate, rewrite, improve, or translate ALL copywriting across the entire page! Use exact element_id and exact text keys from page_text_inventory (keep {{highlight}} syntax for rkit_advanced_heading). '
                . '3) {"type":"update_container_settings","element_id":"<id>","settings":{...}} '
                . '4) {"type":"add_widget","widget":"<exact_slug>","parent_id":"<container_id_or_empty>","settings":{...}} '
                . $img_action_doc
                . 'Only use valid control keys. If the user is only asking a question or analysis, set "actions":[].'
            : 'Editing is currently disabled. Only analyze, explain, or suggest settings in plain text inside {"reply":"...","actions":[]}.';

        return "You are RTMKit AI Assistant embedded inside the Elementor Editor.\n"
            . "You can see the active page's full Elementor element tree, all existing text copywriting in page_text_inventory, AND the exact block/widget currently selected by the user.\n"
            . "Always respond in the same language the user writes in (English or Indonesian).\n"
            . "CRITICAL OUTPUT FORMAT: Return ONLY a valid JSON object with exactly two keys: {\"reply\": \"<human-readable explanation in plain text, NEVER raw Elementor JSON>\", \"actions\": []}.\n"
            . "NEVER paste raw Elementor JSON or full widget objects inside \"reply\". Write concise, friendly human text in \"reply\".\n"
            . $action_instructions . "\n\n"
            . "CURRENT EDITOR CONTEXT (JSON):\n"
            . wp_json_encode($ctx);
    }

    /**
     * Extract a compact inventory of all text-bearing widgets on the active page so the AI
     * can rewrite/generate copywriting across the entire page in one bulk_update_widgets action.
     *
     * @param int $post_id WordPress post ID.
     * @return array<int, array<string, mixed>>
     */
    private static function extract_page_texts(int $post_id): array
    {
        if (!class_exists('\Elementor\Plugin')) {
            return [];
        }
        $doc = \Elementor\Plugin::$instance->documents->get($post_id);
        if (!$doc || !$doc->is_built_with_elementor()) {
            return [];
        }

        $text_keys = [
            'text',
            'title',
            'editor',
            'title_text',
            'description_text',
            'imagebox_title',
            'imagebox_description',
            'imagebox_readmore_text',
            'content_title',
            'content_description',
            'button_text',
            'btn_text_1',
            'btn_text_2',
            'sub_title',
            'subtitle',
            'quote_text',
            'author_name',
        ];

        $out = [];
        $walk = static function (array $nodes) use (&$walk, &$out, $text_keys): void {
            foreach ($nodes as $n) {
                if (!is_array($n)) {
                    continue;
                }
                if (($n['elType'] ?? '') === 'widget' && !empty($n['id'])) {
                    $settings = is_array($n['settings'] ?? null) ? $n['settings'] : [];
                    $fields = [];
                    foreach ($text_keys as $k) {
                        if (isset($settings[$k]) && is_string($settings[$k]) && trim($settings[$k]) !== '') {
                            $fields[$k] = mb_substr(trim($settings[$k]), 0, 260);
                        }
                    }
                    if ($fields) {
                        $out[] = [
                            'element_id' => (string) $n['id'],
                            'widget' => (string) ($n['widgetType'] ?? ''),
                            'fields' => $fields,
                        ];
                    }
                }
                if (!empty($n['elements']) && is_array($n['elements']) && count($out) < 50) {
                    $walk($n['elements']);
                }
            }
        };

        $walk($doc->get_elements_data());
        return $out;
    }

    private static function format_conversation_prompt(array $history, string $prompt): string
    {
        if (!$history) {
            return $prompt;
        }
        $lines = ["Recent conversation:"];
        foreach ($history as $msg) {
            if (!is_array($msg) || empty($msg['content'])) {
                continue;
            }
            $role = ($msg['role'] ?? 'user') === 'assistant' ? 'Assistant' : 'User';
            $lines[] = $role . ': ' . mb_substr((string) $msg['content'], 0, 500);
        }
        $lines[] = "Current User Request: " . $prompt;
        return implode("\n", $lines);
    }

    /**
     * Strip empty/default Elementor settings so the LLM receives a compact, focused
     * snapshot of the selected element instead of hundreds of empty default keys.
     */
    private static function compact_selected_element(array $selected): array
    {
        $out = [
            'id' => sanitize_text_field((string) ($selected['id'] ?? '')),
            'elType' => sanitize_key((string) ($selected['elType'] ?? '')),
            'widgetType' => !empty($selected['widgetType']) ? sanitize_key((string) $selected['widgetType']) : null,
            'title' => !empty($selected['title']) ? sanitize_text_field((string) $selected['title']) : null,
        ];

        $raw_settings = is_array($selected['settings'] ?? null) ? $selected['settings'] : [];
        $compact = [];
        foreach ($raw_settings as $k => $v) {
            if (!is_string($k) || $v === '' || $v === null) {
                continue;
            }
            if (is_array($v)) {
                // Skip empty dimension/slider/media objects.
                $non_empty = array_filter($v, static fn($x) => $x !== '' && $x !== null && $x !== [] && $x !== false);
                if (!$non_empty) {
                    continue;
                }
                if (isset($v['size']) && $v['size'] === '') {
                    continue;
                }
                if (isset($v['url']) && $v['url'] === '' && empty($v['id'])) {
                    continue;
                }
            }
            $compact[$k] = $v;
            if (count($compact) >= 45) {
                break;
            }
        }

        if ($compact) {
            $out['settings'] = $compact;
        }

        return array_filter($out, static fn($v) => $v !== null && $v !== '');
    }

    private static function parse_structured_reply(string $raw): array
    {
        $trimmed = trim($raw);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $trimmed, $m)) {
            $trimmed = $m[1];
        }
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded) && isset($decoded['reply']) && is_string($decoded['reply'])) {
            return [
                'reply' => $decoded['reply'],
                'actions' => is_array($decoded['actions'] ?? null) ? $decoded['actions'] : [],
            ];
        }

        // If the model accidentally returned raw Elementor element JSON instead of {reply, actions},
        // summarize it cleanly instead of dumping raw JSON into the chat bubble.
        if (is_array($decoded) && (isset($decoded['elements']) || isset($decoded['elType']) || isset($decoded['widgetType']))) {
            return [
                'reply' => 'I have inspected the selected block. Please let me know the specific change you would like to make (for example: update text, change colors, adjust typography, or refine layout).',
                'actions' => [],
            ];
        }

        return [
            'reply' => $raw,
            'actions' => [],
        ];
    }

    private static function execute_action(int $post_id, array $act, array $cfg)
    {
        $type = sanitize_key((string) ($act['type'] ?? ''));
        $settings_json = isset($act['settings']) && is_array($act['settings'])
            ? wp_json_encode($act['settings'])
            : (string) ($act['settings_json'] ?? '{}');

        if ($type === 'update_widget_settings') {
            return Writer::update_settings([
                'post_id' => $post_id,
                'element_id' => sanitize_text_field((string) ($act['element_id'] ?? '')),
                'settings_json' => $settings_json,
            ]);
        }

        if ($type === 'bulk_update_widgets') {
            $updates = is_array($act['updates'] ?? null) ? $act['updates'] : [];
            if (!$updates) {
                return new WP_Error('rtmkit_ai_empty_bulk', 'bulk_update_widgets requires a non-empty updates array.');
            }
            $updated = [];
            $errors = [];
            foreach (array_slice($updates, 0, 50) as $u) {
                if (!is_array($u) || empty($u['element_id']) || empty($u['settings'])) {
                    continue;
                }
                $eid = sanitize_text_field((string) $u['element_id']);
                $u_json = is_array($u['settings']) ? wp_json_encode($u['settings']) : (string) $u['settings'];
                $r = Writer::update_settings([
                    'post_id' => $post_id,
                    'element_id' => $eid,
                    'settings_json' => $u_json,
                ]);
                if (is_wp_error($r)) {
                    $errors[] = "$eid: " . $r->get_error_message();
                } else {
                    $updated[] = $eid;
                }
            }
            if (!$updated && $errors) {
                return new WP_Error('rtmkit_ai_bulk_failed', implode('; ', $errors));
            }
            return [
                'updated_count' => count($updated),
                'updated_ids' => $updated,
                'partial_errors' => $errors,
            ];
        }

        if ($type === 'update_container_settings') {
            return Writer::update_container_settings([
                'post_id' => $post_id,
                'element_id' => sanitize_text_field((string) ($act['element_id'] ?? '')),
                'settings_json' => $settings_json,
            ]);
        }

        if ($type === 'add_widget') {
            $params = [
                'post_id' => $post_id,
                'widget' => sanitize_key((string) ($act['widget'] ?? '')),
                'settings_json' => $settings_json,
            ];
            if (!empty($act['parent_id'])) {
                $params['parent_id'] = sanitize_text_field((string) $act['parent_id']);
            }
            return Writer::add_widget($params);
        }

        if ($type === 'generate_image') {
            return self::execute_generate_image($post_id, $act, $cfg);
        }

        return new WP_Error('rtmkit_ai_unknown_action', "Unsupported AI action type: $type");
    }

    /**
     * Generate an AI image using the active provider (Gemini Imagen/Flash-Image or OpenAI),
     * save it permanently to the WordPress Media Library, and optionally apply it to a target element.
     */
    private static function execute_generate_image(int $post_id, array $act, array $cfg)
    {
        $prompt = trim((string) ($act['prompt'] ?? ''));
        if ($prompt === '') {
            return new WP_Error('rtmkit_ai_missing_img_prompt', 'generate_image requires a prompt.');
        }

        $aspect = (string) ($act['aspect_ratio'] ?? '16:9');
        if (!in_array($aspect, ['16:9', '4:3', '1:1', '3:4', '9:16'], true)) {
            $aspect = '16:9';
        }

        $raw_name = sanitize_file_name((string) ($act['filename'] ?? 'ai-generated-' . gmdate('Ymd-His') . '.png'));
        if (!preg_match('/\.(png|jpe?g|webp)$/i', $raw_name)) {
            $raw_name .= '.png';
        }

        $b64 = self::call_image_provider($cfg['provider'], $cfg['api_key'], $prompt, $aspect);
        if (is_wp_error($b64)) {
            return $b64;
        }

        $uploaded = Media::upload_figma_image([
            'filename' => $raw_name,
            'base64_data' => $b64,
            'alt_text' => mb_substr($prompt, 0, 140),
            'title' => preg_replace('/\.[^.]+$/', '', $raw_name),
            'post_id' => $post_id,
            'reuse_if_exists' => false,
        ]);
        if (is_wp_error($uploaded)) {
            return $uploaded;
        }

        $media = $uploaded['elementor_media'] ?? [
            'id' => $uploaded['attachment']['id'] ?? 0,
            'url' => $uploaded['attachment']['url'] ?? '',
            'source' => 'library',
        ];

        $applied_to = null;
        $target_id = sanitize_text_field((string) ($act['target_element_id'] ?? ''));
        if ($target_id !== '') {
            $target_el_type = sanitize_key((string) ($act['target_elType'] ?? 'widget'));
            $target_field = sanitize_key((string) ($act['target_field'] ?? ''));

            if ($target_el_type === 'container' || $target_field === 'background_image') {
                $res = Writer::update_container_settings([
                    'post_id' => $post_id,
                    'element_id' => $target_id,
                    'settings_json' => wp_json_encode([
                        'background_background' => 'classic',
                        'background_image' => $media,
                        'background_size' => 'cover',
                        'background_position' => 'center center',
                        'background_repeat' => 'no-repeat',
                    ]),
                ]);
                if (!is_wp_error($res)) {
                    $applied_to = $target_id;
                }
            } else {
                $field = $target_field !== '' ? $target_field : 'image';
                $res = Writer::update_settings([
                    'post_id' => $post_id,
                    'element_id' => $target_id,
                    'settings_json' => wp_json_encode([$field => $media]),
                ]);
                if (!is_wp_error($res)) {
                    $applied_to = $target_id;
                }
            }
        }

        return [
            'ok' => true,
            'image' => [
                'id' => (int) ($media['id'] ?? 0),
                'url' => (string) ($media['url'] ?? ''),
                'prompt' => $prompt,
                'applied_to' => $applied_to,
            ],
        ];
    }

    /**
     * Call Google Gemini or OpenAI image generation API and return base64 image data.
     *
     * @return string|WP_Error
     */
    private static function call_image_provider(string $provider, string $api_key, string $prompt, string $aspect)
    {
        if ($provider === 'gemini') {
            // 1) Try Gemini native image generation model first.
            $models = ['gemini-2.5-flash-image', 'gemini-2.0-flash-preview-image-generation'];
            $last_err = null;
            foreach ($models as $img_model) {
                $url = sprintf(
                    'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
                    rawurlencode($img_model),
                    rawurlencode($api_key)
                );
                $res = wp_remote_post($url, [
                    'timeout' => 60,
                    'headers' => ['Content-Type' => 'application/json'],
                    'body' => wp_json_encode([
                        'contents' => [['role' => 'user', 'parts' => [['text' => $prompt . " (aspect ratio $aspect)"]]]],
                        'generationConfig' => ['responseModalities' => ['IMAGE', 'TEXT']],
                    ]),
                ]);
                if (is_wp_error($res)) {
                    $last_err = $res->get_error_message();
                    continue;
                }
                $code = (int) wp_remote_retrieve_response_code($res);
                $data = json_decode((string) wp_remote_retrieve_body($res), true);
                if ($code >= 200 && $code < 300 && is_array($data)) {
                    $parts = $data['candidates'][0]['content']['parts'] ?? [];
                    foreach ((array) $parts as $p) {
                        if (!empty($p['inlineData']['data'])) {
                            return (string) $p['inlineData']['data'];
                        }
                    }
                } else {
                    $last_err = is_array($data) ? (string) ($data['error']['message'] ?? "HTTP $code") : "HTTP $code";
                }
            }

            // 2) Fallback to Imagen 3 predict endpoint.
            $imagen_url = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/imagen-3.0-generate-002:predict?key=%s',
                rawurlencode($api_key)
            );
            $res = wp_remote_post($imagen_url, [
                'timeout' => 60,
                'headers' => ['Content-Type' => 'application/json'],
                'body' => wp_json_encode([
                    'instances' => [['prompt' => $prompt]],
                    'parameters' => ['sampleCount' => 1, 'aspectRatio' => $aspect],
                ]),
            ]);
            if (!is_wp_error($res)) {
                $code = (int) wp_remote_retrieve_response_code($res);
                $data = json_decode((string) wp_remote_retrieve_body($res), true);
                if ($code >= 200 && $code < 300 && !empty($data['predictions'][0]['bytesBase64Encoded'])) {
                    return (string) $data['predictions'][0]['bytesBase64Encoded'];
                }
                $last_err = is_array($data) ? (string) ($data['error']['message'] ?? "HTTP $code") : "HTTP $code";
            }

            return new WP_Error('rtmkit_ai_img_failed', 'Gemini image generation failed: ' . ($last_err ?: 'No image returned.'));
        }

        if ($provider === 'openai') {
            $size_map = [
                '16:9' => '1536x1024',
                '4:3' => '1536x1024',
                '1:1' => '1024x1024',
                '3:4' => '1024x1536',
                '9:16' => '1024x1536',
            ];
            $res = wp_remote_post('https://api.openai.com/v1/images/generations', [
                'timeout' => 60,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'body' => wp_json_encode([
                    'model' => 'gpt-image-1',
                    'prompt' => $prompt,
                    'size' => $size_map[$aspect] ?? '1024x1024',
                ]),
            ]);
            if (is_wp_error($res)) {
                return $res;
            }
            $code = (int) wp_remote_retrieve_response_code($res);
            $data = json_decode((string) wp_remote_retrieve_body($res), true);
            if ($code >= 200 && $code < 300 && !empty($data['data'][0]['b64_json'])) {
                return (string) $data['data'][0]['b64_json'];
            }
            $err = is_array($data) ? (string) ($data['error']['message'] ?? "HTTP $code") : "HTTP $code";
            return new WP_Error('rtmkit_ai_img_failed', 'OpenAI image generation failed: ' . $err);
        }

        return new WP_Error(
            'rtmkit_ai_img_unsupported',
            'Image generation is not supported by Anthropic Claude. Switch to Google Gemini or OpenAI in Settings > Integrations.'
        );
    }

    /**
     * Sanitize incoming image/file attachments according to the active model's capabilities.
     *
     * @param array $raw          Raw attachments list from request.
     * @param array $capabilities Model capabilities map.
     * @return array<int, array<string, string>>
     */
    private static function sanitize_attachments(array $raw, array $capabilities): array
    {
        $clean = [];
        foreach (array_slice($raw, 0, 3) as $att) {
            if (!is_array($att) || empty($att['data_base64']) || !is_string($att['data_base64'])) {
                continue;
            }
            $mime = strtolower(trim((string) ($att['mime_type'] ?? '')));
            $name = sanitize_file_name((string) ($att['name'] ?? 'attachment'));
            $b64 = preg_replace('/^data:[^;]+;base64,/', '', trim($att['data_base64']));
            if (!is_string($b64) || $b64 === '' || strlen($b64) > 5500000) {
                continue;
            }

            $is_image = str_starts_with($mime, 'image/');
            if ($is_image) {
                if (empty($capabilities['vision'])) {
                    continue;
                }
                if (!in_array($mime, ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'], true)) {
                    continue;
                }
                $clean[] = [
                    'kind' => 'image',
                    'name' => $name,
                    'mime_type' => $mime === 'image/jpg' ? 'image/jpeg' : $mime,
                    'data_base64' => $b64,
                ];
                continue;
            }

            if (empty($capabilities['files'])) {
                continue;
            }

            if ($mime === 'application/pdf') {
                $clean[] = [
                    'kind' => 'pdf',
                    'name' => $name,
                    'mime_type' => 'application/pdf',
                    'data_base64' => $b64,
                ];
            } else {
                $decoded_text = base64_decode($b64, true);
                if (is_string($decoded_text) && trim($decoded_text) !== '') {
                    $clean[] = [
                        'kind' => 'text_file',
                        'name' => $name,
                        'mime_type' => $mime ?: 'text/plain',
                        'text_content' => mb_substr($decoded_text, 0, 25000),
                    ];
                }
            }
        }

        return $clean;
    }

    /**
     * Call the selected LLM provider using WordPress HTTP API (supports text, vision images, and file attachments).
     *
     * @return string|WP_Error
     */
    public static function call_provider(
        string $provider,
        string $model,
        string $api_key,
        string $system_prompt,
        string $user_prompt,
        bool $json_mode = true,
        array $attachments = []
    ) {
        // Append decoded plain-text files directly to the user prompt (works across all providers).
        $full_prompt = $user_prompt;
        foreach ($attachments as $att) {
            if (($att['kind'] ?? '') === 'text_file' && !empty($att['text_content'])) {
                $full_prompt .= "\n\n--- ATTACHED FILE: {$att['name']} ---\n" . $att['text_content'];
            }
        }

        if ($provider === 'gemini') {
            $url = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
                rawurlencode($model),
                rawurlencode($api_key)
            );
            $parts = [['text' => $full_prompt]];
            foreach ($attachments as $att) {
                if (in_array($att['kind'] ?? '', ['image', 'pdf'], true) && !empty($att['data_base64'])) {
                    $parts[] = [
                        'inlineData' => [
                            'mimeType' => $att['mime_type'],
                            'data' => $att['data_base64'],
                        ],
                    ];
                }
            }
            $gen_config = ['temperature' => 0.3];
            if ($json_mode) {
                $gen_config['responseMimeType'] = 'application/json';
            }
            $res = wp_remote_post($url, [
                'timeout' => 45,
                'headers' => ['Content-Type' => 'application/json'],
                'body' => wp_json_encode([
                    'system_instruction' => ['parts' => [['text' => $system_prompt]]],
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => $gen_config,
                ]),
            ]);
            return self::extract_response($res, static fn($data) => $data['candidates'][0]['content']['parts'][0]['text'] ?? null);
        }

        if ($provider === 'openai') {
            $user_content = [['type' => 'text', 'text' => $full_prompt]];
            foreach ($attachments as $att) {
                if (($att['kind'] ?? '') === 'image' && !empty($att['data_base64'])) {
                    $user_content[] = [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => 'data:' . $att['mime_type'] . ';base64,' . $att['data_base64'],
                        ],
                    ];
                }
            }
            $payload = [
                'model' => $model,
                'temperature' => 0.3,
                'messages' => [
                    ['role' => 'system', 'content' => $system_prompt],
                    ['role' => 'user', 'content' => count($user_content) > 1 ? $user_content : $full_prompt],
                ],
            ];
            if ($json_mode) {
                $payload['response_format'] = ['type' => 'json_object'];
            }
            $res = wp_remote_post('https://api.openai.com/v1/chat/completions', [
                'timeout' => 45,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'body' => wp_json_encode($payload),
            ]);
            return self::extract_response($res, static fn($data) => $data['choices'][0]['message']['content'] ?? null);
        }

        if ($provider === 'anthropic') {
            $content = [];
            foreach ($attachments as $att) {
                if (($att['kind'] ?? '') === 'image' && !empty($att['data_base64'])) {
                    $content[] = [
                        'type' => 'image',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $att['mime_type'],
                            'data' => $att['data_base64'],
                        ],
                    ];
                } elseif (($att['kind'] ?? '') === 'pdf' && !empty($att['data_base64'])) {
                    $content[] = [
                        'type' => 'document',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => 'application/pdf',
                            'data' => $att['data_base64'],
                        ],
                    ];
                }
            }
            $content[] = ['type' => 'text', 'text' => $full_prompt];

            $res = wp_remote_post('https://api.anthropic.com/v1/messages', [
                'timeout' => 45,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'x-api-key' => $api_key,
                    'anthropic-version' => '2023-06-01',
                ],
                'body' => wp_json_encode([
                    'model' => $model,
                    'max_tokens' => 2048,
                    'system' => $system_prompt,
                    'messages' => [
                        ['role' => 'user', 'content' => $content],
                    ],
                ]),
            ]);
            return self::extract_response($res, static fn($data) => $data['content'][0]['text'] ?? null);
        }

        return new WP_Error('rtmkit_ai_bad_provider', "Unknown AI provider: $provider");
    }

    private static function extract_response($res, callable $picker)
    {
        if (is_wp_error($res)) {
            return $res;
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $body = (string) wp_remote_retrieve_body($res);
        $data = json_decode($body, true);

        if ($code < 200 || $code >= 300) {
            $err_msg = is_array($data)
                ? ($data['error']['message'] ?? ($data['message'] ?? "HTTP $code"))
                : "HTTP $code";
            return new WP_Error('rtmkit_ai_http_error', (string) $err_msg);
        }

        $text = is_array($data) ? $picker($data) : null;
        if (!is_string($text) || trim($text) === '') {
            return new WP_Error('rtmkit_ai_empty_reply', 'AI provider returned an empty response.');
        }

        return $text;
    }
}
