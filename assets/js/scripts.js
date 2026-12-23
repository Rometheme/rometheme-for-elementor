function tabSlider(switcher, onChange) {
  const CLASS_BUTTON = "menu-switch";

  if (!switcher || switcher.dataset.tabSlider === "initialized") return;

  const buttons = switcher.querySelectorAll(`.${CLASS_BUTTON}`);
  if (!buttons.length) return;

  switcher.dataset.tabSlider = "initialized";

  function updateSlider(button) {
    const rect = button.getBoundingClientRect();
    const parentRect = switcher.getBoundingClientRect();
    const offsetX = rect.left - parentRect.left;
    const width = rect.width;

    switcher.style.setProperty("--slider-x", `${offsetX}px`);
    switcher.style.setProperty("--slider-width", `${width}px`);

    buttons.forEach((btn) => btn.classList.remove("active"));
    button.classList.add("active");

    if (typeof onChange === "function") {
      onChange(button);
    }
  }

  const initial =
    switcher.querySelector(`.${CLASS_BUTTON}.active`) || buttons[0];
  if (initial) updateSlider(initial);

  buttons.forEach((button) => {
    button.addEventListener("click", () => updateSlider(button));
  });
}

function checkEnableAll(switchElement, switchTarget, filterDisabled = false) {
  const targets = filterDisabled
    ? [...switchTarget].filter((sw) => !sw.disabled)
    : [...switchTarget];

  switchElement.checked = targets.every((sw) => sw.checked);
}

function switcher(switchElement, switchTarget) {
  if (switchElement !== null && switchTarget !== null) {
    const switchs = [...switchTarget].filter((sw) => !sw.disabled);

    switchs.forEach((el) => {
      el.addEventListener("change", () =>
        checkEnableAll(switchElement, switchs),
      );
    });

    switchElement.addEventListener("change", (e) => {
      switchs.forEach((el) => {
        el.checked = e.target.checked;
      });
    });

    checkEnableAll(switchElement, switchs);
  }
}

