<?php
namespace RTMKit\AI;

if (!defined('ABSPATH')) {
    exit;
}

use RTMKit\AI\Main\Editor;
use RTMKit\AI\Main\Settings;

/**
 * Isolated RTMKit In-Editor AI Assistant module.
 *
 * Exposes REST endpoints for Settings > Integrations and the Elementor
 * In-Editor AI Panel, reusing RTMKit MCP Abilities & Writer for safe,
 * schema-validated edits with automatic undo snapshots.
 */
final class RtmkitAi
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void
    {
        Settings::init();

        if (did_action('elementor/loaded')) {
            Editor::init();
        } else {
            add_action('elementor/loaded', [Editor::class, 'init']);
        }
    }
}
