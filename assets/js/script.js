document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    const searchInput = document.getElementById("searchInput");
    const searchForm = document.getElementById("searchForm");
    const grid = document.getElementById("countryGrid");
    const countryCount = document.getElementById("countryCount");
    const noResults = document.getElementById("noResults");
    const resetSearch = document.getElementById("resetSearch");

    // Samakan huruf besar/kecil dan aksen agar "Cote d'Ivoire" cocok dengan "Côte d'Ivoire".
    function normalize(value) {
        return String(value || "")
            .toLocaleLowerCase("id")
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .trim();
    }

    // ---------- Bendera yang gagal dimuat ----------

    function handleBrokenFlag(img) {
        if (img.dataset.flag === "hide") {
            const tile = img.closest(".wall-tile");
            if (tile) tile.hidden = true;
            return;
        }

        if (img.dataset.flag === "hide-mini") {
            const box = img.closest(".mini-flag");
            if (box) box.hidden = true;
            return;
        }

        const fallback = document.createElement("div");
        fallback.className = "flag-fallback";
        fallback.textContent = "Bendera tidak tersedia";
        img.replaceWith(fallback);
    }

    document.querySelectorAll("img[data-flag]").forEach(function (img) {
        const isSvg = /\.svg(\?|$)/i.test(img.currentSrc || img.src);

        if (img.complete && img.naturalWidth === 0 && !isSvg) {
            handleBrokenFlag(img);
            return;
        }

        img.addEventListener("error", function () {
            handleBrokenFlag(img);
        }, { once: true });
    });

    // ---------- Pencarian ----------

    if (!grid || !searchInput) return;

    const items = Array.from(
        grid.querySelectorAll("[data-country-card]")
    ).map(function (card) {
        return {
            card: card,
            name: normalize(card.dataset.name),
            capital: normalize(card.dataset.capital),
        };
    });

    function applySearch() {
        const keyword = normalize(searchInput.value);
        let visible = 0;

        items.forEach(function (item) {
            const matched =
                keyword === "" ||
                item.name.includes(keyword) ||
                item.capital.includes(keyword);

            item.card.hidden = !matched;
            if (matched) visible++;
        });

        if (countryCount) countryCount.textContent = visible;
        if (noResults) noResults.hidden = visible !== 0;
        grid.hidden = visible === 0;

        // Simpan kata kunci di URL supaya hasil pencarian bisa dibagikan.
        if (window.history && history.replaceState) {
            const url = new URL(window.location.href);

            if (searchInput.value.trim() === "") {
                url.searchParams.delete("q");
            } else {
                url.searchParams.set("q", searchInput.value.trim());
            }

            history.replaceState(null, "", url);
        }
    }

    searchInput.addEventListener("input", applySearch);

    if (searchForm) {
        searchForm.addEventListener("submit", function (event) {
            event.preventDefault();
            applySearch();

            const target = document.getElementById("negara");
            if (target) target.scrollIntoView({ behavior: "smooth" });
        });
    }

    if (resetSearch) {
        resetSearch.addEventListener("click", function () {
            searchInput.value = "";
            applySearch();
            searchInput.focus();
        });
    }

    // Tekan "/" untuk langsung mengetik di kolom cari, Esc untuk menghapus.
    document.addEventListener("keydown", function (event) {
        const tag = (event.target.tagName || "").toLowerCase();
        const typing = tag === "input" || tag === "textarea" || tag === "select";

        if (event.key === "/" && !typing && !event.metaKey && !event.ctrlKey) {
            event.preventDefault();
            searchInput.focus();
            searchInput.select();
        }

        if (event.key === "Escape" && event.target === searchInput && searchInput.value !== "") {
            searchInput.value = "";
            applySearch();
        }
    });

    applySearch();
});