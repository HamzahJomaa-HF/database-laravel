{{--
    "Add Medicine / Hospital Record" popup.

    Shared by financials/medical/medicine.blade.php and hospital.blade.php.
    The financial fields come from FinancialController::MEDICAL_FIELDS — the
    same fields the edit popup shows — so a created record has the exact same
    shape as an edited / imported one.

    The beneficiary is either picked from the User Directory, or typed in as a
    new person: the server reuses an existing user with the same full name +
    phone (+ dob) and only creates a new User Directory entry if none exists.

    Expects: $medicationType ('medicine'|'hospital'), $activities
--}}
@php
    $createFields = \App\Http\Controllers\FinancialController::MEDICAL_FIELDS[$medicationType];
    $createTitle  = $medicationType === 'medicine' ? 'Add Medicine Record' : 'Add Hospital Record';
    $createIcon   = $medicationType === 'medicine' ? 'fa-pills' : 'fa-hospital';
    $labelFor     = fn ($key) => ucwords(str_replace('_', ' ', $key));
@endphp

<style>
    #createMedicalModal .user-mode-toggle { display: flex; gap: 0.5rem; margin-bottom: 0.75rem; }
    #createMedicalModal .user-mode-toggle .btn { flex: 1; }
    #createMedicalModal .user-results {
        max-height: 220px; overflow-y: auto; border: 1px solid #e2e8f0;
        border-radius: 0.375rem; background: white; display: none;
    }
    #createMedicalModal .user-result {
        padding: 0.5rem 0.75rem; cursor: pointer; border-bottom: 1px solid #f1f5f9; font-size: 0.8rem;
    }
    #createMedicalModal .user-result:hover { background-color: #eff6ff; }
    #createMedicalModal .user-result .meta { color: #64748b; font-size: 0.75rem; }
    #createMedicalModal .selected-user {
        display: none; align-items: center; justify-content: space-between;
        padding: 0.5rem 0.75rem; border: 1px solid #2563eb; border-radius: 0.375rem;
        background-color: #eff6ff; font-size: 0.85rem;
    }
    #createMedicalModal .details-item .edit-input,
    #createMedicalModal .details-item .edit-select { max-width: 60%; }
    #createMedicalModal .required-star { color: #dc2626; }
</style>

