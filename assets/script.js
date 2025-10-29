document.addEventListener('DOMContentLoaded', function() {

    // DEKLARASI VARIABEL UTAMA YANG DIGUNAKAN DI BEBERAPA BAGIAN
    const mainRequestForm = document.querySelector('form[action="process_request.php"]');

    // LOGIKA UNTUK MENU DROPDOWN ADMIN DI HEADER
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const adminDropdown = document.getElementById('adminDropdown');
    if (hamburgerBtn && adminDropdown) {
        hamburgerBtn.addEventListener('click', function(event) {
            adminDropdown.classList.toggle('show');
            event.stopPropagation();
        });
        window.addEventListener('click', function(event) {
            if (adminDropdown.classList.contains('show') && !hamburgerBtn.contains(event.target)) {
                adminDropdown.classList.remove('show');
            }
        });
    }

    // LOGIKA UNTUK MODAL PEMILIHAN KATEGORI DI DASHBOARD
    const categoryModal = document.getElementById('categoryModal');
    const openModalBtn = document.getElementById('openCategoryModalBtn');
    if (categoryModal && openModalBtn) {
        const closeModalBtn = categoryModal.querySelector('.close-btn');
        const continueBtn = document.getElementById('continueToFormBtn');
        const categorySelect = document.getElementById('requestCategorySelect');

        openModalBtn.addEventListener('click', function() {
            categoryModal.style.display = 'flex';
        });
        const closeModal = function() {
            categoryModal.style.display = 'none';
        };
        closeModalBtn.addEventListener('click', closeModal);
        window.addEventListener('click', function(event) {
            if (event.target == categoryModal) { closeModal(); }
        });
        continueBtn.addEventListener('click', function() {
            const selectedUrl = categorySelect.value;
            if (selectedUrl) { window.location.href = selectedUrl; }
            else { alert('Silakan pilih kategori permintaan.'); }
        });
    }

    // LOGIKA UNTUK KONFIRMASI AKSI PIC (MODAL KUSTOM)
    const actionForm = document.getElementById('actionForm');
    const confirmationModal = document.getElementById('confirmationModal');
    if (actionForm && confirmationModal) {
        const confirmModalTitle = document.getElementById('confirmModalTitle');
        const confirmModalText = document.getElementById('confirmModalText');
        const confirmBtn = document.getElementById('confirmActionBtn');
        const cancelBtn = document.getElementById('cancelActionBtn');
        const closeConfirmBtn = confirmationModal.querySelector('.close-btn');

        const showConfirmationModal = (action) => {
            if (action === 'approved') {
                confirmModalTitle.textContent = 'Konfirmasi Persetujuan';
                confirmModalText.textContent = 'Apakah Anda yakin ingin MENYETUJUI permintaan ini?';
                confirmBtn.className = 'btn btn-success';
                confirmBtn.textContent = 'Ya, Setujui';
            } else if (action === 'rejected') {
                confirmModalTitle.textContent = 'Konfirmasi Penolakan';
                confirmModalText.textContent = 'Apakah Anda yakin ingin MENOLAK permintaan ini dengan catatan yang diberikan?';
                confirmBtn.className = 'btn btn-danger';
                confirmBtn.textContent = 'Ya, Tolak';
            }
            confirmationModal.style.display = 'flex';
        };

        const hideConfirmationModal = () => {
            confirmationModal.style.display = 'none';
        };

        // Event listener untuk tombol Approve/Reject utama
        document.querySelectorAll('.action-btn').forEach(button => {
            button.addEventListener('click', function() {
                const action = this.dataset.action;
                const actionInput = document.getElementById('actionInput');
                actionInput.value = action;
                const noteTextarea = document.getElementById('rejection_note');

                if (action === 'rejected') {
                    const noteContainer = document.getElementById('rejection-note-container');
                    noteContainer.style.display = 'block';
                    if (noteTextarea.value.trim() === '') {
                        noteTextarea.focus();
                        return;
                    }
                }
                showConfirmationModal(action);
            });
        });

        // Event listener untuk tombol konfirmasi di dalam modal
        confirmBtn.addEventListener('click', function() {
            actionForm.submit(); // Kirim form
        });

        // Event listener untuk tombol batal dan close
        cancelBtn.addEventListener('click', hideConfirmationModal);
        closeConfirmBtn.addEventListener('click', hideConfirmationModal);
        window.addEventListener('click', (event) => {
            if (event.target == confirmationModal) {
                hideConfirmationModal();
            }
        });
    }

    // LOGIKA UNTUK FORM PENGAJUAN PERJALANAN (CHECKBOX DIPERBAIKI)
    const passengerListDiv = document.getElementById('passenger-list');
    const addPassengerBtn = document.getElementById('add-passenger-btn');
    const tripListDiv = document.getElementById('trip-list');
    const addTripBtn = document.getElementById('add-trip-btn');
    let tripCounter = 0;

    // --- Fungsi Helper ---
    const getMasterPassengers = () => {
        const passengers = [];
        if (passengerListDiv) { // Pastikan elemen ada
            passengerListDiv.querySelectorAll('.passenger-master-input').forEach(input => {
                const name = input.value.trim();
                if (name) {
                    passengers.push(name);
                }
            });
        }
        return passengers;
    };

    const createPassengerCheckboxes = (tripIndex) => {
    let checkboxesHTML = '<label>Pilih Penumpang Perjalanan Ini:</label>';
    const currentPassengers = getMasterPassengers();

    if (currentPassengers.length === 0) {
        checkboxesHTML += '<p><i>Isi nama penumpang di bagian atas terlebih dahulu.</i></p>';
    } else {
        // --- Checkbox "Pilih Semua" ---
        const selectAllId = `trip_${tripIndex}_select_all`;
        checkboxesHTML += `
            <div class="checkbox-item select-all-container">
                <input type="checkbox" id="${selectAllId}" class="select-all-passengers" data-trip-index="${tripIndex}">
                <label for="${selectAllId}"><strong>Select all</strong></label>
            </div>
            <hr style="margin: 5px 0;">`;

        checkboxesHTML += '<div class="checkbox-group">'; // Mulai grup checkbox penumpang
        currentPassengers.forEach((name, index) => {
            const safeName = name.replace(/[^a-zA-Z0-9]/g, '_');
            const inputName = `trip_passengers[${tripIndex}][${safeName}]`;
            const inputId = `trip_${tripIndex}_passenger_${index}`;
            // Tambahkan kelas 'passenger-checkbox-item' untuk identifikasi
            checkboxesHTML += `
                <div class="checkbox-item">
                    <input type="checkbox" id="${inputId}" name="${inputName}" value="${name}" class="passenger-checkbox-item" data-trip-index="${tripIndex}">
                    <label for="${inputId}">${htmlspecialchars(name)}</label>
                </div>`;
        });
        checkboxesHTML += '</div>'; // Tutup grup checkbox penumpang
    }
    return checkboxesHTML;
    };

    function htmlspecialchars(str) {
         if (typeof str !== 'string') return '';
         return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }


    const updateAllTripCheckboxes = () => {
        if (!tripListDiv) return; // Pastikan elemen ada
        tripListDiv.querySelectorAll('.dynamic-form-section').forEach((tripDiv) => {
            const tripIndex = tripDiv.dataset.tripIndex;
            const checkboxContainer = tripDiv.querySelector('.passenger-checkbox-container');
            if (checkboxContainer && tripIndex) { // Pastikan container dan index ada
                checkboxContainer.innerHTML = createPassengerCheckboxes(tripIndex);
            } else {
                console.error("Checkbox container or trip index not found for a trip section.");
            }
        });
    };

    // --- Logika Penumpang Master ---
    if (addPassengerBtn && passengerListDiv) {
        const checkLastPassengerInput = () => {
             const passengerInputs = passengerListDiv.querySelectorAll('.passenger-master-input');
             if (passengerInputs.length === 0) { addPassengerBtn.disabled = false; return; }
             const lastInput = passengerInputs[passengerInputs.length - 1];
             addPassengerBtn.disabled = lastInput.value.trim() === '';
        };

        addPassengerBtn.addEventListener('click', function() {
             if (this.disabled) return;
             const itemCount = passengerListDiv.getElementsByClassName('passenger-item').length + 1;
             const newItem = document.createElement('div');
             newItem.classList.add('passenger-item');
             newItem.innerHTML = ` <input type="text" name="passengers_master[]" class="passenger-master-input" required> <button type="button" class="btn-remove-passenger">Hapus</button>`;
             passengerListDiv.appendChild(newItem);
             updateAllTripCheckboxes(); // Panggil update checkbox
             checkLastPassengerInput();
        });

        passengerListDiv.addEventListener('click', function(e) {
             if (e.target && e.target.classList.contains('btn-remove-passenger')) {
                 e.target.parentElement.remove();
                 updateAllTripCheckboxes(); // Panggil update checkbox
                 checkLastPassengerInput();
             }
        });

        passengerListDiv.addEventListener('input', function(e) {
              if (e.target && e.target.classList.contains('passenger-master-input')) {
                  checkLastPassengerInput();
                  // Update checkbox setelah jeda singkat
                  setTimeout(updateAllTripCheckboxes, 200);
              }
        });
        checkLastPassengerInput(); // Cek saat awal
    }

    // --- Logika Tambah & Hapus Perjalanan ---
    if (addTripBtn && tripListDiv) {
        const createAirportOptions = () => { let options = '<option value="">-- Pilih Bandara --</option>';
            if (typeof airportsData !== 'undefined') {
                airportsData.forEach(airport => {
                    const displayText = `${airport.airport_name} (${airport.airport_code}) - ${airport.city}`;
                    options += `<option value="${airport.id}">${displayText}</option>`;
                });
            }
            return options;
        };

        const addTripForm = () => {
            tripCounter++;
            const currentTripIndex = tripCounter;
            const tripDiv = document.createElement('div');
            tripDiv.className = 'dynamic-form-section';
            tripDiv.dataset.tripIndex = currentTripIndex; // Simpan index asli
            tripDiv.innerHTML = `
                <h4>Perjalanan #${currentTripIndex} <button type="button" class="btn-remove-trip">Hapus</button></h4>
                <div class="form-group">
                    <label>Date & Time</label>
                    <input type="datetime-local" name="travel_datetime[${currentTripIndex}]" required>
                </div>
                <div class="form-group">
                    <label>Sarana Transportasi</label>
                    <select name="transport_mode[${currentTripIndex}]" class="transport-mode-select" data-index="${currentTripIndex}" required>
                        <option value="">-- Pilih --</option> <option value="shuttle">Shuttle</option> <option value="flight">Flight</option>
                    </select>
                </div>
                <div id="shuttle_fields_${currentTripIndex}" class="transport-details" style="display: none;">
                    <div class="form-group"><label>Pick up point</label><input type="text" name="pickup_point[${currentTripIndex}]"></div>
                    <div class="form-group"><label>Drop point</label><input type="text" name="dropoff_point[${currentTripIndex}]"></div>
                </div>
                <div id="flight_fields_${currentTripIndex}" class="transport-details" style="display: none;">
                    <div class="form-group"><label>Airport Departure</label><select name="departure_airport_id[${currentTripIndex}]">${createAirportOptions()}</select></div>
                    <div class="form-group"><label>Airport Arrival</label><select name="arrival_airport_id[${currentTripIndex}]">${createAirportOptions()}</select></div>
                </div>
                <div class="passenger-checkbox-container form-group">
                    ${createPassengerCheckboxes(currentTripIndex)}
                </div>
            `;
            tripListDiv.appendChild(tripDiv);
        };

        addTripBtn.addEventListener('click', addTripForm);
        addTripForm(); // Tambah satu form awal

        tripListDiv.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('btn-remove-trip')) {
                e.target.closest('.dynamic-form-section').remove();
                // Tidak ada renumbering
            }
        });

        // Event listener untuk dropdown shuttle/flight
        tripListDiv.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('transport-mode-select')) {
                const index = e.target.dataset.index;
                const mode = e.target.value;
                const shuttleFields = document.getElementById(`shuttle_fields_${index}`);
                const flightFields = document.getElementById(`flight_fields_${index}`);
                
                shuttleFields.style.display = (mode === 'shuttle') ? 'block' : 'none';
                flightFields.style.display = (mode === 'flight') ? 'block' : 'none';
                
                shuttleFields.querySelectorAll('input').forEach(input => input.required = (mode === 'shuttle'));
                flightFields.querySelectorAll('select').forEach(select => select.required = (mode === 'flight'));
            }
        });
        tripListDiv.addEventListener('change', function(e) {
        // 1. Logika untuk "Pilih Semua"
            if (e.target && e.target.classList.contains('select-all-passengers')) {
                const tripIndex = e.target.dataset.tripIndex;
                const isChecked = e.target.checked;
                // Temukan semua checkbox penumpang INDIVIDUAL untuk trip ini
                tripListDiv.querySelectorAll(`.passenger-checkbox-item[data-trip-index="${tripIndex}"]`).forEach(checkbox => {
                    checkbox.checked = isChecked;
                });
            }

        // 2. Logika untuk checkbox individual (agar "Pilih Semua" terupdate)
            if (e.target && e.target.classList.contains('passenger-checkbox-item')) {
                const tripIndex = e.target.dataset.tripIndex;
                const selectAllCheckbox = tripListDiv.querySelector(`.select-all-passengers[data-trip-index="${tripIndex}"]`);
                if (selectAllCheckbox) {
                    // Temukan semua checkbox individual untuk trip ini
                    const allPassengerCheckboxes = tripListDiv.querySelectorAll(`.passenger-checkbox-item[data-trip-index="${tripIndex}"]`);
                    // Cek apakah SEMUA checkbox individual tercentang
                    const allChecked = Array.from(allPassengerCheckboxes).every(checkbox => checkbox.checked);
                    // Update status "Pilih Semua"
                    selectAllCheckbox.checked = allChecked;
                }
            }
        });
    }

    // LOGIKA UNTUK KONFIRMASI PENGIRIMAN REQUEST
    const triggerSubmitBtn = document.getElementById('triggerSubmitBtn');
    const submitModal = document.getElementById('submitConfirmationModal');
    if (mainRequestForm && triggerSubmitBtn && submitModal) {
        const confirmBtn = document.getElementById('confirmSubmitBtn');
        const cancelBtn = document.getElementById('cancelSubmitBtn');
        const closeBtn = submitModal.querySelector('.close-btn');

        const showModal = () => {
            // Lakukan validasi dasar HTML5 sebelum menampilkan modal
            if (mainRequestForm.checkValidity()) {
                submitModal.style.display = 'flex';
            } else {
                // Jika form tidak valid, picu pesan error bawaan browser
                mainRequestForm.reportValidity();
            }
        };

        const hideModal = () => {
            submitModal.style.display = 'none';
        };

        // Tampilkan modal saat tombol utama diklik
        triggerSubmitBtn.addEventListener('click', showModal);

        // Kirim form saat tombol konfirmasi di modal diklik
        confirmBtn.addEventListener('click', () => {
            mainRequestForm.submit();
        });

        // Sembunyikan modal saat tombol batal atau close diklik
        cancelBtn.addEventListener('click', hideModal);
        closeBtn.addEventListener('click', hideModal);
        window.addEventListener('click', (event) => {
            if (event.target == submitModal) {
                hideModal();
            }
        });
    }

});