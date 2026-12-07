// Category image selection uses the same limits as the server-side upload handler.
(function () {
    "use strict";

    function bindCategoryImages() {
        document.querySelectorAll("[data-category-image-editor]").forEach(function (editor) {
            const input = editor.querySelector("[data-category-image-input]");
            const preview = editor.querySelector("[data-category-image-preview]");
            if (!input || !preview || input.dataset.previewBound) return;
            input.dataset.previewBound = "1";

            const originalSource = preview.getAttribute("src");
            let previewUrl = null;

            function clearPreview() {
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = null;
                preview.src = originalSource;
            }

            input.addEventListener("change", function () {
                clearPreview();
                const file = input.files && input.files[0];
                if (!file) return;

                if (file.size > 5 * 1024 * 1024 || file.size === 0 ||
                    !["image/jpeg", "image/png", "image/webp"].includes(file.type) ||
                    !/\.(jpe?g|png|webp)$/i.test(file.name)) {
                    input.value = "";
                    window.alert("Please choose a JPG, PNG or WebP image no larger than 5 MB.");
                    return;
                }

                previewUrl = URL.createObjectURL(file);
                preview.src = previewUrl;
            });

            if (input.form) input.form.addEventListener("reset", clearPreview);
        });
    }
    bindCategoryImages();
    document.addEventListener("admin:catalog-editor-loaded", bindCategoryImages);
})();

// Keep an explicitly sold-out product at zero stock in both editor modes.
(function () {
    "use strict";

    function bindProductStock() {
        document.querySelectorAll("[data-product-form]").forEach(function (form) {
            if (form.dataset.stockBound) return;
            const stock = form.querySelector('[name="product_stock"]');
            const status = form.querySelector('[name="product_status"]');
            if (!stock || !status) return;
            form.dataset.stockBound = "1";

            function synchronizeStock() {
                const soldOut = status.value === "Out of Stock";
                if (soldOut) stock.value = "0";
                stock.readOnly = soldOut;
            }

            status.addEventListener("change", synchronizeStock);
            form.addEventListener("submit", synchronizeStock);
            synchronizeStock();
        });
    }
    bindProductStock();
    document.addEventListener("admin:catalog-editor-loaded", bindProductStock);
})();

// Visibility controls only reveal their own change-password field.
(function () {
    "use strict";
    document.querySelectorAll("[data-admin-password-toggle]").forEach(function (button) {
        const input = document.getElementById(button.getAttribute("aria-controls"));
        if (!input) return;
        button.hidden = false;
        button.addEventListener("click", function () {
            const visible = input.type === "password";
            input.type = visible ? "text" : "password";
            button.classList.toggle("is-visible", visible);
            button.setAttribute("aria-label", visible ? "Hide password" : "Show password");
            button.setAttribute("aria-pressed", String(visible));
            input.focus({ preventScroll: true });
        });
    });
})();

