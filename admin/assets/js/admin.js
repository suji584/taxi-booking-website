/**
 * admin/assets/js/admin.js
 * Handles sidebar toggling, mobile overlay, bottom nav, charts, and map tracking.
 */

document.addEventListener('DOMContentLoaded', function () {

    /* =============================================
       SIDEBAR TOGGLE (desktop hamburger + mobile)
    ============================================= */
    const sidebar       = document.querySelector('.admin-sidebar');
    const overlay       = document.getElementById('sidebar-overlay');
    const toggleBtn     = document.getElementById('sidebar-toggle');   // topbar hamburger
    const closeBtn      = document.getElementById('sidebar-close');    // sidebar × button
    const mobileMenuBtn = document.getElementById('mobile-menu-btn'); // bottom nav "More"

    function openSidebar() {
        if (!sidebar) return;
        sidebar.classList.add('open');
        if (overlay) { overlay.classList.add('active'); }
        document.body.style.overflow = 'hidden'; // prevent page scroll behind overlay
    }

    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('open');
        if (overlay) { overlay.classList.remove('active'); }
        document.body.style.overflow = '';
    }

    if (toggleBtn)     toggleBtn.addEventListener('click', openSidebar);
    if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openSidebar);
    if (closeBtn)      closeBtn.addEventListener('click', closeSidebar);
    if (overlay)       overlay.addEventListener('click', closeSidebar);

    // Close sidebar on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeSidebar();
    });

    // On resize: if widening back to desktop, remove open state
    window.addEventListener('resize', function () {
        if (window.innerWidth > 992) closeSidebar();
    });

    /* =============================================
       BOOTSTRAP TOOLTIPS
    ============================================= */
    if (typeof bootstrap !== 'undefined') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
    }
});

/* =============================================
   DASHBOARD CHARTS
============================================= */
function initDashboardCharts(revenueData, bookingData, statusData) {
    if (typeof Chart === 'undefined') return;

    const defaultOpts = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
    };

    // 1. Revenue Line Chart
    const revCtx = document.getElementById('revenueChart');
    if (revCtx) {
        new Chart(revCtx, {
            type: 'line',
            data: {
                labels: revenueData.labels || [],
                datasets: [{
                    label: 'Revenue (₹)',
                    data: revenueData.values || [],
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79,70,229,0.08)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#4f46e5',
                    pointRadius: 4,
                }]
            },
            options: {
                ...defaultOpts,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { family: 'Inter' } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Inter' } } }
                }
            }
        });
    }

    // 2. Bookings Bar Chart
    const bookCtx = document.getElementById('bookingsChart');
    if (bookCtx) {
        new Chart(bookCtx, {
            type: 'bar',
            data: {
                labels: bookingData.labels || [],
                datasets: [{
                    label: 'Bookings',
                    data: bookingData.values || [],
                    backgroundColor: '#3b82f6',
                    borderRadius: 6,
                }]
            },
            options: {
                ...defaultOpts,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { family: 'Inter' } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Inter' } } }
                }
            }
        });
    }

    // 3. Status Doughnut Chart
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.labels || ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
                datasets: [{
                    data: statusData.values || [0, 0, 0, 0],
                    backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
                    borderWidth: 2,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { family: 'Inter', size: 12 } }
                    }
                }
            }
        });
    }
}

/* =============================================
   LIVE TRACKING MAP (Leaflet.js)
============================================= */
let trackingMap;
let mapMarkers = {};

function initLiveTrackingMap() {
    if (typeof L === 'undefined') return;

    trackingMap = L.map('tracking-map').setView([13.0827, 80.2707], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(trackingMap);

    const mockDrivers = [
        { id: 1, name: "Ramesh Kumar",  lat: 13.0827, lng: 80.2707, status: "Online",  vehicle: "Sedan (TN-01-AB-1234)" },
        { id: 2, name: "Suresh Mani",   lat: 13.0406, lng: 80.2337, status: "Online",  vehicle: "Mini (TN-02-CD-5678)" },
        { id: 3, name: "Vijay Raj",     lat: 12.9815, lng: 80.2454, status: "Online",  vehicle: "SUV (TN-09-EF-9012)" },
        { id: 4, name: "Anand Sundar",  lat: 13.0067, lng: 80.2206, status: "Offline", vehicle: "Sedan (TN-07-GH-3456)" },
        { id: 5, name: "Karthik Raja",  lat: 13.0694, lng: 80.1948, status: "Online",  vehicle: "Mini (TN-10-JK-7890)" }
    ];

    const mkIcon = (color) => L.divIcon({
        className: '',
        html: `<div style="background:${color};width:14px;height:14px;border-radius:50%;border:3px solid #fff;box-shadow:0 0 8px rgba(0,0,0,.3);"></div>`,
        iconSize: [14, 14], iconAnchor: [7, 7]
    });

    mockDrivers.forEach(d => {
        const marker = L.marker([d.lat, d.lng], {
            icon: mkIcon(d.status === 'Online' ? '#10b981' : '#64748b')
        }).addTo(trackingMap);

        marker.bindPopup(`
            <strong>Driver:</strong> ${d.name}<br>
            <strong>Status:</strong> <span style="color:${d.status === 'Online' ? '#10b981' : '#64748b'}">${d.status}</span><br>
            <strong>Vehicle:</strong> ${d.vehicle}
        `);

        mapMarkers[d.id] = { marker, lat: d.lat, lng: d.lng, name: d.name, status: d.status };
    });

    // Simulate movement every 4 s
    setInterval(() => {
        for (let id in mapMarkers) {
            const d = mapMarkers[id];
            if (d.status === 'Online') {
                d.lat += (Math.random() - 0.5) * 0.003;
                d.lng += (Math.random() - 0.5) * 0.003;
                d.marker.setLatLng([d.lat, d.lng]);
            }
        }
    }, 4000);
}

function focusDriver(driverId) {
    const d = mapMarkers[driverId];
    if (d && trackingMap) {
        trackingMap.setView([d.lat, d.lng], 14, { animate: true });
        d.marker.openPopup();
    }
}