function resetAllWidgets() {
  const resetBtn = document.querySelector("#reset-all-widgets");
  if (resetBtn !== null) {
    resetBtn.addEventListener("click", (e) => {
      e.preventDefault();
      e.currentTarget.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span role="status">Resetting...</span>`;
      e.currentTarget.disabled = true;
      e.currentTarget.classList.add("text-decoration-none");

      fetch(
        `${rtmkit_ajax.ajax_url}?action=rtmkit_reset_all_widgets&nonce=${rtmkit_ajax.nonce}`,
        {
          method: "GET",
          headers: {
            "Content-Type": "application/json",
          },
        },
      )
        .then((res) => res.json())
        .then((response) => {
          if (response.success) {
            window.location.reload(); // Reload the page to reflect changes
          } else {
            window.reactToast.error(response.data.message, {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
          }
          resetBtn.innerHTML = "Reset All";
          resetBtn.disabled = false;
          resetBtn.classList.remove("text-decoration-none");
        })
        .catch(() => {
          window.reactToast.error("Reset failed.", {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
          resetBtn.innerHTML = "Reset All";
          resetBtn.disabled = false;
          resetBtn.classList.remove("text-decoration-none");
        });
    });
  }
}

function saveWidgetsOption() {
  const saveBtn = document.querySelector("#save-widgets");

  if (saveBtn !== null) {
    saveBtn.addEventListener("click", async (e) => {
      e.preventDefault();
      let currentHTMLBtn = saveBtn.innerHTML;
      saveBtn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span role="status">Saving...</span>`;
      saveBtn.disabled = true;

      const types = getType("[data-widget-type]");

      // Array of Promises
      const promises = types.map((e) => {
        let data = {};
        const switchWidget = document.querySelectorAll(
          `[data-widget-type="${e}"] input.switch-status`,
        );

        switchWidget.forEach((el) => {
          data[el.name] = el.checked;
        });

        return fetch(
          `${rtmkit_ajax.ajax_url}?action=rtmkit_save_widget&type=${e}&nonce=${rtmkit_ajax.nonce}`,
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
            },
            body: JSON.stringify(data),
          },
        )
          .then((res) => res.json())
          .then((response) => {
            if (response.success) {
              window.reactToast.success(response.data.message, {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
              const activeWidgets = document.querySelectorAll(
                `[data-widget-type] input.switch-status:checked`,
              );
              document.querySelector("#active-widgets").textContent =
                `${activeWidgets.length} Active Widgets`;
            } else {
              window.reactToast.error(response.data.message, {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
            }
          });
      });

      // Tunggu semua request selesai
      await Promise.all(promises);

      // Baru lanjut
      saveBtn.innerHTML = currentHTMLBtn;
      saveBtn.disabled = false;
    });
  }
}

function getType(selector) {
  const allTypes = [];

  // Ambil nama attribute dari selector, misalnya: [data-widget-type] -> data-widget-type
  const attrMatch = selector.match(/\[([^\]=]+)\]/);
  const attrName = attrMatch ? attrMatch[1] : null;

  document.querySelectorAll(selector).forEach((el) => {
    // Cari input switch-status di dalam elemen ini
    const switchInput = el.querySelector(".switch-status");

    // Skip jika switch-status ada DAN disabled
    if (switchInput && switchInput.disabled) {
      return;
    }

    if (attrName) {
      const type = el.getAttribute(attrName);
      if (type && !allTypes.includes(type)) {
        allTypes.push(type);
      }
    }
  });

  return allTypes;
}

function showLockedModuleModal(message) {
  const modalEl = document.querySelector("#moduleLockedModal");
  const textEl = document.querySelector("#moduleLockedModalText");

  if (!modalEl || !textEl) return;

  textEl.textContent = message || "Module locked.";

  if (typeof bootstrap !== "undefined") {
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
    return;
  }

  alert(message || "Module locked.");
}

function bindLockedModulePopup() {
  document.querySelectorAll(".switch.is-disabled").forEach((label) => {
    if (label.dataset.lockPopupBound === "true") return;
    label.dataset.lockPopupBound = "true";

    const triggerPopup = (event) => {
      const input = label.querySelector(".switch-status");
      if (!input || !input.disabled) return;

      event.preventDefault();
      event.stopPropagation();
      showLockedModuleModal(label.dataset.disabledMessage || "Module locked.");
    };

    label.addEventListener("click", triggerPopup, true);
    label.addEventListener("pointerdown", triggerPopup, true);
    label.addEventListener("keydown", (event) => {
      if (event.key === "Enter" || event.key === " ") {
        triggerPopup(event);
      }
    });
  });
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", bindLockedModulePopup);
} else {
  bindLockedModulePopup();
}

function saveModules() {
  const saveBtn = document.querySelector("#save-modules");

  if (saveBtn !== null) {
    saveBtn.addEventListener("click", async function (e) {
      e.preventDefault();
      let currentHTMLBtn = saveBtn.innerHTML;
      saveBtn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span role="status">Saving...</span>`;
      saveBtn.disabled = true;

      let type = getType("[data-module-type]");
      const promise = type.map((e) => {
        let data = {};
        const switchExtension = document.querySelectorAll(
          `[data-module-type="${e}"] input.switch-status`,
        );
        switchExtension.forEach((el) => {
          data[el.name] = el.checked;
        });

        return fetch(
          `${rtmkit_ajax.ajax_url}?action=rtmkit_save_modules&type=${e}&nonce=${rtmkit_ajax.nonce}`,
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
            },
            body: JSON.stringify(data),
          },
        )
          .then((res) => res.json())
          .then((response) => {
            if (response.success) {
              window.reactToast.success(response.data.message, {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
            } else {
              window.reactToast.error(response.data.message, {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
            }
          });
      });

      await Promise.all(promise);
      // Baru lanjut
      saveBtn.innerHTML = currentHTMLBtn;
      saveBtn.disabled = false;
    });
  }
}

function reset_modules() {
  const resetBtn = document.querySelector("#reset-all-modules");

  if (resetBtn !== null) {
    resetBtn.addEventListener("click", (e) => {
      e.preventDefault();
      e.currentTarget.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span role="status">Resetting...</span>`;
      e.currentTarget.disabled = true;
      e.currentTarget.classList.add("text-decoration-none");

      fetch(
        `${rtmkit_ajax.ajax_url}?action=rtmkit_reset_modules&nonce=${rtmkit_ajax.nonce}`,
        {
          method: "GET",
          headers: {
            "Content-Type": "application/json",
          },
        },
      )
        .then((res) => res.json())
        .then((response) => {
          if (response.success) {
            window.location.reload(); // Reload the page to reflect changes
          } else {
            window.reactToast.error(response.data.message, {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
          }
          resetBtn.innerHTML = "Reset All";
          resetBtn.disabled = false;
          resetBtn.classList.remove("text-decoration-none");
        })
        .catch(() => {
          window.reactToast.error(response.data.message, {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
          resetBtn.innerHTML = "Reset All";
          resetBtn.disabled = false;
          resetBtn.classList.remove("text-decoration-none");
        });
    });
  }
}

function tabs() {
  const tabs = document.querySelectorAll(".tabs");

  if (tabs.length) {
    tabs.forEach((el) => {
      const tabBtn = el.querySelectorAll(".tab-nav .nav-link");
      const tabContents = document.querySelectorAll(".tab-content .tab-item");

      // fungsi helper untuk ganti tab
      const activateTab = (tabId) => {
        // reset semua tombol
        tabBtn.forEach((b) => b.classList.remove("active"));
        // reset semua konten
        tabContents.forEach((c) => c.classList.remove("active"));

        // aktifkan sesuai tabId
        const activeBtn = el.querySelector(
          `.tab-nav .nav-link[data-tabs="${tabId}"]`,
        );
        const target = document.querySelector(tabId);

        if (activeBtn) activeBtn.classList.add("active");
        if (target) target.classList.add("active");
      };

      // klik event
      tabBtn.forEach((btn) => {
        btn.addEventListener("click", (e) => {
          e.preventDefault();

          const targetSelector = btn.getAttribute("data-tabs");

          if (!targetSelector) return;

          // update tab
          activateTab(targetSelector);

          // update URL (replace tab param)
          const url = new URL(window.location);
          url.searchParams.set("tab", targetSelector.replace("#", ""));
          window.history.pushState({ tab: targetSelector }, "", url);
        });
      });

      // popstate event (navigasi browser back/forward)
      window.addEventListener("popstate", (e) => {
        const url = new URL(window.location);
        const tab = url.searchParams.get("tab");
        if (tab) {
          activateTab(`#${tab}`);
        }
      });

      // aktifkan tab sesuai URL saat pertama kali load
      const initUrl = new URL(window.location);
      const initTab = initUrl.searchParams.get("tab");
      if (initTab) {
        activateTab(`#${initTab}`);
      }
    });
  }
}

/**
 * Halaman builder (Site Builder, Blog Builder, WooBuilder, ...) menandai
 * dirinya dengan data-themebuilder-scope berisi tab-tabnya.
 */
const themebuilderScopePage = () =>
  document.querySelector("[data-themebuilder-scope]");

const themebuilderScopeTypes = () => {
  const page = themebuilderScopePage();
  return page ? page.dataset.themebuilderScope.split(",").filter(Boolean) : [];
};

/**
 * Site Builder (path "themebuilder") diinisialisasi aplikasi panel sekaligus
 * oleh initScopedThemebuilder; tanda di elemen halaman membuat yang kedua
 * dilewati. Halaman baru berarti elemen baru, jadi tandanya ikut hilang.
 */
const claimThemebuilderInit = (name) => {
  const page = themebuilderScopePage();
  if (!page) return true;

  const key = `${name}Initialized`;
  if (page.dataset[key]) return false;

  page.dataset[key] = "1";
  return true;
};

const ThemebuilderTabs = () => {
  if (!claimThemebuilderInit("tabs")) return;

  // ?themebuilder= bisa tersisa dari halaman builder lain; tabel dimuat dari
  // URL, jadi arahkan ke tab pertama halaman ini.
  const scopeTypes = themebuilderScopeTypes();
  if (scopeTypes.length) {
    const url = new URL(window.location);
    if (!scopeTypes.includes(url.searchParams.get("themebuilder"))) {
      url.searchParams.set("themebuilder", scopeTypes[0]);
      url.searchParams.delete("status");
      window.history.replaceState({}, "", url);
    }
  }

  const btn = document.querySelectorAll(".themebuilder.tabs .nav-link");

  // fungsi helper untuk ganti tab
  const activateTab = (tabId) => {
    // reset semua tombol
    btn.forEach((b) => b.classList.remove("active"));
    // aktifkan sesuai tabId
    const activeBtn = document.querySelector(
      `.themebuilder.tabs .nav-link[data-tabs="${tabId}"]`,
    );
    // const target = document.getElementById(tabId);

    if (activeBtn) activeBtn.classList.add("active");
  };

  btn.forEach((el) => {
    el.addEventListener("click", async function (e) {
      e.preventDefault();
      let tab = e.currentTarget.getAttribute("data-tabs");
      if (!tab) return;
      const url = new URL(window.location);
      url.searchParams.set("themebuilder", tab);
      window.history.pushState({ tab: tab }, "", url);
      activateTab(tab);
      const fetching = await render_themebuilder_tab();
    });
  });
  render_themebuilder_tab();
};

const statusTabs = () => {
  const links = document.querySelectorAll(".table-link");

  if (links) {
    links.forEach((el) => {
      el.addEventListener("click", async function (e) {
        e.preventDefault();
        let tab = e.currentTarget.getAttribute("data-status");
        const url = new URL(window.location);
        url.searchParams.set("status", tab);
        window.history.pushState({ tab: tab }, "", url);
        // activateTab(tab);
        const fetching = await render_themebuilder_tab();
      });
    });
  }
};

async function render_themebuilder_tab() {
  const content = document.getElementById("themebuilder-tab-content");
  const loading = `<div class="d-flex justify-content-center align-items-center" style="min-height:20rem">${window.RTMLoader}</>`;
  // content.innerHTML = "";
  if (content) {
    content.innerHTML = loading;
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set("action", "rtmkit_get_themebuilder_table");
    urlParams.set("nonce", rtmkit_ajax.nonce);
    // Tab "All" di halaman builder hanya memuat tipe-tipe halaman itu.
    const scopeTypes = themebuilderScopeTypes();
    if (scopeTypes.length) {
      urlParams.set("themebuilder_scope", scopeTypes.join(","));
    }

    try {
      const res = await fetch(rtmkit_ajax.ajax_url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: urlParams.toString(),
      });

      const json = await res.json();
      if (json.success) {
        content.innerHTML = "";
        content.innerHTML = json.data;
        statusTabs();
        editThemebuilder();
        // addCondition();
        let themebuilder = urlParams.get("themebuilder") ?? "all";
        if (themebuilder == "form") {
          form();
          installRTMForm();
        }
        bulkAction();
      }
    } catch (error) {
    }
  }
}

function bulkAction() {
  // Targetkan tombol bulk action bawaan WP (#doaction untuk atas, #doaction2 untuk bawah)
  const actionButtons = document.querySelectorAll("#doaction, #doaction2");

  actionButtons.forEach((button) => {
    button.addEventListener("click", async (e) => {
      e.preventDefault();

      const btn = e.target;

      // Ambil ID dari dropdown yang ada di sebelah tombol
      const selectId =
        btn.id === "doaction"
          ? "#bulk-action-selector-top"
          : "#bulk-action-selector-bottom";
      const actionSelect = document.querySelector(selectId);
      const action = actionSelect ? actionSelect.value : "-1";

      // Jika tidak ada aksi yang dipilih, hentikan
      if (action === "-1") {
        alert("Please select an action first.");
        return;
      }

      // Kumpulkan ID dari checkbox yang dicentang
      const checkedBoxes = document.querySelectorAll(
        'input[name="themebuilder_ids[]"]:checked',
      );
      const selectedItems = Array.from(checkedBoxes).map((cb) => cb.value);

      if (selectedItems.length === 0) {
        alert("Select at least one row of data.");
        return;
      }

      // Tampilkan indikator loading
      const originalText = btn.value;
      btn.value = `${action}ing ...`;
      btn.disabled = true;

      // Siapkan data untuk dikirim (menggunakan FormData agar mudah ditangkap PHP)
      const formData = new FormData();
      formData.append("action", "rtmkit_rtm_thembuilder_bulk_action");
      formData.append("bulk_action", action);

      // Tambahkan array item_ids[]
      selectedItems.forEach((id) => formData.append("themebuilder_ids[]", id));

      formData.append("nonce", rtmkit_ajax.nonce);

      try {
        // Kirim request AJAX dengan fetch
        const response = await fetch(ajaxurl, {
          // ajaxurl adalah variabel global WP admin
          method: "POST",
          body: formData,
        });

        if (!response.ok) throw new Error("Network Error");

        const data = await response.json();

        if (data.success) {
          window.reactToast.success(data.data, {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
          render_themebuilder_tab();
        } else {
          alert(`Gagal: ${data.data}`);
        }
      } catch (error) {
        alert("Network Error");
      } finally {
        // Kembalikan status tombol
        btn.value = originalText;
        btn.disabled = false;
      }
    });
  });
}

function form() {
  const exportToCSVBtn = document.querySelectorAll(".export-to-csv");
  if (exportToCSVBtn.length) {
    exportToCSVBtn.forEach((el) => {
      el.onclick = (e) => {
        e.preventDefault();
        const thisBtn = e.currentTarget;
        const formId = thisBtn.dataset.formId;
        const formName = thisBtn.dataset.formName;
        let param = new URLSearchParams({
          action: "export_entries",
          form_id: formId,
          form_name: formName,
          nonce: romethemeform_ajax_url.nonce,
        });
        let url = new URL(romethemeform_ajax_url.ajax_url);
        url.search = param;
        window.location.href = url;
      };
    });
  }

  const viewEntriesBtn = document.querySelectorAll("[data-view-entries]");

  if (viewEntriesBtn.length) {
    viewEntriesBtn.forEach((btn) => {
      btn.onclick = (e) => {
        e.preventDefault();
        let formId = e.currentTarget.dataset.viewEntries;
        let url = new URL(window.location);
        url.searchParams.delete("themebuilder");

        if (url.searchParams.has("status")) {
          url.urlSearchParams.delete("status");
        }

        if (url.searchParams.has("paged")) {
          url.urlSearchParams.delete("paged");
        }

        url.searchParams.set("path", "submission");
        url.searchParams.set("rform_id", formId);

        window.history.pushState({}, "", url);

        window.setReactPath("submission");
      };
    });
  }

  editFormThemebuilder();
}

function editFormThemebuilder() {
  const editBtns = document.querySelectorAll(".form-edit-link");
  const editFormModalEl = document.getElementById("formUpdate");
  let editFormModal = null;
  let currentData = null;
  if (editFormModalEl) {
    editFormModal = new bootstrap.Modal(editFormModalEl, {
      keyboard: false,
      backdrop: "static",
    });

    editFormModalEl.addEventListener("show.bs.modal", (e) => {
      const data = currentData;
      let isConfirmation =
        data.confirmation &&
        data.confirmation !== null &&
        data.confirmation !== "";

      let isNotification =
        data.notification &&
        data.notification !== null &&
        data.notification !== "";

      editFormModalEl.querySelector("#id[name=id]").value = data.id;

      editFormModalEl.querySelector("#form-name").value = data.title;
      editFormModalEl.querySelector("#success-message").value =
        data.success_msg;
      editFormModalEl.querySelector("#entry-name").value = data.entry_title;

      editFormModalEl.querySelector("[name=require-login]").checked =
        data.restricted && data.restricted == "true";

      editFormModalEl.querySelector("#switch_confirmation").checked =
        isConfirmation;

      editFormModalEl.querySelector("#switch_notification").checked =
        isNotification;

      if (isConfirmation) {
        let confirmation = JSON.parse(data.confirmation);
        editFormModalEl.querySelector("#update_email_subject").value =
          confirmation.email_subject;
        editFormModalEl.querySelector("#update_email_from").value =
          confirmation.email_from;
        editFormModalEl.querySelector("#update_email_replyto").value =
          confirmation.email_replyto;
        editFormModalEl.querySelector("#update_thks_msg").value =
          confirmation.thankyou_msg;
      }

      if (isNotification) {
        let notification = JSON.parse(data.notification);
        editFormModalEl.querySelector("#update_notif_subject").value =
          notification.notif_subject;
        editFormModalEl.querySelector("#update_notif_email_from").value =
          notification.notif_email_from;
        editFormModalEl.querySelector("#update_notif_email_to").value =
          notification.notif_email_to;
        editFormModalEl.querySelector("#update_adm_msg").value =
          notification.admin_note;
      }
      toogle_form_confirmation(editFormModalEl);
      toogle_form_notification(editFormModalEl);

      const switchConfirmation = editFormModalEl.querySelector(
        "#switch_confirmation",
      );
      const switchNotif = editFormModalEl.querySelector("#switch_notification");
      switchConfirmation.onchange = (e) => {
        toogle_form_confirmation(editFormModalEl);
      };
      switchNotif.onchange = (e) => {
        toogle_form_notification(editFormModalEl);
      };

      const submitBtn = editFormModalEl.querySelector("#rform-save-button");

      if (submitBtn) {
        submitBtn.onclick = (e) =>
          submitForm(editFormModalEl, editFormModal, false);
      }
    });

    editFormModalEl.addEventListener("hidden.bs.modal", (e) => {
      editFormModalEl
        .querySelector(".nav-link.active")
        .classList.remove("active");
      editFormModalEl.querySelector("#nav-general-tab").classList.add("active");
      editFormModalEl
        .querySelector(".tab-pane.active.show")
        .classList.remove("active", "show");
      editFormModalEl
        .querySelector("#nav-update-general")
        .classList.add("active", "show");
    });
  }

  if (editBtns.length) {
    editBtns.forEach((btn) => {
      btn.onclick = (e) => {
        e.preventDefault();
        const data = JSON.parse(e.currentTarget.getAttribute("data"));
        currentData = data;
        editFormModal.show();
      };
    });
  }
}

function addThemebuilder() {
  if (!claimThemebuilderInit("add")) return;

  const urlParams = new URLSearchParams(window.location.search);
  const addBtn = document.getElementById("add-themebuilder");
  const addModalEl = document.getElementById("addModal");
  let themebuilder = urlParams.get("themebuilder") ?? "all";
  if (addModalEl) {
    addModalEl.addEventListener("shown.bs.modal", (e) => {
      const urlParams = new URLSearchParams(window.location.search);
      let themebuilder = urlParams.get("themebuilder") ?? "all";

      if (themebuilder !== "all" && themebuilder !== "form") {
        const inputType = addModalEl.querySelector("#inputType");
        if (inputType) {
          inputType.value = themebuilder;
        }
      }
    });
    addModalEl.addEventListener("hidden.bs.modal", (e) => {
      const thisModal = e.target;
      thisModal.querySelector(".conditions").innerHTML = "";
      thisModal.querySelector("#inputTitle").value = "";
      thisModal.querySelector("#inputType").value = "";
    });
  }
  if (addBtn) {
    addBtn.onclick = function (e) {
      e.preventDefault();
      if (
        new URLSearchParams(window.location.search).get("themebuilder") ==
        "form"
      ) {
        const addModalFormEl = document.getElementById("formModal");
        const addModalForm = new bootstrap.Modal(addModalFormEl, {
          keyboard: false,
          backdrop: "static",
        });
        toogle_form_confirmation(addModalFormEl);
        toogle_form_notification(addModalFormEl);
        addModalFormEl.addEventListener("show.bs.modal", (e) => {
          toogle_form_confirmation(addModalFormEl);
          toogle_form_notification(addModalFormEl);
          const switchConfirmation = addModalFormEl.querySelector(
            "#switch_confirmation",
          );
          const switchNotif = addModalFormEl.querySelector(
            "#switch_notification",
          );
          switchConfirmation.onchange = (e) => {
            toogle_form_confirmation(addModalFormEl);
          };
          switchNotif.onchange = (e) => {
            toogle_form_notification(addModalFormEl);
          };

          const submitBtn = addModalFormEl.querySelector("#rform-save-button");

          if (submitBtn) {
            submitBtn.onclick = (e) =>
              submitForm(addModalFormEl, addModalForm, true);
          }
        });
        addModalForm.show();

        addModalFormEl.addEventListener("hidden.bs.modal", (e) => {
          addModalFormEl
            .querySelector(".nav-link.active")
            .classList.remove("active");
          addModalFormEl
            .querySelector("#nav-general-tab")
            .classList.add("active");
          addModalFormEl
            .querySelector(".tab-pane.active.show")
            .classList.remove("active", "show");
          addModalFormEl
            .querySelector("#nav-general")
            .classList.add("active", "show");
          addModalFormEl.querySelector("#form-name").value = "";
          addModalFormEl.querySelector("#success-message").value =
            "Thank you! Form submitted successfully.";
          addModalFormEl.querySelector("#entry-name").value = "Entry #";
          addModalFormEl.querySelector("#switch_confirmation").checked = false;
          addModalFormEl.querySelector("#switch_notification").checked = false;
          addModalFormEl.querySelector("#email_subject").value = "";
          addModalFormEl.querySelector("#email_from").value = "";
          addModalFormEl.querySelector("#email_replyto").value = "";
          addModalFormEl.querySelector("#thks_msg").value = "";
          addModalFormEl.querySelector("#notif_subject").value = "";
          addModalFormEl.querySelector("#notif_email_from").value = "";
          addModalFormEl.querySelector("#notif_email_to").value = "";
          addModalFormEl.querySelector("#adm_msg").value = "";
        });
      } else {
        const addModal = new bootstrap.Modal("#addModal", {
          keyboard: false,
          backdrop: "static",
        });

        addCondition(null, addModalEl);

        addModal.show();
      }
    };
  }
  submitThemebuilder();
}

function toogle_form_confirmation(modalEl) {
  const switchConfirmation = modalEl.querySelector("#switch_confirmation");
  const confirmForm = modalEl.querySelector("#confirmation_form");
  if (switchConfirmation.checked) {
    confirmForm.style.display = "block";
  } else {
    confirmForm.style.display = "none";
  }
}

function toogle_form_notification(modalEl) {
  const switchNotif = modalEl.querySelector("#switch_notification");
  const notifForm = modalEl.querySelector("#notification_form");
  if (switchNotif.checked) {
    notifForm.style.display = "block";
  } else {
    notifForm.style.display = "none";
  }
}

/**
 * Validate the Elementor editor URL.
 *
 * The editor must use the same origin as the parent page.
 *
 * @param {string} url - Elementor editor URL returned by AJAX.
 * @returns {string} Validated absolute URL.
 * @throws {Error} If the URL is invalid or has a different origin.
 */
function validateEditorUrl(url) {
  const editorUrl = new URL(url, window.location.href);


  if (editorUrl.origin !== window.location.origin) {
    throw new Error(
      `Origin berbeda. Parent: ${window.location.origin}; ` +
        `Editor: ${editorUrl.origin}`,
    );
  }

  return editorUrl.href;
}

/**
 * Safely access the Elementor editor instance inside the iframe.
 *
 * @param {HTMLIFrameElement} iframe - Elementor editor iframe.
 * @returns {Object|null} Elementor editor instance or null.
 */
function getElementorEditor(iframe) {
  try {
    const frameWindow = iframe.contentWindow;

    if (!frameWindow) {
      return null;
    }

    // Reading document verifies same-origin access.
    const frameDocument = frameWindow.document;

    return frameWindow.elementor || null;
  } catch (error) {

    return null;
  }
}

/**
 * Wait until the Elementor editor instance becomes available.
 *
 * @param {HTMLIFrameElement} iframe - Elementor editor iframe.
 * @param {number} timeout - Maximum wait time in milliseconds.
 * @returns {Promise<Object>} Elementor editor instance.
 */
function waitForElementorEditor(iframe, timeout = 20000) {
  return new Promise((resolve, reject) => {
    const startedAt = Date.now();

    function checkEditor() {
      try {
        const editor = getElementorEditor(iframe);

        if (editor && editor.saver && editor.settings?.page?.model) {
          resolve(editor);
          return;
        }
      } catch (error) {
        reject(error);
        return;
      }

      if (Date.now() - startedAt >= timeout) {
        reject(new Error("Elementor belum siap setelah menunggu 20 detik."));
        return;
      }

      window.setTimeout(checkEditor, 250);
    }

    checkEditor();
  });
}

/**
 * Handle form submission and optional Elementor editor saving.
 *
 * @param {HTMLElement} modalEl - Modal containing the form.
 * @param {Object} modal - Modal controller with hide().
 * @param {boolean} editor - Whether to open the Elementor editor.
 * @returns {void}
 */
function submitForm(modalEl, modal, editor = false) {
  const form = modalEl.querySelector("form");
  const submitBtn = modalEl.querySelector("#rform-save-button");

  if (!form || !submitBtn) {
    return;
  }

  if (submitBtn.disabled) {
    return;
  }

  const currentHTMLBtn = submitBtn.innerHTML;

  /**
   * Restore the submit button.
   *
   * @returns {void}
   */
  const resetBtn = () => {
    submitBtn.disabled = false;
    submitBtn.innerHTML = currentHTMLBtn;
  };

  /**
   * Display a success toast.
   *
   * @param {string} message - Toast message.
   * @returns {void}
   */
  const toast = (message) => {
    if (typeof window.reactToast?.success === "function") {
      window.reactToast.success(message, {
        position: "bottom-right",
        autoClose: 5000,
        className: "rtmkit-toast",
        theme: "dark",
      });
    } else {
    }
  };

  submitBtn.disabled = true;
  submitBtn.innerHTML = `
        <span class="spinner-border spinner-border-sm"
              aria-hidden="true"></span>
        <span role="status">Saving...</span>
    `;

  const formData = new FormData(form);
  formData.set("nonce", romethemeform_ajax_url.nonce);

  fetch(rtmkit_ajax.ajax_url, {
    method: "POST",
    body: formData,
  })
    .then((response) => {
      if (!response.ok) {
        throw new Error(`HTTP error: ${response.status}`);
      }

      return response.json();
    })
    .then(async (response) => {
      if (!response.success) {
        throw new Error(response.data?.message || "Gagal menyimpan form.");
      }

      if (!editor) {
        toast(response.data.message || "Form berhasil disimpan.");
        modal.hide();
        render_themebuilder_tab();
        return;
      }

      const modalEditor = document.getElementById("rform-editor-modal");

      if (!modalEditor) {
        throw new Error("Modal Elementor editor tidak ditemukan.");
      }

      const iframe = modalEditor.querySelector("#rform-elementor-editor");

      const saveBtn = modalEditor.querySelector("#rform-save-editor-btn");

      if (!iframe || !saveBtn) {
        throw new Error("Iframe atau tombol Save Elementor tidak ditemukan.");
      }

      // Validate the URL returned by AJAX.
      const editorUrl = validateEditorUrl(response.data.url);

      modal.hide();
      modalEditor.style.display = "block";

      // Avoid duplicate listeners when the editor is opened again.
      saveBtn.onclick = null;
      iframe.onload = null;

      // Wait for the iframe document to finish loading.
      const iframeLoaded = new Promise((resolve, reject) => {
        const timeoutId = window.setTimeout(() => {
          reject(new Error("Timeout saat memuat iframe Elementor."));
        }, 30000);

        iframe.onload = () => {
          window.clearTimeout(timeoutId);
          resolve();
        };

        iframe.onerror = () => {
          window.clearTimeout(timeoutId);
          reject(new Error("Gagal memuat iframe Elementor."));
        };
      });

      iframe.src = editorUrl;

      try {
        await iframeLoaded;
      } catch (error) {
        alert(error.message);
        return;
      }

      saveBtn.onclick = (event) => {
        event.preventDefault();
        modalEditor.style.display = "none";
        render_themebuilder_tab();
      };
    })
    .catch((error) => {
      alert(error.message || "Terjadi kesalahan saat menyimpan form.");
    })
    .finally(() => {
      resetBtn();
    });
}

function editThemebuilder() {
  const editBtns = document.querySelectorAll(".edit-link");
  const editModalEl = document.getElementById("editModal");

  if (!editModalEl) return;

  const editModal = new bootstrap.Modal(editModalEl, {
    keyboard: false,
    backdrop: "static",
  });

  // Bersihkan modal setiap kali ditutup
  editModalEl.addEventListener("hidden.bs.modal", (e) => {
    const thisModal = e.target;
    thisModal.querySelector(".conditions").innerHTML = "";
    thisModal.querySelector("#inputTitle").value = "";
    thisModal.querySelector("#inputType").value = "";
    thisModal.querySelector('input[name="themebuilder_id"]').value = "";
    thisModal.querySelector('input[name="active"]').checked = false;
  });

  // Jalankan listener untuk semua tombol edit
  if (editBtns.length) {
    editBtns.forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.preventDefault();

        const dataAttr = btn.getAttribute("data");
        if (!dataAttr) return 

        let data = {};
        try {
          data = JSON.parse(dataAttr);
        } catch (err) {
          return;
        }

        // Simpan reference tombol yang diklik
        editModalEl.relatedButton = btn;

        // Tampilkan modal dulu
        editModal.show();

        // Tunggu modal selesai muncul agar DOM siap
        editModalEl.addEventListener(
          "shown.bs.modal",
          function handleModalShow() {
            const thisModal = editModalEl;

            // Hapus event ini agar tidak dipanggil dua kali
            editModalEl.removeEventListener("shown.bs.modal", handleModalShow);

            // Isi data field
            thisModal.querySelector("#inputTitle").value = data.title || "";
            thisModal.querySelector("#inputType").value = data.type || "";
            thisModal.querySelector('input[name="themebuilder_id"]').value =
              data.id || "";

            thisModal.querySelector('input[name="active"]').checked =
              data.active === "true" || data.active === true;

            // Field tambahan per tipe (filter rtmkit_themebuilder_fields).
            thisModal
              .querySelectorAll(".rtm-tb-extra-field input")
              .forEach((input) => {
                const key = input.name.slice(5, -1);
                input.value = (data.meta && data.meta[key]) || "";
              });
            syncThemebuilderExtraFields(thisModal);

            // Render condition hanya jika ada data
            if (data.conditions) {
              addCondition(data.conditions, editModalEl);
            } else {
            }
          },
        );
      });
    });
  }
}

function addCondition(savedConditions = null, modalEl) {
  const inputGroup = `
    <div class="input-group condition-input" data-condition-type="include">
      <select class="form-select w-25 py-2 condition-select">
        <option value="include" selected>Include</option>
        <option value="exclude">Exclude</option>
      </select>
      <select class="form-select w-auto py-2 page-select">
        <option value="entire">Entire Site</option>
        <option value="archives">Archives</option>
        <option value="singular">Singular</option>
        <option value="woocommerce">WooCommerce</option>
        <option value="error_404">404</option>
      </select>
    </div>
    <button class="btn p-3 del-condition" type="button">âœ•</button>
  `;

  const subOptions = {
    archives: [
      { val: "all", text: "All Archives" },
      { val: "author", text: "Author Archive", specific: "author" },
      { val: "search", text: "Search Results" },
      { val: "post_archive", text: "Post Archive" },
      { val: "categories", text: "Categories", specific: "category" },
      { val: "tags", text: "Tags", specific: "tag" },
    ],
    singular: [
      { val: "all", text: "All Singular" },
      { val: "front_page", text: "Front Page" },
      { val: "posts", text: "Posts", specific: "post" },
      { val: "post_category", text: "Post Category", specific: "category" },
      { val: "post_tag", text: "Post Tag", specific: "tag" },
      { val: "pages", text: "Pages", specific: "page" },
      { val: "author", text: "By Author", specific: "author" },
    ],
    woocommerce: [
      { val: "shop", text: "Shop Page" },
      { val: "product_archive", text: "Product Archive" },
      { val: "single_product", text: "Single Product", specific: "product" },
      {
        val: "product_categories",
        text: "Product Categories",
        specific: "product_cat",
      },
      { val: "product_tags", text: "Product Tags", specific: "product_tag" },
      {
        val: "product_author",
        text: "Product by Author",
        specific: "author",
      },
    ],
  };

  // Pastikan tombol .add-condition hanya terdaftar 1 kali

  modalEl.querySelectorAll(".add-condition").forEach((btn) => {
    btn.onclick = (e) => handleAddCondition(e, null, null, modalEl);
  });

  function handleAddCondition(e, predefined = null, type = "include", modalEl) {
    e?.preventDefault();
    // defensive: jika tetap null/undefined -> jadikan 'include'
    if (type === null || typeof type === "undefined") type = "include";
    const wrapper = document.createElement("div");
    wrapper.className = "d-flex flex-row align-items-center mb-2";
    wrapper.innerHTML = inputGroup;

    const list = modalEl.querySelector(".conditions");
    list.appendChild(wrapper);

    const conditionSelect = wrapper.querySelector(".condition-select");
    const pageSelect = wrapper.querySelector(".page-select");
    const delBtn = wrapper.querySelector(".del-condition");
    const inputCondition = wrapper.querySelector(".condition-input");

    inputCondition.setAttribute("data-condition-type", type);
    conditionSelect.value = type;

    delBtn.addEventListener("click", () => wrapper.remove());
    conditionSelect.addEventListener("change", () => {
      inputCondition.setAttribute("data-condition-type", conditionSelect.value);
    });

    const renderSub = (
      pageVal,
      selectedSub = null,
      selectedSpecific = null,
    ) => {
      wrapper
        .querySelectorAll(".sub-select, .specific-select")
        .forEach((el) => el.remove());
      pageSelect.removeAttribute("data-has-sub");

      if (subOptions[pageVal]) {
        pageSelect.setAttribute("data-has-sub", "true");
        const subSelect = document.createElement("select");
        subSelect.className = "form-select w-auto py-2 sub-select";

        subOptions[pageVal].forEach((opt) => {
          const option = document.createElement("option");
          option.value = opt.val;
          option.textContent = opt.text;
          subSelect.appendChild(option);
        });

        inputCondition.appendChild(subSelect);
        if (selectedSub) subSelect.value = selectedSub;

        subSelect.addEventListener("change", () => {
          const selected = subOptions[pageVal].find(
            (o) => o.val === subSelect.value,
          );
          wrapper
            .querySelectorAll(".specific-select")
            .forEach((el) => el.remove());
          subSelect.removeAttribute("data-has-sub");

          if (selected && selected.specific) {
            subSelect.setAttribute("data-has-sub", "true");

            const specificSelect = document.createElement("select");
            specificSelect.className = "specific-select form-control";
            inputCondition.appendChild(specificSelect);

            let tomselect = new TomSelect(specificSelect, {
              valueField: "id",
              labelField: "text",
              searchField: "text",
              placeholder: "Search " + selected.specific,
              load: function (query, callback) {
                if (!query.length) return callback();
                fetch(rtmkit_ajax.ajax_url, {
                  method: "POST",
                  headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                  },
                  body: new URLSearchParams({
                    action: "rtmkit_get_specific_posts",
                    nonce: rtmkit_ajax.nonce,
                    post_type: selected.specific,
                    search: query,
                  }),
                })
                  .then((res) => res.json())
                  .then((data) => {
                    callback(
                      data?.data?.map((item) => ({
                        id: item.id,
                        text: item.text,
                      })) || [],
                    );
                  })
                  .catch(() => callback());
              },
            });

            if (selectedSpecific) {
              const val = String(selectedSpecific);
              fetch(rtmkit_ajax.ajax_url, {
                method: "POST",
                headers: {
                  "Content-Type": "application/x-www-form-urlencoded",
                },
                body: new URLSearchParams({
                  action: "rtmkit_get_specific_posts",
                  nonce: rtmkit_ajax.nonce,
                  post_type: selected.specific,
                  post_id: val,
                }),
              })
                .then((res) => res.json())
                .then((data) => {
                  const item = data?.data?.find((i) => String(i.id) === val);
                  if (item) {
                    tomselect.addOption(item);
                    tomselect.addItem(item.id);
                  }
                });
            }
          }
        });

        if (selectedSub) subSelect.dispatchEvent(new Event("change"));
      }
    };

    // Jika ada predefined (edit)
    if (predefined) {
      pageSelect.value = predefined.page;

      if (predefined.sub && typeof predefined.sub === "object") {
        const entries = Object.entries(predefined.sub);

        entries.forEach(([subKey, subValue], index) => {
          // Jika value adalah array â†’ buat multiple row
          if (Array.isArray(subValue)) {
            subValue.forEach((val, i) => {
              if (index === 0 && i === 0) {
                renderSub(predefined.page, subKey, val);
              } else {
                handleAddCondition(
                  null,
                  { page: predefined.page, sub: { [subKey]: val } },
                  type,
                  modalEl,
                );
              }
            });
          } else {
            // single value (string / true)
            if (index === 0) {
              renderSub(predefined.page, subKey, subValue);
            } else {
              handleAddCondition(
                null,
                { page: predefined.page, sub: { [subKey]: subValue } },
                type,
                modalEl,
              );
            }
          }
        });
      }
    }

    pageSelect.addEventListener("change", () => renderSub(pageSelect.value));
  }

  // Jika edit mode (savedConditions)
  if (savedConditions) {
    ["include", "exclude"].forEach((type) => {
      if (Array.isArray(savedConditions[type])) {
        savedConditions[type].forEach((cond) =>
          handleAddCondition(null, cond, type, modalEl),
        );
      }
    });
  }
}

function submitThemebuilder() {
  const forms = document.querySelectorAll(".themebuilder-forms");

  if (forms) {
    forms.forEach((el) => {
      el.addEventListener("submit", (e) => {
        e.preventDefault();
        const btn = e.submitter;
        let currentHTMLBtn = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">Saving...</span>`;
        btn.disabled = true;

        const formData = new FormData(e.target);
        let condition = buildConditions(el);
        let data = {
          action: formData.get("action"),
          title: formData.get("title"),
          type: formData.get("type"),
          active: formData.get("active"),
          nonce: rtmkit_ajax.nonce,
        };

        data = { ...data, conditions: JSON.stringify(condition) };

        // Field tambahan per tipe (filter rtmkit_themebuilder_fields), dikirim sebagai meta[key].
        for (const [name, value] of formData.entries()) {
          if (name.startsWith("meta[")) data[name] = value;
        }
        if (formData.has("themebuilder_id")) {
          data = { ...data, themebuilder_id: formData.get("themebuilder_id") };
        }
        fetch(rtmkit_ajax.ajax_url, {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
          },
          body: new URLSearchParams(data),
        })
          .then((res) => res.json())
          .then((res) => {
            if (res.success) {
              window.location.reload();
            }
          });
      });
    });
  }
}

