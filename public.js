// Add immediate strength and confirmation feedback without replacing server-side validation.
(function()
{
	"use strict";

	function strengthResult(value,minLength)
	{
		if(value.length===0)
		{
			return {state:"empty",label:"Use "+minLength+" or more characters."};
		}

		let score=0;
		if(value.length>=minLength) score++;
		if(value.length>=12) score++;
		if(/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
		if(/\d/.test(value)) score++;
		if(/[^A-Za-z0-9]/.test(value)) score++;

		if(value.length<minLength || score<=2)
		{
			return {state:"weak",label:"Password strength: Weak"};
		}
		if(score<=4)
		{
			return {state:"fair",label:"Password strength: Fair"};
		}
		return {state:"strong",label:"Password strength: Strong"};
	}

	function updateStrength(input)
	{
		const output=document.getElementById(input.dataset.passwordStrength);
		if(!output) return;
		const result=strengthResult(input.value,Number(input.minLength)||8);
		output.dataset.state=result.state;
		output.textContent=result.label;
	}

	function updateMatch(confirmInput)
	{
		const source=document.getElementById(confirmInput.dataset.passwordConfirm);
		const output=document.getElementById(confirmInput.dataset.passwordMatch);
		if(!source || !output) return;

		if(confirmInput.value.length===0)
		{
			confirmInput.setCustomValidity("");
			output.dataset.state="empty";
			output.textContent="Enter the same password again.";
			return;
		}

		const matches=source.value===confirmInput.value;
		confirmInput.setCustomValidity(matches ? "" : "Passwords do not match.");
		output.dataset.state=matches ? "match" : "mismatch";
		output.textContent=matches ? "Passwords match." : "Passwords do not match.";
	}

	function bindPasswordFeedback()
	{
		document.querySelectorAll("[data-password-strength]").forEach(function(input)
		{
			if(input.dataset.passwordFeedbackBound) return;
			input.dataset.passwordFeedbackBound="1";
			input.addEventListener("input",function()
			{
				updateStrength(input);
				document.querySelectorAll('[data-password-confirm="'+input.id+'"]').forEach(updateMatch);
			});
			updateStrength(input);
		});

		document.querySelectorAll("[data-password-confirm]").forEach(function(input)
		{
			if(input.dataset.passwordMatchBound) return;
			input.dataset.passwordMatchBound="1";
			input.addEventListener("input",function(){ updateMatch(input); });
			updateMatch(input);
		});
	}
	bindPasswordFeedback();
	document.addEventListener("admin:catalog-editor-loaded",bindPasswordFeedback);
})();

// Shared account controls for customer profiles and administrator account editors.
(function () {
    "use strict";
    function bindAccountPhone(control) {
        if (control.dataset.phoneBound) return;
        const phone = control.querySelector("[data-phone-number]");
        const phoneCountry = control.querySelector("[data-phone-country]");
        const phoneTrigger = control.querySelector("[data-phone-trigger]");
        const phonePicker = control.querySelector(".eo-phone-picker");
        const form = phone?.form;
        if (!form || !phoneCountry || !phoneTrigger || !phonePicker) return;
        control.dataset.phoneBound = "1";
    function internationalPhone() {
        const country = phoneCountry.selectedOptions[0];
        if (!country || !country.dataset.dial || phone.value.length > 32) return "";
        const clean = phone.value.trim().replace(/[\s().-]+/g, "");
        if (!/^\+?[0-9]+$/.test(clean)) return "";
        const dial = country.dataset.dial;
        const prefix = country.dataset.prefix;
        let national = clean;
        if (clean.startsWith("+") || clean.startsWith("00")) {
            const digits = clean.startsWith("+") ? clean.slice(1) : clean.slice(2);
            if (!digits.startsWith(dial)) return "";
            national = digits.slice(dial.length);
        } else if (prefix && national.startsWith(prefix) && (prefix !== "1" || national.length === 11)) {
            national = national.slice(prefix.length);
        }
        const number = dial + national;
        return /^[0-9]{4,}$/.test(national) && /^[1-9][0-9]{6,14}$/.test(number) ? number : "";
    }

    function updatePhoneCountry() {
        const country = phoneCountry.selectedOptions[0];
        control.querySelector(".eo-phone-code strong").textContent = country?.dataset.dial ? phoneCountry.value : "";
        control.querySelector(".eo-phone-code > span").textContent = country?.dataset.dial ? "+" + country.dataset.dial : "Select";
        const examples = {MY: "123456789", SG: "81234567", CN: "13800138000", US: "2015550123", GB: "7700900123"};
        phone.placeholder = examples[phoneCountry.value] ? "e.g. " + examples[phoneCountry.value] : "Phone number";
        phoneCountry.title = country?.textContent || "Select a country or region";
        phoneTrigger.setAttribute("aria-label", country?.dataset.dial ? "Phone country or region, " + country.textContent : "Select phone country or region");
        phone.setCustomValidity("");
        phoneCountry.setCustomValidity("");
    }
    phoneCountry.addEventListener("change", updatePhoneCountry);
    phone.addEventListener("input", function () { phone.setCustomValidity(""); });
    updatePhoneCountry();

    if (typeof phonePicker.showPopover === "function") {
        const search = phonePicker.querySelector(".eo-country-search");
        const list = phonePicker.querySelector(".eo-country-list");
        const empty = phonePicker.querySelector(".eo-country-empty");
        const records = [...phoneCountry.options].filter(function (option) { return option.dataset.dial; }).map(function (option) {
            return {value: option.value, name: option.textContent.replace(/\s+\(\+\d+\)$/, ""), dial: option.dataset.dial, group: option.parentElement.label};
        });
        let matches = [];
        let active = -1;
        let positioning = null;
        const fold = function (value) { return value.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase(); };

        function highlight(index) {
            active = matches.length ? (index + matches.length) % matches.length : -1;
            matches.forEach(function (record, i) { record.element.classList.toggle("is-active", i === active); });
            if (active < 0) { search.removeAttribute("aria-activedescendant"); return; }
            const row = matches[active].element;
            search.setAttribute("aria-activedescendant", row.id);
            if (row.offsetTop < list.scrollTop) list.scrollTop = row.offsetTop;
            else if (row.offsetTop + row.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = row.offsetTop + row.offsetHeight - list.clientHeight;
        }

        function renderCountries() {
            const query = fold(search.value.trim());
            const codeQuery = /^\+?\d+$/.test(query) ? query.replace(/^\+/, "") : "";
            matches = records.filter(function (record) {
                return codeQuery ? record.dial.startsWith(codeQuery) : fold(record.name + " " + record.value).includes(query);
            });
            list.replaceChildren();
            let group = "";
            matches.forEach(function (record) {
                const label = query ? "Search results" : record.group;
                if (group !== label) {
                    group = label;
                    const heading = document.createElement("div");
                    heading.className = "eo-country-group";
                    heading.setAttribute("role", "presentation");
                    heading.textContent = label;
                    list.appendChild(heading);
                }
                const row = document.createElement("div");
                row.className = "eo-country-option";
                row.id = phonePicker.id + "-option-" + record.value;
                row.dataset.country = record.value;
                row.setAttribute("role", "option");
                row.setAttribute("aria-selected", String(record.value === phoneCountry.value));
                [["eo-country-badge", record.value], ["eo-country-name", record.name], ["eo-country-dial", "+" + record.dial]].forEach(function (part) {
                    const span = document.createElement("span");
                    span.className = part[0];
                    span.textContent = part[1];
                    row.appendChild(span);
                });
                const check = document.createElement("span");
                check.className = "eo-country-check";
                check.setAttribute("aria-hidden", "true");
                check.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>';
                row.appendChild(check);
                record.element = row;
                list.appendChild(row);
            });
            empty.hidden = matches.length !== 0;
            list.scrollTop = 0;
            const selected = query ? -1 : matches.findIndex(function (record) { return record.value === phoneCountry.value; });
            highlight(selected < 0 ? 0 : selected);
        }

        function positionPicker() {
            if (!phonePicker.matches(":popover-open")) return;
            const anchor = control.getBoundingClientRect();
            const below = innerHeight - anchor.bottom - 20;
            const above = anchor.top - 20;
            const downward = below >= Math.min(350, above);
            const height = Math.min(420, Math.max(170, downward ? below : above));
            phonePicker.style.width = Math.min(352, innerWidth - 24) + "px";
            phonePicker.style.maxHeight = height + "px";
            list.style.maxHeight = Math.max(60, height - 126) + "px";
            phonePicker.style.left = Math.max(12, Math.min(anchor.left, innerWidth - phonePicker.offsetWidth - 12)) + "px";
            phonePicker.style.top = Math.max(12, downward ? anchor.bottom + 8 : anchor.top - phonePicker.offsetHeight - 8) + "px";
        }

        function closePicker(focusTrigger) {
            if (phonePicker.matches(":popover-open")) phonePicker.hidePopover();
            if (focusTrigger) phoneTrigger.focus({preventScroll: true});
        }

        function openPicker() {
            if (phonePicker.matches(":popover-open")) { closePicker(true); return; }
            search.value = "";
            renderCountries();
            phonePicker.showPopover();
            positionPicker();
            highlight(active);
            search.focus({preventScroll: true});
        }

        function chooseCountry(value) {
            phoneCountry.value = value;
            phoneCountry.dispatchEvent(new Event("change", {bubbles: true}));
            closePicker(false);
            phone.focus({preventScroll: true});
        }

        phoneCountry.hidden = true;
        phonePicker.hidden = false;
        phoneTrigger.hidden = false;
        control.classList.add("is-enhanced");
        phoneTrigger.addEventListener("click", function (event) { event.preventDefault(); openPicker(); });
        phoneTrigger.addEventListener("keydown", function (event) {
            if (event.key === "ArrowDown" || event.key === "ArrowUp") { event.preventDefault(); openPicker(); }
        });
        phonePicker.querySelector(".eo-phone-picker-close").addEventListener("click", function () { closePicker(true); });
        search.addEventListener("input", function () { renderCountries(); positionPicker(); });
        search.addEventListener("keydown", function (event) {
            event.stopPropagation();
            if (event.key === "ArrowDown" || event.key === "ArrowUp") {
                event.preventDefault(); highlight(active + (event.key === "ArrowDown" ? 1 : -1));
            } else if (event.key === "Home" || event.key === "End") {
                event.preventDefault(); highlight(event.key === "Home" ? 0 : matches.length - 1);
            } else if (event.key === "Enter") {
                event.preventDefault(); if (active >= 0) chooseCountry(matches[active].value);
            } else if (event.key === "Escape") {
                event.preventDefault(); closePicker(true);
            } else if (event.key === "Tab") {
                event.preventDefault(); closePicker(false);
                (event.shiftKey ? phoneTrigger : phone).focus({preventScroll: true});
            }
        });
        list.addEventListener("pointerdown", function (event) { if (event.target.closest("[data-country]")) event.preventDefault(); });
        list.addEventListener("click", function (event) {
            const option = event.target.closest("[data-country]");
            if (option) chooseCountry(option.dataset.country);
        });
        phonePicker.addEventListener("toggle", function (event) {
            const expanded = event.newState === "open";
            phoneTrigger.setAttribute("aria-expanded", String(expanded));
            search.setAttribute("aria-expanded", String(expanded));
            if (positioning) positioning.abort();
            if (expanded) {
                positioning = new AbortController();
                addEventListener("resize", positionPicker, {signal: positioning.signal});
                addEventListener("scroll", function (scrollEvent) {
                    if (!(scrollEvent.target instanceof Node) || !phonePicker.contains(scrollEvent.target)) positionPicker();
                }, {capture: true, passive: true, signal: positioning.signal});
            }
        });
        const host = control.closest("dialog") || form;
        if (host.tagName === "DIALOG") host.addEventListener("close", function () { closePicker(false); });
        const observer = new MutationObserver(function () {
            if (!control.isConnected) {
                if (positioning) positioning.abort();
                observer.disconnect();
            }
        });
        observer.observe(host, {childList: true, subtree: true});
    }
    function validatePhone() {
        phoneCountry.setCustomValidity(phoneCountry.selectedOptions[0]?.dataset.dial ? "" : "Select your phone country or region.");
        phone.setCustomValidity(internationalPhone() ? "" : "Select a country and enter a valid phone number.");
        return phoneCountry.validity.valid && phone.validity.valid;
    }
    form.addEventListener("submit", function (event) {
        if (validatePhone()) return;
        event.preventDefault();
        if (!phoneCountry.validity.valid && !phoneTrigger.hidden) phoneTrigger.click();
        else phone.reportValidity();
    });
    phoneCountry.addEventListener("invalid", function () { if (!phoneTrigger.hidden) phoneTrigger.focus(); });
    form.addEventListener("reset", function () { setTimeout(updatePhoneCountry, 0); });
}

    function bindAccountCities(state) {
        if (state.dataset.citiesBound) return;
        const form = state.form;
        const city = form?.querySelector("[data-account-city]");
        if (!city) return;
        state.dataset.citiesBound = "1";
        const initialState = state.value;
        const initialCity = city.value;
        const choices = new Map([...city.querySelectorAll("optgroup")].map(function (group) {
            return [group.label, [...group.querySelectorAll("option")].map(function (option) { return option.value; })];
        }));
        function updateCity(selected, clearError = false) {
            const names = choices.get(state.value) || [];
            city.replaceChildren(new Option(names.length ? "Select your city" : "Select your state first", ""));
            names.forEach(function (name) { city.add(new Option(name, name)); });
            city.disabled = names.length === 0;
            city.value = names.includes(selected) ? selected : "";
            city.setCustomValidity("");
            if (clearError) city.removeAttribute("aria-invalid");
        }
        state.addEventListener("change", function () { updateCity("", true); });
        form.addEventListener("reset", function () {
            setTimeout(function () { updateCity(state.value === initialState ? initialCity : "", true); }, 0);
        });
        updateCity(initialCity);
    }
    function bindAccountControls() {
        document.querySelectorAll("[data-phone-control]").forEach(bindAccountPhone);
        document.querySelectorAll("[data-account-state]").forEach(bindAccountCities);
    }
    bindAccountControls();
    document.addEventListener("admin:catalog-editor-loaded", bindAccountControls);
})();
