<?php
namespace RTMKit\AI\Main;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;
use WP_REST_Request;

/**
 * Stores and exposes RTMKit In-Editor AI settings (managed from React Settings > Integrations)
 * and registers REST endpoints for settings, connection testing, and editor chat.
 */
final class Settings
{
    public const OPTION_KEY = 'rtmkit_ai_settings';
    public const REST_NAMESPACE = 'rtmkit/v1';

    public const PROVIDERS = [
        'gemini' => [
            'label' => 'Google Gemini',
            'default_model' => 'gemini-3.5-flash-lite',
            'models' => [
                [
                    'value' => 'gemini-3.5-flash-lite',
                    'label' => 'Gemini 3.5 Flash Lite (Recommended — Fast & Low Cost)',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => true, 'files' => true],
                ],
                [
                    'value' => 'gemini-3.5-flash',
                    'label' => 'Gemini 3.5 Flash',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => true, 'files' => true],
                ],
                [
                    'value' => 'gemini-3.5-pro',
                    'label' => 'Gemini 3.5 Pro (Higher Precision)',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => true, 'files' => true],
                ],
                [
                    'value' => 'gemini-2.5-pro',
                    'label' => 'Gemini 2.5 Pro (Legacy)',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => true, 'files' => true],
                ],
            ],
        ],
        'openai' => [
            'label' => 'OpenAI',
            'default_model' => 'gpt-4o-mini',
            'models' => [
                [
                    'value' => 'gpt-4o-mini',
                    'label' => 'GPT-4o Mini (Fast & Low Cost)',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => true, 'files' => true],
                ],
                [
                    'value' => 'gpt-4o',
                    'label' => 'GPT-4o (Higher Precision)',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => true, 'files' => true],
                ],
            ],
        ],
        'anthropic' => [
            'label' => 'Anthropic Claude',
            'default_model' => 'claude-3-5-sonnet-latest',
            'models' => [
                [
                    'value' => 'claude-3-5-sonnet-latest',
                    'label' => 'Claude 3.5 Sonnet',
                    'capabilities' => ['text' => true, 'vision' => true, 'image_generation' => false, 'files' => true],
                ],
                [
                    'value' => 'claude-3-5-haiku-latest',
                    'label' => 'Claude 3.5 Haiku (Fast — Text Only)',
                    'capabilities' => ['text' => true, 'vision' => false, 'image_generation' => false, 'files' => false],
                ],
            ],
        ],
    ];

    /**
     * Return capability flags for the given provider and model.
     * Falls back to text-only if the model is unknown.
     *
     * @return array{text: bool, vision: bool, image_generation: bool, files: bool}
     */
    public static function get_model_capabilities(string $provider, string $model): array
    {
        $default = [
            'text' => true,
            'vision' => false,
            'image_generation' => false,
            'files' => false,
        ];

        $models = self::PROVIDERS[$provider]['models'] ?? [];
        foreach ($models as $m) {
            if (($m['value'] ?? '') === $model && isset($m['capabilities']) && is_array($m['capabilities'])) {
                return array_merge($default, $m['capabilities']);
            }
        }

        return $default;
    }

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'register_routes']);
    }

    public static function register_routes(): void
    {
        register_rest_route(self::REST_NAMESPACE, '/ai/settings', [
            [
                'methods' => 'GET',
                'callback' => [self::class, 'rest_get_settings'],
                'permission_callback' => static fn() => current_user_can('manage_options'),
            ],
            [
                'methods' => 'POST',
                'callback' => [self::class, 'rest_save_settings'],
                'permission_callback' => static fn() => current_user_can('manage_options'),
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/ai/test', [
            'methods' => 'POST',
            'callback' => [self::class, 'rest_test_connection'],
            'permission_callback' => static fn() => current_user_can('manage_options'),
        ]);

        register_rest_route(self::REST_NAMESPACE, '/ai/chat', [
            'methods' => 'POST',
            'callback' => [Engine::class, 'rest_chat'],
            'permission_callback' => static function (WP_REST_Request $req) {
                $post_id = (int) $req->get_param('post_id');
                return $post_id > 0 ? current_user_can('edit_post', $post_id) : current_user_can('edit_posts');
            },
        ]);
    }

    /**
     * Read raw stored settings (includes real api_key — never expose directly to frontend).
     *
     * @return array<string, mixed>
     */
    public static function get_raw(): array
    {
        $saved = get_option(self::OPTION_KEY, []);
        $saved = is_array($saved) ? $saved : [];

        $provider = isset($saved['provider']) && isset(self::PROVIDERS[$saved['provider']])
            ? (string) $saved['provider']
            : 'gemini';

        $default_model = self::PROVIDERS[$provider]['default_model'];
        $valid_models = array_column(self::PROVIDERS[$provider]['models'], 'value');
        $model = (!empty($saved['model']) && in_array((string) $saved['model'], $valid_models, true))
            ? (string) $saved['model']
            : $default_model;

        return [
            'enabled' => array_key_exists('enabled', $saved) ? (bool) $saved['enabled'] : true,
            'provider' => $provider,
            'model' => $model,
            'api_key' => isset($saved['api_key']) ? (string) $saved['api_key'] : '',
            'allow_edit' => array_key_exists('allow_edit', $saved) ? (bool) $saved['allow_edit'] : true,
        ];
    }

    public static function is_enabled(): bool
    {
        return (bool) self::get_raw()['enabled'];
    }

    /**
     * Safe payload for React Settings > Integrations UI (masks API key).
     *
     * @return array<string, mixed>
     */
    public static function get_public(): array
    {
        $raw = self::get_raw();
        $key = $raw['api_key'];
        $masked = '';
        if ($key !== '') {
            $len = strlen($key);
            $masked = $len > 8
                ? substr($key, 0, 4) . str_repeat('•', min(16, $len - 8)) . substr($key, -4)
                : str_repeat('•', $len);
        }

        return [
            'enabled' => $raw['enabled'],
            'provider' => $raw['provider'],
            'model' => $raw['model'],
            'hasApiKey' => $key !== '',
            'maskedApiKey' => $masked,
            'allowEdit' => $raw['allow_edit'],
            'capabilities' => self::get_model_capabilities($raw['provider'], $raw['model']),
            'providers' => self::PROVIDERS,
        ];
    }

    public static function rest_get_settings()
    {
        return rest_ensure_response(self::get_public());
    }

    public static function rest_save_settings(WP_REST_Request $request)
    {
        $current = self::get_raw();

        $enabled = $request->has_param('enabled') ? (bool) $request->get_param('enabled') : $current['enabled'];
        $allow_edit = $request->has_param('allowEdit')
            ? (bool) $request->get_param('allowEdit')
            : ($request->has_param('allow_edit') ? (bool) $request->get_param('allow_edit') : $current['allow_edit']);

        $provider = $request->has_param('provider')
            ? sanitize_key((string) $request->get_param('provider'))
            : $current['provider'];

        if (!isset(self::PROVIDERS[$provider])) {
            return new WP_Error('rtmkit_ai_invalid_provider', 'Unsupported AI provider.', ['status' => 400]);
        }

        $model = $request->has_param('model')
            ? sanitize_text_field((string) $request->get_param('model'))
            : $current['model'];

        $valid_models = array_column(self::PROVIDERS[$provider]['models'], 'value');
        if (!in_array($model, $valid_models, true)) {
            $model = self::PROVIDERS[$provider]['default_model'];
        }

        $api_key = $current['api_key'];
        if ($request->has_param('clearApiKey') && (bool) $request->get_param('clearApiKey')) {
            $api_key = '';
        } elseif ($request->has_param('apiKey')) {
            $incoming_key = trim((string) $request->get_param('apiKey'));
            // Only overwrite when user enters a new key (non-empty and not masked bullets).
            if ($incoming_key !== '' && !str_contains($incoming_key, '•')) {
                $api_key = sanitize_text_field($incoming_key);
            }
        }

        update_option(self::OPTION_KEY, [
            'enabled' => $enabled,
            'provider' => $provider,
            'model' => $model,
            'api_key' => $api_key,
            'allow_edit' => $allow_edit,
        ], false);

        return rest_ensure_response(self::get_public());
    }

    public static function rest_test_connection(WP_REST_Request $request)
    {
        $raw = self::get_raw();
        $provider = $request->has_param('provider') ? sanitize_key((string) $request->get_param('provider')) : $raw['provider'];
        $model = $request->has_param('model') ? sanitize_text_field((string) $request->get_param('model')) : $raw['model'];
        $incoming_key = $request->has_param('apiKey') ? trim((string) $request->get_param('apiKey')) : '';
        $api_key = ($incoming_key !== '' && !str_contains($incoming_key, '•')) ? $incoming_key : $raw['api_key'];

        if ($api_key === '') {
            return new WP_Error('rtmkit_ai_missing_key', 'Please enter an API key first.', ['status' => 400]);
        }

        $res = Engine::call_provider($provider, $model, $api_key, 'You are a connectivity test.', 'Reply with OK.', false);
        if (is_wp_error($res)) {
            return new WP_Error('rtmkit_ai_test_failed', $res->get_error_message(), ['status' => 400]);
        }

        return rest_ensure_response([
            'ok' => true,
            'provider' => $provider,
            'model' => $model,
            'reply' => mb_substr(trim((string) $res), 0, 120),
        ]);
    }
}