function buildConditions(forms) {
  let conditions = { include: [], exclude: [] };

  const inputConditionInclude = forms.querySelectorAll(
    ".condition-input[data-condition-type=include]",
  );
  const inputConditionExclude = forms.querySelectorAll(
    ".condition-input[data-condition-type=exclude]",
  );

  // Handle Include
  inputConditionInclude.forEach((el) => {
    const pageSelect = el.querySelector(".page-select");
    const pageValue = pageSelect.value;

    if (pageSelect.hasAttribute("data-has-sub")) {
      const subSelect = el.querySelector(".sub-select");
      let subObj = {};

      if (subSelect.hasAttribute("data-has-sub")) {
        const specificItem = el.querySelector(".item[data-ts-item]");
        subObj[subSelect.value] = specificItem
          ? specificItem.getAttribute("data-value")
          : true;
      } else {
        subObj[subSelect.value] = true;
      }
      // cek apakah sudah ada page yg sama
      let existing = conditions.include.find((c) => c.page === pageValue);
      if (existing) {
        Object.keys(subObj).forEach((key) => {
          const newValue = subObj[key];

          if (!existing.sub[key]) {
            // belum ada key â†’ langsung set
            existing.sub[key] = newValue;
          } else {
            // sudah ada key
            if (!Array.isArray(existing.sub[key])) {
              // ubah ke array jika masih string
              existing.sub[key] = [existing.sub[key]];
            }

            // hindari duplicate
            if (!existing.sub[key].includes(newValue)) {
              existing.sub[key].push(newValue);
            }
          }
        });
      } else {
        conditions.include.push({
          page: pageValue,
          sub: subObj,
        });
      }
    } else {
      conditions.include.push({ page: pageValue });
    }
  });

  // Handle Exclude (sama logika)
  inputConditionExclude.forEach((el) => {
    const pageSelect = el.querySelector(".page-select");
    const pageValue = pageSelect.value;

    if (pageSelect.hasAttribute("data-has-sub")) {
      const subSelect = el.querySelector(".sub-select");
      let subObj = {};

      if (subSelect.hasAttribute("data-has-sub")) {
        const specificItem = el.querySelector(".item[data-ts-item]");
        subObj[subSelect.value] = specificItem
          ? specificItem.getAttribute("data-value")
          : true;
      } else {
        subObj[subSelect.value] = true;
      }

      let existing = conditions.exclude.find((c) => c.page === pageValue);
      if (existing) {
        Object.keys(subObj).forEach((key) => {
          const newValue = subObj[key];

          if (!existing.sub[key]) {
            // belum ada key â†’ langsung set
            existing.sub[key] = newValue;
          } else {
            // sudah ada key
            if (!Array.isArray(existing.sub[key])) {
              // ubah ke array jika masih string
              existing.sub[key] = [existing.sub[key]];
            }

            // hindari duplicate
            if (!existing.sub[key].includes(newValue)) {
              existing.sub[key].push(newValue);
            }
          }
        });
      } else {
        conditions.exclude.push({
          page: pageValue,
          sub: subObj,
        });
      }
    } else {
      conditions.exclude.push({ page: pageValue });
    }
  });

  return conditions;
}

