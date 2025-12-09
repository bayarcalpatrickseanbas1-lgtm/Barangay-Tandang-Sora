document.addEventListener('DOMContentLoaded', () => {
    
    // =========================================================================
    //  👇 [INTEGRATION AREA] CHECK LOGIN STATUS FROM YOUR MAIN PORTAL HERE 👇
    // =========================================================================
    
    // 1. Retrieve the role from your existing portal system.
    // Examples: 
    // const currentUserRole = localStorage.getItem('portal_user_role'); 
    // const currentUserRole = sessionStorage.getItem('user_type');
    
    // For now, 'user' for demonstration.
    // CHANGE THIS VARIABLE to connect to your login system.
    const currentUserRole = (typeof isAdmin !== 'undefined' && isAdmin) ? 'admin' : 'user'; // Options: 'admin' or 'user'

    // 2. Apply Mode based on the role
    if (currentUserRole === 'user') {
        document.body.classList.add('user-mode'); // Shows Edit/Delete buttons
    } else {
        document.body.classList.remove('user-mode'); // Hides buttons (Read Only)
    }

    // =========================================================================
    //  👆 END OF INTEGRATION AREA pwede itong i-delete 👆
    // =========================================================================


    // --- DATA HANDLING ---
    const DATA_KEY = 'bams_details_official_v4';
    
    const DEFAULT = {
        details: { 
            address: "116 Mindanao Avenue, Tandang Sora, QC", 
            contact: "8-5598-720", 
            email: "brgy.tandangsora@qc.gov.ph", 
            hours: "Monday - Friday, 8:00 AM - 5:00 PM" 
        },
        officials: [
            {role: "Punong Barangay", name: "HON. MARLOU C. ULANDAY"},
            {role: "Kagawad", name: "HON. CONSOLACION G. APO – Education, Culture and Sports"},
            {role: "Kagawad", name: "HON. JADE M. SEVILLA – Livelihood Program, Ways and Means"},
            {role: "Kagawad", name: "HON. EMERALD B. HERNANDEZ – Committee on Environment"},
            {role: "Kagawad", name: "HON. GABRIEL CESAR L. ALCANTARA – Health and Sanitation, Muslim Affairs"},
            {role: "Kagawad", name: "HON. BENITO G. RAMOS, JR – Peace and Order"},
            {role: "Kagawad", name: "HON. RICHARD E. GERONIMO – Transportation and Communication"},
            {role: "Kagawad", name: "HON. PATRICIA CARREON - LOMIBAO – Infrastructure, Women’s and Family Relations"},
            {role: "SK Chairman", name: "HON. JESUS IVAN T. APO – Children and Youth Welfare"},
            {role: "Barangay Secretary", name: "FLORY M. PRADO"},
            {role: "Barangay Treasurer", name: "RAYMUNDO A. ALCANTARA"},
            {role: "Barangay Clerk", name: "MARK PAUL N. ULANDAY"}
        ]
    };

    let data = JSON.parse(localStorage.getItem(DATA_KEY) || '{}');
    if(!data.details) data.details = DEFAULT.details;
    if(!data.officials || data.officials.length === 0) data.officials = DEFAULT.officials;

    const save = () => localStorage.setItem(DATA_KEY, JSON.stringify(data));

    // --- RENDER FUNCTION ---
    const render = () => {
        // Render Info
        ['address', 'contact', 'email', 'hours'].forEach(key => {
            const el = document.getElementById(`val-${key}`);
            if(el) el.innerText = data.details[key];
        });

        // Render Officials
        const list = document.getElementById('officials-list');
        if(list) {
            list.innerHTML = data.officials.map((o, index) => `
                <div class="list-item">
                    <div>
                        <div class="role">${o.role}</div>
                        <div class="name">${o.name}</div>
                    </div>
                    <button class="del-btn admin-only" onclick="removeOfficial(${index})">
                        <i class='bx bxs-trash'></i>
                    </button>
                </div>
            `).join('');
        }
    };

    // --- EDIT INFO LOGIC ---
    const infoDisplay = document.getElementById('info-display');
    const infoForm = document.getElementById('edit-info-form');

    const editBtn = document.getElementById('edit-info-btn');
    if(editBtn) {
        editBtn.onclick = () => {
            infoDisplay.classList.add('hidden');
            infoForm.classList.remove('hidden');
            ['address', 'contact', 'email', 'hours'].forEach(key => {
                document.getElementById(`edit-${key}`).value = data.details[key];
            });
        };
    }

    const cancelInfoBtn = document.getElementById('cancel-info-btn');
    if(cancelInfoBtn) {
        cancelInfoBtn.onclick = () => {
            infoForm.classList.add('hidden');
            infoDisplay.classList.remove('hidden');
        };
    }

    const saveInfoBtn = document.getElementById('save-info-btn');
    if(saveInfoBtn) {
        saveInfoBtn.onclick = () => {
            ['address', 'contact', 'email', 'hours'].forEach(key => {
                data.details[key] = document.getElementById(`edit-${key}`).value;
            });
            save();
            render();
            infoForm.classList.add('hidden');
            infoDisplay.classList.remove('hidden');
        };
    }

    // --- ADD OFFICIAL LOGIC ---
    const offForm = document.getElementById('add-official-form');
    const addOffBtn = document.getElementById('add-official-btn');
    
    if(addOffBtn) addOffBtn.onclick = () => offForm.classList.remove('hidden');
    
    const cancelOffBtn = document.getElementById('cancel-off-btn');
    if(cancelOffBtn) cancelOffBtn.onclick = () => offForm.classList.add('hidden');
    
    const saveOffBtn = document.getElementById('save-off-btn');
    if(saveOffBtn) {
        saveOffBtn.onclick = () => {
            const role = document.getElementById('new-role').value;
            const name = document.getElementById('new-name').value;
            if(role && name) {
                data.officials.push({role, name});
                save();
                render();
                document.getElementById('new-role').value = '';
                document.getElementById('new-name').value = '';
                offForm.classList.add('hidden');
            }
        };
    }

    // --- GLOBAL ACTIONS ---
    window.removeOfficial = (index) => {
        if(confirm("Are you sure you want to remove this official?")) {
            data.officials.splice(index, 1);
            save();
            render();
        }
    };

    // Initial Render
    render();
});