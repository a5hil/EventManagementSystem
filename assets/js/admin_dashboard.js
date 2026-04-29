document.addEventListener("DOMContentLoaded", function() {
    const data = window.dashboardData;
    if (!data) return;

    // Ticket Sales Chart
    const ctx1 = document.getElementById('ticketSalesChart');
    if (ctx1) {
        new Chart(ctx1.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Booked', 'Cancelled', 'Available'],
                datasets: [{
                    data: [data.ticketStats.booked, data.ticketStats.cancelled, data.ticketStats.available],
                    backgroundColor: ['#ff7c34', '#1c2331', '#d8dbe4'],
                    borderWidth: 4,
                    borderColor: '#ffffff',
                    cutout: '75%',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }

    // Revenue Chart
    const ctx2 = document.getElementById('revenueChart');
    if (ctx2) {
        new Chart(ctx2.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.activityLabels,
                datasets: [{
                    label: 'Bookings',
                    data: data.activityData,
                    backgroundColor: '#ff7c34',
                    borderRadius: 5,
                    barThickness: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { borderDash: [5, 5], drawBorder: false },
                        ticks: { stepSize: 1 }
                    },
                    x: { grid: { display: false, drawBorder: false } }
                },
                plugins: { legend: { display: false } }
            }
        });
    }

    // --- CALENDAR LOGIC ---
    const allEvents = data.allEvents || [];
    let currentDate = new Date(); 
    let selectedDateStr = null; 
    
    const eventsByDate = {};
    allEvents.forEach(ev => {
        if(!eventsByDate[ev.date]) eventsByDate[ev.date] = [];
        eventsByDate[ev.date].push(ev);
    });

    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

    function renderCalendar() {
        const year = currentDate.getFullYear();
        const month = currentDate.getMonth(); 
        const calendarMonthYear = document.getElementById('calendarMonthYear');
        if (!calendarMonthYear) return;

        calendarMonthYear.innerHTML = `${monthNames[month]} ${year} <i class="fa-solid fa-chevron-down ms-1" style="font-size: 0.8rem; color: var(--text-muted-light);"></i>`;
        
        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const daysInPrevMonth = new Date(year, month, 0).getDate();
        
        const grid = document.getElementById('calendarGrid');
        if (!grid) return;
        grid.innerHTML = '';
        
        for (let i = firstDay - 1; i >= 0; i--) {
            const dayNum = daysInPrevMonth - i;
            grid.appendChild(createCalCell(year, month - 1, dayNum, true));
        }
        
        for (let i = 1; i <= daysInMonth; i++) {
            grid.appendChild(createCalCell(year, month, i, false));
        }
        
        const totalCells = firstDay + daysInMonth;
        const remainingCells = 42 - totalCells;
        for (let i = 1; i <= remainingCells; i++) {
            grid.appendChild(createCalCell(year, month + 1, i, true));
        }
    }

    function createCalCell(year, month, day, isMuted) {
        const d = new Date(year, month, day);
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const dStr = String(d.getDate()).padStart(2, '0');
        const dateStr = `${y}-${m}-${dStr}`;
        
        const cell = document.createElement('div');
        cell.className = 'calendar-cell';
        if (isMuted) cell.classList.add('muted');
        
        if (selectedDateStr === dateStr) {
            cell.classList.add('active');
        }
        
        cell.textContent = d.getDate();
        
        if (eventsByDate[dateStr] && eventsByDate[dateStr].length > 0) {
            const dot = document.createElement('div');
            dot.className = 'event-dot';
            cell.appendChild(dot);
        }
        
        cell.onclick = () => {
            selectedDateStr = dateStr;
            renderCalendar(); 
            updateUpcomingEventCard(dateStr);
            updateEventList(dateStr);
        };
        
        return cell;
    }

    function updateUpcomingEventCard(dateStr) {
        const contentDiv = document.getElementById('upcomingEventContent');
        if (!contentDiv) return;
        const events = eventsByDate[dateStr];
        
        if (events && events.length > 0) {
            const ev = events[0]; 
            
            const evDate = new Date(ev.date + 'T00:00:00');
            const dateFmt = evDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            
            let timeStr = ev.time;
            try {
                const [h, m] = ev.time.split(':');
                const dateObj = new Date(); dateObj.setHours(h, m);
                timeStr = dateObj.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            } catch(e) {}
            
            let imgHtml = ev.image_path ? 
                `<img src="..${ev.image_path}" class="w-100" style="height: 180px; object-fit: cover;" alt="Event">` :
                `<img src="https://images.unsplash.com/photo-1514525253161-7a46d19cd819?ixlib=rb-4.0.3&w=800&q=80" class="w-100" style="height: 180px; object-fit: cover;" alt="Event">`;
                
            contentDiv.innerHTML = `
                <div class="rounded-4 overflow-hidden" style="border: 1px solid var(--primary-color);">
                    <div class="position-relative">
                        ${imgHtml}
                        <span class="position-absolute bg-white text-main fw-bold px-3 py-1 rounded-pill shadow-sm" style="top: 16px; left: 16px; font-size: 0.75rem;">Featured</span>
                    </div>
                    <div class="p-4" style="background-color: var(--widget-bg);">
                        <h5 class="fw-bold text-main mb-1" style="font-size: 1.15rem;">${ev.title}</h5>
                        <p class="text-muted mb-3" style="font-size: 0.85rem;">${ev.location}</p>
                        <p class="text-muted mb-4" style="font-size: 0.85rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                            ${ev.description.replace(/(<([^>]+)>)/gi, "")}
                        </p>
                        <div class="d-flex justify-content-between align-items-end pt-2">
                            <div class="d-flex align-items-start">
                                <i class="fa-regular fa-calendar text-main mt-1 me-3" style="font-size: 1.1rem;"></i>
                                <div>
                                    <div class="fw-bold text-main" style="font-size: 0.9rem;">${dateFmt}</div>
                                    <div class="text-muted" style="font-size: 0.8rem;">${timeStr}</div>
                                </div>
                            </div>
                            <a href="manage_events.php?edit=${ev.event_id}" class="btn btn-primary btn-sm rounded-pill px-4 py-2 fw-semibold">View Details</a>
                        </div>
                    </div>
                </div>
            `;
        } else {
            contentDiv.innerHTML = `
                <div class="p-4 text-center border rounded-4 bg-light mt-3">
                    <i class="fa-regular fa-calendar-xmark fa-3x text-muted mb-3"></i>
                    <h6 class="fw-bold text-main">No events on this date</h6>
                    <p class="text-muted m-0" style="font-size: 0.85rem;">Select another date to see scheduled events.</p>
                </div>
            `;
        }
    }

    function updateEventList(dateStr) {
        const listDiv = document.getElementById('calendarEventList');
        if (!listDiv) return;
        const events = eventsByDate[dateStr];
        listDiv.innerHTML = '';
        
        if (events && events.length > 0) {
            events.forEach((ev, idx) => {
                const evDate = new Date(ev.date + 'T00:00:00');
                const monthShort = evDate.toLocaleDateString('en-US', { month: 'short' });
                const dayNum = evDate.getDate();
                
                let timeStr = ev.time;
                try {
                    const [h, m] = ev.time.split(':');
                    const dateObj = new Date(); dateObj.setHours(h, m);
                    timeStr = dateObj.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
                } catch(e) {}
                
                const isFeatured = idx === 0;
                const cardClass = isFeatured ? 'cal-event-card featured' : 'cal-event-card';
                
                listDiv.innerHTML += `
                    <a href="manage_events.php?edit=${ev.event_id}" class="${cardClass}">
                        <div class="cal-date-block">
                            <span class="day">${dayNum}</span>
                            <span class="month">${monthShort}</span>
                        </div>
                        <div class="cal-event-info flex-grow-1 d-flex flex-column justify-content-center">
                            <h6>${ev.title}</h6>
                            <p class="d-flex align-items-center gap-2">
                                <span><i class="fa-solid fa-layer-group opacity-50 me-1"></i> Event</span>
                                <span><i class="fa-regular fa-clock opacity-50 me-1"></i> ${timeStr}</span>
                            </p>
                        </div>
                    </a>
                `;
            });
        }
    }

    const prevMonthBtn = document.getElementById('prevMonthBtn');
    const nextMonthBtn = document.getElementById('nextMonthBtn');
    if (prevMonthBtn) {
        prevMonthBtn.addEventListener('click', () => {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar();
        });
    }
    if (nextMonthBtn) {
        nextMonthBtn.addEventListener('click', () => {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar();
        });
    }

    renderCalendar();
});