function Templates() {
  const switcher = document.querySelectorAll(".template-tab .menu-switcher");
  const btnAction = document.querySelector(".action-button-container");

  if (switcher.length) {
    switcher.forEach((el) => {
      tabSlider(el, (button) => {
        let activeTemplates = button.dataset.templates;
        const url = new URL(window.location);
        url.searchParams.set("template", activeTemplates);

        if (url.searchParams.has("search")) {
          url.searchParams.delete("search");
        }
        if (url.searchParams.has("paged")) {
          url.searchParams.delete("paged");
        }
        if (url.searchParams.has("category")) {
          url.searchParams.delete("category");
        }
        if (url.searchParams.has("installed_template")) {
          url.searchParams.delete("installed_template");
        }

        btnAction.style.display = "none";

        window.history.pushState({ tab: activeTemplates }, "", url);
        renderTemplates(activeTemplates);
      });
    });
  }

  searchTemplates();
}

function renderTemplates(templates) {
  const categoriesSelect = document.getElementById("free-categories");
  const search = document.querySelector(".search-container");
  if (
    (templates === "templatekits" ||
      templates === "templatekitpro" ||
      templates === "all") &&
    categoriesSelect
  ) {
    categoriesSelect.style.display = "flex";
    setupCategoryFilter();
  } else {
    if (categoriesSelect) {
      categoriesSelect.style.display = "none";
    }
  }

  if (templates === "installed" && search) {
    search.style.display = "none";
  } else {
    if (search) {
      search.style.display = "flex";
    }
  }

  const content = document.getElementById("template_container");
  const loading = `<div class="d-flex justify-content-center align-items-center" style="min-height:20rem">${window.RTMLoader}</>`;
  content.innerHTML = loading;
  if (content) {
    // abort any previous in-flight request for renderTemplates
    if (renderTemplates._controller) {
      try {
        renderTemplates._controller.abort();
      } catch (e) {}
    }
    renderTemplates._controller = new AbortController();
    const signal = renderTemplates._controller.signal;

    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set("action", "rtmkit_render_templates");
    urlParams.set("nonce", rtmkit_ajax.nonce);
    urlParams.set("template", templates);
    fetch(rtmkit_ajax.ajax_url, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: urlParams.toString(),
      signal,
    })
      .then((res) => res.json())
      .then((json) => {
        // clear controller because request completed
        renderTemplates._controller = null;
        if (json.success) {
          content.innerHTML = "";
          content.innerHTML = json.data;
          // console.log(json.data);
          paginationTemplates();
          if (
            templates === "templatekits" ||
            templates === "templatekitpro" ||
            templates === "all"
          ) {
            downloadTemplate();
            viewTemplateDetails();
          } else if (templates === "installed") {
            uploadTemplate();
            deleteTemplate();
            viewTemplateDetails();
            importTemplates();
            deleteInstalledTemplate();
            installRequiredPlugin();
          }
        }
      })
      .catch((error) => {
        // ignore abort errors (expected when a new call cancels the previous)
        if (error.name === "AbortError") return;
      })
      .finally(() => {
        // ensure controller is cleared if this was the active request
        if (
          renderTemplates._controller &&
          renderTemplates._controller.signal === signal
        ) {
          renderTemplates._controller = null;
        }
      });
  }
}

