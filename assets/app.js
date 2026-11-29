document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    const searchInput = document.querySelector('#menu-search');
    const menuRows = document.querySelectorAll('[data-menu-row]');
    const menuSearchStatus = document.querySelector('#menu-search-status');
    const noMenuMatches = document.querySelector('#menu-search-empty');

    if (searchInput && menuRows.length && menuSearchStatus && noMenuMatches) {
        let timer;
        let controller;

        function setVisibleMenuRows(matches) {
            const matchingIds = new Set(matches.map(function (item) {
                return String(item.item_id);
            }));
            let visibleCount = 0;

            menuRows.forEach(function (row) {
                const visible = matchingIds.has(row.dataset.itemId);
                row.hidden = !visible;
                if (visible) {
                    visibleCount++;
                }
            });

            noMenuMatches.hidden = visibleCount > 0;
            return visibleCount;
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            if (controller) {
                controller.abort();
            }

            const search = searchInput.value.trim();
            if (search.length < 1) {
                menuRows.forEach(function (row) {
                    row.hidden = false;
                });
                noMenuMatches.hidden = true;
                menuSearchStatus.textContent = 'Type to filter the menu table.';
                return;
            }

            const normalizedSearch = search.toLocaleLowerCase();
            const localMatches = [];
            menuRows.forEach(function (row) {
                if (row.dataset.search.toLocaleLowerCase().includes(normalizedSearch)) {
                    localMatches.push({ item_id: row.dataset.itemId });
                }
            });
            setVisibleMenuRows(localMatches);
            menuSearchStatus.textContent = 'Searching menu…';
            timer = setTimeout(async function () {
                controller = new AbortController();
                try {
                    const query = new URLSearchParams({ route: 'api-menu', search: search });
                    const response = await fetch('index.php?' + query.toString(), {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal
                    });
                    const body = await response.json();
                    if (!response.ok) {
                        throw new Error(body.message || 'Menu search failed.');
                    }

                    const visibleCount = setVisibleMenuRows(body.data);
                    menuSearchStatus.textContent = visibleCount
                        + (visibleCount === 1 ? ' matching item.' : ' matching items.')
                        + ' Matching rows retain their edit and delete actions.';
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        menuSearchStatus.textContent = error.message || 'Could not load menu results.';
                    }
                }
            }, 300);
        });
    }

    const orderSearch = document.querySelector('#order-search');
    const orderRows = document.querySelectorAll('[data-order-row]');
    const orderSearchStatus = document.querySelector('#order-search-status');
    const noOrderMatches = document.querySelector('#order-search-empty');

    if (orderSearch && orderRows.length && orderSearchStatus && noOrderMatches) {
        function filterOrderRows() {
            const query = orderSearch.value.trim().toLocaleLowerCase();
            let visibleCount = 0;

            orderRows.forEach(function (row) {
                const matches = row.dataset.search.toLocaleLowerCase().includes(query);
                row.hidden = !matches;
                if (matches) {
                    visibleCount++;
                }
            });

            noOrderMatches.hidden = visibleCount > 0;
            orderSearchStatus.textContent = query
                ? visibleCount + (visibleCount === 1 ? ' matching order.' : ' matching orders.')
                : visibleCount + (visibleCount === 1 ? ' order.' : ' orders.');
            if (query) {
                orderSearchStatus.textContent += ' Matching rows retain their edit and delete actions.';
            }
        }

        orderSearch.addEventListener('input', filterOrderRows);
        filterOrderRows();
    }
});