<div class="modal fade" id="createMedicalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas {{ $createIcon }} me-2"></i>{{ $createTitle }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-danger d-none" id="createMedicalErrors"></div>

                {{-- Beneficiary (User Directory) --}}
                <div class="details-section">
                    <div class="details-section-title">
                        <i class="fas fa-user me-2"></i>Beneficiary
                    </div>

                    <div class="user-mode-toggle">
                        <input type="radio" class="btn-check" name="cm_user_mode" id="cm_user_mode_existing" value="existing" checked>
                        <label class="btn btn-outline-primary btn-sm" for="cm_user_mode_existing">
                            <i class="fas fa-search me-1"></i> Existing user (User Directory)
                        </label>
                        <input type="radio" class="btn-check" name="cm_user_mode" id="cm_user_mode_new" value="new">
                        <label class="btn btn-outline-primary btn-sm" for="cm_user_mode_new">
                            <i class="fas fa-user-plus me-1"></i> New user
                        </label>
                    </div>

                    {{-- Existing user picker --}}
                    <div id="cm_existing_user_section">
                        <input type="text" class="edit-input mb-2" id="cm_user_search" autocomplete="off"
                               placeholder="Search by name, phone or email (min. 2 characters)...">
                        <div class="user-results" id="cm_user_results"></div>
                        <div class="selected-user" id="cm_selected_user">
                            <span id="cm_selected_user_label"></span>
                            <button type="button" class="btn btn-sm btn-link text-danger p-0" id="cm_clear_user">
                                <i class="fas fa-times"></i> Change
                            </button>
                        </div>
                        <input type="hidden" id="cm_user_id">
                    </div>

                    {{-- New user form --}}
                    <div id="cm_new_user_section" style="display: none;">
                        <p class="text-muted small mb-2">
                            <i class="fas fa-info-circle me-1"></i>
                            If a user with the same full name and phone number (and date of birth, when given)
                            already exists in the User Directory, the record is linked to that user.
                            Otherwise a new user is created.
                        </p>
                        <div class="details-grid">
                            <div class="details-item">
                                <span class="details-label">First Name <span class="required-star">*</span>:</span>
                                <input type="text" class="edit-input" id="cm_new_first_name">
                            </div>
                            <div class="details-item">
                                <span class="details-label">Middle Name <span class="required-star">*</span>:</span>
                                <input type="text" class="edit-input" id="cm_new_middle_name">
                            </div>
                            <div class="details-item">
                                <span class="details-label">Last Name <span class="required-star">*</span>:</span>
                                <input type="text" class="edit-input" id="cm_new_last_name">
                            </div>
                            <div class="details-item">
                                <span class="details-label">Phone Number <span class="required-star">*</span>:</span>
                                <input type="text" class="edit-input" id="cm_new_phone_number">
                            </div>
                            <div class="details-item">
                                <span class="details-label">Date of Birth:</span>
                                <input type="date" class="edit-input" id="cm_new_dob">
                            </div>
                            <div class="details-item">
                                <span class="details-label">Email:</span>
                                <input type="email" class="edit-input" id="cm_new_email">
                            </div>
                            <div class="details-item">
                                <span class="details-label">Gender:</span>
                                <select class="edit-select" id="cm_new_gender">
                                    <option value="">-</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Activity --}}
                <div class="details-section">
                    <div class="details-section-title">
                        <i class="fas fa-calendar-alt me-2"></i>Activity <span class="required-star">*</span>
                    </div>
                    <select class="edit-select" id="cm_activity_id">
                        <option value="">Select an activity...</option>
                        @foreach($activities as $activity)
                            <option value="{{ $activity->activity_id }}">
                                {{ $activity->activity_title_en ?: $activity->activity_title_ar }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Financial details — same fields as the edit popup --}}
                <div class="details-section">
                    <div class="details-section-title">
                        <i class="fas {{ $createIcon }} me-2"></i>{{ ucfirst($medicationType) }} Financial Details
                    </div>
                    <div class="details-grid">
                        <div class="details-item">
                            <span class="details-label">Amount:</span>
                            <input type="number" class="edit-input" id="cm_amount" step="0.01" min="0">
                        </div>
                        <div class="details-item">
                            <span class="details-label">Payment Status:</span>
                            <select class="edit-select" id="cm_payment_status">
                                <option value="pending" selected>Pending</option>
                                <option value="partial">Partial</option>
                                <option value="paid">Paid</option>
                                <option value="overdue">Overdue</option>
                            </select>
                        </div>
                        <div class="details-item">
                            <span class="details-label">Transaction Date:</span>
                            <input type="date" class="edit-input" id="cm_tx_date">
                        </div>

                        @foreach($createFields as $key => $type)
                            <div class="details-item">
                                <span class="details-label">{{ $labelFor($key) }}:</span>
                                <input type="{{ $type === 'number' ? 'number' : 'text' }}"
                                       class="edit-input cm-financial-field"
                                       data-key="{{ $key }}"
                                       @if($type === 'number') step="0.01" @endif>
                            </div>
                        @endforeach

                        <div class="details-item">
                            <span class="details-label">Notes:</span>
                            <textarea class="edit-input" id="cm_notes" rows="2"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="cm_submit_btn">
                    <i class="fas fa-save"></i> Create Record
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const MEDICATION_TYPE = @json($medicationType);
    const SEARCH_URL      = @json(route('financials.medical.users.search'));
    const STORE_URL       = @json(route('financials.medical.store'));
    const CSRF            = @json(csrf_token());

    const $ = id => document.getElementById(id);
    let searchTimer = null;
    let searchSeq   = 0;

    function currentUserMode() {
        return document.querySelector('input[name="cm_user_mode"]:checked').value;
    }

    function toggleUserMode() {
        const isNew = currentUserMode() === 'new';
        $('cm_existing_user_section').style.display = isNew ? 'none' : 'block';
        $('cm_new_user_section').style.display      = isNew ? 'block' : 'none';
    }

    function clearSelectedUser() {
        $('cm_user_id').value = '';
        $('cm_selected_user').style.display = 'none';
        $('cm_user_search').style.display   = 'block';
        $('cm_user_search').value = '';
        $('cm_user_search').focus();
    }

    function selectUser(user) {
        $('cm_user_id').value = user.user_id;
        $('cm_selected_user_label').textContent =
            user.full_name + (user.phone_number ? ' — ' + user.phone_number : '');
        $('cm_selected_user').style.display = 'flex';
        $('cm_user_search').style.display   = 'none';
        $('cm_user_results').style.display  = 'none';
    }

    function renderResults(users, term) {
        const box = $('cm_user_results');
        box.innerHTML = '';

        if (users.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'user-result text-muted';
            empty.textContent = 'No user found. ';
            const link = document.createElement('a');
            link.href = '#';
            link.textContent = 'Create a new user instead';
            link.addEventListener('click', e => {
                e.preventDefault();
                $('cm_user_mode_new').checked = true;
                toggleUserMode();
                // Pre-fill the name parts from what was typed.
                const parts = term.trim().split(/\s+/);
                $('cm_new_first_name').value  = parts[0] || '';
                $('cm_new_middle_name').value = parts.length > 2 ? parts[1] : '';
                $('cm_new_last_name').value   = parts.length > 1 ? parts[parts.length - 1] : '';
            });
            empty.appendChild(link);
            box.appendChild(empty);
        }

        users.forEach(user => {
            const row  = document.createElement('div');
            row.className = 'user-result';
            const name = document.createElement('strong');
            name.textContent = user.full_name;
            const meta = document.createElement('div');
            meta.className = 'meta';
            meta.textContent = [user.phone_number, user.email, user.dob ? 'DOB ' + user.dob : null]
                .filter(Boolean).join(' · ');
            row.appendChild(name);
            row.appendChild(meta);
            row.addEventListener('click', () => selectUser(user));
            box.appendChild(row);
        });

        box.style.display = 'block';
    }

    function searchUsers() {
        const term = $('cm_user_search').value.trim();
        if (term.length < 2) {
            $('cm_user_results').style.display = 'none';
            return;
        }
        const seq = ++searchSeq;
        fetch(SEARCH_URL + '?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => { if (seq === searchSeq) renderResults(res.data || [], term); })
            .catch(() => {});
    }

    function showErrors(messages) {
        const box = $('createMedicalErrors');
        box.innerHTML = '';
        const ul = document.createElement('ul');
        ul.className = 'mb-0';
        messages.forEach(m => {
            const li = document.createElement('li');
            li.textContent = m;
            ul.appendChild(li);
        });
        box.appendChild(ul);
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function submit() {
        $('createMedicalErrors').classList.add('d-none');

        const userMode = currentUserMode();
        const clientErrors = [];
        if (userMode === 'existing' && !$('cm_user_id').value) clientErrors.push('Please select a user from the User Directory, or switch to "New user".');
        if (!$('cm_activity_id').value) clientErrors.push('Please select an activity.');
        if (clientErrors.length) return showErrors(clientErrors);

        const financialData = {};
        document.querySelectorAll('#createMedicalModal .cm-financial-field').forEach(input => {
            if (input.value !== '') financialData[input.dataset.key] = input.value;
        });

        const payload = {
            medication_type: MEDICATION_TYPE,
            activity_id:     $('cm_activity_id').value,
            user_mode:       userMode,
            user_id:         userMode === 'existing' ? $('cm_user_id').value : null,
            amount:          $('cm_amount').value || null,
            payment_status:  $('cm_payment_status').value,
            tx_date:         $('cm_tx_date').value || null,
            notes:           $('cm_notes').value || null,
            financial_data:  financialData,
        };
        if (userMode === 'new') {
            payload.new_user = {
                first_name:   $('cm_new_first_name').value.trim(),
                middle_name:  $('cm_new_middle_name').value.trim(),
                last_name:    $('cm_new_last_name').value.trim(),
                phone_number: $('cm_new_phone_number').value.trim(),
                dob:          $('cm_new_dob').value || null,
                email:        $('cm_new_email').value.trim() || null,
                gender:       $('cm_new_gender').value || null,
            };
        }

        const btn = $('cm_submit_btn');
        btn.disabled = true;

        fetch(STORE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
            },
            body: JSON.stringify(payload),
        })
        .then(async r => ({ status: r.status, body: await r.json().catch(() => ({})) }))
        .then(({ status, body }) => {
            if (status === 201 && body.success) {
                // The success message is flashed to the session; reload so the
                // new row appears in the table and the toast is shown.
                window.location.reload();
                return;
            }
            btn.disabled = false;
            if (status === 422 && body.errors) {
                showErrors(Object.values(body.errors).flat());
            } else {
                showErrors([body.message || 'Failed to create the record.']);
            }
        })
        .catch(() => {
            btn.disabled = false;
            showErrors(['Failed to create the record. Please try again.']);
        });
    }

    window.openCreateMedicalModal = function () {
        $('createMedicalErrors').classList.add('d-none');
        new bootstrap.Modal($('createMedicalModal')).show();
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[name="cm_user_mode"]').forEach(r => r.addEventListener('change', toggleUserMode));
        $('cm_user_search').addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(searchUsers, 350);
        });
        $('cm_clear_user').addEventListener('click', clearSelectedUser);
        $('cm_submit_btn').addEventListener('click', submit);
    });
})();
</script>
