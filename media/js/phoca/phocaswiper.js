const phSwiperModules = Joomla.getOptions("phSwiperModules") || {};

function phInitializeModuleSwipers() {
    const SwiperConstructor = window.Swiper;
    if (typeof SwiperConstructor !== "function") {
        console.error("Swiper is not available for the configured Phoca Cart modules.");
        return;
    }

    Object.values(phSwiperModules).forEach(function (moduleConfig) {
        if (!moduleConfig || !moduleConfig.selector || !moduleConfig.options) {
            console.error("A Phoca Cart Swiper module has invalid configuration.");
            return;
        }

        document.querySelectorAll(moduleConfig.selector).forEach(function (slider) {
            const scope = slider.closest(".swiper-container") || slider.parentElement;
            const options = { ...moduleConfig.options };

            if (options.navigation) {
                const nextButton = scope ? scope.querySelector(".swiper-button-next") : null;
                const previousButton = scope ? scope.querySelector(".swiper-button-prev") : null;

                if (nextButton && previousButton) {
                    options.navigation = {
                        ...(typeof options.navigation === "object" ? options.navigation : {}),
                        nextEl: nextButton,
                        prevEl: previousButton
                    };
                } else {
                    delete options.navigation;
                }
            }

            if (options.pagination) {
                const pagination = scope ? scope.querySelector(".swiper-pagination") : null;

                if (pagination) {
                    options.pagination = {
                        ...(typeof options.pagination === "object" ? options.pagination : {}),
                        el: pagination
                    };
                } else {
                    delete options.pagination;
                }
            }

            new SwiperConstructor(slider, options);
        });
    });
}

if (document.readyState === "complete") {
    phInitializeModuleSwipers();
} else {
    window.addEventListener("load", phInitializeModuleSwipers, { once: true });
}
