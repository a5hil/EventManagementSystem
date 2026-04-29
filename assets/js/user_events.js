document.addEventListener('DOMContentLoaded', function() {
    const searchInput  = document.getElementById('eventSearch');
    const priceSelect  = document.getElementById('priceFilter');
    const dateSelect   = document.getElementById('dateFilter');
    const items        = document.querySelectorAll('.event-item');

    if (items.length === 0) return;

    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    function getDateBoundary(filter) {
        switch (filter) {
            case 'today': {
                const end = new Date(today); end.setHours(23,59,59);
                return { from: today, to: end };
            }
            case 'this_week': {
                const start = new Date(today);
                start.setDate(start.getDate() - start.getDay());
                const end = new Date(start); end.setDate(start.getDate() + 6); end.setHours(23,59,59);
                return { from: start, to: end };
            }
            case 'this_month': {
                const start = new Date(now.getFullYear(), now.getMonth(), 1);
                const end   = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);
                return { from: start, to: end };
            }
            case 'next_month': {
                const start = new Date(now.getFullYear(), now.getMonth() + 1, 1);
                const end   = new Date(now.getFullYear(), now.getMonth() + 2, 0, 23, 59, 59);
                return { from: start, to: end };
            }
            default: return null;
        }
    }

    function filterEvents() {
        const term     = searchInput ? searchInput.value.toLowerCase() : '';
        const price    = priceSelect ? priceSelect.value : 'all';
        const dateBnd  = getDateBoundary(dateSelect ? dateSelect.value : 'all');

        items.forEach(item => {
            const title    = item.querySelector('.card-title')?.textContent.toLowerCase() || '';
            const location = item.querySelector('.event-location')?.textContent.toLowerCase() || '';
            const itemPrice = item.getAttribute('data-price');
            const itemDate  = new Date(item.getAttribute('data-date') + 'T00:00:00');

            const matchesSearch = title.includes(term) || location.includes(term);
            const matchesPrice  = (price === 'all') || (itemPrice === price);
            const matchesDate   = !dateBnd || (itemDate >= dateBnd.from && itemDate <= dateBnd.to);

            item.style.display = (matchesSearch && matchesPrice && matchesDate) ? '' : 'none';
        });
    }

    if (searchInput) searchInput.addEventListener('input',  filterEvents);
    if (priceSelect) priceSelect.addEventListener('change', filterEvents);
    if (dateSelect)  dateSelect.addEventListener('change',  filterEvents);
});
