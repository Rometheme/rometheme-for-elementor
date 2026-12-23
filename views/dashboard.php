<?php

if (! defined('ABSPATH')) exit;

$dashboard_feed = \RTMKit\Modules\Helper\DashboardFeed::instance();

$whats_new = $dashboard_feed->get_whats_new();

// Dipakai selama RSS changelog belum bisa diambil.
if (empty($whats_new)) {
    $whats_new = [
        [
            'title' => 'RTM Mega Menu Builder',
            'description' => 'Design mega menu panels with Elementor and attach them to any navigation menu â€” on classic themes and in Elementor headers alike.',
            'link' => '',
        ],
        [
            'title' => 'RTM Popup Builder',
            'description' => 'Popup Builder for the RTM ecosystem. Design popups with Elementor, then control what opens them, which pages they appear on, who sees them and how often.',
            'link' => '',
        ],
        [
            'title' => 'RTM Core',
            'description' => 'Get full feature access to Post Type, Metabox, Taxonomy Builder and Preloader for the RTM ecosystem. Create custom post types, taxonomies, and meta boxes with a simple interface.',
            'link' => '',
        ],
    ];
}

$themes = $dashboard_feed->get_themes();

if (empty($themes)) {
    $themes = [
        [
            'name' => 'Luminex',
            'subtitle' => 'Multipurpose IT Business & Tech Startup WordPress Theme',
            'link' => 'https://wordpress.org/support/plugin/rometheme-for-elementor/',
            'image' => '',
        ],
    ];
}

$sysInfo = \RTMKit\Modules\SystemInfo::instance()->get_system_info();

// Ensure array keys exist with defaults
$sysInfo = wp_parse_args($sysInfo, [
    'elementor' => false,
    'php' => ['PHP_version' => '0', 'post_max_size' => '0'],
    'wordpress' => ['memory_limit' => 0]
]);

$systems = [
    'elementor' => [
        'title' => 'Plugin Required',
        'desc' => 'Elementor',
        'value' => $sysInfo['elementor'] ?? false
    ],
    'min_php' => [
        'title' => 'Minimum PHP',
        'desc' => $sysInfo['php']['PHP_version'] ?? '0',
        'value' => version_compare($sysInfo['php']['PHP_version'] ?? '0', '7.4.5') >= 0
    ],
    'post_size' => [
        'title' => 'Max. Post Size',
        'desc' => $sysInfo['php']['post_max_size'] ?? '0',
        'value' => intval($sysInfo['php']['post_max_size'] ?? 0) >= 40
    ],
    'wp_memory_limit' => [
        'title' => 'WP Memory Limit',
        'desc' => $sysInfo['wordpress']['memory_limit'] ?? '0',
        'value' => intval($sysInfo['wordpress']['memory_limit'] ?? 0) >= 256
    ]
];

$rtmkit_current_user = wp_get_current_user();
?>

