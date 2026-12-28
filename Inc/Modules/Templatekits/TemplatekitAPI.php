<?php

namespace RTMKit\Modules\Templatekits;

use WP;

if (! defined('ABSPATH')) exit;

/**
 * Template Kit API client and AJAX handlers for listing, downloading, uploading, and importing kits.
 */
class TemplatekitAPI
{
    private static ?TemplatekitAPI $instance = null;

    /**
     * Get the singleton instance.
     *
     * @return TemplatekitAPI
     */
    public static function instance(): TemplatekitAPI
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        if (wp_doing_ajax()) {
            add_action('wp_ajax_rtmkit_render_templates', [$this, 'render_templates']);
            add_action('wp_ajax_rtmkit_download_template', [$this, 'download_template']);
            add_action('wp_ajax_rtmkit_upload_template', [$this, 'upload_template']);
            add_action('wp_ajax_rtmkit_delete_template', [$this, 'delete_template']);
            add_action('wp_ajax_rtmkit_import_template', [$this, 'import_template']);
            add_action('wp_ajax_rtmkit_delete_installed_template', [$this, 'delete_installed_template']);
        }
    }

    public function render_templates()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions', 403);
        }

        if (isset($_POST['template'])) {
            $template = sanitize_key(wp_unslash($_POST['template']));
            ob_start();
            $datas = $this->get_template_data($template);

            // Allow addons (e.g. Template Kit Pro) to override the view file.
            $view = sanitize_key((string) apply_filters('rtmkit_templatekit_view', $template, $template, $datas));

            if ($template === 'all') {
                $view = 'templatekits';
            }

            $views_base = realpath(RTM_KIT_DIR . 'views');
            $view_file  = realpath(RTM_KIT_DIR . 'views/' . $view . '_templates.php');

            if (false === $views_base || false === $view_file || 0 !== strpos($view_file, $views_base . DIRECTORY_SEPARATOR)) {
                ob_end_clean();
                wp_send_json_error('Invalid template view.', 400);
            }

            require_once $view_file;
            $render = ob_get_clean();
            wp_send_json_success($render);
        } else {
            wp_send_json_error('Template not specified.');
            return;
        }
        wp_die();
    }

    private function get_template_data($template)
    {
        $api_response = $this->get_templatekit_catalog();

        if (is_wp_error($api_response)) {
            wp_send_json_error(['message' => $api_response->get_error_message()], 502);
            return [];
        }

        // Filter by search keyword
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce is verified in AJAX callers render_templates()/fetch_lib().
        $raw_search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        if ('' !== $raw_search) {
            $search = strtolower(trim($raw_search));
            $api_response = array_filter($api_response, function ($item) use ($search) {
                return stripos($item['name'], $search) !== false ||
                    stripos($item['category'], $search) !== false ||
                    stripos($item['type'], $search) !== false;
            });
        }

        // Filter by category
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce is verified in AJAX callers render_templates()/fetch_lib().
        $raw_category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
        if ('' !== $raw_category && 'all' !== $raw_category) {
            $category = $raw_category;
            $api_response = array_filter($api_response, function ($item) use ($category) {
                return stripos($item['category'], $category) !== false;
            });
        }

        // Default: show all. Addons (Pro) can filter via hook.
        $sortData = array_values($api_response);

        if ($template !== 'all') {
            $type = $template === 'templatekitpro' ? 'pro' : 'free';

            $free = [];
            foreach ($sortData as $k => $v) {
                if (isset($v['type']) && $v['type'] === $type) {
                    $free[$k] = $v;
                }
            }
            $sortData = $free;
        }

        // Pagination
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce is verified in AJAX callers render_templates()/fetch_lib().
        $paged = isset($_POST['paged']) ? max(1, intval(wp_unslash($_POST['paged']))) : 1;
        $per_page = 24;
        $total_items = count($sortData);
        $total_pages = ceil($total_items / $per_page);
        $offset = ($paged - 1) * $per_page;
        $paged_data = array_slice($sortData, $offset, $per_page);

        // Prepare response data
        $data = [];
        foreach ($paged_data as $k => $v) {
            $hash_id = wp_hash($v['id']);
            $data[$k] = [
                'id' => $v['id'],
                'hash_id' => $hash_id,
                'name' => $v['name'],
                'category' => $v['category'],
                'type' => $v['type'],
                'preview_url' => $v['preview_url'],
                'image_preview' => $v['image_preview'],
                'downloads' => $v['downloads'],
                'has_installed' => \RTMKit\Modules\Templatekits\TemplatekitModule::instance()->has_installed($hash_id),
                'installed' => \RTMKit\Modules\Templatekits\TemplatekitModule::instance()->has_installed($hash_id) ? $hash_id : null,
            ];
        }

        $result = [
            'data_template' => $data,
            'pagination' => [
                'current_page' => $paged,
                'total_pages' => $total_pages,
            ],
            'template_url' => admin_url('admin.php?page=rtmkit-templates')
        ];

        // Allow addons (e.g. Template Kit Pro) to modify the template data.
        return apply_filters('rtmkit_templatekit_data', $result, $template);
    }

    private function request_templatekit_api($endpoint, $timeout = 15, $extra_args = [])
    {
        $allowed_endpoint = in_array(
            $endpoint,
            ['wp-json/public/templatekits', 'wp-json/public/template_lib_cat'],
            true
        ) || preg_match('#\Awp-json/public/request-download/[A-Za-z0-9_-]+\z#D', $endpoint);

        if (!$allowed_endpoint) {
            return new \WP_Error('rtmkit_invalid_templatekit_endpoint', 'Invalid Template Kit API endpoint.');
        }

        $is_archive_request = 0 === strpos($endpoint, 'wp-json/public/request-download/');

        $args = array_merge([
            'timeout'    => $timeout,
            'sslverify'  => true,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'headers'    => [
                'Accept' => $is_archive_request ? '*/*' : 'application/json',
            ],
        ], $extra_args);

        return wp_safe_remote_get('https://api.rtmwp.com/' . $endpoint, $args);
    }

    public function get_templatekit_catalog()
    {
        $response = $this->request_templatekit_api('wp-json/public/templatekits');

        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            return new \WP_Error('rtmkit_templatekit_catalog_request_failed', 'Unable to retrieve Template Kits.');
        }

        $catalog = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($catalog)) {
            return new \WP_Error('rtmkit_invalid_templatekit_catalog', 'The Template Kit catalog response is invalid.');
        }

        return $catalog;
    }

    public function download_templatekit_archive($id, $dest_path = null)
    {
        if ('' === $id || !preg_match('/\A[A-Za-z0-9_-]+\z/', (string) $id)) {
            return new \WP_Error('rtmkit_invalid_templatekit_id', 'Invalid template ID.');
        }

        $extra = [];
        if (is_string($dest_path) && '' !== $dest_path) {
            $extra['stream']   = true;
            $extra['filename'] = $dest_path;
        }

        $max_attempts = 3;
        $response     = null;

        for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
            $response = $this->request_templatekit_api(
                'wp-json/public/request-download/' . rawurlencode((string) $id),
                20,
                $extra
            );

            if (!is_wp_error($response)) {
                $status = wp_remote_retrieve_response_code($response);
                if ($status >= 200 && $status < 300) {
                    break;
                }
            }

            if ($dest_path && file_exists($dest_path)) {
                wp_delete_file($dest_path);
            }
        }

        if (is_wp_error($response)) {
            if ($dest_path && file_exists($dest_path)) {
                wp_delete_file($dest_path);
            }
            return new \WP_Error(
                'rtmkit_templatekit_download_timeout',
                sprintf(
                    /* translators: %s: HTTP error message. */
                    __('Template kit download server timed out or failed (%s). Please try again.', 'rometheme-for-elementor'),
                    $response->get_error_message()
                ),
                ['status' => 504]
            );
        }

        $status = wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            if ($dest_path && file_exists($dest_path)) {
                wp_delete_file($dest_path);
            }
            return new \WP_Error('rtmkit_templatekit_download_failed', 'Template download request failed.', ['status' => 502]);
        }

        if ($dest_path) {
            if (!file_exists($dest_path) || filesize($dest_path) < 4) {
                if (file_exists($dest_path)) {
                    wp_delete_file($dest_path);
                }
                return new \WP_Error('rtmkit_empty_templatekit_archive', 'The downloaded template archive is empty.', ['status' => 502]);
            }
            return $dest_path;
        }

        $archive = wp_remote_retrieve_body($response);
        if ('' === $archive) {
            return new \WP_Error('rtmkit_empty_templatekit_archive', 'The downloaded template archive is empty.', ['status' => 502]);
        }

        return $archive;
    }

    public function _get_template_data($template)
    {
        return $this->get_template_data($template);
    }

    public function get_template_categories()
    {
        $response = $this->request_templatekit_api('wp-json/public/template_lib_cat');
        if (is_wp_error($response)) {
            return [];
        }

        $status = wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            return [];
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        return is_array($data) ? ($data['rtm_templatekit_category'] ?? []) : [];
    }

    public function download_template()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_die();
        }

        $id = isset($_GET['template']) ? sanitize_text_field(wp_unslash($_GET['template'])) : '';
        if ('' === $id || !preg_match('/\A[A-Za-z0-9_-]+\z/', $id)) {
            wp_send_json_error('Invalid template ID.', 400);
        }

        $catalog = $this->get_templatekit_catalog();
        if (is_wp_error($catalog)) {
            wp_send_json_error(['message' => $catalog->get_error_message()], 502);
        }

        $is_free_template = false;
        foreach ($catalog as $item) {
            if (isset($item['id'], $item['type']) && (string) $item['id'] === $id && 'free' === $item['type']) {
                $is_free_template = true;
                break;
            }
        }

        if (!$is_free_template) {
            wp_send_json_error('Only free Template Kits can be downloaded here.', 403);
        }

        $endpoint = 'wp-json/public/request-download/' . rawurlencode($id);

        $this->template_extract($endpoint, $id);
    }

    function update_download($id)
    {
        // External API calls disabled for GPL compliance
        if (empty($id)) {
            return;
        }
        return;
    }

    function template_extract($url, $id, $return = false)
    {
        if (empty($id)) {
            return $return ? false : wp_send_json_error('Invalid template ID.', 400);
        }

        $upload_dir = wp_upload_dir();
        $base_safe_dir = $upload_dir['basedir'] . '//rometheme_template/';
        $tmp_dir = $base_safe_dir . 'tmp/';
        if (!file_exists($tmp_dir)) {
            wp_mkdir_p($tmp_dir);
            @file_put_contents(
                $base_safe_dir . '.htaccess',
                "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\n  Deny from all\n</FilesMatch>\n"
            );
        }

        $hashId = wp_hash($id);
        $tempFile = $tmp_dir . 'upload_' . $hashId . '.zip';

        $file_content = $this->download_templatekit_archive($id);
        if (is_wp_error($file_content)) {
            return $return ? false : wp_send_json_error($file_content->get_error_message(), 502);
        }

        $zip_check = $this->validate_zip_buffer($file_content);
        if (is_wp_error($zip_check)) {
            return $return ? false : wp_send_json_error($zip_check->get_error_message(), 400);
        }

        if (false === file_put_contents($tempFile, $file_content)) {
            return $return ? false : wp_send_json_error('Failed to save template file.', 500);
        }

        $extract = $this->template_extract_secure($tempFile, $id, true);

        if ($extract) {
            wp_delete_file($tempFile);
            if ($return) {
                return true;
            } else {
                $hashId = wp_hash($id);
                wp_send_json_success(["message" => 'Template extracted successfully.', "template" => $hashId]);
            }
        } else {
            wp_delete_file($tempFile);
            if ($return) {
                return false;
            } else {
                wp_send_json_error('Failed to extract template.', 400);
            }
        }
    }

    /**
     * File extensions allowed to be extracted to the uploads directory.
     *
     * @var string[]
     */
    private const EXTRACTABLE_ARCHIVE_EXTENSIONS = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'svg',
        'webp',
        'json',
        'css',
        'txt',
        'md',
    ];

    /**
     * Harmless non-code extensions occasionally bundled in Elementor template kits
     * (e.g., preview HTML or font metadata). Accepted during pre-write validation
     * and intentionally skipped during extraction.
     *
     * @var string[]
     */
    private const SKIPPED_HARMLESS_ARCHIVE_EXTENSIONS = [
        'html',
        'htm',
        'xml',
        'woff',
        'woff2',
        'ttf',
        'otf',
        'eot',
    ];

    /**
     * Inspects a ZIP archive purely in memory (via its Central Directory) before
     * any bytes are persisted to disk, rejecting path traversal or executable/code files.
     *
     * @param string $zip_bytes Raw ZIP archive bytes.
     * @return true|\WP_Error True if all entries are safe, or WP_Error on violation.
     */
    public function validate_zip_buffer($zip_bytes)
    {
        if (!is_string($zip_bytes) || strlen($zip_bytes) < 22 || substr($zip_bytes, 0, 2) !== 'PK') {
            return new \WP_Error('rtmkit_invalid_zip', __('Downloaded template kit is not a valid ZIP archive.', 'rometheme-for-elementor'), ['status' => 400]);
        }

        // Locate End of Central Directory (EOCD) record (PK\x05\x06) within the trailing 65KB.
        $len         = strlen($zip_bytes);
        $search_from = max(0, $len - 65557);
        $eocd_pos    = strrpos(substr($zip_bytes, $search_from), "PK\x05\x06");
        if (false === $eocd_pos) {
            return new \WP_Error('rtmkit_invalid_zip', __('Template kit archive is corrupted or incomplete.', 'rometheme-for-elementor'), ['status' => 400]);
        }
        $eocd_pos += $search_from;

        $eocd = unpack('ventries/Vcd_size/Vcd_offset', substr($zip_bytes, $eocd_pos + 10, 10));
        if (!is_array($eocd) || $eocd['cd_offset'] + $eocd['cd_size'] > $eocd_pos) {
            return new \WP_Error('rtmkit_invalid_zip', __('Template kit archive directory is invalid.', 'rometheme-for-elementor'), ['status' => 400]);
        }

        // Shared non-code allowlist (no PHP, JS, shell scripts, executables, or .htaccess allowed).
        $allowed_ext = array_merge(
            self::EXTRACTABLE_ARCHIVE_EXTENSIONS,
            self::SKIPPED_HARMLESS_ARCHIVE_EXTENSIONS
        );

        $offset  = (int) $eocd['cd_offset'];
        $cd_end  = $offset + (int) $eocd['cd_size'];
        $entries = (int) $eocd['entries'];

        for ($i = 0; $i < $entries && $offset + 46 <= $cd_end; $i++) {
            if (substr($zip_bytes, $offset, 4) !== "PK\x01\x02") {
                return new \WP_Error('rtmkit_invalid_zip', __('Template kit archive header is invalid.', 'rometheme-for-elementor'), ['status' => 400]);
            }

            $lens      = unpack('vname_len/vextra_len/vcomment_len', substr($zip_bytes, $offset + 28, 6));
            $name_len  = (int) $lens['name_len'];
            $entry_end = $offset + 46 + $name_len + (int) $lens['extra_len'] + (int) $lens['comment_len'];
            if ($entry_end > $cd_end) {
                return new \WP_Error('rtmkit_invalid_zip', __('Template kit archive entry is truncated.', 'rometheme-for-elementor'), ['status' => 400]);
            }

            $entry_name = substr($zip_bytes, $offset + 46, $name_len);
            $offset     = $entry_end;

            if ('' === $entry_name || substr($entry_name, -1) === '/') {
                continue;
            }

            if (false !== strpos($entry_name, "\0")) {
                return new \WP_Error('rtmkit_invalid_zip', __('Template kit archive contains invalid filenames.', 'rometheme-for-elementor'), ['status' => 400]);
            }

            $normalized = str_replace('\\', '/', $entry_name);
            if (false !== strpos($normalized, '../') || substr($normalized, 0, 1) === '/' || preg_match('/^[A-Za-z]:/', $normalized)) {
                return new \WP_Error('rtmkit_invalid_zip', __('Template kit archive contains unsafe paths.', 'rometheme-for-elementor'), ['status' => 400]);
            }

            $basename = basename($normalized);
            // Allow macOS metadata entries that are skipped during extraction, reject dotfiles like .htaccess.
            if (0 === strpos($normalized, '__MACOSX/')) {
                continue;
            }
            if ('' !== $basename && '.' === $basename[0]) {
                return new \WP_Error('rtmkit_disallowed_file', __('Template kit archive contains disallowed hidden files.', 'rometheme-for-elementor'), ['status' => 400]);
            }

            $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
            if ('' === $ext || !in_array($ext, $allowed_ext, true)) {
                return new \WP_Error('rtmkit_disallowed_file', __('Template kit archive contains disallowed file types.', 'rometheme-for-elementor'), ['status' => 400]);
            }
        }

        return true;
    }

    /**
     * Last extraction error message.
     *
     * @var string
     */
    private $last_extract_error = '';

    /**
     * Get the last extraction error message.
     *
     * @return string
     */
    public function get_last_extract_error()
    {
        return $this->last_extract_error;
    }

    /**
     * Secure extraction of a local ZIP file into a template directory.
     *
     * NOTE:
     * - This expects $zip_path to be a filesystem path (not a URL).
     * - It will reject zips containing path traversal, absolute paths, or disallowed extensions.
     * - Extracted files are stored under WP_CONTENT_DIR/rometheme_template/{hash}/
     *   and .htaccess is created to prevent PHP execution on Apache.
     *
     * @param string $zip_path Full filesystem path to the ZIP file.
     * @param string $id       Original identifier (used to generate hash).
     * @param bool   $return   If true, return boolean; otherwise send JSON and exit.
     * @return bool|void
     */
    function template_extract_secure($zip_path, $id, $return = false)
    {
        $this->last_extract_error = '';

        if (empty($zip_path) || ! file_exists($zip_path)) {
            $this->last_extract_error = 'Zip file not found.';
            return $return ? false : wp_send_json_error(['message' => $this->last_extract_error], 400);
        }

        $upload_dir  = wp_upload_dir();
        $uploads_dir = realpath($upload_dir['basedir']);
        $sys_tmp_dir = realpath(get_temp_dir());
        $real_zip    = realpath($zip_path);

        $norm_zip     = $real_zip ? wp_normalize_path($real_zip) : '';
        $norm_uploads = $uploads_dir ? rtrim(wp_normalize_path($uploads_dir), '/') . '/' : '';
        $norm_tmp     = $sys_tmp_dir ? rtrim(wp_normalize_path($sys_tmp_dir), '/') . '/' : '';
        $cmp          = DIRECTORY_SEPARATOR === '\\' ? 'stripos' : 'strpos';

        $in_uploads = $norm_zip && $norm_uploads && $cmp($norm_zip, $norm_uploads) === 0;
        $in_tmp     = $norm_zip && $norm_tmp && $cmp($norm_zip, $norm_tmp) === 0;

        if (!$in_uploads && !$in_tmp) {
            $this->last_extract_error = 'Invalid zip location.';
            return $return ? false : wp_send_json_error(['message' => $this->last_extract_error], 403);
        }

        $zip_path = $real_zip;

        $hashId     = wp_hash($id);
        $base_dir   = $upload_dir['basedir'] . '/rometheme_template';
        $targetDir  = $base_dir . '/' . $hashId . '/';

        // Create base directory and root protection
        if (! file_exists($base_dir)) {
            wp_mkdir_p($base_dir);
            @file_put_contents($base_dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\n  Deny from all\n</FilesMatch>\n");
        }
        if (! file_exists($targetDir)) {
            wp_mkdir_p($targetDir);
            @file_put_contents($targetDir . 'index.html', '<!-- protected -->');
        }

        if (!class_exists('ZipArchive')) {
            $this->last_extract_error = __('The PHP ZipArchive extension is required to extract template kits.', 'rometheme-for-elementor');
            return $return ? false : wp_send_json_error(['message' => $this->last_extract_error], 500);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zip_path) !== true) {
            $this->last_extract_error = 'Invalid or corrupt zip.';
            return $return ? false : wp_send_json_error(['message' => $this->last_extract_error], 400);
        }

        // Shared extraction allowlist (only non-code template assets are written to disk).
        $allowed_ext = self::EXTRACTABLE_ARCHIVE_EXTENSIONS;

        // Inspect ZIP entries
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (substr($entry, -1) === '/') continue;

            $normalized = str_replace('\\', '/', $entry);

            // Block path traversal and absolute paths
            if (strpos($normalized, '../') !== false || substr($normalized, 0, 1) === '/' || preg_match('/^[A-Za-z]:\\\\/', $entry)) {
                $zip->close();
                $this->last_extract_error = 'Zip contains invalid paths.';
                return $return ? false : wp_send_json_error(['message' => $this->last_extract_error], 400);
            }

            $entry_ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (in_array($entry_ext, ['php', 'phtml', 'phar', 'exe', 'sh', 'pl', 'cgi'], true)) {
                $zip->close();
                $this->last_extract_error = 'Zip contains disallowed file types.';
                return $return ? false : wp_send_json_error(['message' => $this->last_extract_error], 400);
            }
        }

        // Extract while preserving the original folder structure
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (substr($entry, -1) === '/') continue;

            $entry_ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (! in_array($entry_ext, $allowed_ext, true)) continue;

            $normalized = str_replace('\\', '/', $entry);
            $safe_name  = sanitize_file_name(basename($normalized));
            $subdir     = dirname($normalized);

            $final_dir  = $targetDir . ($subdir !== '.' ? $subdir . '/' : '');
            wp_mkdir_p($final_dir);

            $target_path = $final_dir . $safe_name;

            $stream = $zip->getStream($entry);
            if ($stream === false) continue;
            // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen
            // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
            // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fread
            // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            $out = fopen($target_path, 'w');
            if ($out === false) {
                fclose($stream);
                continue;
            }

            while (! feof($stream)) fwrite($out, fread($stream, 8192));
            fclose($out);
            fclose($stream);

            // phpcs:enable

            // detect embedded php
            $head = @file_get_contents($target_path, false, null, 0, 512);
            if ($head !== false && stripos($head, '<?php') !== false) {
                wp_delete_file($target_path);
                // @unlink($target_path);
                // error_log("[rtm] removed suspicious file ($target_path)");
                continue;
            }

            // Sanity check: skip MIME mismatch check for JSON so manifest.json is not deleted
            $check = wp_check_filetype_and_ext($target_path, $safe_name);
            if ($entry_ext !== 'json' && $check && isset($check['ext']) && $check['ext'] !== $entry_ext) {
                wp_delete_file($target_path);
                // @unlink($target_path);
                // error_log("[rtm] removed mismatch file ($target_path)");
                continue;
            }
        }

        $zip->close();

        // update option
        $option = get_option('rtm_template_installed', []);
        if (! is_array($option)) $option = [];
        $option[$hashId] = ['template_id' => $id, 'created' => current_time('mysql')];
        update_option('rtm_template_installed', $option);

        return $return ? true : wp_send_json_success(['message' => 'success extract', 'template' => $hashId]);
    }

    function upload_template()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');

        if (empty($_FILES['file'])) {
            wp_send_json_error('No File Uploaded.');
        }

        if (! current_user_can('manage_options')) {
            wp_send_json_error(
                array('message' => 'Insufficient permissions'),
                403
            );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $_FILES entry validated below (extension & upload).
        $file = isset($_FILES['file']) && is_array($_FILES['file']) ? $_FILES['file'] : [];
        $file_name = isset($file['name']) ? sanitize_file_name(wp_unslash($file['name'])) : '';
        $ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            wp_send_json_error('Only .zip file allowed.');
        }
        $upload_dir = wp_upload_dir();
        // Safe directory (not directly in public uploads)
        $base_safe_dir = $upload_dir['basedir'] . '//rometheme_template/';
        $tmp_dir       = $base_safe_dir . 'tmp/';
        if (! file_exists($tmp_dir)) {
            wp_mkdir_p($tmp_dir);
            // Prevent PHP execution in this directory
            @file_put_contents(
                $base_safe_dir . '.htaccess',
                "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\n  Deny from all\n</FilesMatch>\n"
            );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $uploaded = wp_handle_upload(
            $file,
            array(
                'test_form' => false,
                'mimes'     => array('zip' => 'application/zip'),
            )
        );

        if (! is_array($uploaded) || ! empty($uploaded['error']) || empty($uploaded['file'])) {
            wp_send_json_error(
                array('message' => ! empty($uploaded['error']) ? sanitize_text_field((string) $uploaded['error']) : 'Failed save temporary file.'),
                500
            );
        }

        $tmp_zip_path = $uploaded['file'];

        // Extract using the secure extraction helper
        $res = $this->template_extract_secure($tmp_zip_path, $file['name'], true);

        // Delete temporary ZIP file
        if (file_exists($tmp_zip_path)) {
            // @unlink($tmp_zip_path);
            wp_delete_file($tmp_zip_path);
        }

        if ($res) {
            wp_send_json_success('Template has been successfully extracted.');
        } else {
            wp_send_json_error('Failed extracting template.');
        }
    }

    function delete_template()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions', 403);
        }
        require_once ABSPATH . '/wp-admin/includes/class-wp-filesystem-base.php';
        require_once ABSPATH . '/wp-admin/includes/class-wp-filesystem-direct.php';
        $file_system_direct = new \WP_Filesystem_Direct(false);

        $template = sanitize_text_field(
            wp_unslash($_GET['template'] ?? '')
        );

        if ('' === $template || !preg_match('/\A[A-Za-z0-9_-]+\z/', $template)) {
            wp_send_json_error('Invalid template identifier.', 400);
        }

        $upload_dir   = wp_upload_dir();
        $custom_dir   = $upload_dir['basedir'] . '/rometheme_template';
        $base_real    = realpath($custom_dir);
        $target_real  = realpath($custom_dir . '/' . $template);

        if (false === $base_real || false === $target_real || 0 !== strpos($target_real, $base_real . DIRECTORY_SEPARATOR)) {
            wp_send_json_error('Invalid template path.', 400);
        }

        if ($file_system_direct->rmdir($target_real, true)) {
            $option = get_option('rtm_template_installed');
            if (is_array($option)) {
                unset($option[$template]);
                update_option('rtm_template_installed', $option);
            }
            delete_option('rtm_import_template_' . $template);
            wp_send_json_success('Delete Success');
        } else {
            wp_send_json_error('Failed to delete template directory.');
        }
    }

    function import_template()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions', 403);
        }

        $step           = isset($_POST['step']) ? sanitize_text_field(wp_unslash($_POST['step'])) : 'init';
        $template       = isset($_POST['template']) ? sanitize_text_field(wp_unslash($_POST['template'])) : '';
        $path           = isset($_POST['path']) ? sanitize_text_field(wp_unslash($_POST['path'])) : '';
        $template_name  = isset($_POST['template_name']) ? sanitize_text_field(wp_unslash($_POST['template_name'])) : '';

        if ('' === $template || !preg_match('/\A[A-Za-z0-9_-]+\z/', $template)) {
            wp_send_json_error('Invalid template identifier.', 400);
        }

        $upload_dir     = wp_upload_dir();
        $template_dir   = $upload_dir['basedir'] . '/rometheme_template';
        $fullPath       = $template_dir . '/' . $template . '/' . ltrim($path, '/\\');
        $transient_id   = 'rtm_import_progress_' . $template . '_' . $template_name;

        switch ($step) {
            // ------------------------------------------------
            // STEP 1: INIT
            // ------------------------------------------------
            case 'init':
                set_transient($transient_id, ['progress' => 0, 'message' => 'Initializing import...'], 60);
                wp_send_json_success(['next' => 'validate', 'progress' => 10]);
                break;

            // ------------------------------------------------
            // STEP 2: VALIDATE FILE
            // ------------------------------------------------
            case 'validate':
                if ('' === $path || false !== strpos($path, '..') || !preg_match('/\.json\z/i', $path)) {
                    set_transient($transient_id, ['progress' => 100, 'message' => 'Invalid template file path!'], 60);
                    wp_send_json_error('Invalid template file path.', 400);
                }

                $base_real   = realpath($template_dir . '/' . $template);
                $target_real = realpath($fullPath);

                if (
                    false === $base_real
                    || false === $target_real
                    || 0 !== strpos($target_real, $base_real . DIRECTORY_SEPARATOR)
                    || !is_file($target_real)
                ) {
                    set_transient($transient_id, ['progress' => 100, 'message' => 'File not found!'], 60);
                    wp_send_json_error('File not found.', 404);
                }

                $json_data = file_get_contents($target_real);
                $template_data = json_decode($json_data, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    set_transient($transient_id, ['progress' => 100, 'message' => 'Invalid JSON file!'], 60);
                    wp_send_json_error('Invalid JSON file.');
                }

                set_transient($transient_id, ['progress' => 25, 'message' => 'Validated successfully...'], 60);
                wp_send_json_success([
                    'next' => 'import',
                    'json_data' => base64_encode($json_data),
                    'progress' => 30
                ]);
                break;

            // ------------------------------------------------
            // STEP 3: IMPORT TO ELEMENTOR
            // ------------------------------------------------
            case 'import':
                $raw_json_b64 = isset($_POST['json_data']) ? sanitize_text_field(wp_unslash($_POST['json_data'])) : '';
                $json_data = json_decode(base64_decode($raw_json_b64), true);
                $local_source = \Elementor\Plugin::$instance->templates_manager->get_source('local');

                if (isset($_POST['import_without_images']) && sanitize_text_field(wp_unslash($_POST['import_without_images'])) === '1') {
                    $this->replace_images_with_placeholder($json_data);
                }

                $this->process_mask_images_recursively($json_data);

                $temp_template = wp_tempnam('temp_' . $template);
                file_put_contents($temp_template, wp_json_encode($json_data));

                set_transient($transient_id, ['progress' => 40, 'message' => 'Importing template...'], 60);
                $result = $local_source->import_template(basename($temp_template), $temp_template);

                if (file_exists($temp_template)) wp_delete_file($temp_template);

                if (is_wp_error($result)) {
                    set_transient($transient_id, ['progress' => 100, 'message' => 'Failed to import.'], 60);
                    wp_send_json_error('Failed to import: ' . esc_html($result->get_error_message()));
                }

                $imported_template_id = $result[0]['template_id'] ?? null;
                if (!$imported_template_id) {
                    wp_send_json_error('Import failed: No template ID.');
                }

                set_transient($transient_id, ['progress' => 50, 'message' => 'Template imported.'], 60);
                wp_send_json_success([
                    'next' => 'metadata',
                    'template_id' => $imported_template_id,
                    'json_data' => base64_encode(wp_json_encode($json_data)),
                    'result' => $result,
                    'progress' => 60
                ]);
                break;

            // ------------------------------------------------
            // STEP 4: UPDATE METADATA (GLOBAL STYLES / KIT)
            // ------------------------------------------------
            case 'metadata':
                $imported_template_id = isset($_POST['template_id']) ? intval(wp_unslash($_POST['template_id'])) : 0;
                $raw_json_b64 = isset($_POST['json_data']) ? sanitize_text_field(wp_unslash($_POST['json_data'])) : '';
                $json_data = base64_decode($raw_json_b64);
                $template_data = json_decode($json_data, true);

                if (!empty($template_data['metadata']['template_type']) && $template_data['metadata']['template_type'] === 'global-styles') {
                    update_post_meta($imported_template_id, '_elementor_edit_mode', 'builder');
                    update_post_meta($imported_template_id, '_elementor_template_type', 'kit');
                    update_option('elementor_active_kit', $imported_template_id);

                    wp_update_post([
                        'ID' => $imported_template_id,
                        'post_title' => 'Kit Styles: ' . sanitize_text_field(\RTMKit\Modules\Templatekits\TemplatekitModule::instance()->get_template_name($template)),
                    ]);
                }

                if (isset($_POST['import_as_page']) && $_POST['import_as_page'] === '1') {
                    if (!empty($template_data['metadata']['template_type'])) {
                        switch ($template_data['metadata']['template_type']) {
                            case 'single-page':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'page'
                                ]);
                                break;
                            case 'single-post':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'rometheme_template',
                                    'meta_input' => [
                                        'rometheme_template_type' => 'single_post',
                                        'rometheme_template_active' => 'true'
                                    ]
                                ]);
                                break;
                            case 'single-404':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'rometheme_template',
                                    'meta_input' => [
                                        'rometheme_template_type' => 'error_404',
                                        'rometheme_template_active' => 'true'
                                    ]
                                ]);
                                break;
                            case 'single-product':
                                break;
                            case 'archive-blog':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'rometheme_template',
                                    'meta_input' => [
                                        'rometheme_template_type' => 'archive_post',
                                        'rometheme_template_active' => 'true'
                                    ]
                                ]);
                                break;
                            case 'archive-search':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'rometheme_template',
                                    'meta_input' => [
                                        'rometheme_template_type' => 'search',
                                        'rometheme_template_active' => 'true'
                                    ]
                                ]);
                                break;
                            case 'section-header':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'rometheme_template',
                                    'meta_input' => [
                                        'rometheme_template_type' => 'header',
                                        'rometheme_template_active' => 'true'
                                    ]
                                ]);
                                break;
                            case 'section-footer':
                                wp_update_post([
                                    'ID' => $imported_template_id,
                                    'post_type' => 'rometheme_template',
                                    'meta_input' => [
                                        'rometheme_template_type' => 'footer',
                                        'rometheme_template_active' => 'true'
                                    ]
                                ]);
                                break;
                            case 'section-other':
                                break;
                            default:
                                break;
                        }
                    }
                } else {
                    // nothing to do
                }

                // Update import history and build action URLs
                set_transient($transient_id, ['progress' => 75, 'message' => 'Updating history...'], 60);
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON array decoded and sanitized below.
                $result = isset($_POST['result']) ? wp_unslash($_POST['result']) : [];
                if (is_string($result)) {
                    $result = json_decode($result, true);
                }

                // Save template import history
                $history = get_option('rtm_import_template_' . $template, []);
                $key = html_entity_decode($result[0]['title'] ?? $template_name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $key = str_replace(["–", "—", "−"], "-", $key);
                $key = str_replace([' ', '_'], '_', $key);
                $key = strtolower($key);

                $history[$key] = $imported_template_id;
                update_option('rtm_import_template_' . $template, $history);

                // Build edit and delete URLs
                $edit_url   = admin_url('post.php?post=' . $imported_template_id . '&action=elementor');
                $delete_url = get_delete_post_link($imported_template_id);

                set_transient($transient_id, [
                    'progress' => 90,
                    'message' => 'Template metadata & history saved.'
                ], 60);

                wp_send_json_success([
                    'next' => 'finish',
                    'template_id' => $imported_template_id,
                    'edit_url' => $edit_url,
                    'delete_url' => $delete_url,
                    'progress' => 90
                ]);
                break;

            // ------------------------------------------------
            // STEP 5: FINISH
            // ------------------------------------------------
            case 'finish':
                set_transient($transient_id, [
                    'progress' => 100,
                    'message' => 'Import completed successfully!'
                ], 60);

                // Uncomment to clear progress transient automatically
                // delete_transient($transient_id);

                wp_send_json_success([
                    'done' => true,
                    'message' => 'Import finished!',
                    'progress' => 100
                ]);
                break;
        }

        wp_die();
    }

    public function delete_installed_template()
    {
        check_ajax_referer('rtmkit_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions', 403);
        }

        // $id = $_POST['template_id'];
        $id = absint($_POST['template_id'] ?? 0);
        // $template = $_POST['template'];
        $template = sanitize_text_field(
            wp_unslash($_POST['template'] ?? '')
        );
        $op = get_option('rtm_import_template_' . $template, []);
        $keyTemplate = null;

        if (is_array($op)) {
            foreach ($op as $k => $v) {
                if ($id == $v) {
                    $keyTemplate = $k;
                }
            }
        }

        $post_type = get_post_type($id);
        $type      = get_post_meta($id, '_elementor_template_type', true);

        if ($post_type === 'elementor_library' && $type === 'kit') {
            remove_all_actions('before_delete_post');
        }

        if (wp_delete_post($id, true)) {
            if (null !== $keyTemplate && is_array($op)) {
                unset($op[$keyTemplate]);
                update_option('rtm_import_template_' . $template, $op);
            }
            wp_send_json_success('success');
        }
    }

    private function replace_images_with_placeholder(&$data)
    {
        if (is_array($data)) {
            foreach ($data as $key => &$value) {
                if (is_array($value)) {
                    $this->replace_images_with_placeholder($value);
                } elseif (
                    is_string($value)
                    && preg_match('/\.(jpe?g|png|gif|webp|svg)(\?.*)?$/i', $value)
                    && strpos($value, 'http') === 0
                ) {
                    $value = ELEMENTOR_ASSETS_URL . '/images/placeholder.png';;
                }
            }
        }
    }

    private function process_mask_images_recursively(&$data)
    {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        foreach ($data as &$item) {
            if (is_array($item)) {
                if (isset($item['_mask_image']['url'])) {
                    $url = esc_url_raw((string) $item['_mask_image']['url']);

                    if (
                        '' === $url
                        || !wp_http_validate_url($url)
                        || !preg_match('/\.(jpe?g|png|gif|webp|svg)(\?.*)?$/i', $url)
                    ) {
                        continue;
                    }

                    $attachment_id = media_sideload_image($url, 0, null, 'id');

                    if (!is_wp_error($attachment_id)) {
                        $new_url = wp_get_attachment_url($attachment_id);

                        $item['_mask_image']['id'] = $attachment_id;
                        $item['_mask_image']['url'] = $new_url;
                        $item['_mask_image']['source'] = 'library';
                    }
                } else {
                    $this->process_mask_images_recursively($item);
                }
            }
        }
    }
}
