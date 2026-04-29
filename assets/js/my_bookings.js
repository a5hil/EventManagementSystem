document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('regSearchInput');
    const dateSelect = document.getElementById('dateFilterSelect');
    const tableBody = document.getElementById('regsTableBody');
    const dateFromInput = document.getElementById('dateFrom');
    const dateToInput = document.getElementById('dateTo');
    const clearRangeBtn = document.getElementById('clearDateRange');

    if (!tableBody) return;

    const now = new Date();

    if (searchInput) searchInput.addEventListener('input', filterRegistrations);

    if (dateSelect) {
        dateSelect.addEventListener('change', function () {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterRegistrations();
        });
    }

    [dateFromInput, dateToInput].forEach(el => {
        if (el) {
            el.addEventListener('change', function () {
                if (dateSelect) dateSelect.value = 'all';
                if (dateFromInput.value && dateToInput.value && dateFromInput.value > dateToInput.value) {
                    if (this === dateFromInput) dateToInput.value = this.value;
                    else dateFromInput.value = this.value;
                }
                filterRegistrations();
            });
        }
    });

    if (clearRangeBtn) {
        clearRangeBtn.addEventListener('click', function () {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterRegistrations();
        });
    }

    function getPresetBoundary(filter) {
        const d = new Date();
        d.setHours(0, 0, 0, 0);

        switch (filter) {
            case 'upcoming':
                return { from: d, to: new Date(8640000000000000) };
            case 'past':
                const yesterday = new Date(d); yesterday.setDate(d.getDate() - 1); yesterday.setHours(23, 59, 59);
                return { from: new Date(0), to: yesterday };
            case 'today':
                const endToday = new Date(d); endToday.setHours(23, 59, 59);
                return { from: d, to: endToday };
            case 'this_week': {
                const start = new Date(d); start.setDate(d.getDate() - d.getDay());
                const end = new Date(start); end.setDate(start.getDate() + 6); end.setHours(23, 59, 59);
                return { from: start, to: end };
            }
            case 'this_month': {
                const start = new Date(d.getFullYear(), d.getMonth(), 1);
                const end = new Date(d.getFullYear(), d.getMonth() + 1, 0, 23, 59, 59);
                return { from: start, to: end };
            }
            case 'next_month': {
                const start = new Date(d.getFullYear(), d.getMonth() + 1, 1);
                const end = new Date(d.getFullYear(), d.getMonth() + 2, 0, 23, 59, 59);
                return { from: start, to: end };
            }
            case 'this_year': {
                return { from: new Date(d.getFullYear(), 0, 1), to: new Date(d.getFullYear(), 11, 31, 23, 59, 59) };
            }
            default:
                return null;
        }
    }

    function filterRegistrations() {
        const searchText = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const hasCustomFrom = dateFromInput && dateFromInput.value !== '';
        const hasCustomTo = dateToInput && dateToInput.value !== '';
        let boundary = null;

        if (hasCustomFrom || hasCustomTo) {
            const from = hasCustomFrom ? new Date(dateFromInput.value + 'T00:00:00') : new Date(0);
            const to = hasCustomTo ? new Date(dateToInput.value + 'T23:59:59') : new Date(8640000000000000);
            boundary = { from, to };
        } else if (dateSelect && dateSelect.value !== 'all') {
            boundary = getPresetBoundary(dateSelect.value);
        }

        const rows = tableBody.querySelectorAll('tr.reg-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const rowDateStr = row.getAttribute('data-date');
            const rowDate = new Date(rowDateStr + 'T00:00:00');

            const title = row.querySelector('.text-main.fw-bold')?.textContent.toLowerCase() || '';
            const location = row.querySelector('.text-main.fw-medium')?.textContent.toLowerCase() || '';
            const status = row.querySelector('.status-pill')?.textContent.toLowerCase() || '';
            const bookingId = row.querySelector('.text-muted.fw-medium')?.textContent.toLowerCase() || '';

            const matchesSearch = !searchText ||
                title.includes(searchText) ||
                location.includes(searchText) ||
                status.includes(searchText) ||
                bookingId.includes(searchText);

            const matchesDate = !boundary || (rowDate >= boundary.from && rowDate <= boundary.to);

            if (matchesSearch && matchesDate) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        let noResultsRow = document.getElementById('noResultsRow');
        if (visibleCount === 0 && rows.length > 0) {
            if (!noResultsRow) {
                noResultsRow = document.createElement('tr');
                noResultsRow.id = 'noResultsRow';
                noResultsRow.innerHTML = `<td colspan="7" class="text-center py-5">
                    <div class="text-muted"><i class="fa-solid fa-magnifying-glass fa-2x mb-3"></i></div>
                    <h6 class="fw-bold">No bookings match your filters.</h6>
                </td>`;
                tableBody.appendChild(noResultsRow);
            }
            noResultsRow.style.display = '';
        } else if (noResultsRow) {
            noResultsRow.style.display = 'none';
        }
    }

    filterRegistrations();
});
