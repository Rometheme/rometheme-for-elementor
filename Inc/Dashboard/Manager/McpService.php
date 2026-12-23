<?php

namespace RTMKit\Dashboard\Manager;

if (!defined('ABSPATH')) {
    exit;
}

class McpService
{

    const OAUTH_CLASS = '\RTMKit\MCP\Main\OAuth';

    /**
     * Check if MCP module is available.
     *
     * @return bool
     */
    public function is_ready()
    {
        return class_exists(self::OAUTH_CLASS) && defined('RTMKIT_OPT_WRITE');
    }

    /**
     * Guard check for MCP operations.
     *
     * @return true|WP_Error
     */
    public function guard()
    {
        return $this->is_ready()
            ? true
            : new WP_Error(
                'rtmkit_manager_no_mcp',
                __('RTMKit MCP is not available.', 'rometheme-for-elementor'),
                array('status' => 400)
            );
    }

    /**
     * Get MCP status, grants, and clients data.
     *
     * @param array $extra Extra data to merge into response.
     * @return array
     */
    public function get_data(array $extra = array())
    {
        if (!$this->is_ready()) {
            return array('available' => false);
        }

        $oauth = self::OAUTH_CLASS;
        $format = get_option('date_format') . ' ' . get_option('time_format');
        $grants = array();
        $clients = array();

        foreach ($oauth::get_grants() as $id => $grant) {
            $user = get_userdata((int) ($grant['user_id'] ?? 0));
            $grants[] = array(
                'id' => (string) $id,
                'name' => (string) ($grant['client_name'] ?? ''),
                'personal' => 'personal' === ($grant['type'] ?? ''),
                'user' => $user ? $user->display_name : '#' . (int) ($grant['user_id'] ?? 0),
                'created' => !empty($grant['created']) ? wp_date($format, (int) $grant['created']) : '',
                'lastUsed' => !empty($grant['last_used']) ? wp_date($format, (int) $grant['last_used']) : '',
                'sort' => (int) ($grant['created'] ?? 0),
            );
        }

        usort(
            $grants,
            function ($a, $b) {
                return $b['sort'] <=> $a['sort'];
            }
        );

        foreach ($oauth::get_manual_clients() as $id => $client) {
            $clients[] = array(
                'id' => (string) $id,
                'name' => (string) ($client['client_name'] ?? ''),
                'redirectUris' => array_values((array) ($client['redirect_uris'] ?? array())),
            );
        }

        return array_merge(
            array(
                'available' => true,
                'license' => function_exists('rtmkit_license_label') ? rtmkit_license_label() : 'Free',
                'write' => (bool) get_option(RTMKIT_OPT_WRITE),
                'endpoint' => rest_url('mcp/mcp-adapter-default-server'),
                'requirements' => array(
                    array(
                        'label' => 'WordPress 6.9+ (Abilities API)',
                        'ok' => function_exists('wp_register_ability'),
                    ),
                    array(
                        'label' => 'Elementor',
                        'ok' => did_action('elementor/loaded') > 0,
                    ),
                ),
                'grants' => $grants,
                'clients' => $clients,
            ),
            $extra
        );
    }

    /**
     * Enable or disable MCP write access.
     *
     * @param bool $enabled Write mode state.
     * @return array|WP_Error
     */
    public function save_write_mode($enabled)
    {
        $guard = $this->guard();
        if (is_wp_error($guard)) {
            return $guard;
        }

        update_option(RTMKIT_OPT_WRITE, (bool) $enabled);

        return $this->get_data();
    }

    /**
     * Create a personal MCP access token.
     *
     * @param string $name Token label.
     * @return array|WP_Error
     */
    public function create_token($name)
    {
        $guard = $this->guard();
        if (is_wp_error($guard)) {
            return $guard;
        }

        $oauth = self::OAUTH_CLASS;
        $token = $oauth::create_personal_token(get_current_user_id(), '' !== $name ? $name : 'Access token');

        return $this->get_data(
            array(
                'newToken' => array(
                    'token' => $token,
                    'connectorUrl' => $oauth::connector_url($token),
                ),
            )
        );
    }

    /**
     * Revoke an existing OAuth grant.
     *
     * @param string $grant_id Grant ID to revoke.
     * @return array|WP_Error
     */
    public function revoke_grant($grant_id)
    {
        $guard = $this->guard();
        if (is_wp_error($guard)) {
            return $guard;
        }

        $oauth = self::OAUTH_CLASS;
        $grants = $oauth::get_grants();
        unset($grants[$grant_id]);

        Helper::call_private_static($oauth, 'save_grants', $grants);

        return $this->get_data();
    }

    /**
     * Create a manual OAuth client.
     *
     * @param string $name         Client name.
     * @param string $redirect_uri Client callback URI.
     * @return array|WP_Error
     */
    public function create_client($name, $redirect_uri)
    {
        $guard = $this->guard();
        if (is_wp_error($guard)) {
            return $guard;
        }

        $oauth = self::OAUTH_CLASS;

        if (!Helper::call_private_static($oauth, 'is_valid_redirect_uri', $redirect_uri)) {
            return new WP_Error(
                'rtmkit_manager_redirect',
                __('Invalid redirect URI. Use the HTTPS address copied from your client.', 'rometheme-for-elementor'),
                array('status' => 400)
            );
        }

        if (strtolower((string) wp_parse_url($redirect_uri, PHP_URL_HOST)) === strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))) {
            return new WP_Error(
                'rtmkit_manager_redirect',
                __('The redirect URI must be the callback address of your AI client (for Gemini: click "Copy redirect URI" in its connector dialog), not this site\'s address.', 'rometheme-for-elementor'),
                array('status' => 400)
            );
        }

        $client_id = 'rtmk_' . bin2hex(random_bytes(16));
        $secret = bin2hex(random_bytes(32));
        $clients = Helper::call_private_static($oauth, 'get_clients');

        $clients[$client_id] = array(
            'client_name' => mb_substr('' !== $name ? $name : 'MCP Client', 0, 100),
            'redirect_uris' => array($redirect_uri),
            'auth_method' => 'client_secret_post',
            'secret_hash' => Helper::call_private_static($oauth, 'hash', $secret),
            'created' => time(),
            'manual' => true,
        );
        Helper::call_private_static($oauth, 'save_clients', $clients);

        return $this->get_data(
            array(
                'newClient' => array(
                    'clientId' => $client_id,
                    'clientSecret' => $secret,
                ),
            )
        );
    }

    /**
     * Delete a manual OAuth client and its associated grants.
     *
     * @param string $client_id Client ID to delete.
     * @return array|WP_Error
     */
    public function delete_client($client_id)
    {
        $guard = $this->guard();
        if (is_wp_error($guard)) {
            return $guard;
        }

        $oauth = self::OAUTH_CLASS;
        $clients = Helper::call_private_static($oauth, 'get_clients');

        unset($clients[$client_id]);
        update_option($oauth::OPT_CLIENTS, $clients, false);

        $grants = array_filter(
            $oauth::get_grants(),
            function ($grant) use ($client_id) {
                return ($grant['client_id'] ?? '') !== $client_id;
            }
        );
        Helper::call_private_static($oauth, 'save_grants', $grants);

        return $this->get_data();
    }
}