function searchTemplates() {
  const searchInput = document.getElementById("search-templates");
  if (searchInput) {
    searchInput.addEventListener("change", function (e) {
      e.preventDefault();
      let search = e.target.value;
      const url = new URL(window.location);
      url.searchParams.set("search", search);
      window.history.pushState({ search: search }, "", url);
      const urlParams = new URLSearchParams(window.location.search);
      let template = urlParams.get("template") ?? "all";
      renderTemplates(template);
    });
  }
}

function setupCategoryFilter() {
  const categorySelect = document.getElementById("free-categories");
  const activeText = categorySelect.querySelector(".active-text");
  const categoryItems = categorySelect.querySelectorAll(".category-item");
  categoryItems.forEach((item) => {
    // item.removeEventListener("click", function () {});
    item.addEventListener("click", function (e) {
      categorySelect.removeEventListener("click", function () {});
      e.preventDefault();
      let category = e.currentTarget.getAttribute("data-category");
      const url = new URL(window.location);
      url.searchParams.set("category", category);
      window.history.pushState({ category: category }, "", url);
      const urlParams = new URLSearchParams(window.location.search);
      let template = urlParams.get("template") ?? "all";
      renderTemplates(template);
      activeText.textContent = e.currentTarget.textContent;
    });
  });
}

function downloadTemplate() {
  const templateContainer = document.getElementById("template_container");
  if (!templateContainer || templateContainer.dataset.installBound === "true")
    return;

  templateContainer.dataset.installBound = "true";
  templateContainer.addEventListener("click", function (e) {
    if (!(e.target instanceof Element)) return;

    const btn = e.target.closest(".btn-install-template");
    if (!btn || !templateContainer.contains(btn)) return;

    e.preventDefault();
    btn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">Installing...</span>`;
    btn.disabled = true;
    const templateID = btn.getAttribute("data-template");
    fetch(
      `${rtmkit_ajax.ajax_url}?action=rtmkit_download_template&template=${templateID}&nonce=${rtmkit_ajax.nonce}`,
      {
        method: "GET",
        headers: {},
      },
    )
      .then((res) => res.json())
      .then((response) => {
        if (!response.success) {
          window.reactToast.error(response.data.message, {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
        } else {
          window.reactToast.success("Install Template Successfully", {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
          const installedTab = document.querySelector(
            '.template-tab .menu-switcher .menu-switch[data-templates="installed"]',
          );
          if (installedTab) {
            installedTab.click();
          } else {
            renderTemplates("installed");
          }
        }
      })
      .finally(() => {});
  });
}

function uploadTemplate() {
  const dropZone = document.querySelector(".drop-zone");
  if (!dropZone) return; // kalau elemennya tidak ada, hentikan

  const fileInput = dropZone.querySelector(".drop-zone__input");
  const prompt = dropZone.querySelector(".drop-zone__prompt");

  // Klik area dropZone => buka file dialog
  dropZone.addEventListener("click", () => fileInput.click());

  // Drag over
  dropZone.addEventListener("dragover", (e) => {
    e.preventDefault();
    dropZone.classList.add("drop-zone--over");
  });

  // Drag leave
  dropZone.addEventListener("dragleave", (e) => {
    e.preventDefault();
    dropZone.classList.remove("drop-zone--over");
  });

  // Drop file
  dropZone.addEventListener("drop", (e) => {
    e.preventDefault();
    dropZone.classList.remove("drop-zone--over");

    const files = e.dataTransfer.files;
    if (!files.length) return;

    const zipFiles = [...files].filter((f) =>
      f.name.toLowerCase().endsWith(".zip"),
    );
    if (!zipFiles.length) {
      prompt.innerHTML = `<span style="color:red">âŒ Hanya file .zip yang diperbolehkan</span>`;
      return;
    }

    showLoading(prompt);
    zipFiles.forEach(uploadFile);
  });

  // Cegah loop klik
  fileInput.addEventListener("click", (e) => e.stopPropagation());

  // Saat file dipilih manual
  fileInput.addEventListener("change", (e) => {
    const files = e.target.files;
    const zipFiles = [...files].filter((f) =>
      f.name.toLowerCase().endsWith(".zip"),
    );

    if (!zipFiles.length) {
      prompt.innerHTML = `<span style="color:red">âŒ Hanya file .zip yang diperbolehkan</span>`;
      return;
    }

    showLoading(prompt);
    zipFiles.forEach(uploadFile);
  });

  function showLoading(el) {
    el.innerHTML = `
      ${window.RTMLoader}<span>Uploading Template Kit...</span>`;
  }

  function uploadFile(file) {
    // Hapus semua event listener agar tidak trigger ulang
    dropZone.replaceWith(dropZone.cloneNode(true));

    const formData = new FormData();
    formData.append("action", "rtmkit_upload_template");
    formData.append("file", file);
    formData.append("nonce", rtmkit_ajax.nonce);

    fetch(rtmkit_ajax.ajax_url, {
      method: "POST",
      body: formData,
    })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          window.reactToast.success("Upload Template Has been successfully ", {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
          renderTemplates("installed");
        } else {
          prompt.innerHTML = `<span style="color:red">âŒ Upload gagal</span>`;
        }
      })
      .catch((err) => {
        prompt.innerHTML = `<span style="color:red">âŒ Terjadi kesalahan saat upload</span>`;
      });
  }
}

function deleteTemplate() {
  const deleteBtns = document.querySelectorAll(".delete-template");
  if (deleteBtns.length) {
    deleteBtns.forEach((btn) => {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        let currentHTMLBtn = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">Deleting...</span>`;
        btn.disabled = true;
        let templateID = btn.getAttribute("data-template");
        fetch(
          `${rtmkit_ajax.ajax_url}?action=rtmkit_delete_template&template=${templateID}&nonce=${rtmkit_ajax.nonce}`,
          {
            method: "GET",
          },
        )
          .then((res) => res.json())
          .then((response) => {
            if (response.success) {
              window.reactToast.success("Delete Template Successfully", {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
              renderTemplates("installed");
            } else {
              window.reactToast.error(response.data.message, {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
            }
          });
      });
    });
  }
}

function viewTemplateDetails() {
  const detailBtns = document.querySelectorAll(".view-template");
  const btnAction = document.querySelector(".action-button-container");

  if (detailBtns.length) {
    detailBtns.forEach((btn) => {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        btnAction.style.display = "flex";
        let templateID = btn.getAttribute("data-template");
        let url = new URL(window.location);
        url.searchParams.set("template", "installed");
        url.searchParams.set("installed_template", templateID);
        window.history.pushState({ installed_template: templateID }, "", url);
        renderTemplates("installed");
      });
    });
  }
}

function importTemplates() {
  const importBtns = document.querySelectorAll(".import-template");
  const importAllBtn = document.querySelector("#import-all-template");
  const importModalEl = document.getElementById("import-single");
  const importAllModalEl = document.getElementById("import-all");
  if (!importModalEl) return;
  if (!importAllModalEl) return;

  const importModal = new bootstrap.Modal(importModalEl, {
    keyboard: false,
    backdrop: "static",
  });

  const importAllModal = new bootstrap.Modal(importAllModalEl, {
    keyboard: false,
    backdrop: "static",
  });

  if (importBtns.length) {
    importBtns.forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        const template = btn.getAttribute("data-template");
        const templateName = btn.getAttribute("data-template-name");
        const path = btn.getAttribute("data-path");
        const imageUrl = btn.getAttribute("data-image-url");

        importModalEl.querySelector("#template-screenshot").src = imageUrl;
        const importBtn = importModalEl.querySelector("#start-import");
        const message = importModalEl.querySelector("#message");
        importBtn.setAttribute("data-template", template);
        importBtn.setAttribute("data-template-name", templateName);
        importBtn.setAttribute("data-path", path);

        importModal.show();
        importBtn.addEventListener("click", (e) => {
          message.style.setProperty("visibility", "visible");
          $importResult = importTemplate(e);
          $importResult.then((res) => {
            if (res) {
              importModal.hide();
              window.reactToast.success("Import Template Successfully", {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              });
              renderTemplates("installed");
            }
          });
        });
      });
    });
  }

  if (importAllBtn) {
    importAllBtn.onclick = (e) => {
      e.preventDefault();
      importAllModal.show();
      const importAllStartBtn =
        importAllModalEl.querySelector("#start-import-all");
      const importType = importAllModalEl.querySelector("#import-type").value;
      const importAsPage =
        importAllModalEl.querySelector("#import-as-page")?.checked ?? false;
      importAllStartBtn.onclick = async (e) => {
        e.preventDefault();
        const message = importAllModalEl.querySelector("#message");

        message.style.setProperty("visibility", "visible");

        const thisBtn = e.currentTarget;

        const closeBtn = e.currentTarget
          .closest(".modal")
          .querySelector('[data-bs-dismiss="modal"]');
        closeBtn.disabled = true;

        const importType = importAllModalEl.querySelector("#import-type").value;
        const importAsPage =
          importAllModalEl.querySelector("#import-as-page")?.checked ?? false;
        // Toggle-nya "Import With Image": ON = gambar ikut diimport.
        const importWithoutImages = !importAllModalEl.querySelector(
          "#import-with-images",
        ).checked;

        const allTemplates = Array.from(
          document.querySelectorAll("[data-template][data-path]"),
        );

        let filteredTemplates = [];
        switch (importType) {
          case "all":
            filteredTemplates = allTemplates;
            break;

          case "content":
            // buang global style
            filteredTemplates = allTemplates.filter(
              (el) => el.dataset.templateType !== "global",
            );
            break;

          case "global-only":
            // hanya global style
            filteredTemplates = allTemplates.filter(
              (el) => el.dataset.templateType === "global",
            );
            break;

          default:
            undefined;
            return;
        }

        let total = filteredTemplates.length;
        let index = 0;

        for (const el of filteredTemplates) {
          index++;

          const template = el.dataset.template;
          const path = el.dataset.path;
          const templateName = el.dataset.templateName;
          const steps = ["init", "validate", "import", "metadata", "finish"];

          let progress = Math.round((index / total) * 100);

          thisBtn.classList.add("importing");
          thisBtn.style.setProperty("--progress", `${progress}%`);
          thisBtn.innerHTML = `
    <span class="spinner-border spinner-border-sm"></span>
    <span>${index} / ${total} Importing</span>
  `;

          let jsonData = null;
          let templateId = null;

          for (const step of steps) {
            const formData = new FormData();
            formData.append("action", "rtmkit_import_template");
            formData.append("step", step);
            formData.append("template", template);
            formData.append("template_name", templateName);
            formData.append("path", path);
            formData.append("import_as_page", importAsPage ? "1" : "0");
            formData.append(
              "import_without_images",
              importWithoutImages ? "1" : "0",
            );
            formData.append("nonce", rtmkit_ajax.nonce);

            if (jsonData) formData.append("json_data", jsonData);
            if (templateId) formData.append("template_id", templateId);

            // console.log(`ðŸš€ Running step: ${step}`);
            const controller = new AbortController();
            setTimeout(() => controller.abort(), 30000);
            const res = await fetch(rtmkit_ajax.ajax_url, {
              method: "POST",
              body: formData,
              signal: controller.signal,
            });

            const data = await res.json();

            if (!data.success) {
              throw new Error(`âŒ Error at ${step}: ${data.data}`);
            }

            if (data.data.json_data) jsonData = data.data.json_data;
            if (data.data.template_id) templateId = data.data.template_id;

            // console.log(`âœ… Step ${step} done`);

            if (data.data.done) break;

            await new Promise((r) => setTimeout(r, 1500));
          }
        }

        // console.log("ðŸŽ‰ All templates imported successfully");

        closeBtn.disabled = false;
        message.style.setProperty("visibility", "hidden");
        importAllModal.hide();
        window.reactToast.success("Import All Template Successfully", {
          position: "bottom-right",
          autoClose: 5000,
          className: "rtmkit-toast",
          theme: "dark",
        });
        renderTemplates("installed");
      };
    };
  }
}

