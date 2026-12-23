<?php

namespace RTMKit\Dashboard\Manager;

use WP_REST_Request;

if (!defined('ABSPATH')) {
    exit;
}

class ManagerEntryPoint
{

    const REST_NAMESPACE = 'rtmkit/v1';

    /**
     * Singleton instance.
     *
     * @var self|null
     */
    private static $instance = null;

    /**
     * Domain Services.
     *
     * @var SettingService
     */
    private $settings;

    /**
     * @var SystemService
     */
    private $system;

    /**
     * @var McpService
     */
    private $mcp;

    /**
     * @var SchemaSettingService
     */
    private $schema_settings;

    /**
     * Boot the Facade.
     *
     * @return self
     */
    public static function init()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor with optional Dependency Injection for Services.
     * Supports both `new ManagerEntryPoint()` and `ManagerEntryPoint::init()`.
     *
     * @param SettingService|null $settings Settings service.
     * @param SystemService|null  $system   System service.
     * @param McpService|null     $mcp      MCP service.
     */
    public function __construct(
        ?SettingService $settings = null,
        ?SystemService $system = null,
        ?McpService $mcp = null
    ) {
        $this->settings = $settings ?? new SettingService();
        $this->system = $system ?? new SystemService();
        $this->mcp = $mcp ?? new McpService();
        $this->schema_settings = new SchemaSettingService();

        add_action('rest_api_init', array($this, 'register_routes'));
    }

    /**
     * Register all REST API routes via Facade endpoints.
     *
     * @return void
     */
    public function register_routes()
    {
        // Settings.
        $this->add_route('/settings', 'GET', 'get_settings');
        $this->add_route(
            '/settings/recaptcha',
            'POST',
            'save_recaptcha',
            array(
                'field' => array(
                    'type' => 'string',
                    'enum' => array('siteKey', 'secretKey' , 'version'),
                    'required' => true,
                ),
                'value' => array(
                    'type' => 'string',
                    'required' => true,
                ),
            )
        );

        // Schema-driven settings (sections registered via `rtmkit_settings_schema`).
        $this->add_route('/settings/schema', 'GET', 'get_schema_settings');
        $this->add_route(
            '/settings/schema/(?P<section>[a-z0-9_\-]+)',
            'POST',
            'save_schema_settings',
            array(
                'values' => array(
                    'type' => 'object',
                    'required' => true,
                ),
            )
        );
        $this->add_route('/settings/schema/(?P<section>[a-z0-9_\-]+)', 'DELETE', 'reset_schema_settings');

        // System.
        $this->add_route('/system', 'GET', 'get_system');

        // MCP.
        $this->add_route('/mcp', 'GET', 'get_mcp');
        $this->add_route(
            '/mcp/write',
            'POST',
            'save_mcp_write',
            array(
                'enabled' => array(
                    'type' => 'boolean',
                    'required' => true,
                ),
            )
        );
        $this->add_route(
            '/mcp/token',
            'POST',
            'create_mcp_token',
            array('name' => array('type' => 'string'))
        );
        $this->add_route(
            '/mcp/revoke',
            'POST',
            'revoke_mcp_grant',
            array(
                'grant' => array(
                    'type' => 'string',
                    'required' => true,
                ),
            )
        );
        $this->add_route(
            '/mcp/client',
            'POST',
            'create_mcp_client',
            array(
                'name' => array('type' => 'string'),
                'redirectUri' => array(
                    'type' => 'string',
                    'required' => true,
                ),
            )
        );
        $this->add_route(
            '/mcp/client/delete',
            'POST',
            'delete_mcp_client',
            array(
                'client' => array(
                    'type' => 'string',
                    'required' => true,
                ),
            )
        );
    }

    /**
     * Internal route registration wrapper.
     *
     * @param string $path     Endpoint route.
     * @param string $method   HTTP verb.
     * @param string $callback Facade method name.
     * @param array  $args     Route parameter schema.
     * @return void
     */
    private function add_route($path, $method, $callback, $args = array())
    {
        register_rest_route(
            self::REST_NAMESPACE,
            $path,
            array(
                'methods' => $method,
                'callback' => array($this, $callback),
                'permission_callback' => array($this, 'can_manage'),
                'args' => $args,
            )
        );
    }

    /**
     * Permission check callback.
     *
     * @return bool
     */
    public function can_manage()
    {
        if (function_exists('rtmkit_dashboard_can_manage')) {
            return (bool) rtmkit_dashboard_can_manage();
        }
        return current_user_can('manage_options');
    }

    /* ==========================================================================
     * Facade Operations (Delegating to Underlying Domain Services)
     * ========================================================================== */

    public function get_settings()
    {
        return rest_ensure_response($this->settings->get_settings());
    }

    public function save_recaptcha(WP_REST_Request $request)
    {
        $field = (string) $request['field'];
        $value = sanitize_text_field((string) $request['value']);

        return rest_ensure_response($this->settings->save_recaptcha($field, $value));
    }

    public function get_schema_settings()
    {
        return rest_ensure_response($this->schema_settings->get_all());
    }

    public function save_schema_settings(WP_REST_Request $request)
    {
        $section = (string) $request['section'];
        $values = (array) $request['values'];

        return rest_ensure_response($this->schema_settings->save($section, $values));
    }

    public function reset_schema_settings(WP_REST_Request $request)
    {
        return rest_ensure_response($this->schema_settings->reset((string) $request['section']));
    }

    public function get_system()
    {
        return rest_ensure_response($this->system->get_system_info());
    }

    public function get_mcp()
    {
        return rest_ensure_response($this->mcp->get_data());
    }

    public function save_mcp_write(WP_REST_Request $request)
    {
        $enabled = (bool) $request['enabled'];

        return rest_ensure_response($this->mcp->save_write_mode($enabled));
    }

    public function create_mcp_token(WP_REST_Request $request)
    {
        $name = sanitize_text_field((string) $request['name']);

        return rest_ensure_response($this->mcp->create_token($name));
    }

    public function revoke_mcp_grant(WP_REST_Request $request)
    {
        $grant = sanitize_key((string) $request['grant']);

        return rest_ensure_response($this->mcp->revoke_grant($grant));
    }

    public function create_mcp_client(WP_REST_Request $request)
    {
        $name = sanitize_text_field((string) $request['name']);
        $redirect_uri = trim((string) $request['redirectUri']);

        return rest_ensure_response($this->mcp->create_client($name, $redirect_uri));
    }

    public function delete_mcp_client(WP_REST_Request $request)
    {
        $client_id = sanitize_key((string) $request['client']);

        return rest_ensure_response($this->mcp->delete_client($client_id));
    }
}