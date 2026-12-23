<?php

if (!defined('ABSPATH'))
    exit;

?>
<div class="px-4 mb-5 scroll-behavior-smooth scrollspy" data-scrollspy="#system-category"
    data-rootMargin="-30% 0px -70% 0px" tabindex="0">
    <div class="d-flex flex-column gap-3">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex flex-column gap-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex flex-column">
                        <h1>Support & Get Help</h1>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    License :
                    <span class="license-status"><?php echo esc_html(rtmkit_license_label()); ?></span>
                </div>
                <p class="m-0">Explore help articles or contact us directly for faster support.</p>
            </div>
        </div>
        <div class="divider"></div>
        <div class="row row-cols-lg-3 row-cols-md-2 row-cols-1">
            <div class="col">
                <div class="card h-100">
                    <h5 class="fw-semibold">Social Media</h5>
                    <ul class="list d-flex flex-column gap-2 mt-2 mb-0">
                        <li class="list-item border-bottom">
                            <a href="https://www.instagram.com/rometheme_studio/" target="_blank"
                                class="d-flex w-100 justify-content-between btn btn-link border-0 rounded-0 px-0 py-2">
                                Instagram Rometheme Studio
                                <i class="fa-brands fa-instagram"></i>
                            </a>
                        </li>
                        <li class="list-item border-bottom">
                            <a href="https://www.instagram.com/rtmkit/" target="_blank"
                                class="d-flex w-100 justify-content-between btn btn-link border-0 rounded-0 px-0 py-2">
                                Instagram RTMkit
                                <i class="fa-brands fa-instagram"></i>
                            </a>
                        </li>
                        <li class="list-item border-bottom">
                            <a href="https://www.tiktok.com/@rometheme_studio" target="_blank"
                                class="d-flex w-100 justify-content-between btn btn-link border-0 rounded-0 px-0 py-2">
                                Tiktok Rometheme
                                <i class="fa-brands fa-tiktok"></i>
                            </a>
                        </li>
                        <li class="list-item border-bottom">
                            <a href="https://www.youtube.com/@Rometheme_Studio" target="_blank"
                                class="d-flex w-100 justify-content-between btn btn-link border-0 rounded-0 px-0 py-2">
                                Youtube Rometheme
                                <i class="fa-brands fa-youtube"></i>
                            </a>
                        </li>
                        <li class="list-item border-bottom">
                            <a href="https://www.behance.net/romethemestudio" target="_blank"
                                class="d-flex w-100 justify-content-between btn btn-link border-0 rounded-0 px-0 py-2">
                                Behance Rometheme Studio
                                <i class="fa-brands fa-behance"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col">
                <div class="card h-100">
                    <h5 class="fw-semibold">Knowledge Base</h5>
                    <div class="d-flex flex-column justify-content-between h-100">
                        <span>Explore our documentation to help guided about our product and installation.</span>
                        <a href="https://wordpress.org/support/plugin/rometheme-for-elementor/" class="btn btn-secondary px-4 py-3">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M12 7C12 5.93913 11.5786 4.92172 10.8284 4.17157C10.0783 3.42143 9.06087 3 8 3H2V18H9C9.79565 18 10.5587 18.3161 11.1213 18.8787C11.6839 19.4413 12 20.2044 12 21M12 7V21M12 7C12 5.93913 12.4214 4.92172 13.1716 4.17157C13.9217 3.42143 14.9391 3 16 3H22V18H15C14.2044 18 13.4413 18.3161 12.8787 18.8787C12.3161 19.4413 12 20.2044 12 21"
                                    stroke="#B0B0B0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            Product Documentation
                        </a>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100">
                    <h5 class="fw-semibold">Support</h5>
                    <div class="d-flex flex-column justify-content-between h-100">
                        <span>Get in touch or visit our community to get guided about wordpress, elementor and RTMkit
                            Plugin</span>
                        <div class="d-flex flex-column gap-3 mt-3">
                            <a href="https://wordpress.org/support/plugin/rometheme-for-elementor/"
                                class="social-container d-flex flex-row gap-3 align-items-center">
                                <div class="social-icon">
                                    <i class="rtmicon rtmicon-romethemekit"></i>
                                </div>
                                <div class="d-flex flex-column">
                                    <h5 class="m-0">WordPress.org Support</h5>
                                    <span>wordpress.org/support/plugin/rometheme-for-elementor</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>