<div class="px-4" style="margin-bottom: 5rem;">
    <div class="d-flex flex-column gap-3">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex flex-column">
                <h1>Hello , <strong class="fw-bold"><?php echo esc_html($rtmkit_current_user->display_name); ?></strong></h1>
                <h1>Welcome to RTMKit Dashboard</h1>
            </div>
            <?php if (current_user_can('manage_options')) : ?>
                <button type="button" id="rtmkit-clear-cache" class="btn btn-accent text-nowrap"
                    title="<?php echo esc_attr__('Clear RTMKit and Elementor cache, then rebuild it.', 'rometheme-for-elementor'); ?>">
                    <i class="fa-solid fa-broom"></i>
                    <span><?php esc_html_e('Clear Cache', 'rometheme-for-elementor'); ?></span>
                </button>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-3">
            License :
            <span class="license-status"><?php echo esc_html(rtmkit_license_label()); ?></span>
        </div>
        
        <div class="divider"></div>
        <div class="d-flex flex-column gap-3 mt-2">
            <div class="row row-cols-2 g-3">
                <div class="col-sm-7 col-md-7 col-lg-7 col-xl-7 col-8 col-xxl-8">
                    <div class="card rounded-4  flex-column justify-content-between gap-3  h-100">
                        <div class="d-flex flex-column gap-3">
                            <span class="accent-color">Everything you need in one place</span>
                            <h1 class="m-0 fw-light fs-2">The Ultimate Addons for Elementor-WordPress Website</h1>
                            <div class="divider"></div>
                            <p class="m-0">We're excited to help you supercharge your website-building experience. Effortlessly design stunning websites with our comprehensive range of free and premium widgets and features.</p>
                        </div>
                        <div class="d-flex flex-row gap-3 align-items-center">
                            
                    </div>
                </div>
            </div>
            <div class="row row-cols-2 g-3">
                <div class="col-sm-5 col-md-5 col-lg-5 col-xl-5 col-4 col-xxl-4">
                    <div class="card rounded-4 flex-column justify-content-center gap-3 p-4 h-100">
                        <h4 class="fw-bold">What's New</h4>
                        <div class="overflow-y-auto h-100">
                            <ul class="list-group list-group-flush">
                                <?php foreach ($whats_new as $item): ?>
                                    <li class="list-group-item">
                                        <div class="d-flex flex-column gap-2">
                                            <h5 class="m-0 fw-bold text-truncate" title="<?php echo esc_attr($item['title']) ?>">
                                                <?php if ($item['link']) : ?>
                                                    <a href="<?php echo esc_url($item['link']) ?>" target="_blank" class="whats-new-link"><?php echo esc_html($item['title']) ?></a>
                                                <?php else : ?>
                                                    <?php echo esc_html($item['title']) ?>
                                                <?php endif; ?>
                                            </h5>
                                            <span>
                                                <?php echo esc_html($item['description']) ?>
                                            </span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=rtmkit&path=addons')); ?>" class="btn btn-accent px-4 py-3">
                            <i class="rtmicon rtmicon-rocket"></i>
                            </i>
                            Check Our New Addons
                        </a>
                        <a href="<?php echo esc_url(\RTMKit\Modules\Helper\DashboardFeed::CHANGELOG_URL) ?>" target="_blank" class="btn btn-secondary px-4 py-3">
                            <i class="rtmicon rtmicon-arrow-up-right"></i>
                            </i>
                            Changelog
                        </a>
                    </div>
                </div>
                <div class="col-sm-7 col-md-7 col-lg-7 col-xl-7 col-8 col-xxl-8">
                    <div class="d-flex flex-column gap-3">
                        <div class="card rounded-4 flex-column justify-content-center gap-3 pb-0 h-100">
                            <div class="row row-cols-2 align-items-center g-0">
                                <div class="col-5">
                                    <div class="d-flex flex-column gap-3 pb-4 pe-4">
                                        <h4 class="m-0 fw-bold">Master RTMKit Addons - Fast Easy!</h4>
                                        <p class="f-6">
                                            Get started with ease by watching our step-by-step beginner's tutorial on Elementor.
                                        </p>
                                                                                    <svg width="16" height="16" viewBox="0 0 13 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M10.5633 4.9149L3.83466 0.582335C3.43116 0.32246 2.9386 0.304835 2.51766 0.534523C2.09635 0.764398 1.84473 1.18796 1.84473 1.66796V10.3329C1.84473 10.8129 2.09635 11.2365 2.51766 11.4663C2.71416 11.5734 2.92604 11.6268 3.13735 11.6268C3.37885 11.6268 3.61941 11.5571 3.83485 11.4185L10.5635 7.08596C10.9342 6.84727 11.1554 6.44152 11.1554 6.00052C11.1554 5.55952 10.934 5.15377 10.5635 4.91509L10.5633 4.9149ZM10.1572 6.45521L3.42854 10.7878C3.25979 10.8967 3.05335 10.9042 2.87673 10.8078C2.70029 10.7115 2.59473 10.5341 2.59473 10.3329V1.66796C2.59473 1.46677 2.7001 1.28921 2.87673 1.19302C2.95904 1.14802 3.04791 1.12571 3.13641 1.12571C3.23766 1.12571 3.33854 1.15496 3.42873 1.21309L10.1574 5.54565C10.315 5.64727 10.4054 5.81284 10.4054 6.00052C10.4054 6.18821 10.315 6.35377 10.1574 6.4554L10.1572 6.45521Z" fill="white" />
                                            </svg>
                                            Watch Now
                                        </a>
                                    </div>
                                </div>
                                <div class="col-7">
                                    <div class="yt-container overflow-hidden">
                                        <div class="thumbnail">
                                            <img src="<?php echo esc_url(RTM_KIT_URL . 'assets/images/video-thumbs/z27RYQVGaYE.webp'); ?>" alt="<?php echo esc_attr__('RTMKit Video Tutorial', 'rometheme-for-elementor'); ?>" class="img-fluid">
                                            <div class="overlay">
                                                <a href="<?php echo esc_url('https://youtu.be/z27RYQVGaYE?feature=shared')?>" target="_blank" class="fs-1">
                                                    <i class="fa-solid fa-circle-play"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row row-cols-2 g-3">
                            <div class="col">
                                <div class="card rounded-4 flex-column justify-content-center gap-3 p-4 h-100">
                                    <div class="d-flex justify-content-between">
                                        <h4 class="fw-bold">System Requirement</h4>
                                        <a href="admin.php?page=rtmkit&path=system-status" class="btn accent-color">
                                            See All
                                        </a>
                                    </div>
                                    <div class="overflow-y-auto h-100">
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($systems as $key => $item): ?>
                                                <li class="list-group-item m-0 px-1 py-2 lh-1">
                                                    <div class="row row-cols-3 align-items-center">
                                                        <div class="col-6">
                                                            <span class=""><?php echo esc_html($item['title']) ?></span>
                                                        </div>
                                                        <div class="col-1">
                                                            <div class="list-icon <?php echo (! $item['value']) ? esc_attr('list-icon-danger') : ''  ?>">
                                                                <i class="rtmicon <?php echo (!$item['value']) ? esc_attr('rtmicon-xmark fs-3') : esc_attr('rtmicon-check') ?>"></i>
                                                            </div>
                                                        </div>
                                                        <div class="col-5 ps-3">
                                                            <span class=""><?php echo esc_html($item['desc']) ?></span>
                                                        </div>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col">
                                <div class="card rounded-4 flex-column justify-content-between gap-3  h-100">
                                    <h4 class="fw-bold">Request Feature</h4>
                                    <p>Please feel free to give any suggestions to include any features about RTMKit Addons for Elementor.</p>
                                    <div class="d-flex flex-column gap-3">
                                        <a href="https://wordpress.org/support/plugin/rometheme-for-elementor/" target="_blank" class="btn btn-secondary px-4 py-3">
                                            <i class="rtmicon rtmicon-plus"></i>
                                            Request Feature
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row row-cols-3 g-3">
                <div class="col">
                    <div class="card rounded-4 flex-column gap-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="fw-bold m-0">Recommended WP Themes</h4>
                            <?php if (count($themes) > 1) : ?>
                                <div class="d-flex gap-2">
                                    <button type="button" class="theme-carousel-nav" data-direction="-1" aria-label="Previous theme">
                                        <i class="rtmicon rtmicon-chevron-left"></i>
                                    </button>
                                    <button type="button" class="theme-carousel-nav" data-direction="1" aria-label="Next theme">
                                        <i class="rtmicon rtmicon-chevron-right"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="theme-carousel">
                            <div class="theme-carousel__track">
                                <?php foreach ($themes as $theme) : ?>
                                    <a href="<?php echo esc_url($theme['link']) ?>" target="_blank" class="theme-carousel__item" draggable="false">
                                        <?php if ($theme['image']) : ?>
                                            <img src="<?php echo esc_url($theme['image']) ?>" alt="<?php echo esc_attr($theme['name']) ?>" class="img-fluid" loading="lazy">
                                        <?php endif; ?>
                                        <span class="theme-carousel__name"><?php echo esc_html($theme['name']) ?></span>
                                        <?php if ($theme['subtitle']) : ?>
                                            <span class="theme-carousel__subtitle"><?php echo esc_html($theme['subtitle']) ?></span>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card rounded-4 flex-column justify-content-between gap-3  h-100">
                        <div>
                            <h4 class="fw-bold">Show your Love</h4>
                            <p>
                                Please take 2 minutes to review us and show some love.
                            </p>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <a href="https://wordpress.org/support/plugin/rometheme-for-elementor/reviews/#new-post" target="_blank" class="btn btn-secondary px-4 py-3">
                                <i class="fas fa-star"></i>
                                Rate RTMKit
                            </a>
                            <a href="https://wordpress.org/support/plugin/romethemeform/reviews/#new-post" target="_blank" class="btn btn-secondary px-4 py-3">
                                <i class="fas fa-star"></i>
                                Rate RTMForm
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card rounded-4 flex-column justify-content-between gap-3 h-100">
                        <div class="d-flex flex-column gap-3">
                            <h4 class="fw-bold">Community & Support</h4>
                            <a href="https://wordpress.org/support/plugin/rometheme-for-elementor/" class="social-container d-flex flex-row gap-3 align-items-center">
                                <div class="social-icon">
                                    <i class="rtmicon rtmicon-romethemekit"></i>
                                </div>
                                <div class="d-flex flex-column">
                                    <h5 class="m-0">WordPress.org Support</h5>
                                    <span>wordpress.org/support/plugin/rometheme-for-elementor</span>
                                </div>
                            </a>
                        </div>

                        <div class="d-flex flex-column gap-3 mt-3">
                            <h4 class="fw-bold">Weâ€™re active on</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>