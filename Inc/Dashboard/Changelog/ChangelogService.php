<?php
namespace RTMKit\Dashboard\Changelog;

defined('ABSPATH') || exit;

use WP_Error;
use WP_REST_Request;

final class ChangelogService
{

    private const CACHE_KEY = 'rtmkit_changelog_';

    private function readme_path()
    {
        $default = defined('RTMKIT_PATH')
            ? trailingslashit(RTMKIT_PATH) . 'readme.txt'
            : dirname(__DIR__, 3) . '/readme.txt';

        return (string) apply_filters('rtmkit_changelog_readme_path', $default);
    }

    private function normalize_type($label)
    {
        $label = strtolower(preg_replace('/\s+/', ' ', trim($label)));

        if (in_array($label, array('new'), true)) {
            return 'new';
        }
        if (in_array($label, array('update', 'updated', 'improve', 'improved', 'imp', 'optimize', 'optimized'), true)) {
            return 'update';
        }
        if (in_array($label, array('fix', 'fixed', 'hotfix', 'bug fix', 'bugfix'), true)) {
            return 'fix';
        }

        return 'other';
    }

    private function parse_entry($line)
    {
        // Strip leading bullet characters: "-", "–", "—", "•", "*".
        $line = trim(preg_replace('/^[\-\x{2013}\x{2014}\x{2022}\*\s]+/u', '', $line));
        if ('' === $line) {
            return null;
        }

        if (preg_match('/^(new|updated?|improved?|imp|optimized?|fix(?:ed)?|hotfix|bug\s*fix)\s*[:\t]\s*(.+)$/iu', $line, $m)) {
            return array(
                'type' => $this->normalize_type($m[1]),
                'text' => trim($m[2]),
            );
        }

        return array(
            'type' => 'other',
            'text' => $line,
        );
    }

    private function parse($content)
    {
        $content = str_replace(array("\r\n", "\r"), "\n", $content);

        // Extract only the "== Changelog ==" section up to the next "== ..." heading.
        if (!preg_match('/^==\s*Changelog\s*==\s*$(.*?)(?=^==\s*[^=].*?==\s*$|\z)/ims', $content, $section)) {
            return array();
        }

        $versions = array();
        $current = null;

        foreach (explode("\n", $section[1]) as $line) {
            if (preg_match('/^\s*Version\s+([0-9][0-9A-Za-z\.\-]*)\s*[-\x{2013}\x{2014}]\s*(.+?)\s*$/iu', $line, $m)) {
                if ($current) {
                    $versions[] = $current;
                }

                $timestamp = strtotime($m[2]);
                $current = array(
                    'version' => $m[1],
                    'date' => $timestamp ? gmdate('Y-m-d', $timestamp) : '',
                    'dateLabel' => $m[2],
                    'entries' => array(),
                    'counts' => array(
                        'new' => 0,
                        'update' => 0,
                        'fix' => 0,
                        'other' => 0,
                    ),
                );
                continue;
            }

            if (!$current) {
                continue;
            }

            $entry = $this->parse_entry($line);
            if ($entry) {
                $current['entries'][] = $entry;
                ++$current['counts'][$entry['type']];
            }
        }

        if ($current) {
            $versions[] = $current;
        }

        return $versions;
    }

    private function versions()
    {
        $path = $this->readme_path();

        if (!is_readable($path)) {
            return new WP_Error('rtmkit_changelog_missing', __('Changelog file not found.', 'rometheme-for-elementor'), array('status' => 404));
        }

        $key = self::CACHE_KEY . md5($path . filemtime($path));
        $cached = get_transient($key);
        if (is_array($cached)) {
            return $cached;
        }

        $versions = $this->parse((string) file_get_contents($path)); // phpcs:ignore WordPress.WP.AlternativeFunctions
        set_transient($key, $versions, DAY_IN_SECONDS);

        return $versions;
    }

    public function get(WP_REST_Request $request)
    {
        $versions = $this->versions();
        if (is_wp_error($versions)) {
            return $versions;
        }

        $version = sanitize_text_field((string) $request['version']);
        $limit = absint($request['limit']);

        if ('' !== $version) {
            $versions = array_values(
                array_filter(
                    $versions,
                    function ($item) use ($version) {
                        return $item['version'] === $version;
                    }
                )
            );

            if (!$versions) {
                return new WP_Error('rtmkit_changelog_not_found', __('Version not found.', 'rometheme-for-elementor'), array('status' => 404));
            }
        } elseif ($limit) {
            $versions = array_slice($versions, 0, $limit);
        }

        return rest_ensure_response(
            array(
                'latest' => $versions ? $versions[0]['version'] : '',
                'current' => defined('RTMKIT_VERSION') ? RTMKIT_VERSION : '',
                'versions' => $versions,
            )
        );
    }
}