/* Public catalog categories for the shared front-end search panels. */
(function (window) {
    "use strict";

    const state = window.IslaCatalogSearch || (window.IslaCatalogSearch = {
        items: [],
        refresh: null
    });
    let lastLoaded = 0;
    let pending = null;

    const anchors = {
        venues: "venues",
        gowns: "gowns",
        suits: "groom",
        food: "food",
        packages: "packagesTitle",
        services: "additional-wedding-services",
        add_ons: "additional-wedding-services",
        additional_services: "additional-wedding-services",
        honeymoon_experience: "honeymoon-experience",
        romantic_extras: "special-romantic-extras"
    };

    function toItem(category) {
        const key = String(category.category || "").trim().toLowerCase();
        const label = String(category.label || key.replace(/[_-]+/g, " "));
        if (!key || !label) return null;
        const slug = key.replace(/[^a-z0-9-]+/g, "-").replace(/^-+|-+$/g, "");
        const anchor = anchors[key] || `catalog-${slug}`;
        const count = Math.max(0, Number(category.count) || 0);
        return {
            title: label,
            description: `Browse ${count} published ${label.toLowerCase()} service${count === 1 ? "" : "s"}`,
            keywords: `${label} ${key.replace(/[_-]+/g, " ")} category categories services wedding`,
            url: `Services.php#${anchor}`,
            catalogCategory: key
        };
    }

    function toServiceItem(service) {
        const id = Number(service.id);
        const title = String(service.name || "").trim();
        if (!Number.isInteger(id) || id < 1 || !title) return null;
        const available = Number(service.is_available) === 1;
        const label = String(service.category_label || service.category || "Wedding service")
            .replace(/[_-]+/g, " ");
        return {
            title,
            description: `${label} Â· ${available ? "Available for booking" : "Not available; view details only"}`,
            keywords: `${title} ${label} ${service.category || ""} ${service.description || ""} wedding service`,
            url: `Services.php#service-${id}`,
            catalogServiceId: id
        };
    }

    state.refresh = function refresh(force = false) {
        if (pending) return pending;
        if (!force && Date.now() - lastLoaded < 30000) return Promise.resolve(state.items);

        pending = fetch("../../api/catalog_categories.php", {
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" }
        })
            .then(response => response.json())
            .then(result => {
                if (!result || !result.success || !Array.isArray(result.categories)) return state.items;
                state.items = result.categories.map(toItem).filter(Boolean)
                    .concat(Array.isArray(result.services) ? result.services.map(toServiceItem).filter(Boolean) : []);
                lastLoaded = Date.now();
                window.dispatchEvent(new CustomEvent("isla:catalog-search-updated"));
                return state.items;
            })
            .catch(error => {
                console.warn("Catalog categories could not be loaded for search.", error);
                return state.items;
            })
            .finally(() => {
                pending = null;
            });

        return pending;
    };

    state.refresh();
    window.setInterval(() => state.refresh(true), 60000);
})(window);
