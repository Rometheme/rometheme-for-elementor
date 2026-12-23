const upgradeToProLink = document.querySelector(
  '.toplevel_page_rtmkit > ul.wp-submenu a[href="admin.php?page=rtmkit-upgrade-to-pro"]'
);

if (upgradeToProLink) {
  upgradeToProLink.onclick = (e) => {
    e.preventDefault();
    const url =
      (typeof rtmkitPanel !== "undefined" && rtmkitPanel && rtmkitPanel.upgrade_url) ||
      "https://store.rometheme.net/pricing";
    window.open(url, "_blank", "noopener,noreferrer");
  };
}
