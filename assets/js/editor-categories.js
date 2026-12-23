jQuery(window).on("elementor:init", () => {
  const editor = window.elementor;
  const settings = window.rtmkitCategories || {};
  const map = settings.map || {};
  const titles = settings.titles || {};

  if (!editor) return;

  const remapWidgets = () => {
    Object.values(editor.widgetsCache || {}).forEach((widget) => {
      if (!Array.isArray(widget.categories)) return;
      widget.categories = [...new Set(widget.categories.map((category) => map[category] || category))];
    });
  };

  const renameCategories = () => {
    const categories = editor.config?.document?.panel?.elements_categories;
    if (!categories) return;
    Object.keys(titles).forEach((key) => {
      if (categories[key]) categories[key].title = titles[key];
    });
  };

  const apply = () => {
    remapWidgets();
    renameCategories();
  };

  const addWidgetsCache = editor.addWidgetsCache;
  if (typeof addWidgetsCache === "function") {
    editor.addWidgetsCache = function (...args) {
      const result = addWidgetsCache.apply(this, args);
      apply();
      return result;
    };
  }

  editor.hooks?.addAction?.("elementor/widgets/refreshed", apply);
  editor.on("document:loaded", apply);
  editor.on("panel:init", apply);
  apply();
});