async function importTemplate(e) {
  e.preventDefault();

  const thisBtn = e.currentTarget;
  const template = thisBtn.getAttribute("data-template");
  const templateName = thisBtn.getAttribute("data-template-name");
  const path = thisBtn.getAttribute("data-path");

  const importAsPage =
    document.getElementById("import-as-page")?.checked ?? false;
  // Dibaca dari modal tombol ini sendiri, karena modal Import All memakai id
  // yang sama. Toggle-nya "Import With Image": ON = gambar ikut diimport.
  const importWithoutImages = !thisBtn
    .closest(".modal")
    .querySelector("#import-with-images")?.checked;


  const closeBtn = e.currentTarget
    .closest(".modal")
    .querySelector('[data-bs-dismiss="modal"]');
  closeBtn.disabled = true;

  thisBtn.classList.add("importing");

  thisBtn.style.setProperty("--progress", `0%`);

  thisBtn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">0% Importing</span>`;

  const steps = ["init", "validate", "import", "metadata", "finish"];
  let jsonData = null;
  let templateId = null;

  for (const step of steps) {
    const formData = new FormData();
    formData.append("action", "rtmkit_import_template");
    formData.append("step", step);
    formData.append("template", template);
    formData.append("template_name", templateName);
    formData.append("path", path);
    formData.append("import_as_page", importAsPage ? "1" : "0");
    formData.append("import_without_images", importWithoutImages ? "1" : "0");
    formData.append("nonce", rtmkit_ajax.nonce);
    if (jsonData) formData.append("json_data", jsonData);
    if (templateId) formData.append("template_id", templateId);


    const res = await fetch(rtmkit_ajax.ajax_url, {
      method: "POST",
      body: formData,
    });

    const data = await res.json();

    thisBtn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">${data.data.progress}% Importing</span>`;
    // thisBtn.style.setProperty("--progress", `0%`);
    thisBtn.style.setProperty("--progress", `${data.data.progress}%`);

    // Jika gagal, hentikan proses
    if (!data.success) {
      alert(`âŒ Error at ${step}: ${data.data}`);
      window.reactToast.error(`Error at ${step}: ${data.data}`, {
        position: "bottom-right",
        autoClose: 5000,
        className: "rtmkit-toast",
        theme: "dark",
      });
      return false;
    }

    // Update data antar-step
    if (data.data.json_data) jsonData = data.data.json_data;
    if (data.data.template_id) templateId = data.data.template_id;

    // Tampilkan progress log di console atau progress bar UI

    if (data.data.done) {
      thisBtn.innerHTML = `Import Completed`;
      thisBtn.style.setProperty("--progress", `100%`);
      return true;
      // break;
    }

    // jeda antar step biar lebih aman di server (optional)
    await new Promise((r) => setTimeout(r, 300));
  }
}

function deleteInstalledTemplate() {
  const deleteBtn = document.querySelectorAll(".delete-installed-template");
  const deleteAllBtn = document.getElementById("delete-all-installed-template");

  if (deleteBtn.length) {
    deleteBtn.forEach((btn) => {
      btn.onclick = (e) => {
        e.preventDefault();
        thisBtn = e.currentTarget;
        const templateName = thisBtn.dataset.templateName;

        if (
          confirm(
            `Are you sure you want to permanently delete the ${templateName} Template ?`,
          )
        ) {
          thisBtn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">Deleting...</span>`;

          thisBtn.disabled = true;

          const templateID = thisBtn.dataset.itemTemplate;
          const template = thisBtn.dataset.template;
          fetch(rtmkit_ajax.ajax_url, {
            method: "POST",
            body: new URLSearchParams({
              action: "rtmkit_delete_installed_template",
              template_id: templateID,
              template: template,
              nonce: rtmkit_ajax.nonce,
            }),
          })
            .then((res) => res.json())
            .then((res) => {
              if (res.success) {
                thisBtn.innerHTML = `<i class="far fa-trash-can"></i> Delete`;
                thisBtn.disabled = false;
                window.reactToast.success("Delete Template Successfully", {
                  position: "bottom-right",
                  autoClose: 5000,
                  className: "rtmkit-toast",
                  theme: "dark",
                });
                renderTemplates("installed");
              }
            });
        }
      };
    });
  }

  if (deleteAllBtn) {
    deleteAllBtn.onclick = async (e) => {
      e.preventDefault();
      const thisBtn = e.currentTarget;

      let currentHTMLBtn = thisBtn.innerHTML;
      if (
        confirm(
          "Are you sure you want to permanently delete all the template ?",
        )
      ) {
        const toDelete = document.querySelectorAll(
          ".delete-installed-template",
        );

        if (toDelete.length) {
          const total = toDelete.length;
          let index = 0;
          thisBtn.disabled = true;

          for (const el of toDelete) {
            const template = el.dataset.template;
            const templateID = el.dataset.itemTemplate;

            await fetch(rtmkit_ajax.ajax_url, {
              method: "POST",
              body: new URLSearchParams({
                action: "rtmkit_delete_installed_template",
                template_id: templateID,
                template: template,
                nonce: rtmkit_ajax.nonce,
              }),
            });

            index++;
            const progress = Math.round((index / total) * 100);
            thisBtn.classList.add("loading");
            thisBtn.style.setProperty("--progress", `${progress}%`);
            thisBtn.innerHTML = `
      <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
      <span role="status">${index} / ${total} Deleting...</span>
    `;
          }

          thisBtn.innerHTML = currentHTMLBtn;
          thisBtn.disabled = false;
          thisBtn.classList.remove("loading");
          window.reactToast.success(
            "Delete All Installed Template Successfully",
            {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            },
          );
          renderTemplates("installed");
        } else {
          window.reactToast.error(
            "There are no installed templates to delete.",
            {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            },
          );
        }
      }
    };
  }
}

function paginationTemplates() {
  const paginationLinks = document.querySelectorAll(".pagination .page-link");
  if (paginationLinks.length) {
    paginationLinks.forEach((link) => {
      link.addEventListener("click", function (e) {
        e.preventDefault();
        let paged = link.getAttribute("data-paged");
        const url = new URL(window.location);
        url.searchParams.set("paged", paged);
        window.history.pushState({ paged: paged }, "", url);
        const urlParams = new URLSearchParams(window.location.search);
        let template = urlParams.get("template") ?? "all";
        renderTemplates(template);
      });
    });
  }

  let autoPagination = document.querySelector(".rtmkit-auto-pagination");
  if (!autoPagination || autoPagination.dataset.bound === "true") return;

  autoPagination.dataset.bound = "true";

  let observer = null;

  const setLoadingState = (isLoading) => {
    autoPagination.dataset.loading = isLoading ? "true" : "false";
    autoPagination.classList.toggle("is-loading", isLoading);
  };

  const loadMore = async () => {
    if (
      !autoPagination.dataset.hasMore ||
      autoPagination.dataset.hasMore === "0"
    )
      return;
    if (autoPagination.dataset.loading === "true") return;

    const currentPage = Number(autoPagination.dataset.currentPage || 1);
    const urlParams = new URLSearchParams(window.location.search);
    const template = urlParams.get("template") ?? "templatekits";

    setLoadingState(true);

    urlParams.set("action", "rtmkit_render_templates");
    urlParams.set("nonce", rtmkit_ajax.nonce);
    urlParams.set("template", template);
    urlParams.set("paged", String(currentPage + 1));

    try {
      const res = await fetch(rtmkit_ajax.ajax_url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: urlParams.toString(),
      });
      const json = await res.json();

      if (!json.success) {
        throw new Error(json.data || "Failed to load more templates");
      }

      const parser = new DOMParser();
      const doc = parser.parseFromString(json.data, "text/html");
      const nextRow = doc.querySelector(".row");
      const currentRow = document.querySelector("#template_container .row");

      if (currentRow && nextRow) {
        currentRow.insertAdjacentHTML("beforeend", nextRow.innerHTML);
      } else {
        const container = document.getElementById("template_container");
        if (container) {
          container.innerHTML = json.data;

          // Elemen lama sudah hilang karena innerHTML diganti total,
          // perlu re-query dan re-observe elemen yang baru.
          if (observer) observer.disconnect();
          const newAutoPagination = document.querySelector(
            ".rtmkit-auto-pagination",
          );
          if (newAutoPagination) {
            autoPagination = newAutoPagination;
            autoPagination.dataset.bound = "true";
            observeAutoPagination();
          }
        }
      }

      const nextMeta = doc.querySelector(".rtmkit-auto-pagination");
      if (nextMeta) {
        autoPagination.dataset.currentPage =
          nextMeta.dataset.currentPage || String(currentPage + 1);
        autoPagination.dataset.hasMore = nextMeta.dataset.hasMore || "0";
      } else {
        autoPagination.dataset.hasMore = "0";
      }

      autoPagination.classList.toggle(
        "d-none",
        autoPagination.dataset.hasMore !== "1",
      );

      const url = new URL(window.location);
      url.searchParams.set("paged", String(currentPage + 1));
      window.history.pushState({ paged: String(currentPage + 1) }, "", url);

      // Kalau masih ada halaman berikutnya, cek ulang apakah elemen
      // masih terlihat di viewport (mis. konten baru pendek, elemen
      // langsung masuk viewport lagi) supaya auto-load berlanjut.
      if (autoPagination.dataset.hasMore === "1" && observer) {
        observer.unobserve(autoPagination);
        observer.observe(autoPagination);
      }
    } catch (error) {
    } finally {
      setLoadingState(false);
    }
  };

  const templateContainer = document.getElementById("template_container");
  if (!templateContainer) return;

  const observeAutoPagination = () => {
    if (autoPagination.classList.contains("d-none")) return;

    observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            loadMore();
          }
        });
      },
      {
        root: null,
        rootMargin: "0px",
        threshold: 0.1, // trigger saat 10% elemen sudah terlihat
      },
    );
    observer.observe(autoPagination);
  };

  observeAutoPagination();
}

