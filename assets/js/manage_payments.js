document.addEventListener('DOMContentLoaded', function() {
    const searchInput   = document.getElementById('paymentSearchInput');
    const statusSelect  = document.getElementById('statusFilterSelect');
    const dateSelect    = document.getElementById('pmtDateFilterSelect');
    const dateFromInput = document.getElementById('pmtDateFrom');
    const dateToInput   = document.getElementById('pmtDateTo');
    const clearBtn      = document.getElementById('pmtClearDate');
    const tableBody     = document.getElementById('paymentsTableBody');

    if (!tableBody) return;

    const todayStr = new Date().toISOString().split('T')[0];
    if (dateToInput) dateToInput.max = todayStr;
    if (dateFromInput) dateFromInput.max = todayStr;
    const now = new Date();

    if (dateSelect) {
        dateSelect.addEventListener('change', function() {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterPayments();
        });
    }

    if (dateFromInput) {
        dateFromInput.addEventListener('change', function() {
            if (dateSelect) dateSelect.value = 'all';
            if (dateToInput && dateToInput.value && this.value > dateToInput.value) {
                dateToInput.value = this.value;
            }
            filterPayments();
        });
    }

    if (dateToInput) {
        dateToInput.addEventListener('change', function() {
            if (dateSelect) dateSelect.value = 'all';
            if (dateFromInput && dateFromInput.value && this.value < dateFromInput.value) {
                dateFromInput.value = this.value;
            }
            filterPayments();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterPayments();
        });
    }

    function getPresetBoundary(filter) {
        const d = new Date();
        switch (filter) {
            case 'today': d.setHours(0,0,0,0); return { from: d, to: new Date() };
            case 'this_week': d.setDate(d.getDate()-d.getDay()); d.setHours(0,0,0,0); return { from: d, to: new Date() };
            case 'this_month': d.setDate(1); d.setHours(0,0,0,0); return { from: d, to: new Date() };
            case 'last_month': return { from: new Date(now.getFullYear(), now.getMonth()-1, 1), to: new Date(now.getFullYear(), now.getMonth(), 0, 23, 59, 59) };
            case 'last_3_months': { const t = new Date(); t.setMonth(t.getMonth()-3); t.setHours(0,0,0,0); return { from: t, to: new Date() }; }
            case 'this_year': return { from: new Date(now.getFullYear(), 0, 1), to: new Date() };
            default: return null;
        }
    }

    function filterPayments() {
        const searchText   = searchInput ? searchInput.value.toLowerCase() : '';
        const statusFilter = statusSelect ? statusSelect.value.toLowerCase() : 'all';
        const hasFrom = dateFromInput && dateFromInput.value !== '';
        const hasTo   = dateToInput && dateToInput.value !== '';
        let boundary = null;
        if (hasFrom || hasTo) {
            boundary = {
                from: hasFrom ? new Date(dateFromInput.value + 'T00:00:00') : new Date(0),
                to:   hasTo   ? new Date(dateToInput.value   + 'T23:59:59') : new Date()
            };
        } else {
            boundary = getPresetBoundary(dateSelect ? dateSelect.value : 'all');
        }
        tableBody.querySelectorAll('tr.payment-row').forEach(row => {
            const text   = row.textContent.toLowerCase();
            const status = row.getAttribute('data-status');
            const rowDate = new Date(row.getAttribute('data-date') + 'T00:00:00');
            const matchesSearch = text.includes(searchText);
            const matchesStatus = (statusFilter === 'all') || (status === statusFilter);
            const matchesDate   = boundary ? (rowDate >= boundary.from && rowDate <= boundary.to) : true;
            row.style.display = (matchesSearch && matchesStatus && matchesDate) ? '' : 'none';
        });
    }

    if (searchInput)  searchInput.addEventListener('keyup', filterPayments);
    if (statusSelect) statusSelect.addEventListener('change', filterPayments);
});
