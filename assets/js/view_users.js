document.addEventListener('DOMContentLoaded', function() {
    const searchInput   = document.getElementById('userSearchInput');
    const roleSelect    = document.getElementById('roleFilterSelect');
    const dateSelect    = document.getElementById('usrDateFilterSelect');
    const dateFromInput = document.getElementById('usrDateFrom');
    const dateToInput   = document.getElementById('usrDateTo');
    const clearBtn      = document.getElementById('usrClearDate');
    const tableBody     = document.getElementById('usersTableBody');

    if (!tableBody) return;

    const todayStr = new Date().toISOString().split('T')[0];
    if (dateToInput) dateToInput.max = todayStr;
    if (dateFromInput) dateFromInput.max = todayStr;
    const now = new Date();

    if (dateSelect) {
        dateSelect.addEventListener('change', function() {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterUsers();
        });
    }

    if (dateFromInput) {
        dateFromInput.addEventListener('change', function() {
            if (dateSelect) dateSelect.value = 'all';
            if (dateToInput && dateToInput.value && this.value > dateToInput.value) {
                dateToInput.value = this.value;
            }
            filterUsers();
        });
    }

    if (dateToInput) {
        dateToInput.addEventListener('change', function() {
            if (dateSelect) dateSelect.value = 'all';
            if (dateFromInput && dateFromInput.value && this.value < dateFromInput.value) {
                dateFromInput.value = this.value;
            }
            filterUsers();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            filterUsers();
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

    function filterUsers() {
        const searchText = searchInput ? searchInput.value.toLowerCase() : '';
        const roleFilter = roleSelect ? roleSelect.value.toLowerCase() : 'all';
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

        tableBody.querySelectorAll('tr.user-row').forEach(row => {
            const text    = row.textContent.toLowerCase();
            const role    = row.getAttribute('data-role');
            const rowDate = new Date(row.getAttribute('data-date') + 'T00:00:00');
            const matchesSearch = text.includes(searchText);
            const matchesRole   = (roleFilter === 'all') || (role === roleFilter);
            const matchesDate   = boundary ? (rowDate >= boundary.from && rowDate <= boundary.to) : true;
            row.style.display = (matchesSearch && matchesRole && matchesDate) ? '' : 'none';
        });
    }

    if (searchInput) searchInput.addEventListener('keyup', filterUsers);
    if (roleSelect)  roleSelect.addEventListener('change', filterUsers);
});
