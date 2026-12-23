(function ($) {
  var registered = false;

  function initCardSlider($scope, $) {
    const slider = $scope.find(".rkit-card-slider");
    if (!slider.length) return;

    var config = slider.data("config");
    if (!config) return;

    let container = $scope.find(".rkit-swiper");
    if (!container.length || container[0].swiper) return;

    var conf = {
      rtl: config.rtl,
      arrows: config.arrows,
      dots: config.dots,
      autoplay: config.autoplay
        ? {
            delay: 3000,
            disableOnInteraction: false,
            pauseOnMouseEnter: config.pauseOnHover,
          }
        : false,
      loop: config.loop,
      speed: config.speed,
      slidesPerView: config.slidesPerView,
      slidesPerGroup: config.slidesPerGroup,
      breakpoints: config.breakpoints,
      grabCursor: true,
      initialSlide: config.initial_slide == null ? 0 : config.initial_slide,
    };

    var paginationEl = $scope.find(".rkit-cardslider-pagination")[0];
    var nextEl = $scope.find(".rkit-swiper-button-next")[0];
    var prevEl = $scope.find(".rkit-swiper-button-prev")[0];

    var pagination = {
      pagination: {
        enabled: config.dots,
        el: paginationEl || ".rkit-cardslider-pagination",
        type: "bullets",
        clickable: true,
        bulletClass: "rkit-cardslider-bullet",
        bulletActiveClass: "rkit-cardslider-bullet-active",
        clickableClass: "rkit-cardslider-bullet-clickable",
      },
    };

    var navigation = {
      navigation: {
        enabled: config.arrows,
        nextEl: nextEl || ".rkit-swiper-button-next",
        prevEl: prevEl || ".rkit-swiper-button-prev",
      },
    };

    var dataConfig = { ...conf, ...pagination, ...navigation };

    function bindEvents(swiper) {
      if (!swiper) return;
      swiper.on("resize", function (e) {
        if (e.pagination) e.pagination.init();
        if (e.navigation) e.navigation.init();
      });
    }

    if (typeof Swiper !== "undefined") {
      const swiper = new Swiper(container[0], dataConfig);
      bindEvents(swiper);
    } else if (
      typeof elementorFrontend !== "undefined" &&
      elementorFrontend.utils &&
      elementorFrontend.utils.swiper
    ) {
      const SwiperClass = elementorFrontend.utils.swiper;
      new SwiperClass(container[0], dataConfig).then(bindEvents);
    }
  }

  function registerHandler() {
    if (
      registered ||
      typeof elementorFrontend === "undefined" ||
      !elementorFrontend.hooks
    ) {
      return;
    }
    registered = true;
    elementorFrontend.hooks.addAction(
      "frontend/element_ready/rkit-card-slider.default",
      initCardSlider
    );
  }

  $(window).on("elementor/frontend/init", registerHandler);

  if (typeof elementorFrontend !== "undefined" && elementorFrontend.hooks) {
    registerHandler();
    $(".elementor-widget-rkit-card-slider").each(function () {
      initCardSlider($(this), $);
    });
  }
})(jQuery);