// Only enhance the administrator sign-in password field on the login page.
(function () {
    "use strict";

    const form = document.querySelector("[data-admin-login-form]");
    if (!form) return;

    const password = form.querySelector("#admin_password");
    const toggle = form.querySelector("#admin-password-toggle");
    if (!password || !toggle) return;

    toggle.hidden = false;
    toggle.addEventListener("click", function () {
        const visible = password.type === "password";
        password.type = visible ? "text" : "password";
        toggle.classList.toggle("is-visible", visible);
        toggle.setAttribute("aria-label", visible ? "Hide password" : "Show password");
        toggle.setAttribute("aria-pressed", String(visible));
        password.focus({ preventScroll: true });
    });

    // Submit to the existing PHP handler, showing its error without reloading.
    if (!window.fetch || !window.FormData || !window.DOMParser) return;
    const root = form.closest(".admin-login-page");
    const panel = form.closest(".eo-auth-form-panel");
    const submit = form.querySelector('[name="adminloginbtn"]');
    if (!root || !panel || !submit) return;
    let pending = false;

    form.addEventListener("submit", async function (event) {
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (pending) return;

        const payload = new FormData(form);
        payload.set(submit.name, submit.value);
        const position = {left: scrollX, top: scrollY, panelTop: panel.scrollTop};
        const previousAnchor = root.style.overflowAnchor;
        pending = true;
        submit.disabled = true;
        form.inert = true;
        form.setAttribute("aria-busy", "true");
        root.style.overflowAnchor = "none";

        function showError(message) {
            let notice = form.parentElement.querySelector(".admin-login-feedback");
            if (!notice) {
                notice = document.createElement("p");
                notice.className = "form-message form-message-error admin-login-feedback";
                notice.setAttribute("role", "alert");
                form.before(notice);
            }
            notice.textContent = message;
        }

        try {
            const response = await fetch(form.action, {
                method: "POST", body: payload, credentials: "same-origin", cache: "no-store"
            });
            if (!response.ok) throw new Error("Sign-in response unavailable");
            if (response.redirected) {
                // Authentication and the destination remain controlled by PHP.
                location.assign(response.url);
                return;
            }
            const incoming = new DOMParser().parseFromString(await response.text(), "text/html");
            const notice = incoming.querySelector(".admin-login-feedback[role='alert']");
            if (!incoming.querySelector("[data-admin-login-form]") || !notice) throw new Error("Invalid sign-in response");
            showError(notice.textContent);
            const email = incoming.querySelector("#admin_email");
            if (email) form.querySelector("#admin_email").value = email.value;
        } catch (error) {
            showError("We couldn't confirm your sign-in. Please try again.");
        } finally {
            password.value = "";
            password.type = "password";
            toggle.classList.remove("is-visible");
            toggle.setAttribute("aria-label", "Show password");
            toggle.setAttribute("aria-pressed", "false");
            form.inert = false;
            form.removeAttribute("aria-busy");
            submit.disabled = false;
            pending = false;
            root.style.overflowAnchor = previousAnchor;
            panel.scrollTop = position.panelTop;
            if (scrollX !== position.left || scrollY !== position.top) {
                scrollTo({left: position.left, top: position.top, behavior: "instant"});
            }
        }
    });
})();

