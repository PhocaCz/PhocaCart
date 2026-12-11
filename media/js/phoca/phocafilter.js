/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
// ------
// Utils
// ------

/*
function phReplaceAll(find, replace, str) {
  return str.replace(new RegExp(find, 'gi'), replace);
}
*/

function phEscapeRegExp(string) {
    return string.replace(/([.*+?^=!:${}()|\[\]\/\\])/g, "\\$1");
}

function phReplaceAll(find, replace, string) {
    return string.replace(new RegExp(phEscapeRegExp(find), "g"), replace);
}

function phFilterValue(value) {
    return String(value == null ? "" : value).replace(/[<>]/g, "");
}

// Compatibility parser used by phocaattribute.js for bracketed query keys.
function phUrlDeParam(params, coerce) {
    const output = {};
    const query = String(params || "").replace(/^.*\?/, "").replace(/^#/, "").replace(/#.*$/, "");
    const parseValue = (value) => {
        if (!coerce) return value;
        if (value === "true") return true;
        if (value === "false") return false;
        if (value === "null") return null;
        return value !== "" && !Number.isNaN(Number(value)) ? Number(value) : value;
    };
    new URLSearchParams(query.replace(/\(/g, "[").replace(/\)/g, "]")).forEach((value, rawKey) => {
        const parts = rawKey.match(/^[^[]+|\[[^\]]*\]/g) || [rawKey];
        let target = output;
        parts.forEach((part, index) => {
            const key = part.startsWith("[") ? part.slice(1, -1) : part;
            if (index === parts.length - 1) {
                const parsed = parseValue(value);
                target[key] = target[key] === undefined ? parsed : (Array.isArray(target[key]) ? [...target[key], parsed] : [target[key], parsed]);
            } else {
                target[key] = target[key] || {};
                target = target[key];
            }
        });
    });
    return output;
}

const PhocaFilterUrl = (() => {
    let pending = null;

    function parse(url) {
        const parsed = new URL(url || window.location.href, window.location.href);
        const state = new Map();
        parsed.searchParams.forEach((value, key) => {
            if (!state.has(key)) state.set(key, []);
            state.get(key).push(value.replace(/[()]/g, (char) => char === "(" ? "[" : "]"));
        });
        return { parsed, state };
    }

    function serialize(parsed, state) {
        const params = new URLSearchParams();
        state.forEach((values, key) => values.forEach((value) => params.append(key, value)));
        const query = params.toString().replace(/%5B/gi, "[").replace(/%5D/gi, "]").replace(/%2C/gi, ",").replace(/%3A/gi, ":");
        return parsed.pathname + (query ? "?" + query : "") + parsed.hash;
    }

    function apply(url, changes, options) {
        const { parsed, state } = parse(url);
        if (options.forceCategory) {
            const current = (state.get("c") || []).flatMap((value) => value.split(","));
            const forced = String(options.forceCategory).split(",").filter(Boolean);
            state.set("c", [[...new Set([...current, ...forced])].join(",")]);
        }
        changes.forEach((change) => {
            const key = change.param;
            if (!key) return;
            if (change.operation === "clear") {
                state.delete(key);
                return;
            }
            const value = phFilterValue(change.value);
            if (change.unique) {
                if (value === "") state.delete(key);
                else state.set(key, [value]);
                return;
            }
            if (value === "") return;
            const values = state.get(key) || [];
            if (change.operation === "remove") {
                const next = values.flatMap((entry) => entry.split(",")).filter((entry) => entry !== value);
                if (next.length) state.set(key, [next.join(",")]);
                else state.delete(key);
            } else {
                const next = values.flatMap((entry) => entry.split(","));
                if (!next.includes(value)) next.push(value);
                state.set(key, [next.join(",")]);
            }
        });
        if (options.resetPagination !== false) {
            state.delete("start");
            state.delete("limitstart");
        }
        return serialize(parsed, state);
    }

    function submit(changes, options) {
        const phParams = Joomla.getOptions("phParamsPC") || {};
        const baseUrl = options.baseUrl || ((options.isItemsView == 1 && options.filteredProductsOnly != 1) || options.isItemsView != 1
            ? (options.urlItemsView || window.location.pathname)
            : window.location.href);
        const url = apply(baseUrl, changes, options);
        if (options.isItemsView == 1 && phParams.ajaxSearchingFilteringItems == 1) {
            phUpdatePageAndParts(url, options.source);
            return 2;
        }
        window.location.assign(url);
        return 1;
    }

    function legacy(change, options, wait) {
        if (!pending) pending = { changes: [], options };
        pending.changes.push(change);
        pending.options = options;
        if (wait == 1) return options.isItemsView == 1 && (Joomla.getOptions("phParamsPC") || {}).ajaxSearchingFilteringItems == 1 ? 2 : 1;
        const transaction = pending;
        pending = null;
        return submit(transaction.changes, transaction.options);
    }

    return { apply, legacy, submit };
})();

// ------
// Main
// ------

function phRemoveFilter(paramV, value, isItemsView, urlItemsView, filteredProductsOnly, uniqueValue, wait, source) {
    return PhocaFilterUrl.legacy({ param: paramV, value, unique: uniqueValue == 1, operation: uniqueValue == 1 ? "clear" : "remove" },
        { isItemsView, urlItemsView, filteredProductsOnly, source }, wait);
}

function phSetFilter(paramV, value, isItemsView, urlItemsView, filteredProductsOnly, uniqueValue, wait, source) {
    return PhocaFilterUrl.legacy({ param: paramV, value, unique: uniqueValue == 1, operation: "set" },
        { isItemsView, urlItemsView, filteredProductsOnly, source }, wait);
}

/* Function phChangeFilter */
function phChangeFilter(paramV, value, formAction, formType, uniqueValue, wait, source) {

	const phVars = Joomla.getOptions("phVarsModPhocacartFilter");
    const phParams = Joomla.getOptions("phParamsModPhocacartFilter");
    const isItemsView = phVars["isItemsView"];
    let urlItemsView = phVars["urlItemsView"];
    const urlItemsViewWithoutParams = phVars["urlItemsViewWithoutParams"];
    let phA = 1;

    if (formType == "itemview") {
        // Specific case for item view (no filtering but setting unique url for product with attributes)
        if (value === undefined) {
            value = "";
        }

        phA = phSetFilter(paramV, value, 1, 0, 1, uniqueValue, wait, source);

    } else if (formType == "text") {
        //value = phEncode(value);
        if (formAction == 1) {
            phA = phSetFilter(paramV, value, isItemsView, urlItemsView, 1, uniqueValue, wait, source);
        } else {
            phA = phRemoveFilter(paramV, value, isItemsView, urlItemsView, 1, uniqueValue, wait, source);
        }
    } else if (formType == "category") {
        if (phParams["removeParametersCat"] == 1) {
            document.location = urlItemsViewWithoutParams;
        } else {
            if (isItemsView == 1) {
                phA = PhocaFilterUrl.submit([{ param: paramV, value, unique: uniqueValue == 1, operation: "remove" }], {
                    baseUrl: window.location.href,
                    isItemsView,
                    urlItemsView: urlItemsViewWithoutParams,
                    filteredProductsOnly: 1,
                    source
                });
            } else {
                document.location = urlItemsViewWithoutParams;
            }
        }
    } else if (formType == "color" || formType == "image") {
        let isActive = formAction.classList.contains("on");
        if (isActive) {
            phA = phRemoveFilter(paramV, value, isItemsView, urlItemsView, 1, uniqueValue, wait, source);
            formAction.classList.remove("on");
        } else {
            phA = phSetFilter(paramV, value, isItemsView, urlItemsView, 1, uniqueValue, wait, source);
            formAction.classList.add("on");
        }
    } else {
        if (formAction.checked) {
            phA = phSetFilter(paramV, value, isItemsView, urlItemsView, 1, uniqueValue, wait, source);
        } else {
            phA = phRemoveFilter(paramV, value, isItemsView, urlItemsView, 1, uniqueValue, wait, source);
        }
    }

    // Possible filter in offcanvas
    var phItemFilterBoxOffCanvas = document.getElementById('phItemFilterBoxOffCanvas');
    if(phItemFilterBoxOffCanvas) {
        var phItemFilterBoxOffCanvasBs = bootstrap.Offcanvas.getInstance(phItemFilterBoxOffCanvas);
        setTimeout(function(){ phItemFilterBoxOffCanvasBs.hide();}, 500);
    }

    startFullOverlay(phA);
}

/* Function phChangeSearch */
function phChangeSearch(paramV, value, formAction) {

    phHandleSearchEvent(value);
	const phVars = Joomla.getOptions("phVarsModPhocacartSearch");
    const phParams = Joomla.getOptions("phParamsModPhocacartSearch");
    //const phVarsPC = Joomla.getOptions("phParamsPC");
    const isItemsView = phVars["isItemsView"];
    let urlItemsView = phVars["urlItemsView"];
    const urlItemsViewWithoutParams = phVars["urlItemsViewWithoutParams"];
    let phA = 1;

    let filteredProductsOnly = isItemsView;

    if (formAction == 1) {
        if (phParams["searchOptions"] == 1) {
            //j Query("#phSearchBoxSearchAllProducts:checked").val();
            //j Query("#phSearchBoxSearchAllProducts").attr("checked");
            //if (j Query("#phSearchBoxSearchAllProducts:checked").length > 0) {
            // Class instead of ID because of more possible instances (desktop/mobile/...)
            if (document.querySelector(".phSearchBoxSearchAllProducts:checked")) {
                urlItemsView = urlItemsViewWithoutParams;
                filteredProductsOnly = 0; // When options are enabled and searching is set to all - we search without filtering
            }
        } else {
            filteredProductsOnly = 0; // When options are disabled we always search without filtering
        }
        phA = phSetFilter(paramV, value, isItemsView, urlItemsView, filteredProductsOnly, 1, 0, 2);
    } else {
        phA = phRemoveFilter(paramV, value, isItemsView, urlItemsView, filteredProductsOnly, 1, 0, 2);
    }

    // Possible search in offcanvas
    var phItemSearchBoxOffCanvas = document.getElementById('phItemSearchBoxOffCanvas');
    if(phItemSearchBoxOffCanvas) {
        var phItemSearchBoxOffCanvasBs = bootstrap.Offcanvas.getInstance(phItemSearchBoxOffCanvas);
        phItemSearchBoxOffCanvasBs.hide();
    }

    startFullOverlay(phA);
}

function phPriceFilterRange() {

	const phVars = Joomla.getOptions("phParamsPC");
    const phLang = Joomla.getOptions("phLangPC");
	const sliderElement = document.getElementById("phPriceFilterRange");
	const fromInput = document.getElementById("phPriceFromTopricefrom");
	const toInput = document.getElementById("phPriceFromTopriceto");
	const priceText = document.getElementById("phPriceFilterPrice");
	if (!sliderElement || !fromInput || !toInput || !priceText) {
		return;
	}
	if (sliderElement.getAttribute("data-phoca-slider-bound") === "true") {
		return;
	}

	const min = Number(phVars["filterPriceMin"]);
	const max = Number(phVars["filterPriceMax"]);

	const renderValues = (range) => {
		const from = Number(range[0]);
		const to = Number(range[1]);
		fromInput.value = from;
		toInput.value = to;
		priceText.textContent = phLang["COM_PHOCACART_PRICE"] + ": " + phGetPriceFormat(from) + " - " + phGetPriceFormat(to);
	};

	const slider = PhocaSlider.create(sliderElement, {
		min: min,
		max: max,
		values: [
			Number(fromInput.value === "" ? phVars["filterPriceFrom"] : fromInput.value),
			Number(toInput.value === "" ? phVars["filterPriceTo"] : toInput.value)
		],
		labels: {
			min: phLang["COM_PHOCACART_PRICE_FROM"],
			max: phLang["COM_PHOCACART_PRICE_TO"]
		},
		onInput: renderValues
	});
	sliderElement._phocaSlider = slider;
	sliderElement.setAttribute("data-phoca-slider-bound", "true");
	renderValues(slider.getValues());

	const syncFromInputs = (changedInput) => {
		let from = Number(fromInput.value === "" ? min : fromInput.value);
		let to = Number(toInput.value === "" ? max : toInput.value);
		if (to < from) {
			if (changedInput === fromInput) {
				to = from;
			} else {
				from = to;
			}
		}
		slider.setValues([from, to]);
		renderValues([from, to]);
	};

	if (fromInput.getAttribute("data-phoca-slider-bound") !== "true") {
		fromInput.addEventListener("change", () => syncFromInputs(fromInput));
		toInput.addEventListener("change", () => syncFromInputs(toInput));
		fromInput.setAttribute("data-phoca-slider-bound", "true");
	}
}

function phClearField(field) {
    const fieldElement = typeof field === 'string' ? document.querySelector(field) : field;
    if (fieldElement) {
        fieldElement.value = "";
    }
    if (field == "#phPriceFromTopricefrom" || field == "#phPriceFromTopriceto") {
        phPriceFilterRange();
    }
}

function phSyncFilterControlsFromUrl(url) {
    const currentUrl = new URL(url || window.location.href, window.location.href);
    const params = currentUrl.searchParams;
    const getValues = (name) => params.getAll(name).flatMap((value) => value.split(","));

    document.querySelectorAll(".ph-js-filter-checkbox").forEach((input) => {
        const values = getValues(input.getAttribute("data-param"));
        input.checked = values.includes(input.getAttribute("data-value"));
    });

    document.querySelectorAll(".ph-js-filter-swatch").forEach((swatch) => {
        const values = getValues(swatch.getAttribute("data-param"));
        swatch.classList.toggle("on", values.includes(swatch.getAttribute("data-value")));
    });

    document.querySelectorAll(".ph-js-search-input").forEach((input) => {
        input.value = params.get(input.name) || "";
    });

    const priceFrom = document.getElementById("phPriceFromTopricefrom");
    const priceTo = document.getElementById("phPriceFromTopriceto");
    const phParams = Joomla.getOptions("phParamsPC") || {};
    if (priceFrom) priceFrom.value = params.has("price_from") ? params.get("price_from") : (phParams.filterPriceMin ?? priceFrom.value);
    if (priceTo) priceTo.value = params.has("price_to") ? params.get("price_to") : (phParams.filterPriceMax ?? priceTo.value);

    const sliderElement = document.getElementById("phPriceFilterRange");
    if (sliderElement && sliderElement._phocaSlider && priceFrom && priceTo) {
        sliderElement._phocaSlider.setValues([Number(priceFrom.value), Number(priceTo.value)]);
    }
}

function phGetFilterInput(containerId, paramName) {
    return document.querySelector('#' + containerId + ' input[name="' + paramName + '"]');
}

function phHandleFilterTextSet(button) {
    const containerId = button.getAttribute("data-container-id");
    const param = button.getAttribute("data-param");
    const paramName = button.getAttribute("data-param-name");
    const param2 = button.getAttribute("data-param2");
    const param2Name = button.getAttribute("data-param2-name");
    const forceCategory = button.getAttribute("data-force-category");
    const input = phGetFilterInput(containerId, paramName);

    if (!input || !param) {
        return;
    }

    const changes = [];
    if (forceCategory) changes.push({ param: "c", value: forceCategory, unique: false, operation: "set" });
    changes.push({ param, value: input.value, unique: true, operation: "set" });
    if (param2) {
        const input2 = phGetFilterInput(containerId, param2Name);
        changes.push({ param: param2, value: input2 ? input2.value : "", unique: true, operation: "set" });
    }
    const vars = Joomla.getOptions("phVarsModPhocacartFilter") || {};
    startFullOverlay(PhocaFilterUrl.submit(changes, { isItemsView: vars.isItemsView, urlItemsView: vars.urlItemsView, filteredProductsOnly: 1, source: 1 }));
}

function phHandleFilterTextClear(button) {
    const param = button.getAttribute("data-param");
    const param2 = button.getAttribute("data-param2");
    const clearTarget = button.getAttribute("data-clear-target");
    const clearTarget2 = button.getAttribute("data-clear-target2");

    if (clearTarget) {
        phClearField("#" + clearTarget);
    }
    if (clearTarget2) {
        phClearField("#" + clearTarget2);
    }

    const changes = [];
    if (param) changes.push({ param, operation: "clear", unique: true });
    if (param2) changes.push({ param: param2, operation: "clear", unique: true });
    if (changes.length) {
        const vars = Joomla.getOptions("phVarsModPhocacartFilter") || {};
        startFullOverlay(PhocaFilterUrl.submit(changes, { isItemsView: vars.isItemsView, urlItemsView: vars.urlItemsView, filteredProductsOnly: 1, source: 1 }));
    }
}

function phInitializeFilterInteractionEvents() {
    // Filter and search fragments are replaced by AJAX, so keep these listeners delegated.
    document.addEventListener("change", function (event) {
        const target = event.target;
        if (!target || typeof target.closest !== "function") {
            return;
        }

        const checkbox = target.closest(".ph-js-filter-checkbox");
        if (!checkbox) {
            return;
        }

        const forceCategory = checkbox.getAttribute("data-force-category");
        const active = checkbox.checked;
        const changes = [];
        if (forceCategory) changes.push({ param: "c", value: forceCategory, operation: "set", unique: false });
        changes.push({
            param: checkbox.getAttribute("data-param"),
            value: checkbox.getAttribute("data-value"),
            operation: active ? "set" : "remove",
            unique: checkbox.getAttribute("data-unique-value") == 1
        });
        const vars = Joomla.getOptions("phVarsModPhocacartFilter") || {};
        startFullOverlay(PhocaFilterUrl.submit(changes, { isItemsView: vars.isItemsView, urlItemsView: vars.urlItemsView, filteredProductsOnly: 1, source: 1 }));
    });

    document.addEventListener("click", function (event) {
        const target = event.target;
        if (!target || typeof target.closest !== "function") {
            return;
        }

        const textSet = target.closest(".ph-js-filter-text-set");
        if (textSet) {
            event.preventDefault();
            phHandleFilterTextSet(textSet);
            return;
        }

        const textClear = target.closest(".ph-js-filter-text-clear");
        if (textClear) {
            event.preventDefault();
            phHandleFilterTextClear(textClear);
            return;
        }

        const swatch = target.closest(".ph-js-filter-swatch");
        if (swatch) {
            event.preventDefault();
            const active = swatch.classList.contains("on");
            const changes = [];
            const forceCategory = swatch.getAttribute("data-force-category");
            if (forceCategory) changes.push({ param: "c", value: forceCategory, operation: "set", unique: false });
            changes.push({ param: swatch.getAttribute("data-param"), value: swatch.getAttribute("data-value"), operation: active ? "remove" : "set", unique: swatch.getAttribute("data-unique-value") == 1 });
            swatch.classList.toggle("on", !active);
            const vars = Joomla.getOptions("phVarsModPhocacartFilter") || {};
            startFullOverlay(PhocaFilterUrl.submit(changes, { isItemsView: vars.isItemsView, urlItemsView: vars.urlItemsView, filteredProductsOnly: 1, source: 1 }));
            return;
        }

        const priceBadge = target.closest(".ph-js-filter-remove-price");
        if (priceBadge) {
            event.preventDefault();
            const clearTarget = priceBadge.getAttribute("data-clear-target");
            const clearTarget2 = priceBadge.getAttribute("data-clear-target2");
            if (clearTarget) {
                phClearField("#" + clearTarget);
            }
            if (clearTarget2) {
                phClearField("#" + clearTarget2);
            }
            const vars = Joomla.getOptions("phVarsModPhocacartFilter") || {};
            startFullOverlay(PhocaFilterUrl.submit([
                { param: priceBadge.getAttribute("data-param"), operation: "clear", unique: true },
                { param: priceBadge.getAttribute("data-param2"), operation: "clear", unique: true }
            ], { isItemsView: vars.isItemsView, urlItemsView: vars.urlItemsView, filteredProductsOnly: 1, source: 1 }));
            return;
        }

        const parameterBadge = target.closest(".ph-js-filter-remove-param");
        if (parameterBadge) {
            event.preventDefault();
            phChangeFilter(
                parameterBadge.getAttribute("data-param"),
                parameterBadge.getAttribute("data-value"),
                0,
                "checked",
                0,
                0,
                2
            );
            return;
        }

        if (target.closest(".ph-js-filter-clear-all")) {
            const clearAll = target.closest(".ph-js-filter-clear-all");
            const phParams = Joomla.getOptions("phParamsPC") || {};
            const filterVars = Joomla.getOptions("phVarsModPhocacartFilter") || {};
            const searchVars = Joomla.getOptions("phVarsModPhocacartSearch") || {};
            const isItemsView = filterVars.isItemsView ?? searchVars.isItemsView;
            const clearUrl = filterVars.urlItemsViewWithoutParams || searchVars.urlItemsViewWithoutParams || clearAll.href;
            if (isItemsView == 1 && phParams.ajaxSearchingFilteringItems == 1 && typeof phUpdatePageAndParts === "function") {
                event.preventDefault();
                phUpdatePageAndParts(clearUrl, 1);
            } else {
                startFullOverlay(1);
            }
            return;
        }

        const searchSubmit = target.closest(".ph-js-search-submit");
        if (searchSubmit) {
            event.preventDefault();
            const input = phGetFilterInput(
                searchSubmit.getAttribute("data-container-id"),
                searchSubmit.getAttribute("data-param-name")
            );
            if (input) {
                phChangeSearch(searchSubmit.getAttribute("data-param"), input.value, 1);
            }
            return;
        }

        const searchClear = target.closest(".ph-js-search-clear");
        if (searchClear) {
            event.preventDefault();
            const inputId = searchClear.getAttribute("data-input-id");
            if (inputId) {
                phClearField("#" + inputId);
            }
            phChangeSearch(searchClear.getAttribute("data-param"), "", 0);
        }
    });

    document.addEventListener("keydown", function (event) {
        const target = event.target;
        if (!target || typeof target.closest !== "function" || !target.closest(".ph-js-search-input") || event.key !== "Enter") {
            return;
        }

        event.preventDefault();
        const submitButtonId = target.getAttribute("data-submit-btn-id");
        const submitButton = submitButtonId ? document.getElementById(submitButtonId) : null;
        if (submitButton) {
            submitButton.click();
        }
    });
}

// ------
// Events
// ------
function phInitializeFilterEvents() {
    document.querySelectorAll(".collapse").forEach(function(collapseElement) {
        collapseElement.addEventListener("shown.bs.collapse", function () {
            const parent = this.parentElement;
            if (!parent) {
                return;
            }
            parent.querySelectorAll(".glyphicon-triangle-right").forEach(function(element) {
                element.classList.remove("glyphicon-triangle-right");
                element.classList.add("glyphicon-triangle-bottom");
            });
            parent.querySelectorAll(".fa-caret-right").forEach(function(element) {
                element.classList.remove("fa-caret-right");
                element.classList.add("fa-caret-down");
            });
            /* SVG */
            let useT = parent.querySelector("svg use");
            if (useT) {
                let link = useT.getAttribute("xlink:href");
                if (link) {
                    link = link.replace(
                        "#pc-si-triangle-right",
                        "#pc-si-triangle-bottom"
                    );
                    useT.setAttribute("xlink:href", link);
                }
            }
        });

        collapseElement.addEventListener("hidden.bs.collapse", function () {
            const parent = this.parentElement;
            if (!parent) {
                return;
            }
            parent.querySelectorAll(".glyphicon-triangle-bottom").forEach(function(element) {
                element.classList.remove("glyphicon-triangle-bottom");
                element.classList.add("glyphicon-triangle-right");
            });
            parent.querySelectorAll(".fa-caret-down").forEach(function(element) {
                element.classList.remove("fa-caret-down");
                element.classList.add("fa-caret-right");
            });
            /* SVG */
            let useT = parent.querySelector("svg use");
            if (useT) {
                let link = useT.getAttribute("xlink:href");
                if (link) {
                    link = link.replace("#pc-si-triangle-bottom", "#pc-si-triangle-right");
                    useT.setAttribute("xlink:href", link);
                }
            }
        });
    });

    phPriceFilterRange();
    phInitializeFilterInteractionEvents();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', phInitializeFilterEvents);
} else {
    phInitializeFilterEvents();
}

// ------
// JS Phoca Cart Events
// ------

function phHandleSearchEvent(value) {
    
    const phParams	= Joomla.getOptions('phParamsPC');

    document.dispatchEvent(new CustomEvent('PhocaCart.search', {
		detail: {
			items: [{
				search_string: value
			}],
            params: [{
				ajaxSearchingFilteringItems: phParams['ajaxSearchingFilteringItems']
			}]
		}
    }));
}
