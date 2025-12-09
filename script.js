// Patched script.js — applied patches A–F from the provided patch guide

document.addEventListener('DOMContentLoaded', () => {
    // Default Officials Data (Fallback)
    const DEFAULT_OFFICIALS = {
        "Leadership": ["Punong Barangay - HON. MARLOU C. ULANDAY"],
        "Barangay Councelor": ["Kagawad - HON. CONSOLACION G. APO (Education, Culture & Sports)", "Kagawad - HON. JADE M. SEVILLA (Livelihood & Ways and Means)", "Kagawad - HON. EMERLITA B. HERNANDEZ (Livelihood Program)", "Kagawad - HON. GABRIEL CESAR L. ALCANTARA (Health & Muslim Affairs)", "Kagawad - HON. BENITO G. RAMOS, JR (Peace and Order)", "Kagawad - HON. RICHARD E. GERONIMO (Transportation & Communication)", "Kagawad - HON. PATRICIA CARREON - LOMIBAO (Infrastructure & Family Relations)"],
        "SK Chairman": ["SK Chairman - HON. JULLES IVAN T. APO (Youth and Sports Development)"],
        "Barangay Staff": ["Barangay Secretary - FLORY M. PRADO", "Barangay Treasurer - RAYMUNDO A. ALCANTARA", "Administrative Officer - MARK PAUL N. ULANDAY"]
    };

    const state = {
        appointments: [], notifications: [], currentId: null,
        selectedTimeslot: null, calendarDate: new Date(),
        openPanel: null, viewMode: 'user', activeTab: 'Approved',
        officials: JSON.parse(JSON.stringify(DEFAULT_OFFICIALS)), 
        details: {
            address: "116 Mindanao Avenue, Barangay Tandang Sora, Quezon City",
            contact: "8-5598-720, 0929-5132453",
            email: "brgy.tandangsora@quezoncity.gov.ph",
            hours: "Monday - Friday, 8:00 AM - 5:00 PM"
        },
        faqs: [
            { id: 1, question: "How do I schedule an appointment?", answer: "Click the 'New Appointment' button. Note: Bookings must be made at least 2 days in advance." },
            { id: 2, question: "What are the requirements for a Barangay Clearance?", answer: "You typically need a valid ID and proof of residency (e.g., utility bill)." },
            { id: 3, question: "What are the office hours?", answer: "Monday to Friday, 8:00 AM to 5:00 PM. Closed on Weekends." },
            { id: 4, question: "Can I reschedule my appointment?", answer: "Yes, via the app, subject to available slots." },
            { id: 5, question: "Where is the Barangay Hall located?", answer: "116 Mindanao Avenue, Barangay Tandang Sora, Quezon City." },
            { id: 6, question: "Who do I contact for emergencies?", answer: "Hotline: 8-5598-720 or dial 911." }
        ]
    };
    
    const STORAGE_KEYS = { appointments: 'bams_appointments_v11', notifications: 'bams_notifications_v10', details: 'bams_details_v1', faqs: 'bams_faqs_v1', officials: 'bams_officials_v1' };
    const STATUS_TABS = ['Pending', 'Approved', 'Disapproved', 'Rescheduled', 'Cancelled'];

    const $ = s => document.querySelector(s);
    const $$ = s => document.querySelectorAll(s);
    // Helper: Safe event listener
    function safeAddEventListener(selector, event, handler) {
        const el = $(selector);
        if (el) el.addEventListener(event, handler);
    }
    const generateId = () => 'A' + Date.now().toString().slice(-6) + Math.floor(Math.random() * 1000);
    const formatDate = (d, options) => new Date(d).toLocaleDateString('en-US', options);
    const formatTime = t => { if (!t) return ''; const [h, m] = t.split(':'); return new Date(1970, 0, 1, h, m).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true }); };
    
    const saveData = () => { 
        // Only keep localStorage for details, faqs, officials, notifications
        localStorage.setItem(STORAGE_KEYS.details, JSON.stringify(state.details)); 
        localStorage.setItem(STORAGE_KEYS.faqs, JSON.stringify(state.faqs));
        localStorage.setItem(STORAGE_KEYS.officials, JSON.stringify(state.officials));
    };

    // --- Section C: mode-aware fetchAppointments (normalize IDs/status) ---
    function fetchAppointments() {
      const isAdmin = state.viewMode === 'admin';
      const url = isAdmin
        ? 'appointments_admin_action.php?action=list': 
        'appointments_action.php?action=list';
      fetch(url)
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            state.appointments = (data.appointments || []).map(a => ({
              ...a,
              id: String(a.id),
              status: String(a.status || '').trim(),
            }));
            refreshAll();
          } else {
            console.warn('[fetchAppointments] success=false', data);
          }
        })
        .catch(err => {
          console.error('[fetchAppointments] failed:', err);
        });
    }
    
    // --- Section B: robust findAppointment ---
    const findAppointment = id => state.appointments.find(a => String(a.id) === String(id));
    const saveNotifications = () => localStorage.setItem(STORAGE_KEYS.notifications, JSON.stringify(state.notifications));
    const createNotification = message => { state.notifications.unshift({ id: Date.now(), message, read: false, timestamp: new Date().toISOString() }); saveNotifications(); renderNotifications(); };
    
    const generateSampleData = () => {
        const today = new Date();
        const d = days => new Date(today.getTime() + (days + 2) * 864e5).toISOString().split('T')[0]; 
        return [{ id: 'A1001', official: state.officials["Leadership"][0], date: d(3), time: '09:00', respondent: 'Juan Dela Cruz', email: '1tonguecross@gmail.com', phone: '09123456789', purpose: 'Noise Complaint', status: 'Approved' }, { id: 'A1002', official: state.officials["Barangay Staff"][0], date: d(4), time: '14:00', respondent: 'Maria Santos', email: 'maria.s@sample.com', phone: '09123456789', purpose: 'Barangay Clearance', status: 'Pending' }];
    };
    const createStatusPill = status => `<span class="status-pill ${String(status).toLowerCase()}">${status}</span>`;

    // --- Render Functions ---
    
    const renderUIForViewMode = () => {
        const isUserMode = state.viewMode === 'user';
        if ($('.app')) {
            $('.app').classList.toggle('user-mode', isUserMode);
            $('.app').classList.toggle('admin-mode', !isUserMode);
        }
        if ($('#view-toggle-btn')) $('#view-toggle-btn').textContent = isUserMode ? 'Switch to Admin View' : 'Switch to User View';
        if ($('#user-name-sidebar')) $('#user-name-sidebar').textContent = isUserMode ? 'USER JUAN' : 'ADMIN';
        if ($('#user-email-sidebar')) $('#user-email-sidebar').textContent = isUserMode ? 'juan.d@sample.com' : 'admin@brgy.gov';
        if ($('#page-subtitle')) $('#page-subtitle').textContent = isUserMode ? 'Barangay Appointment Management System' : 'ADMINISTRATOR VIEW';
        if ($('#admin-stats-container')) $('#admin-stats-container').style.display = isUserMode ? 'none' : 'block';
        // NOTE: do NOT override state.activeTab here; initial default is set earlier
        renderTabs(); renderAppointmentsList(); renderDetailsPage(); renderFAQPage(); renderDashboardStats();
    };

    const renderTabs = () => { if ($('#status-tabs-container')) $('#status-tabs-container').innerHTML = STATUS_TABS.map(tab => `<button class="status-tab ${state.activeTab === tab ? 'active' : ''}" data-tab="${tab}">${tab}</button>`).join(''); };
    
    const renderAppointmentsList = () => {
        // Section D: case-insensitive status filter
        const filtered = state.appointments.filter(a =>
          String(a.status).toLowerCase() === String(state.activeTab).toLowerCase()
        );
        const container = $('#appointments-list');
        if (!container) return;
        const getTitle = (app) => state.viewMode === 'admin' ? app.respondent : app.official;
        const getSubtitle = (app) => state.viewMode === 'admin' ? app.official : app.purpose;
        container.innerHTML = filtered.length ? filtered.map(a => `<div class="appointment" data-id="${a.id}"><div style="flex:1"><h4>${getTitle(a)}</h4><div class="meta">${getSubtitle(a)}</div><div class="small-muted" style="margin-top:6px">ID: ${a.id}</div></div><div style="text-align:right"><div style="margin-bottom:6px">${a.date ? formatDate(a.date, {month:'short', day:'numeric'}) : ''}</div><div class="small-muted">${formatTime(a.time)}</div><div style="margin-top:8px">${createStatusPill(a.status)}</div></div></div>`).join('') : `<div class="small-muted" style="text-align:center; padding: 20px;">No ${state.activeTab.toLowerCase()} appointments.</div>`;
    };

    const renderDashboardStats = () => {
        const grouped = state.appointments.reduce((acc, a) => { (acc[a.status] = acc[a.status] || []).push(a); return acc; }, {});
        if ($('#dashboard-list')) {
            $('#dashboard-list').innerHTML = STATUS_TABS.map(status => { const list = grouped[status] || []; return `<div style="display:flex; justify-content:space-between; padding: 8px 0; border-bottom:1px solid #eee;"><span>${createStatusPill(status)}</span><span style="font-weight:700">${list.length}</span></div>` }).join('');
        }
    };
    
    const renderAllRequests = () => {
        const sorted = [...state.appointments].sort((a,b) => new Date(b.date) - new Date(a.date));
        const getTitle = (app) => state.viewMode === 'admin' ? app.respondent : app.official;
        if ($('#all-requests-list')) {
            $('#all-requests-list').innerHTML = sorted.map(a => `<div class="appointment" data-id="${a.id}"><div style="flex:1"><h4>${getTitle(a)}</h4><div class="meta">${a.purpose}</div><div class="small-muted">ID: ${a.id}</div></div><div style="text-align:right">${createStatusPill(a.status)}<div class="small-muted" style="margin-top:6px">${formatDate(a.date, {dateStyle: 'medium'})}</div></div></div>`).join('');
        }
    };

    const renderCalendar = () => {
        const date = state.calendarDate;
        if ($('#calendar-title')) $('#calendar-title').textContent = `${date.toLocaleString('default', { month: 'long' })} ${date.getFullYear()}`;
        const grid = $('#calendar-grid');
        if (!grid) return;
        if ($('#calendar-header')) $('#calendar-header').innerHTML = ['S','M','T','W','T','F','S'].map(d => `<div>${d}</div>`).join('');
        grid.innerHTML = '';
        const month = date.getMonth(), year = date.getFullYear();
        const firstDay = new Date(year, month, 1).getDay(), daysInMonth = new Date(year, month + 1, 0).getDate();
        for (let i = 0; i < firstDay; i++) grid.innerHTML += `<div class="cal-day other-month"></div>`;
        for (let day = 1; day <= daysInMonth; day++) {
            const today = new Date(), isToday = day === today.getDate() && month === today.getMonth() && year === today.getFullYear() ? 'is-today' : '';
            const dayAppointments = state.appointments.filter(a => { const aDate = new Date(a.date); return aDate.getFullYear() === year && aDate.getMonth() === month && aDate.getDate() === day; });
            const eventsHtml = dayAppointments.map(a => { const name = state.viewMode === 'admin' ? (a.respondent || '').split(' ')[0] : (a.official || '').split(' ')[0]; const statusClass = String(a.status).toLowerCase(); return `<div class="cal-event ${statusClass}" data-id="${a.id}">${formatTime(a.time)} ${name}</div>`; }).join('');
            grid.innerHTML += `<div class="cal-day ${isToday}"><div class="num">${day}</div>${eventsHtml}</div>`;
        }
    };

    const renderNotifications = () => {
        const unreadCount = state.notifications.filter(n => !n.read).length;
        if ($('#notification-dot')) $('#notification-dot').classList.toggle('visible', unreadCount > 0);
        if ($('#notification-panel')) {
            $('#notification-panel').innerHTML = state.notifications.length ? state.notifications.map(n => `<div class="notification-item ${n.read ? '' : 'unread'}" data-nid="${n.id}"><div>${n.message}</div><div class="notification-time">${new Date(n.timestamp).toLocaleString()}</div></div>`).join('') : '<div class="notification-item small-muted">No notifications.</div>';
        }
    };

    const renderDetailsPage = () => {
        if ($('#admin-edit-details-btn')) $('#admin-edit-details-btn').style.display = state.viewMode === 'admin' ? 'block' : 'none';
        if ($('#admin-details-editor')) $('#admin-details-editor').style.display = 'none'; 
        if ($('#info-content')) $('#info-content').style.display = 'block';
        let infoHTML = `
            <p><strong>Address:</strong> ${state.details.address}</p>
            <p><strong>Contact:</strong> ${state.details.contact}</p>
            <p><strong>Email Address:</strong> ${state.details.email}</p>
            <p><strong>Office Hours:</strong> ${state.details.hours}</p>
            <p><strong>Status:</strong> <span style="color:#198754; font-weight:600">System operational 24/7</span></p>
            <hr>
            <h3>Barangay Officials</h3>
            <ul id="officials-list">`;
        for (const group in state.officials) {
            if(state.officials[group].length > 0) {
                infoHTML += `<li><h4 style="margin:10px 0 5px 0">${group}</h4></li>`;
                state.officials[group].forEach(official => {
                    infoHTML += `<li>${official.replace(/ \(.+\)/, '')}</li>`;
                });
            }
        }
        if ($('#info-content')) $('#info-content').innerHTML = infoHTML + '</ul>';
    };

    const renderOfficialsEditorList = () => {
        const container = $('#admin-officials-list');
        if (!container) return;
        let html = '';
        for (const group in state.officials) {
            state.officials[group].forEach((official, index) => {
                html += `
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; border-bottom:1px solid #f0f0f0; padding-bottom:4px;">
                    <div style="font-size:13px;">
                        <span style="font-weight:600; color:#6c757d; font-size:11px; display:block;">${group}</span>
                        ${official}
                    </div>
                    <button class="btn danger small" onclick="deleteOfficial('${group}', ${index})">×</button>
                </div>`;
            });
        }
        container.innerHTML = html;
    };

    window.deleteOfficial = (group, index) => {
        if(confirm(`Remove this official?`)) {
            state.officials[group].splice(index, 1);
            renderOfficialsEditorList();
        }
    };

    const renderFAQPage = () => {
        if ($('#admin-add-faq-btn')) $('#admin-add-faq-btn').style.display = state.viewMode === 'admin' ? 'block' : 'none';
        if ($('#admin-faq-editor')) $('#admin-faq-editor').style.display = 'none';
        if ($('#faq-content')) {
            $('#faq-content').innerHTML = state.faqs.map(item => `<details class="faq-item"><summary>${item.question}</summary><div class="faq-answer">${item.answer}${state.viewMode === 'admin' ? `<br><button class="btn small danger" style="margin-top:10px" onclick="deleteFAQ(${item.id})">Delete</button>` : ''}</div></details>`).join('');
        }
    };
    window.deleteFAQ = (id) => { if(confirm('Delete this FAQ?')) { state.faqs = state.faqs.filter(f => f.id !== id); saveData(); renderFAQPage(); }};

    const populateOfficialsDropdown = () => {
        const select = $('#new-official'); 
        if (!select) return;
        select.innerHTML = '';
        for (const group in state.officials) { 
            if(state.officials[group].length > 0) {
                const optgroup = document.createElement('optgroup'); 
                optgroup.label = group; 
                state.officials[group].forEach(official => { 
                    const option = document.createElement('option'); 
                    option.value = official; 
                    option.textContent = official; 
                    optgroup.appendChild(option); 
                }); 
                select.appendChild(optgroup); 
            }
        }
    };

    const populateTimeDropdown = () => {
        const select = $('#new-time');
        if (!select) return;
        select.innerHTML = '';
        const start = 8; const end = 17;
        for (let hour = start; hour <= end; hour++) {
            const h12 = hour > 12 ? hour - 12 : hour;
            const ampm = hour >= 12 ? 'PM' : 'AM';
            select.add(new Option(`${h12}:00 ${ampm}`, `${hour.toString().padStart(2, '0')}:00`));
            if (hour !== end) {
                select.add(new Option(`${h12}:30 ${ampm}`, `${hour.toString().padStart(2, '0')}:30`));
            }
        }
    };

    const getMinDate = () => {
        const date = new Date();
        date.setDate(date.getDate() + 2);
        return date.toISOString().split('T')[0];
    };

    const restrictWeekends = (inputSelector) => {
        const input = $(inputSelector);
        if (!input) return;
        input.addEventListener('input', function() {
            if (!this.value) return;
            const date = new Date(this.value);
            const day = date.getDay();
            if (day === 0 || day === 6) {
                alert('Appointments are not available on Weekends (Saturday & Sunday). Please select a weekday.');
                this.value = ''; 
            }
        });
    };

    const openPanel = (panelId, appointmentId = null) => {
        closeAllPanels();
        if (panelId === 'new-appointment-panel') { 
            const minDate = getMinDate();
            if ($('#new-date')) {
                $('#new-date').min = minDate; 
                $('#new-date').value = minDate; 
                const d = new Date(minDate);
                if(d.getDay() === 0 || d.getDay() === 6) $('#new-date').value = '';
            }
        }
        if (appointmentId) {
            state.currentId = appointmentId;
            const a = findAppointment(appointmentId);
            if (!a) return;
            if ($('#panel-title')) $('#panel-title').textContent = `Appointment #${a.id}`;
            if ($('#panel-status')) $('#panel-status').innerHTML = createStatusPill(a.status);
            if ($('#panel-official')) $('#panel-official').textContent = a.official;
            if ($('#panel-datetime')) $('#panel-datetime').textContent = `${a.date ? formatDate(a.date, {dateStyle:'full'}) : '—'} at ${formatTime(a.time) || '—'}`;
            if ($('#panel-name')) $('#panel-name').textContent = a.respondent;
            if ($('#panel-email')) $('#panel-email').textContent = a.email || '—';
            if ($('#panel-phone')) $('#panel-phone').textContent = a.phone || '—';
            if ($('#panel-purpose')) $('#panel-purpose').textContent = a.purpose;
            const qrWrapper = $('#detail-qr-wrapper');
            const qrContainer = $('#detail-qr-container');
            if (qrContainer) qrContainer.innerHTML = '';
            if (state.viewMode === 'user' && String(a.status).toLowerCase() === 'approved') {
                if (qrWrapper) qrWrapper.style.display = 'flex';
                if (qrContainer) new QRCode(qrContainer, { text: JSON.stringify({ id: a.id, name: a.respondent, date: a.date }), width: 128, height: 128 });
            } else {
                if (qrWrapper) qrWrapper.style.display = 'none';
            }
            // Show admin actions for pending appointments in admin view
            if (state.viewMode === 'admin' && String(a.status).toLowerCase() === 'pending') {
                if ($('#admin-actions-panel')) {
                    $('#admin-actions-panel').style.display = 'flex';
                }
            } else {
                if ($('#admin-actions-panel')) {
                    $('#admin-actions-panel').style.display = 'none';
                }
            }
            panelId = 'detail-panel';
        }
        if ($(`#${panelId}`)) $(`#${panelId}`).classList.add('open');
        if ($('#panel-overlay')) $('#panel-overlay').classList.add('visible');
        state.openPanel = panelId;
    };
    
    const closeAllPanels = () => { if (state.openPanel && $(`#${state.openPanel}`)) { $(`#${state.openPanel}`).classList.remove('open'); } if ($('#panel-overlay')) $('#panel-overlay').classList.remove('visible'); state.openPanel = null; state.currentId = null; };
    
    // --- Section E: handleAction routes admin actions to server and keeps user actions local ---
    const handleAction = async (action) => {
    const id = state.currentId;
    if (!id) return;

    const isAdmin = state.viewMode === 'admin';

    const postAdmin = async (payload) => {
        const res = await fetch('appointments_admin_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        });
        return res.json();
    };

  try {
    switch (action) {

      case 'admin-approve': {
        if (!isAdmin) return alert('Admin only.');
        const resp = await postAdmin({ action: 'approve', appointment_id: String(id) });
        if (!resp.success) return alert(resp.message || 'Approve failed.');
        createNotification(`Appointment #${id} has been Approved.`);
        break;
      }

      case 'admin-disapprove': {
        if (!isAdmin) return alert('Admin only.');
        const resp = await postAdmin({ action: 'disapprove', appointment_id: String(id) });
        if (!resp.success) return alert(resp.message || 'Disapprove failed.');
        createNotification(`Appointment #${id} has been Disapproved.`);
        break;
      }

      case 'user-cancel': {
        if (!confirm('Cancel this appointment?')) return;

        if (isAdmin) {
          const resp = await postAdmin({ action: 'cancel', appointment_id: String(id) });
          if (!resp.success) return alert(resp.message || 'Cancel failed.');
        } else {
          const resp = await fetch('appointments_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'cancel', appointment_id: String(id) }),
          }).then(r => r.json());

          if (!resp.success) return alert(resp.message || 'Cancel failed.');
        }

        createNotification(`Appointment #${id} has been Cancelled.`);
        break;
      }

      case 'user-reschedule': {
        const appt = findAppointment(id);
        if (!appt) return;

        state.selectedTimeslot = null;
        $$('.slot').forEach(s => s.classList.remove('selected'));

        openPanel('reschedule-panel');
        $('#reschedule-date').value = appt.date || '';
        $('#reschedule-date').min = getMinDate();

        $('#timeslots').innerHTML = [
          '08:00','08:30','09:00','09:30','10:00','10:30','11:00',
          '13:00','13:30','14:00','14:30'
        ].map(s => `<div class="slot" data-time="${s}">${formatTime(s)}</div>`).join('');

        return; // wait for user to confirm
      }

      case 'confirm-reschedule': {
        const date = $('#reschedule-date').value;
        const time = state.selectedTimeslot;

        if (!date || !time) return alert('Please choose a date and time.');

        if (isAdmin) {
          const resp = await postAdmin({ action: 'reschedule', appointment_id: String(id), date, time });
          if (!resp.success) return alert(resp.message || 'Reschedule failed.');
        } else {
          const resp = await fetch('appointments_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'reschedule', appointment_id: String(id), date, time }),
          }).then(r => r.json());

          if (!resp.success) return alert(resp.message || 'Reschedule failed.');
        }

        createNotification(`Appointment #${id} has been Rescheduled.`);
        break;
      }

      case 'user-print': {
        const appToPrint = findAppointment(id);
        if (!appToPrint) return;

        const qrWrapper = $('#detail-qr-wrapper');
        const qrVisible = qrWrapper && qrWrapper.style.display !== 'none';
        const qrImg = $('#detail-qr-container img')
          ? $('#detail-qr-container img').src
          : '';

        $('#printable-area').innerHTML = `
          <div style="padding:40px; font-family:sans-serif; text-align:center;">
            ${qrVisible ? `<img src="${qrImg}" style="width:200px;height:200px;margin-bottom:20px;">` : ''}
            <h2>Appointment Confirmation</h2>
            <div style="text-align:left; max-width:400px; margin:0 auto;">
              <p><strong>ID:</strong> ${appToPrint.id}</p>
              <p><strong>Name:</strong> ${appToPrint.respondent}</p>
              <p><strong>Date:</strong> ${appToPrint.date}</p>
              <p><strong>Time:</strong> ${appToPrint.time}</p>
              <p><strong>Purpose:</strong> ${appToPrint.purpose}</p>
            </div>
          </div>
        `;

        window.print();
        break;
      }

    } // END switch

    closeAllPanels();
    fetchAppointments();

  } catch (err) {
    console.error('[handleAction] failed:', err);
    alert('Network error.');
  }
};


    const refreshAll = () => { renderAppointmentsList(); renderDashboardStats(); renderCalendar(); renderAllRequests(); };

    const showView = (viewId) => {
        // Hide all views and main buttons
        $$('.page').forEach(v => v.style.display = 'none');
        $('#main-buttons').style.display = 'none';
        // Show the selected view
        if (viewId === 'main-buttons') {
            $('#main-buttons').style.display = 'flex';
        } else {
            $(`#${viewId}`).style.display = 'block';
        }
    };

    // Event Listeners (safe)
    $$("a[data-route]").forEach(el => el.addEventListener('click', e => {
        e.preventDefault();
        $$("a[data-route]").forEach(a => a.classList.remove('active'));
        el.classList.add('active');
        $$(".page").forEach(p => p.style.display = 'none');
        if ($(`#page-${el.dataset.route}`)) $(`#page-${el.dataset.route}`).style.display = 'block';
        renderAllRequests();
    }));
    safeAddEventListener('#view-toggle-btn', 'click', () => { state.viewMode = state.viewMode === 'user' ? 'admin' : 'user'; state.activeTab = state.viewMode === 'admin' ? 'Pending' : 'Approved'; renderUIForViewMode(); });
    safeAddEventListener('#status-tabs-container', 'click', e => { if (e.target.classList.contains('status-tab')) { state.activeTab = e.target.dataset.tab; renderTabs(); renderAppointmentsList(); }});
    safeAddEventListener('#appointments-list', 'click', e => {
        const card = e.target.closest('.appointment');
        if (card) {
            console.log('Appointment card clicked:', card.dataset.id);
            openPanel('detail-panel', card.dataset.id);
        } else {
            console.log('No appointment card found on click.');
        }
    });
    safeAddEventListener('#all-requests-list', 'click', e => { const card = e.target.closest('.appointment'); if (card) openPanel(null, card.dataset.id); });
    safeAddEventListener('#calendar-grid', 'click', e => { const ev = e.target.closest('.cal-event'); if (ev) openPanel(null, ev.dataset.id); });
    safeAddEventListener('#notification-btn', 'click', (e) => { 
        e.stopPropagation(); 
        if ($('#notification-panel')) $('#notification-panel').classList.toggle('open'); 
    });
    // Close notification on outside click
    document.addEventListener('click', (e) => {
        const panel = $('#notification-panel');
        const btn = $('#notification-btn');
        if (panel && btn && panel.classList.contains('open') && !panel.contains(e.target) && !btn.contains(e.target)) {
            panel.classList.remove('open');
        }
    });
    safeAddEventListener('#menu-toggle-btn', 'click', () => { if ($('.sidebar')) $('.sidebar').classList.add('open'); if ($('#mobile-overlay')) $('#mobile-overlay').classList.add('visible'); });
    safeAddEventListener('#mobile-overlay', 'click', () => { if ($('.sidebar')) $('.sidebar').classList.remove('open'); if ($('#mobile-overlay')) $('#mobile-overlay').classList.remove('visible'); });
    safeAddEventListener('#panel-overlay', 'click', closeAllPanels);
    $$('.panel').forEach(p => p.addEventListener('click', e => { const btn = e.target.closest('button[data-action]'); if (btn) handleAction(btn.dataset.action); }));
    safeAddEventListener('#new-appointment-btn', 'click', () => { openPanel('new-appointment-panel'); });
    safeAddEventListener('#view-appointments-btn', 'click', () => { showView('page-home'); });
    safeAddEventListener('#view-calendar-btn', 'click', () => { showView('page-home'); });
    safeAddEventListener('#view-faq-btn', 'click', () => { showView('page-faq'); });
    safeAddEventListener('#view-profile-btn', 'click', () => { showView('page-details'); });
    safeAddEventListener('#back-to-main', 'click', () => { showView('main-buttons'); });
    safeAddEventListener('#reset-sample-btn', 'click', () => { if (confirm('Reset all data?')) { localStorage.clear(); location.reload(); }});
    safeAddEventListener('#min-cal-btn', 'click', function() { this.textContent = this.textContent === '−' ? '+' : '−'; if (this.closest('.card')) this.closest('.card').classList.toggle('minimized'); });
    safeAddEventListener('#prev-month', 'click', () => { state.calendarDate.setMonth(state.calendarDate.getMonth() - 1); renderCalendar(); });
    safeAddEventListener('#next-month', 'click', () => { state.calendarDate.setMonth(state.calendarDate.getMonth() + 1); renderCalendar(); });
    safeAddEventListener('#timeslots', 'click', e => {
        if(e.target.classList.contains('slot')) {
            $$('.slot').forEach(s => s.classList.remove('selected'));
            e.target.classList.add('selected');
            state.selectedTimeslot = e.target.dataset.time;
        }
    });
    if ($('button[data-action="save-new"]')) {
        $('button[data-action="save-new"]').addEventListener('click', () => {
            const name = $('#new-name') ? $('#new-name').value : '',
                email = $('#new-email') ? $('#new-email').value : '',
                phone = $('#new-phone') ? $('#new-phone').value : '',
                official = $('#new-official') ? $('#new-official').value : '',
                purpose = $('#new-purpose') ? $('#new-purpose').value : '',
                date = $('#new-date') ? $('#new-date').value : '',
                time = $('#new-time') ? $('#new-time').value : '';
            if (!name || !official || !purpose || !date || !time) return alert('Please fill in all required fields.');
            // --- Section F: ensure submit posts to appointment_action.php ---
            fetch('appointments_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'submit',
                    name, email, phone, official, purpose, date, time
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Appointment submitted!');
                    closeAllPanels();
                    fetchAppointments(); // Reload appointments from backend
                    renderUIForViewMode(); // Force UI refresh for admin
                } else {
                    alert(data.message || 'Error submitting appointment.');
                }
            })
            .catch(() => alert('Network error.'));
            ['#new-name','#new-email','#new-phone','#new-purpose','#new-date'].forEach(s => { if ($(s)) $(s).value = ''; });
        });
    }

    // Ensure confirm-reschedule always fires even if the button is outside .panel
    safeAddEventListener('button[data-action="confirm-reschedule"]', 'click', (e) => {
        e.stopPropagation();
        handleAction('confirm-reschedule');
    });


    // --- FAQ Editor Listeners ---
    safeAddEventListener('#admin-add-faq-btn', 'click', () => { if ($('#admin-faq-editor')) $('#admin-faq-editor').style.display = 'block'; if ($('#edit-faq-q')) $('#edit-faq-q').value = ''; if ($('#edit-faq-a')) $('#edit-faq-a').value = ''; });
    safeAddEventListener('#cancel-faq-btn', 'click', () => { if ($('#admin-faq-editor')) $('#admin-faq-editor').style.display = 'none'; });
    safeAddEventListener('#save-faq-btn', 'click', () => {
        const q = $('#edit-faq-q') ? $('#edit-faq-q').value : '', a = $('#edit-faq-a') ? $('#edit-faq-a').value : '';
        if(!q || !a) return alert('Fill all fields');
        state.faqs.push({ id: Date.now(), question: q, answer: a });
        saveData(); renderFAQPage(); if ($('#admin-faq-editor')) $('#admin-faq-editor').style.display = 'none';
    });

    // --- Details Editor Listeners ---
    safeAddEventListener('#admin-edit-details-btn', 'click', () => {
        if ($('#admin-details-editor')) $('#admin-details-editor').style.display = 'block';
        if ($('#info-content')) $('#info-content').style.display = 'none';
        if ($('#admin-edit-details-btn')) $('#admin-edit-details-btn').style.display = 'none';
        if ($('#edit-address')) $('#edit-address').value = state.details.address;
        if ($('#edit-contact')) $('#edit-contact').value = state.details.contact;
        if ($('#edit-email')) $('#edit-email').value = state.details.email;
        if ($('#edit-hours')) $('#edit-hours').value = state.details.hours;
        renderOfficialsEditorList();
    });
    safeAddEventListener('#cancel-details-btn', 'click', () => { renderDetailsPage(); });
    safeAddEventListener('#add-official-btn', 'click', () => {
        const cat = $('#new-official-category') ? $('#new-official-category').value : '', name = $('#new-official-name') ? $('#new-official-name').value : '';
        if(!name) return alert('Enter name');
        if (state.officials[cat]) state.officials[cat].push(name);
        if ($('#new-official-name')) $('#new-official-name').value = '';
        renderOfficialsEditorList();
    });
    safeAddEventListener('#save-details-btn', 'click', () => {
        state.details = {
            address: $('#edit-address') ? $('#edit-address').value : state.details.address,
            contact: $('#edit-contact') ? $('#edit-contact').value : state.details.contact,
            email: $('#edit-email') ? $('#edit-email').value : state.details.email,
            hours: $('#edit-hours') ? $('#edit-hours').value : state.details.hours
        };
        saveData(); renderDetailsPage();
    });

    // Init
    const loadData = () => {
        // Only load details/faqs/officials/notifications from localStorage
        if (localStorage.getItem(STORAGE_KEYS.details)) state.details = JSON.parse(localStorage.getItem(STORAGE_KEYS.details));
        if (localStorage.getItem(STORAGE_KEYS.faqs)) state.faqs = JSON.parse(localStorage.getItem(STORAGE_KEYS.faqs));
        if (localStorage.getItem(STORAGE_KEYS.officials)) state.officials = JSON.parse(localStorage.getItem(STORAGE_KEYS.officials));
        if (localStorage.getItem(STORAGE_KEYS.notifications)) state.notifications = JSON.parse(localStorage.getItem(STORAGE_KEYS.notifications));
    };

    loadData();

    // --- Section A: detect page mode & set default tab BEFORE first render ---
    const appRoot = document.querySelector('.app');
    state.viewMode = appRoot?.classList.contains('admin-mode') ? 'admin' : 'user';
    state.activeTab = state.viewMode === 'admin' ? 'Pending' : 'Approved';
    
    function init() {
        populateOfficialsDropdown();
        populateTimeDropdown();
        restrictWeekends('#new-date');
        restrictWeekends('#reschedule-date');
        fetchAppointments();
        renderUIForViewMode();
        renderNotifications();
    }
    init();
});
