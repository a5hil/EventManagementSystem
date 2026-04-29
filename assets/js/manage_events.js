document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('eventSearchInput');
    const dateSelect = document.getElementById('evtDateFilterSelect');
    const dateFromInput = document.getElementById('evtDateFrom');
    const dateToInput = document.getElementById('evtDateTo');
    const clearBtn = document.getElementById('evtClearDate');
    const tableBody = document.getElementById('eventsTableBody');

    if (!tableBody) return;

    const now = new Date();
    const today = new Date(); today.setHours(0, 0, 0, 0);

    if (dateSelect) {
        dateSelect.addEventListener('change', function () {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterEvents();
        });
    }

    if (dateFromInput) {
        dateFromInput.addEventListener('change', function () {
            if (dateSelect) dateSelect.value = 'all';
            if (dateToInput && dateToInput.value && this.value > dateToInput.value) {
                dateToInput.value = this.value;
            }
            filterEvents();
        });
    }

    if (dateToInput) {
        dateToInput.addEventListener('change', function () {
            if (dateSelect) dateSelect.value = 'all';
            if (dateFromInput && dateFromInput.value && this.value < dateFromInput.value) {
                dateFromInput.value = this.value;
            }
            filterEvents();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterEvents();
        });
    }

    function getPresetBoundary(filter) {
        const d = new Date();
        switch (filter) {
            case 'upcoming':
                return { from: today, to: new Date(now.getFullYear() + 10, 0, 1) };
            case 'today': {
                const end = new Date(today); end.setHours(23, 59, 59);
                return { from: today, to: end };
            }
            case 'this_week': {
                const start = new Date(today);
                start.setDate(start.getDate() - start.getDay()); // Sunday
                const end = new Date(start); end.setDate(start.getDate() + 6); end.setHours(23, 59, 59);
                return { from: start, to: end };
            }
            case 'this_month': {
                const start = new Date(now.getFullYear(), now.getMonth(), 1);
                const end = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);
                return { from: start, to: end };
            }
            case 'next_month': {
                const start = new Date(now.getFullYear(), now.getMonth() + 1, 1);
                const end = new Date(now.getFullYear(), now.getMonth() + 2, 0, 23, 59, 59);
                return { from: start, to: end };
            }
            case 'next_3_months': {
                const end = new Date(now.getFullYear(), now.getMonth() + 3, now.getDate(), 23, 59, 59);
                return { from: today, to: end };
            }
            case 'past': {
                const yesterday = new Date(today); yesterday.setDate(yesterday.getDate() - 1); yesterday.setHours(23, 59, 59);
                return { from: new Date(0), to: yesterday };
            }
            default: return null;
        }
    }

    function filterEvents() {
        const searchText = searchInput ? searchInput.value.toLowerCase() : '';
        const hasFrom = dateFromInput && dateFromInput.value !== '';
        const hasTo = dateToInput && dateToInput.value !== '';
        let boundary = null;

        if (hasFrom || hasTo) {
            boundary = {
                from: hasFrom ? new Date(dateFromInput.value + 'T00:00:00') : new Date(0),
                to: hasTo ? new Date(dateToInput.value + 'T23:59:59') : new Date(8640000000000000)
            };
        } else {
            boundary = getPresetBoundary(dateSelect ? dateSelect.value : 'all');
        }

        tableBody.querySelectorAll('tr.event-row').forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowDate = new Date(row.getAttribute('data-date') + 'T00:00:00');
            const matchesSearch = text.includes(searchText);
            const matchesDate = boundary ? (rowDate >= boundary.from && rowDate <= boundary.to) : true;
            row.style.display = (matchesSearch && matchesDate) ? '' : 'none';
        });
    }

    if (searchInput) searchInput.addEventListener('keyup', filterEvents);

    // Initial run if needed
    if (dateSelect && dateSelect.value !== 'all') filterEvents();
});
