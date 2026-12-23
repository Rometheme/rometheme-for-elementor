<?php
/**
 * Uninstall handler for RTMKit Addons for Elementor.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Clear cached transients on plugin uninstall.
delete_transient('rtmkit_dashboard_changelog');
