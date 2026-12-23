/**
 * Widget addon yang terkunci diregistrasi sebagai widget sungguhan
 * (DynamicWidgetPro) di kategori addon-nya, jadi tampil di panel bersama widget
 * lain. Script ini menambahkan tombol di samping judul kategori yang berisi
 * widget terkunci, dan membuka dialog saat widget terkunci diklik.
 * Tombol Upgrade di kategori dan tombol di dialog selalu ke halaman pricing.
 */

// Widget yang tidak bisa di-drag memicu dialog promosi Elementor Pro sendiri
// (event widget-promotion:open di document). Untuk widget terkunci RTMKit
// dialognya dari script ini, jadi milik Elementor dihentikan sebelum sampai.
window.addEventListener(
  "widget-promotion:open",
  (event) => {
    if (event.detail?.target?.querySelector?.(".rkit-widget-locked")) {
      event.stopImmediatePropagation();
    }
  },
  true,
);

jQuery(window).on("elementor:init", () => {
  const e = window.elementor;
  const isPro = rtmpro.is_pro === "true";

  // Widget terkunci tampil di kategori addon-nya masing-masing, jadi tombolnya
  // dipasang di setiap kategori yang isinya hanya widget terkunci. Kategori
  // campuran free & pro tidak diberi tombol.
  const addCategoryButton = (panel) => {
    panel.find(".elementor-panel-category").each(function () {
      const category = jQuery(this);
      const title = category.find(".elementor-panel-category-title");
      if (!title.length || title.find(".rkit-category-upgrade").length) return;
      const widgets = category.find(".elementor-element");
      const locked = widgets.filter((_, el) => jQuery(el).find(".rkit-widget-locked").length);
      if (!locked.length || locked.length !== widgets.length) return;
      // RTMForm terkunci karena plugin-nya, bukan lisensi: tidak perlu Upgrade.
      if (category.find(".rkit-lock-rtmform").length) return;

      title.append(
        `<a class="rkit-category-upgrade" href="${rtmpro.pricing_url}" target="_blank" rel="noopener">
          <i class="eicon-upgrade-crown"></i>${wp.i18n.__("Upgrade", "rometheme-for-elementor")}
        </a>`,
      );
    });
  };

  const dialogContent = (name) =>
    isPro
      ? wp.i18n.sprintf(
          // translators: %s: Widget Title.
          wp.i18n.__(
            "%s comes from an RTMKit addon that is not active yet. Activate it from the Addons page, or upgrade your plan if it is not included.",
            "rometheme-for-elementor",
          ),
          name,
        )
      : wp.i18n.sprintf(
          // translators: %s: Widget Title.
          wp.i18n.__(
            "%s is available on RTMKit Pro. Upgrade your plan in RTMHub to unlock it.",
            "rometheme-for-elementor",
          ),
          name,
        );

  e.on("panel:init", () => {
    const panel = e.panel.$el;

    // Panel elemen dirender ulang tiap kali pencarian / tab berubah.
    new MutationObserver(() => addCategoryButton(panel)).observe(panel[0], {
      childList: true,
      subtree: true,
    });
    addCategoryButton(panel);

    // Klik tombol kategori jangan ikut membuka/menutup kategori.
    panel.on("click", ".rkit-category-upgrade", (event) => event.stopPropagation());

    panel.on("click", ".elementor-element-wrapper", function () {
      const wrapper = jQuery(this);
      if (!wrapper.find(".rkit-widget-locked").length) return;

      const name = wrapper.find(".title").text().trim();

      if (wrapper.find(".rkit-lock-rtmform").length) {
        const installed = rtmpro.rtmform_installed === "true";
        e.promotion.showDialog({
          // translators: %s: Widget Title.
          title: wp.i18n.sprintf(wp.i18n.__("%s Widget", "rometheme-for-elementor"), name),
          content: installed
            ? wp.i18n.__("RTMForm is installed but not active. Activate the RTMForm plugin to use this widget.", "rometheme-for-elementor")
            : wp.i18n.__("This widget comes from the free RTMForm plugin. Install and activate RTMForm to use it.", "rometheme-for-elementor"),
          position: { blockStart: "-10" },
          targetElement: wrapper,
          actionButton: {
            url: rtmpro.rtmform_url,
            text: installed
              ? wp.i18n.__("Activate RTMForm", "rometheme-for-elementor")
              : wp.i18n.__("Install RTMForm", "rometheme-for-elementor"),
            classes: ["elementor-button", "go-pro"],
          },
        });
        return;
      }

      e.promotion.showDialog({
        // translators: %s: Widget Title.
        title: wp.i18n.sprintf(wp.i18n.__("%s Widget", "rometheme-for-elementor"), name),
        content: dialogContent(name),
        position: { blockStart: "-10" },
        targetElement: wrapper,
        actionButton: {
          url: rtmpro.pricing_url,
          text: wp.i18n.__("Upgrade Now", "rometheme-for-elementor"),
          classes: ["elementor-button", "go-pro"],
        },
      });
    });
  });
});
