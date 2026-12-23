(function ($) {
  var registered = false;

  function initHomeSlider($scope, $) {
    const slider = $scope.find('.rkit-homeslider-slider');
    if (!slider.length) return;

    var config = slider.data('config');
    if (!config) return;

    let container = $scope.find('.rkit-swiper-hs');
    if (!container.length || container[0].swiper) return;

    var conf = {
      rtl: config.rtl,
      arrows: config.arrows,
      dots: config.dots,
      autoplay: (config.autoplay) ? {
        delay: 3000,
        disableOnInteraction: false,
        pauseOnMouseEnter: config.pauseOnHover
      } : false,
      loop: config.loop,
      speed: config.speed,
      slidesPerView: config.slidesPerView,
      slidesPerGroup: config.slidesPerGroup,
      breakpoints: config.breakpoints,
      grabCursor: true,
      initialSlide: (config.initial_slide == null) ? 0 : config.initial_slide,
    };

    if (config.slideStyle === 'fade') {
      conf.effect = 'fade';
      conf.cardsEffect = {
        crossFade: true,
      };
    }

    var paginationEl = $scope.find('.rkit-homeslider-pagination')[0];
    var nextEl = $scope.find('.rkit-swiper-hs-button-next')[0];
    var prevEl = $scope.find('.rkit-swiper-hs-button-prev')[0];

    var pagination = {
      pagination: {
        enabled: config.dots,
        el: paginationEl || '.rkit-homeslider-pagination',
        type: 'bullets',
        clickable: true,
        bulletClass: 'rkit-homeslider-bullet',
        bulletActiveClass: 'rkit-homeslider-bullet-active',
        clickableClass: 'rkit-homeslider-bullet-clickable'
      }
    };

    var navigation = {
      navigation: {
        enabled: config.arrows,
        nextEl: nextEl || '.rkit-swiper-hs-button-next',
        prevEl: prevEl || '.rkit-swiper-hs-button-prev',
      }
    };

    var dataConfig = { ...conf, ...pagination, ...navigation };

    // Helper function untuk animasi split text
    function splitTextToSpans(el, delayStep = 0.2) {
      if (!el) return;
      if (el.querySelector('span')) return;

      const rawText = el.textContent.trim();
      el.textContent = '';

      const words = rawText.split(/\s+/).filter(Boolean);

      words.forEach((word, index) => {
        const span = document.createElement('span');
        span.textContent = word;
        span.style.animationDelay = `${(delayStep * (index + 1)).toFixed(2)}s`;
        el.appendChild(span);
        el.appendChild(document.createTextNode(' '));
      });
    }

    function bindEvents(swiper) {
      if (!swiper) return;
      swiper.on('slideChangeTransitionStart', function () {
        $scope.find('.image-cover-hsl').removeClass('animate-zoom-out');
        $scope.find('.swiper-slide-active .image-cover-hsl').addClass('animate-zoom-out');

        const scopeEl = $scope[0];

        // Subtitle
        const subTitle = scopeEl.querySelector('.swiper-slide-active .hs-subtitle-section .hs-sub-title');
        splitTextToSpans(subTitle);

        // Title
        const title = scopeEl.querySelector('.swiper-slide-active .hs-animation-1-title');
        splitTextToSpans(title);

        // Desc
        const desc = scopeEl.querySelector('.swiper-slide-active .hs-animation-1-desc');
        splitTextToSpans(desc);

        // Typewriter subtitle
        const typeSub = scopeEl.querySelector('.swiper-slide-active .hs-animation-2-subtitle');
        if (typeSub) {
          typeSub.style.animation = 'none';
          void typeSub.offsetWidth;
          typeSub.style.animation = 'typewritersubtitle 4s steps(30) 1s forwards, blink 0.7s step-end infinite';
        }

        // Typewriter title
        const typeTitle = scopeEl.querySelector('.swiper-slide-active .hs-animation-2-title');
        if (typeTitle) {
          typeTitle.style.animation = 'none';
          void typeTitle.offsetWidth;
          typeTitle.style.animation = 'typewritertitle 4s steps(30) 1s forwards, blink 0.7s step-end infinite';
        }

        // Typewriter desc
        const typeDesc = scopeEl.querySelector('.swiper-slide-active .hs-animation-2-desc');
        if (typeDesc) {
          typeDesc.style.animation = 'none';
          void typeDesc.offsetWidth;
          typeDesc.style.animation = 'typewriterdesc 4s steps(30) 1s forwards, blink 0.7s step-end infinite';
        }
      });
    }

    if (typeof Swiper !== 'undefined') {
      const swiper = new Swiper(container[0], dataConfig);
      bindEvents(swiper);
    } else if (
      typeof elementorFrontend !== 'undefined' &&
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
      typeof elementorFrontend === 'undefined' ||
      !elementorFrontend.hooks
    ) {
      return;
    }
    registered = true;
    elementorFrontend.hooks.addAction(
      'frontend/element_ready/rkit-home-slider.default',
      initHomeSlider
    );
  }

  $(window).on('elementor/frontend/init', registerHandler);

  if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
    registerHandler();
    $('.elementor-widget-rkit-home-slider').each(function () {
      initHomeSlider($(this), $);
    });
  }
})(jQuery);