// One Reward dialog handles Add and Update while PHP owns validation and saving.
(function () {
    "use strict";
    const dialog = document.querySelector("[data-reward-dialog]");
    if (!dialog) return;
    const addButton = document.querySelector(".admin-reward-list-actions [data-reward-open]");
    let opener = addButton;
    let pending = null;
    let requestNumber = 0;
    let position = { left: scrollX, top: scrollY };

    function bindForm() {
        const form = dialog.querySelector("[data-reward-editor]");
        const product = form.querySelector('select[name="product_id"]');
        const preview = form.querySelector("[data-reward-preview]");
        function updatePreview() {
            if (!product) return;
            const option = product.selectedOptions[0];
            preview.hidden = !product.value;
            if (!product.value || !option) return;
            preview.querySelector("[data-reward-name]").textContent = option.dataset.name;
            preview.querySelector("[data-reward-description]").textContent = option.dataset.description;
            const photo = preview.querySelector("[data-reward-image]");
            photo.src = option.dataset.image;
            photo.alt = option.textContent;
        }
        if (product) product.addEventListener("change", updatePreview);
        const clear = form.querySelector("[data-reward-clear]");
        if (clear) clear.addEventListener("click", function () {
            form.reset();
            updatePreview();
        });
        updatePreview();
    }

    function showEditor() {
        position = { left: scrollX, top: scrollY };
        document.documentElement.classList.add("admin-reward-modal-open");
        dialog.showModal();
        const focus = dialog.querySelector("[data-reward-editor-error]") || dialog.querySelector('select[name="product_id"]') || dialog.querySelector('[name="reward_points"]');
        if (focus) focus.focus({ preventScroll: true });
    }

    async function openEditor(link) {
        if (!window.fetch || !window.DOMParser || !window.AbortController) {
            location.assign(link.href);
            return;
        }
        if (pending) pending.abort();
        const controller = new AbortController();
        pending = controller;
        const number = ++requestNumber;
        let fallback = link.href;
        link.setAttribute("aria-busy", "true");
        try {
            const response = await fetch(link.href, {
                credentials: "same-origin", cache: "no-store", signal: controller.signal
            });
            if (!response.ok) throw new Error("Reward editor unavailable");
            const incoming = new DOMParser().parseFromString(await response.text(), "text/html");
            const editor = incoming.querySelector("[data-reward-dialog]");
            if (!editor) {
                fallback = response.url;
                throw new Error("Reward editor response unavailable");
            }
            if (editor.dataset.startOpen !== "1") throw new Error("Reward no longer available");
            if (number !== requestNumber) return;
            dialog.innerHTML = editor.innerHTML;
            dialog.dataset.editorMode = editor.dataset.editorMode;
            bindForm();
            opener = link;
            showEditor();
        } catch (error) {
            if (error.name !== "AbortError" && number === requestNumber) location.assign(fallback);
        } finally {
            link.removeAttribute("aria-busy");
            if (pending === controller) pending = null;
        }
    }

    document.querySelectorAll("[data-reward-open]").forEach(function (link) {
        link.addEventListener("click", function (event) {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            openEditor(link);
        });
    });
    dialog.addEventListener("click", function (event) {
        if (event.target.closest("[data-reward-close]")) dialog.close();
    });
    dialog.addEventListener("keydown", function (event) {
        if (event.key !== "Tab" || event.ctrlKey || event.metaKey || event.altKey) return;
        const controls = Array.from(dialog.querySelectorAll('button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),a[href]')).filter(function (control) {
            return control.getClientRects().length > 0;
        });
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    dialog.addEventListener("close", function () {
        document.documentElement.classList.remove("admin-reward-modal-open");
        const url = new URL(location.href);
        if (url.searchParams.has("add") || url.searchParams.has("edit")) {
            url.searchParams.delete("add");
            url.searchParams.delete("edit");
            url.searchParams.delete("id");
            if (url.hash === "#reward-editor") url.hash = "";
            history.replaceState(history.state, "", url);
        }
        scrollTo({ left: position.left, top: position.top, behavior: "instant" });
        if (opener && opener.isConnected) opener.focus({ preventScroll: true });
    });
    document.querySelectorAll("[data-reward-delete]").forEach(function (deleteForm) {
        deleteForm.addEventListener("submit", function (event) {
            if (!confirm("Permanently delete this reward? This cannot be undone.")) event.preventDefault();
        });
    });
    bindForm();
    if (dialog.dataset.startOpen === "1") {
        if (dialog.dataset.editorMode === "update") {
            const id = dialog.querySelector('[name="reward_id"]').value;
            opener = Array.from(document.querySelectorAll("[data-reward-open]")).find(function (link) {
                return new URL(link.href).searchParams.get("id") === id;
            }) || addButton;
        }
        showEditor();
    }
})();

// Catalogue editors, staff account forms and customer details share one modal controller.
(function () {
    "use strict";
    const dialog = document.querySelector("[data-record-dialog]");
    if (!dialog) return;
    const addButton = document.querySelector(".admin-output-actions [data-record-open]");
    let opener = addButton;
    let pending = null;
    let requestNumber = 0;
    let position = { left: scrollX, top: scrollY };

    function bindForm() {
        // Existing image and stock handlers also initialize freshly loaded forms.
        document.dispatchEvent(new Event("admin:catalog-editor-loaded"));
    }
    function showEditor() {
        // The query opens the modal; remove its legacy anchor before the browser
        // can move focus away from the validation message after page load.
        if (location.hash === "#" + dialog.id) {
            const url = new URL(location.href);
            url.hash = "";
            history.replaceState(history.state, "", url);
        }
        position = { left: scrollX, top: scrollY };
        document.documentElement.classList.add("admin-record-modal-open");
        dialog.showModal();
        const field = dialog.querySelector("[data-record-error]") || dialog.querySelector("[data-record-autofocus]");
        if (field) field.focus({ preventScroll: true });
    }
    async function openEditor(link) {
        if (!window.fetch || !window.DOMParser || !window.AbortController) {
            location.assign(link.href);
            return;
        }
        if (pending) pending.abort();
        const controller = new AbortController();
        pending = controller;
        const number = ++requestNumber;
        let fallback = link.href;
        link.setAttribute("aria-busy", "true");
        try {
            const response = await fetch(link.href, { credentials: "same-origin", cache: "no-store", signal: controller.signal });
            if (!response.ok) throw new Error("Editor unavailable");
            const incoming = new DOMParser().parseFromString(await response.text(), "text/html");
            const editor = incoming.querySelector("[data-record-dialog]");
            if (!editor || editor.id !== dialog.id || editor.dataset.startOpen !== "1") {
                fallback = response.url;
                throw new Error("Editor no longer available");
            }
            if (number !== requestNumber) return;
            dialog.innerHTML = editor.innerHTML;
            dialog.dataset.editorMode = editor.dataset.editorMode;
            bindForm();
            opener = link;
            showEditor();
        } catch (error) {
            if (error.name !== "AbortError" && number === requestNumber) location.assign(fallback);
        } finally {
            link.removeAttribute("aria-busy");
            if (pending === controller) pending = null;
        }
    }
    document.querySelectorAll("[data-record-open]").forEach(function (link) {
        link.addEventListener("click", function (event) {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            openEditor(link);
        });
    });
    dialog.addEventListener("click", function (event) {
        if (event.target.closest("[data-record-close]")) dialog.close();
    });
    dialog.addEventListener("keydown", function (event) {
        if (event.key !== "Tab" || event.ctrlKey || event.metaKey || event.altKey) return;
        const controls = Array.from(dialog.querySelectorAll('button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),a[href]')).filter(function (field) {
            return field.getClientRects().length > 0;
        });
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault(); first.focus();
        }
    });
    dialog.addEventListener("close", function () {
        dialog.querySelector("[data-record-form]").reset();
        document.documentElement.classList.remove("admin-record-modal-open");
        const url = new URL(location.href);
        if (url.searchParams.has("add") || url.searchParams.has("edit") || url.searchParams.has("view")) {
            url.searchParams.delete("add");
            url.searchParams.delete("edit");
            url.searchParams.delete("view");
            if (url.hash === "#" + dialog.id) url.hash = "";
            history.replaceState(history.state, "", url);
        }
        scrollTo({ left: position.left, top: position.top, behavior: "instant" });
        if (opener && opener.isConnected) opener.focus({ preventScroll: true });
    });
    bindForm();
    if (dialog.dataset.startOpen === "1") {
        if (dialog.dataset.editorMode === "update" || dialog.dataset.editorMode === "view") {
            const id = dialog.querySelector('input[type="hidden"][name$="_id"]').value;
            const parameter = dialog.dataset.editorMode === "view" ? "view" : "edit";
            opener = Array.from(document.querySelectorAll("[data-record-open]")).find(function (link) {
                return new URL(link.href).searchParams.get(parameter) === id;
            }) || addButton;
        }
        showEditor();
    }
})();

// Reorder Products, Categories and Rewards with shared photo cards and pointer controls.
(function () {
    "use strict";
    document.querySelectorAll("[data-catalog-order-dialog]").forEach(function (dialog) {
    const openButton = document.querySelector('[data-catalog-order-open="' + dialog.dataset.catalogOrderDialog + '"]');
    if (!openButton) return;
    const list = dialog.querySelector("[data-catalog-order-list]");
    const announcement = dialog.querySelector("[data-order-announcement]");
    const original = Array.from(list.children);
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const moves = new Map();
    let pointerDrag = null;
    let settling = null;
    function stopMoves() {
        moves.forEach(function (animation) { animation.cancel(); });
        moves.clear();
    }
    function animateMove(before) {
        if (reducedMotion.matches) return;
        Array.from(list.children).forEach(function (item) {
            if (item.classList.contains("is-catalog-order-placeholder")) return;
            const bounds = item.getBoundingClientRect();
            const distance = before.get(item).top - bounds.top;
            const horizontal = before.get(item).left - bounds.left;
            if ((Math.abs(distance) < 1 && Math.abs(horizontal) < 1) || typeof item.animate !== "function") return;
            const animation = item.animate([
                { transform: "translate(" + horizontal + "px," + distance + "px)" },
                { transform: "translate(0,0)" }
            ], { duration: 180, easing: "cubic-bezier(.2,.75,.25,1)" });
            moves.set(item, animation);
            animation.finished.then(function () {
                if (moves.get(item) === animation) moves.delete(item);
            }, function () {});
        });
    }
    function updatePositions(moved) {
        const items = Array.from(list.children);
        items.forEach(function (item, index) {
            item.querySelector("[data-order-position]").textContent = String(index + 1);
            item.querySelector("[data-catalog-order-handle]").setAttribute("aria-label", "Move " + item.dataset.itemName + ", position " + (index + 1) + " of " + items.length);
        });
        if (pointerDrag && pointerDrag.floating) {
            pointerDrag.floating.querySelector("[data-order-position]").textContent = String(items.indexOf(pointerDrag.item) + 1);
        }
        if (moved) announcement.textContent = moved.dataset.itemName + " moved to position " + (items.indexOf(moved) + 1) + ".";
    }
    // Photo cards use pointer capture rather than the browser's native drag
    // image. Only one card image is visible, and wheel input stays available.
    function clearSettlement() {
        if (!settling) return;
        const state = settling;
        settling = null;
        if (state.animation) state.animation.cancel();
        state.item.classList.remove("is-catalog-order-placeholder");
        state.floating.remove();
        state.save.disabled = state.saveDisabled;
        if (dialog.open) state.handle.focus({ preventScroll: true });
    }
    function layoutBounds(item) {
        const viewport = list.getBoundingClientRect();
        return {
            left: viewport.left + item.offsetLeft - list.scrollLeft,
            top: viewport.top + item.offsetTop - list.scrollTop,
            width: item.offsetWidth,
            height: item.offsetHeight
        };
    }
    function placeFloating(state) {
        state.floating.style.transform = "translate3d(" + (state.x - state.offsetX) + "px," + (state.y - state.offsetY) + "px,0)";
    }
    function moveCatalogPlaceholder(state) {
        const viewport = list.getBoundingClientRect();
        if (state.x < viewport.left || state.x > viewport.right) return;
        // Offset-based slots ignore in-flight animation transforms. Hovering in
        // the same place therefore cannot repeatedly swap cards back and forth.
        const x = Math.max(viewport.left, Math.min(viewport.right, state.x - state.offsetX + state.width / 2));
        const y = Math.max(viewport.top, Math.min(viewport.bottom, state.y - state.offsetY + state.height / 2));
        const items = Array.from(list.children);
        const current = items.indexOf(state.item);
        const distances = items.map(function (item) {
            const bounds = layoutBounds(item);
            return Math.hypot(x - bounds.left - bounds.width / 2, y - bounds.top - bounds.height / 2);
        });
        const next = distances.indexOf(Math.min(...distances));
        if (next === current || distances[next] + 8 >= distances[current]) return;
        const before = new Map(items.map(function (item) { return [item, item.getBoundingClientRect()]; }));
        stopMoves();
        list.insertBefore(state.item, next < current ? items[next] : items[next].nextElementSibling);
        updatePositions();
        animateMove(before);
        try { state.handle.setPointerCapture(state.pointerId); } catch (error) {}
    }
    function catalogDragFrame(time) {
        const state = pointerDrag;
        if (!state || !state.active) return;
        const elapsed = Math.min(32, state.lastTime ? time - state.lastTime : 16);
        state.lastTime = time;
        const viewport = list.getBoundingClientRect();
        if (state.edgeScrollArmed !== false && state.x >= viewport.left && state.x <= viewport.right) {
            const edge = Math.min(72, viewport.height / 4);
            let speed = 0;
            if (state.y < viewport.top + edge) speed = -Math.min(1, (viewport.top + edge - state.y) / edge);
            else if (state.y > viewport.bottom - edge) speed = Math.min(1, (state.y - viewport.bottom + edge) / edge);
            list.scrollTop += speed * Math.abs(speed) * elapsed * 1.05;
        }
        placeFloating(state);
        moveCatalogPlaceholder(state);
        state.frame = requestAnimationFrame(catalogDragFrame);
    }
    function startCatalogDrag(state) {
        stopMoves();
        state.active = true;
        state.save = dialog.querySelector('button[type="submit"]');
        state.saveDisabled = state.save.disabled;
        state.save.disabled = true;
        const floating = state.item.cloneNode(true);
        floating.removeAttribute("data-catalog-order-item");
        floating.removeAttribute("data-item-name");
        floating.setAttribute("aria-hidden", "true");
        floating.inert = true;
        floating.querySelectorAll("input").forEach(function (input) { input.remove(); });
        floating.classList.add("admin-catalog-order-floating");
        Object.assign(floating.style, { left: "0", top: "0", width: state.width + "px", height: state.height + "px" });
        state.floating = floating;
        state.item.classList.add("is-catalog-order-placeholder");
        dialog.appendChild(floating);
        dialog.classList.add("is-reordering");
        placeFloating(state);
        announcement.textContent = "Moving " + state.item.dataset.itemName + ". Scroll with the mouse wheel or hold near an edge.";
        state.frame = requestAnimationFrame(catalogDragFrame);
    }
    function finishCatalogDrag(cancelled) {
        const state = pointerDrag;
        if (!state) return;
        pointerDrag = null;
        cancelAnimationFrame(state.frame);
        try { if (state.handle.hasPointerCapture(state.pointerId)) state.handle.releasePointerCapture(state.pointerId); } catch (error) {}
        if (!state.active) return;
        dialog.classList.remove("is-reordering");
        if (cancelled) {
            stopMoves();
            list.replaceChildren(...state.snapshot);
            list.scrollTop = state.startScroll;
            updatePositions();
            announcement.textContent = "Move cancelled.";
        } else updatePositions(state.item);
        settling = state;
        if (cancelled || reducedMotion.matches || typeof state.floating.animate !== "function") {
            clearSettlement();
            return;
        }
        const bounds = layoutBounds(state.item);
        state.animation = state.floating.animate([
            { transform: state.floating.style.transform },
            { transform: "translate3d(" + bounds.left + "px," + bounds.top + "px,0)" }
        ], { duration: 150, easing: "cubic-bezier(.2,.75,.25,1)", fill: "forwards" });
        state.animation.finished.then(function () { if (settling === state) clearSettlement(); }, function () {});
    }
    list.addEventListener("pointerdown", function (event) {
        const handle = event.target.closest("[data-catalog-order-handle]");
        if (!handle || event.button !== 0 || !event.isPrimary || pointerDrag) return;
        clearSettlement();
        stopMoves();
        const item = handle.closest("[data-catalog-order-item]");
        const bounds = item.getBoundingClientRect();
        pointerDrag = {
            pointerId: event.pointerId, handle: handle, item: item, snapshot: Array.from(list.children),
            startX: event.clientX, startY: event.clientY, x: event.clientX, y: event.clientY,
            offsetX: event.clientX - bounds.left, offsetY: event.clientY - bounds.top,
            width: bounds.width, height: bounds.height, startScroll: list.scrollTop, active: false, frame: 0
        };
        handle.focus({ preventScroll: true });
        handle.setPointerCapture(event.pointerId);
        event.preventDefault();
    });
    window.addEventListener("pointermove", function (event) {
        const state = pointerDrag;
        if (!state || event.pointerId !== state.pointerId) return;
        state.x = event.clientX;
        state.y = event.clientY;
        if (state.edgeScrollArmed === false && Math.hypot(state.x - state.wheelX, state.y - state.wheelY) >= 5) state.edgeScrollArmed = true;
        if (!state.active && Math.hypot(state.x - state.startX, state.y - state.startY) >= 5) startCatalogDrag(state);
        if (state.active) event.preventDefault();
    }, { passive: false });
    window.addEventListener("pointerup", function (event) {
        const state = pointerDrag;
        if (!state || event.pointerId !== state.pointerId) return;
        state.x = event.clientX;
        state.y = event.clientY;
        const viewport = list.getBoundingClientRect();
        const bounds = dialog.getBoundingClientRect();
        const cancelled = state.x < viewport.left || state.x > viewport.right || state.y < viewport.top || state.y > bounds.bottom;
        if (state.active && !cancelled) { placeFloating(state); moveCatalogPlaceholder(state); }
        finishCatalogDrag(cancelled);
    });
    window.addEventListener("pointercancel", function (event) { if (pointerDrag && event.pointerId === pointerDrag.pointerId) finishCatalogDrag(true); });
    window.addEventListener("blur", function () { finishCatalogDrag(true); });
    window.addEventListener("wheel", function (event) {
        if (!pointerDrag || !pointerDrag.active) return;
        event.preventDefault();
        const unit = event.deltaMode === 1 ? 16 : (event.deltaMode === 2 ? list.clientHeight : 1);
        pointerDrag.edgeScrollArmed = false;
        pointerDrag.wheelX = pointerDrag.x;
        pointerDrag.wheelY = pointerDrag.y;
        list.scrollTop += event.deltaY * unit;
    }, { passive: false, capture: true });
    window.addEventListener("keydown", function (event) {
        if (!pointerDrag || event.key !== "Escape") return;
        event.preventDefault();
        event.stopImmediatePropagation();
        finishCatalogDrag(true);
    }, true);
    list.addEventListener("scroll", clearSettlement);
    openButton.addEventListener("click", function () {
        finishCatalogDrag(true);
        clearSettlement();
        stopMoves();
        list.replaceChildren(...original);
        announcement.textContent = "";
        updatePositions();
        dialog.showModal();
        list.scrollTop = 0;
    });
    dialog.querySelectorAll("[data-catalog-order-close]").forEach(function (button) {
        button.addEventListener("click", function () { dialog.close(); });
    });
    dialog.addEventListener("close", function () {
        finishCatalogDrag(true);
        clearSettlement();
        stopMoves();
        openButton.focus({ preventScroll: true });
    });
    list.addEventListener("keydown", function (event) {
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        if (pointerDrag) return;
        clearSettlement();
        const handle = event.target.closest("[data-catalog-order-handle]");
        if (!handle) return;
        const items = Array.from(list.children);
        const item = handle.closest("[data-catalog-order-item]");
        const index = items.indexOf(item);
        const columns = getComputedStyle(list).gridTemplateColumns.split(" ").length;
        const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -columns, ArrowDown: columns };
        let next;
        if (event.key === "Home") next = 0;
        else if (event.key === "End") next = items.length - 1;
        else if (Object.prototype.hasOwnProperty.call(offsets, event.key)) next = Math.max(0, Math.min(items.length - 1, index + offsets[event.key]));
        else return;
        event.preventDefault();
        if (next === index) return;
        stopMoves();
        const before = new Map(items.map(function (row) { return [row, row.getBoundingClientRect()]; }));
        list.insertBefore(item, next < index ? items[next] : items[next].nextElementSibling);
        updatePositions(item);
        const bounds = item.getBoundingClientRect();
        const viewport = list.getBoundingClientRect();
        if (bounds.top < viewport.top) list.scrollTop -= viewport.top - bounds.top;
        else if (bounds.bottom > viewport.bottom) list.scrollTop += bounds.bottom - viewport.bottom;
        else animateMove(before);
        handle.focus({ preventScroll: true });
    });
    // Images and cards never create a second browser-native drag image.
    list.addEventListener("dragstart", function (event) { event.preventDefault(); });
    });
})();
