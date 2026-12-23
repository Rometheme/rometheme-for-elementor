<?php

namespace RTMKit\Modules\Helper;

if (! defined('ABSPATH')) exit;

class DashboardFeed
{
    const CHANGELOG_URL = 'https://rometheme.net/changelog/';
    const BLOG_FEED_URL = 'https://rometheme.net/blog/feed/';
    const THEMES_API_URL = '';
    const THEMES_CATEGORY = '';
    const THEMES_URL = 'https://rometheme.net/wordpress-themes/';

    const CACHE_TTL = 12 * HOUR_IN_SECONDS;
    const FAILED_CACHE_TTL = 3 * HOUR_IN_SECONDS;

    protected static $instance;

    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Latest articles from the Rometheme blog RSS feed (sanitized before caching).
     *
     * @param int $limit Maximum items to return.
     * @return array<int, array{title: string, description: string, link: string}>
     */
    public function get_whats_new($limit = 3)
    {
        $limit = max(1, absint($limit));
        $cache_key = 'rtmkit_dashboard_whats_new_' . $limit;
        $items = get_transient($cache_key);

        if (false !== $items && is_array($items)) {
            return $items;
        }

        $items = [];

        include_once ABSPATH . WPINC . '/feed.php';
        $feed = fetch_feed(apply_filters('rtmkit_dashboard_blog_feed', self::BLOG_FEED_URL));

        if (! is_wp_error($feed)) {
            foreach ($feed->get_items(0, $limit) as $item) {
                $raw_description = wp_strip_all_tags((string) $item->get_description(), true);
                $decoded_desc    = html_entity_decode($raw_description, ENT_QUOTES, 'UTF-8');

                $title = sanitize_text_field(html_entity_decode(wp_strip_all_tags((string) $item->get_title()), ENT_QUOTES, 'UTF-8'));
                $desc  = sanitize_text_field(wp_trim_words($decoded_desc, 24));
                $link  = esc_url_raw((string) $item->get_permalink());

                if ('' === $title && '' === $link) {
                    continue;
                }

                $items[] = [
                    'title'       => $title,
                    'description' => $desc,
                    'link'        => $link,
                ];
            }
        }

        set_transient($cache_key, $items, $items ? self::CACHE_TTL : self::FAILED_CACHE_TTL);

        return $items;
    }

    public function get_themes()
    {
        return [];
    }
}