function installRequiredPlugin() {
  const installBtns = document.querySelectorAll(".btn-install-requirements");

  if (!installBtns.length) return;

  installBtns.forEach((btn) => {
    btn.addEventListener("click", function handler(e) {
      e.preventDefault();

      let missingPlugins = btn.getAttribute("data-missing");

      try {
        missingPlugins = JSON.parse(missingPlugins);
      } catch {
        alert("Invalid plugin data.");
        return;
      }

      if (!Array.isArray(missingPlugins) || missingPlugins.length === 0) {
        alert("No plugins to install.");
        return;
      }

      btn.disabled = true;

      const total = missingPlugins.length;

      function installPlugin(index) {
        if (index >= total) {
          window.reactToast.success(
            "All Required plugins installed successfully.",
            {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            },
          );

          btn.closest(".alert").remove();
          return;
        }

        btn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">Installing...</span>`;

        const formData = new FormData();
        formData.append("action", "rtmkit_install_requirements");
        formData.append("plugin", missingPlugins[index].file);
        formData.append("nonce", rtmkit_ajax.nonce);

        fetch(rtmkit_ajax.ajax_url, {
          method: "POST",
          body: formData,
          credentials: "same-origin",
        })
          .then(() => {
            installPlugin(index + 1);
          })
          .catch(() => {
            installPlugin(index + 1);
          });
      }

      installPlugin(0);
    });
  });
}

function settings() {
  save_global_settings();
}

function save_global_settings() {
  const saveGlobalSiteBtn = document.getElementById("save-global-site");
  if (saveGlobalSiteBtn) {
    saveGlobalSiteBtn.addEventListener("click", function (e) {
      e.preventDefault();
      const thisBtn = this;
      thisBtn.disabled = true;
      thisBtn.querySelector("span").innerText = " Saving...";
      thisBtn.classList.add("loading");
      const idKit = document.getElementById("global-kit-style").value;
      fetch(rtmkit_ajax.ajax_url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
          action: "rtmkit_set_global_site",
          nonce: rtmkit_ajax.nonce,
          idKit: idKit,
        }),
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            window.reactToast.success(data.data, {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
          } else {
            window.reactToast.error(data.data, {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
          }
          thisBtn.disabled = false;
          thisBtn.querySelector("span").innerText = " Save Changes";
          thisBtn.classList.remove("loading");
        });
    });
  }
}

function submission() {
  renderSubmission();
  // installRTMForm();
}

function renderSubmission() {
  const urlSearchParams = new URLSearchParams(window.location.search);
  urlSearchParams.set("action", "rtmkit_get_submission_content");
  urlSearchParams.set("nonce", rtmkit_ajax.nonce);

  const submissionContainer = document.getElementById("submission");
  const loading = `<div class="d-flex justify-content-center align-items-center" style="min-height:20rem">${window.RTMLoader}</>`;

  if (submissionContainer) {
    submissionContainer.innerHTML = loading;

    fetch(rtmkit_ajax.ajax_url, {
      method: "POST",
      body: urlSearchParams,
    })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          submissionContainer.innerHTML = res.data;
          entriesDetail();
          installRTMForm();
        }
      });
  }
}

