document.addEventListener('DOMContentLoaded', function() {
    const searchInput   = document.getElementById('regSearchInput');
    const dateSelect    = document.getElementById('dateFilterSelect');
    const tableBody     = document.getElementById('regsTableBody');
    const dateFromInput = document.getElementById('dateFrom');
    const dateToInput   = document.getElementById('dateTo');
    const clearRangeBtn = document.getElementById('clearDateRange');

    if (!tableBody) return;

    const todayStr = new Date().toISOString().split('T')[0];
    if (dateToInput) dateToInput.max = todayStr;
    if (dateFromInput) dateFromInput.max = todayStr;

    const now = new Date();

    if (dateSelect) {
        dateSelect.addEventListener('change', function() {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterRegistrations();
        });
    }

    if (dateFromInput) {
        dateFromInput.addEventListener('change', function() {
            if (dateSelect) dateSelect.value = 'all';
            if (dateToInput && dateToInput.value && this.value > dateToInput.value) {
                dateToInput.value = this.value;
            }
            filterRegistrations();
        });
    }

    if (dateToInput) {
        dateToInput.addEventListener('change', function() {
            if (dateSelect) dateSelect.value = 'all';
            if (dateFromInput && dateFromInput.value && this.value < dateFromInput.value) {
                dateFromInput.value = this.value;
            }
            filterRegistrations();
        });
    }

    if (clearRangeBtn) {
        clearRangeBtn.addEventListener('click', function() {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterRegistrations();
        });
    }

    function getPresetBoundary(filter) {
        const d = new Date();
        switch (filter) {
            case 'today':
                d.setHours(0, 0, 0, 0);
                return { from: d, to: new Date() };
            case 'this_week':
                d.setDate(d.getDate() - d.getDay());
                d.setHours(0, 0, 0, 0);
                return { from: d, to: new Date() };
            case 'this_month':
                d.setDate(1); d.setHours(0, 0, 0, 0);
                return { from: d, to: new Date() };
            case 'last_month': {
                const s = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                const e = new Date(now.getFullYear(), now.getMonth(), 0, 23, 59, 59);
                return { from: s, to: e };
            }
            case 'last_3_months': {
                const t = new Date();
                t.setMonth(t.getMonth() - 3); t.setHours(0, 0, 0, 0);
                return { from: t, to: new Date() };
            }
            case 'this_year': {
                return { from: new Date(now.getFullYear(), 0, 1), to: new Date() };
            }
            default:
                return null;
        }
    }

    function filterRegistrations() {
        const searchText = searchInput ? searchInput.value.toLowerCase() : '';
        const hasCustomFrom = dateFromInput && dateFromInput.value !== '';
        const hasCustomTo   = dateToInput && dateToInput.value   !== '';
        let boundary = null;

        if (hasCustomFrom || hasCustomTo) {
            const from = hasCustomFrom ? new Date(dateFromInput.value + 'T00:00:00') : new Date(0);
            const to   = hasCustomTo   ? new Date(dateToInput.value   + 'T23:59:59') : new Date();
            boundary = { from, to };
        } else {
            boundary = getPresetBoundary(dateSelect ? dateSelect.value : 'all');
        }

        const rows = tableBody.querySelectorAll('tr.reg-row');
        rows.forEach(row => {
            const text    = row.textContent.toLowerCase();
            const rowDate = new Date(row.getAttribute('data-date') + 'T00:00:00');
            const matchesSearch = text.includes(searchText);
            const matchesDate   = boundary ? (rowDate >= boundary.from && rowDate <= boundary.to) : true;
            row.style.display = (matchesSearch && matchesDate) ? '' : 'none';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keyup', filterRegistrations);
    }
});