function installRTMForm() {
  // console.log("Setting up RTMForm installation...");
  const installBtn = document.getElementById("install-rtmform");
  if (installBtn) {
    installBtn.onclick = (e) => {
      // e.preventDefault();
      const thisBtn = e.currentTarget;
      let action = thisBtn.dataset.action;
      thisBtn.classList.add("loading");
      thisBtn.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span role="status">${action}...</span>`;
      thisBtn.disabled = true;
      // console.log("Installing RTMForm...");
    };
  }
}

function entriesDetail() {
  const url = new URL(window.location);

  if (url.searchParams.has("entries_id")) {
    const backBtn = document.getElementById("back-to-submission");

    if (backBtn) {
      backBtn.onclick = (e) => {
        e.preventDefault();
        url.searchParams.delete("entries_id");
        window.history.pushState({}, "", url);
        renderSubmission();
      };
    }
  } else {
    const detailBtns = document.querySelectorAll("[data-entries-detail]");

    const statusBtn = document.querySelectorAll("[data-status]");

    if (detailBtns.length) {
      detailBtns.forEach((btn) => {
        btn.onclick = (e) => {
          e.preventDefault();
          let entriID = e.currentTarget.dataset.entriesDetail;

          if (url.searchParams.has("rform_id")) {
            url.searchParams.delete("rform_id");
          }
          url.searchParams.set("entries_id", entriID);

          window.history.pushState({}, "", url);

          renderSubmission();
        };
      });
    }

    if (statusBtn.length) {
      statusBtn.forEach((btn) => {
        btn.onclick = (e) => {
          e.preventDefault();
          let status = e.currentTarget.dataset.status;
          if (status !== url.searchParams.get("status")) {
            url.searchParams.set("status", status);
            window.history.pushState({}, "", url);
            renderSubmission();
          }
        };
      });
    }
  }
}

function updates() {
  render_update_content();
}

function render_update_content() {
  const updateContainer = document.getElementById("update-content");

  if (updateContainer) {
    const loading = `<div class="d-flex justify-content-center align-items-center" style="min-height:20rem">${window.RTMLoader}</>`;

    updateContainer.innerHTML = loading;

    fetch(rtmkit_ajax.ajax_url, {
      method: "POST",
      body: new URLSearchParams({
        action: "rtmkit_get_update_content",
        nonce: rtmkit_ajax.nonce,
      }),
    })
      .then((res) => res.json())
      .then((res) => {
        if (res.success) {
          updateContainer.innerHTML = res.data;
          update_plugin();
          reinstall_plugin();
          update_addons_plugin();
          filterVersionControl();
        }
      });
  }
}

/**
 * Tombol Clear Cache di Welcome: hapus & optimalkan cache (CacheDebugger::clear_all_cache).
 * Dashboard dimuat lewat AJAX, jadi event ditangani lewat delegasi.
 */
document.addEventListener("click", async (e) => {
  const btn = e.target.closest("#rtmkit-clear-cache");
  if (!btn || btn.disabled) return;

  const label = btn.querySelector("span");
  const oldText = label.textContent;
  btn.disabled = true;
  label.textContent = "Clearing...";

  const toastOptions = { position: "bottom-right", autoClose: 5000, className: "rtmkit-toast", theme: "dark" };

  try {
    const res = await fetch(rtmkit_ajax.ajax_url, {
      method: "POST",
      body: new URLSearchParams({ action: "rtmkit_cache_clear", nonce: rtmkit_ajax.nonce }),
    }).then((r) => r.json());

    if (res.success) {
      window.reactToast.success(res.data?.message || "Cache cleared and optimized.", toastOptions);
    } else {
      window.reactToast.error(res.data?.message || "Clearing cache failed.", toastOptions);
    }
  } catch (err) {
    window.reactToast.error("Clearing cache failed.", toastOptions);
  }

  btn.disabled = false;
  label.textContent = oldText;
});

/**
 * Filter kartu Version Control: pencarian dan status di header berlaku untuk
 * semua kartu, tab hanya ada di bagian Addon Updates. Kontennya dimuat lewat
 * AJAX, jadi event ditangani lewat delegasi.
 */
function filterVersionControl() {
  const container = document.getElementById("update-content");
  if (!container) return;

  const query = (document.getElementById("vc-search")?.value || "").trim().toLowerCase();
  const status = document.getElementById("vc-status")?.value || "all";

  container.querySelectorAll(":scope > .card").forEach((section) => {
    const tab = section.querySelector(".vc-tab.active")?.dataset.vcTab || "all";
    let visible = 0;

    section.querySelectorAll(".vc-item").forEach((item) => {
      const itemStatus = item.dataset.status;
      const matchTab =
        tab === "all" ||
        (tab === "update" && itemStatus === "update") ||
        (tab === "installed" && item.dataset.installed === "1") ||
        (tab === "not-installed" && item.dataset.installed === "0");
      const show =
        matchTab &&
        (status === "all" || itemStatus === status) &&
        item.dataset.name.includes(query);

      item.hidden = !show;
      visible += show;
    });

    const empty = section.querySelector(".vc-empty");
    if (empty) empty.hidden = visible > 0;
  });
}

document.addEventListener("input", (e) => {
  if (e.target.id === "vc-search") filterVersionControl();
});

document.addEventListener("change", (e) => {
  if (e.target.id === "vc-status") filterVersionControl();
});

document.addEventListener("click", (e) => {
  const tab = e.target.closest(".vc-tab");
  if (!tab) return;

  tab.parentElement.querySelectorAll(".vc-tab").forEach((el) => el.classList.toggle("active", el === tab));
  filterVersionControl();
});

function update_plugin() {
  const updateBtns = document.querySelectorAll(".btn-update-plugin");
  if (updateBtns.length) {
    updateBtns.forEach((btn) => {
      btn.onclick = (e) => {
        e.preventDefault();
        const thisBtn = e.currentTarget;
        const plugin = thisBtn.dataset.plugin;
        const pluginName = thisBtn.dataset.pluginName;
        const pluginVersion = thisBtn.dataset.pluginVersion;
        if (
          confirm(
            `Do you want to proceed with updating the ${pluginName} to version ${pluginVersion} ?`,
          )
        ) {
          thisBtn.classList.add("loading");
          thisBtn.querySelector("span").innerHTML = "Updating...";
          thisBtn.disabled = true;

          fetch(rtmkit_ajax.ajax_url, {
            method: "POST",
            body: new URLSearchParams({
              action: "rtmkit_update_plugin",
              plugin: plugin,
              nonce: rtmkit_ajax.nonce,
            }),
          })
            .then((res) => res.json())
            .then((res) => {
              if (res.success) {
                window.location.reload();
              }
            });
        }
      };
    });
  }
}

function reinstall_plugin() {
  const reinstallBtns = document.querySelectorAll(".btn-reinstall-plugin");

  if (reinstallBtns.length) {
    reinstallBtns.forEach((btn) => {
      btn.onclick = (e) => {
        e.preventDefault();
        const thisBtn = e.currentTarget;
        const container = thisBtn.closest("[data-rollback-plugin]");
        const plugin = container.dataset.rollbackPlugin;
        const pluginName = container.dataset.pluginName;
        let version = container.querySelector("select[name=versions]").value;

        if (
          confirm(
            `Do You Want to procced with reinstall the ${pluginName} to version ${version} ?`,
          )
        ) {
          thisBtn.classList.add("loading");
          thisBtn.querySelector("span").innerHTML = "ReInstalling...";
          thisBtn.disabled = true;
          fetch(rtmkit_ajax.ajax_url, {
            method: "POST",
            body: new URLSearchParams({
              action: "rtmkit_rollback_plugin",
              plugin: plugin,
              version: version,
              nonce: rtmkit_ajax.nonce,
            }),
          })
            .then((res) => res.json())
            .then((res) => {
              if (res.success) {
                window.location.reload();
              }
            });
        }
      };
    });
  }
}

function update_addons_plugin() {
  const updateBtns = document.querySelectorAll(".btn-addon-update");
  const rollbackBtns = document.querySelectorAll(".btn-addon-rollback");
  const syncBtn = document.querySelector(".btn-sync-addon-releases");

  updateBtns.forEach((btn) => {
    btn.onclick = (e) => {
      e.preventDefault();
      const thisBtn = e.currentTarget;
      const addon = thisBtn.dataset.addon;
      const addonName = thisBtn.dataset.addonName;
      const container = thisBtn.closest(".card");
      const select = container
        ? container.querySelector(".addon-release-select")
        : null;
      const version = select ? select.value : thisBtn.dataset.addonVersion;

      if (confirm(`Update ${addonName} to version ${version} ?`)) {
        thisBtn.disabled = true;
        const oldText = thisBtn.innerHTML;
        thisBtn.innerHTML = "Updating...";
        fetch(rtmkit_ajax.ajax_url, {
          method: "POST",
          body: new URLSearchParams({
            action: "rtmkit_addon_update",
            addon: addon,
            version: version,
            nonce: rtmkit_ajax.nonce,
          }),
        })
          .then((res) => res.json())
          .then((res) => {
            if (res.success) {
              window.reactToast.success(
                res.data?.message || "Addon updated successfully.",
                {
                  position: "bottom-right",
                  autoClose: 5000,
                  className: "rtmkit-toast",
                  theme: "dark",
                },
              );
              window.location.reload();
            } else {
              window.reactToast.error(
                res.data?.message || "Addon update failed.",
                {
                  position: "bottom-right",
                  autoClose: 5000,
                  className: "rtmkit-toast",
                  theme: "dark",
                },
              );
              thisBtn.disabled = false;
              thisBtn.innerHTML = oldText;
            }
          })
          .catch(() => {
            window.reactToast.error("Addon update failed.", {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
            thisBtn.disabled = false;
            thisBtn.innerHTML = oldText;
          });
      }
    };
  });

  rollbackBtns.forEach((btn) => {
    btn.onclick = (e) => {
      e.preventDefault();
      const thisBtn = e.currentTarget;
      const addon = thisBtn.dataset.addon;
      const addonName = thisBtn.dataset.addonName;
      const container = thisBtn.closest(".card");
      const select = container
        ? container.querySelector(".addon-release-select")
        : null;
      const version = select ? select.value : "latest";

      if (confirm(`Rollback ${addonName} to version ${version} ?`)) {
        thisBtn.disabled = true;
        const oldText = thisBtn.innerHTML;
        thisBtn.innerHTML = "Rolling back...";
        fetch(rtmkit_ajax.ajax_url, {
          method: "POST",
          body: new URLSearchParams({
            action: "rtmkit_addon_rollback",
            addon: addon,
            version: version,
            nonce: rtmkit_ajax.nonce,
          }),
        })
          .then((res) => res.json())
          .then((res) => {
            if (res.success) {
              window.reactToast.success(
                res.data?.message || "Addon rolled back successfully.",
                {
                  position: "bottom-right",
                  autoClose: 5000,
                  className: "rtmkit-toast",
                  theme: "dark",
                },
              );
              window.location.reload();
            } else {
              window.reactToast.error(
                res.data?.message || "Addon rollback failed.",
                {
                  position: "bottom-right",
                  autoClose: 5000,
                  className: "rtmkit-toast",
                  theme: "dark",
                },
              );
              thisBtn.disabled = false;
              thisBtn.innerHTML = oldText;
            }
          })
          .catch(() => {
            window.reactToast.error("Addon rollback failed.", {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
            thisBtn.disabled = false;
            thisBtn.innerHTML = oldText;
          });
      }
    };
  });

  if (syncBtn) {
    syncBtn.onclick = (e) => {
      e.preventDefault();
      const oldText = syncBtn.innerHTML;
      syncBtn.disabled = true;
      syncBtn.innerHTML = "Checking...";

      fetch(rtmkit_ajax.ajax_url, {
        method: "POST",
        body: new URLSearchParams({
          action: "rtmkit_sync_addon_releases",
          nonce: rtmkit_ajax.nonce,
        }),
      })
        .then((res) => res.json())
        .then((res) => {
          if (res.success) {
            window.reactToast.success(
              res.data?.message || "Addon releases refreshed.",
              {
                position: "bottom-right",
                autoClose: 5000,
                className: "rtmkit-toast",
                theme: "dark",
              },
            );
            window.location.reload();
          } else {
            window.reactToast.error(res.data?.message || "Sync failed.", {
              position: "bottom-right",
              autoClose: 5000,
              className: "rtmkit-toast",
              theme: "dark",
            });
            syncBtn.disabled = false;
            syncBtn.innerHTML = oldText;
          }
        })
        .catch(() => {
          window.reactToast.error("Sync failed.", {
            position: "bottom-right",
            autoClose: 5000,
            className: "rtmkit-toast",
            theme: "dark",
          });
          syncBtn.disabled = false;
          syncBtn.innerHTML = oldText;
        });
    };
  }
}

/**
 * Halaman builder (item menu dengan 'themebuilder_scope', mis. Blog Builder)
 * memakai view Theme Builder yang sama, tetapi aplikasi panel hanya
 * menginisialisasi view itu untuk path "themebuilder". Di sini halaman builder
 * dikenali dari atribut data-themebuilder-scope lalu diinisialisasi sendiri.
 */
(function () {
  const initScopedThemebuilder = () => {
    if (!themebuilderScopeTypes().length) return;

    ThemebuilderTabs();
    addThemebuilder();
  };

  const watch = () => {
    const root = document.getElementById("rtmkit-root");
    if (!root) return;

    new MutationObserver(initScopedThemebuilder).observe(root, {
      childList: true,
      subtree: true,
    });
    initScopedThemebuilder();
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", watch);
  } else {
    watch();
  }
})();

/**
 * Field tambahan per tipe template (filter rtmkit_themebuilder_fields) di modal
 * Add / Edit Theme Builder: hanya tampil saat Type yang dipilih termasuk
 * data-types field tersebut.
 */
function syncThemebuilderExtraFields(container) {
  if (!container) return;

  const select = container.querySelector(".select-type");
  const type = select ? select.value : "";

  container.querySelectorAll(".rtm-tb-extra-field").forEach((field) => {
    const types = (field.dataset.types || "").split(",");
    field.hidden = !types.includes(type);
  });
}

/**
 * Carousel Recommended Themes di Dashboard. View dashboard disisipkan ke
 * #rtmkit-root setelah load, jadi semua event ditangani lewat delegasi. Track
 * memakai scroll-snap, sehingga swipe di layar sentuh sudah jalan dari scroll
 * native; tombol dan drag mouse menggeser satu slide.
 */
const themeCarousel = {
  // Di RTL scrollLeft bernilai negatif, jadi posisi dihitung dari nilai absolutnya.
  sign: (track) => (getComputedStyle(track).direction === "rtl" ? -1 : 1),
  step: (track) => {
    const [first, second] = track.children;
    return second ? Math.abs(second.offsetLeft - first.offsetLeft) : track.clientWidth;
  },
  index: (track, scrollLeft = track.scrollLeft) =>
    Math.round(Math.abs(scrollLeft) / themeCarousel.step(track)),
  goTo: (track, index) => {
    track.scrollTo({ left: index * themeCarousel.step(track) * themeCarousel.sign(track) });
  },
};

document.addEventListener("click", (e) => {
  const nav = e.target.closest(".theme-carousel-nav");
  if (!nav) return;

  const track = nav.closest(".card")?.querySelector(".theme-carousel__track");
  if (!track) return;

  const count = track.children.length;
  const next = themeCarousel.index(track) + Number(nav.dataset.direction);

  // Berputar di ujung.
  themeCarousel.goTo(track, (next + count) % count);
});

let themeCarouselDrag = null;
let themeCarouselDragged = false;

document.addEventListener("pointerdown", (e) => {
  themeCarouselDragged = false;
  if (e.pointerType !== "mouse" || e.button !== 0) return;

  const track = e.target.closest(".theme-carousel__track");
  if (!track) return;

  themeCarouselDrag = { track, startX: e.clientX, startScroll: track.scrollLeft };
  // Snap dan smooth scroll dimatikan selama drag supaya track mengikuti kursor.
  track.classList.add("is-dragging");
});

document.addEventListener("pointermove", (e) => {
  if (!themeCarouselDrag) return;

  const { track, startX, startScroll } = themeCarouselDrag;
  track.scrollLeft = startScroll - (e.clientX - startX);
});

const endThemeCarouselDrag = (e) => {
  if (!themeCarouselDrag) return;

  const { track, startX, startScroll } = themeCarouselDrag;
  themeCarouselDrag = null;
  track.classList.remove("is-dragging");

  // Slide berupa link; drag tidak boleh ikut membuka tema.
  themeCarouselDragged = Math.abs(startX - e.clientX) > 5;

  // Geser ke kiri (LTR) = slide berikutnya; di RTL kebalikannya.
  const delta = (startX - e.clientX) * themeCarousel.sign(track);
  const start = themeCarousel.index(track, startScroll);
  let target = start;

  if (delta > 40) target = start + 1;
  if (delta < -40) target = start - 1;

  themeCarousel.goTo(track, Math.max(0, Math.min(track.children.length - 1, target)));
};

document.addEventListener("pointerup", endThemeCarouselDrag);
document.addEventListener("pointercancel", endThemeCarouselDrag);

document.addEventListener("click", (e) => {
  if (!themeCarouselDragged || !e.target.closest(".theme-carousel__item")) return;

  themeCarouselDragged = false;
  e.preventDefault();
});

// Autoscroll: maju satu slide tiap 5 detik, berhenti selama kursor ada di card
// (termasuk tombol navigasi) atau tab tidak aktif.
setInterval(() => {
  if (document.hidden) return;

  document.querySelectorAll(".theme-carousel__track").forEach((track) => {
    const count = track.children.length;
    if (count < 2 || track.closest(".card")?.matches(":hover")) return;

    themeCarousel.goTo(track, (themeCarousel.index(track) + 1) % count);
  });
}, 5000);

document.addEventListener("change", (e) => {
  if (e.target.matches(".themebuilder-forms .select-type")) {
    syncThemebuilderExtraFields(
      e.target.closest(".modal") || e.target.closest("form"),
    );
  }
});

// Handler "shown" milik modal (yang mengisi Type) berjalan lebih dulu; event ini
// menggelembung ke document setelahnya.
document.addEventListener("shown.bs.modal", (e) => {
  syncThemebuilderExtraFields(e.target);
});

// Tombol copy di bar URL/token halaman MCP. Clipboard API hanya ada di konteks
// aman (https/localhost), jadi situs http memakai textarea + execCommand.
document.addEventListener("click", async (e) => {
  const btn = e.target.closest(".rtm-mcp__copy-btn");
  if (!btn) return;

  const text = btn.dataset.copy || "";

  try {
    await navigator.clipboard.writeText(text);
  } catch (err) {
    const area = document.createElement("textarea");
    area.value = text;
    area.style.position = "fixed";
    area.style.opacity = "0";
    document.body.appendChild(area);
    area.select();
    document.execCommand("copy");
    area.remove();
  }

  const icon = btn.querySelector("i");
  btn.classList.add("is-copied");
  icon.className = "rtmicon rtmicon-clipboard-check";
  btn.title = "Copied!";

  clearTimeout(btn._copyTimer);
  btn._copyTimer = setTimeout(() => {
    btn.classList.remove("is-copied");
    icon.className = "rtmicon rtmicon-clipboard";
    btn.title = "Copy";
  }, 1500);
});

document.addEventListener("hidden.bs.modal", (e) => {
  e.target.querySelectorAll(".rtm-tb-extra-field input").forEach((input) => {
    input.value = "";
  });
});
