@if(auth()->user()?->hasPermission('admin', 'all'))
<div id="inlineRoleModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(4px);padding:16px;">
    <div style="background:#fff;border:1.5px solid #e9e0c0;border-radius:20px;width:100%;max-width:540px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.18);animation:modalIn .2s ease-out;">
        <div style="padding:18px 22px;background:var(--ybg);border-bottom:1.5px solid #f0e8b0;display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="form-card-head-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <line x1="19" y1="8" x2="19" y2="14"/>
                        <line x1="16" y1="11" x2="22" y2="11"/>
                    </svg>
                </div>
                <div>
                    <div style="font-size:1rem;font-weight:800;color:#0f172a;">Create New Role</div>
                    <div style="font-size:.76rem;color:#64748b;">Saved to Roles and auto-selected for this employee</div>
                </div>
            </div>
            <button type="button" onclick="closeInlineRoleModal()" style="background:none;border:none;color:#64748b;cursor:pointer;font-size:1.3rem;line-height:1;padding:4px;">&times;</button>
        </div>

        <div style="padding:22px;">
            <div id="inlineRoleError" class="error-box" style="display:none;margin-bottom:14px;"></div>

            <div class="f-group" style="margin-bottom:14px;">
                <label class="f-label" for="inline_role_name">Role Name <span>*</span></label>
                <input type="text" id="inline_role_name" class="f-input" placeholder="e.g. Senior Stylist, Front Desk Lead">
            </div>

            <div class="f-group" style="margin-bottom:14px;">
                <label class="f-label" for="inline_role_description">Description <span>(optional)</span></label>
                <textarea id="inline_role_description" class="f-textarea" style="min-height:68px;" placeholder="Briefly describe responsibilities..."></textarea>
            </div>

            <details open style="border:1.5px solid #f0e8b0;border-radius:12px;padding:12px 14px;background:#fffdf8;margin-bottom:18px;">
                <summary style="font-size:.82rem;font-weight:700;color:#a07800;cursor:pointer;user-select:none;">
                    Quick Permissions (optional — can also be configured in Business Settings)
                </summary>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:12px;">
                    @php
                        $quickPerms = [
                            ['pos', 'access', 'POS Terminal'],
                            ['payment', 'access', 'Payment'],
                            ['pos_review', 'access', 'POS Review'],
                            ['dashboard', 'view', 'Dashboard'],
                            ['appointments', 'view', 'Appointments'],
                            ['sales', 'view', 'Sales / Invoices'],
                            ['customers', 'view', 'Customers'],
                            ['inventory', 'view', 'Inventory'],
                            ['purchases', 'view', 'Purchases'],
                            ['expenses', 'view', 'Expenses'],
                            ['reports', 'view', 'Reports'],
                            ['staff', 'view', 'Staff List'],
                            ['staff', 'attendance', 'Staff Attendance'],
                        ];
                    @endphp
                    @foreach($quickPerms as [$mod, $act, $label])
                        <label style="display:flex;align-items:center;gap:7px;font-size:.8rem;color:#334155;cursor:pointer;">
                            <input type="checkbox" class="inline-role-perm" data-module="{{ $mod }}" data-action="{{ $act }}" style="accent-color:#c9a800;">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </details>

            <div style="display:flex;gap:10px;">
                <button type="button" onclick="closeInlineRoleModal()" class="btn-cancel">Cancel</button>
                <button type="button" id="inlineRoleSaveBtn" onclick="submitInlineRole()" class="btn-save">Save &amp; Select Role</button>
            </div>
        </div>
    </div>
</div>

<script>
    function openInlineRoleModal() {
        const modal = document.getElementById('inlineRoleModal');
        const err = document.getElementById('inlineRoleError');
        if (err) { err.style.display = 'none'; err.innerHTML = ''; }
        modal.style.display = 'flex';
        setTimeout(() => document.getElementById('inline_role_name')?.focus(), 50);
    }

    function closeInlineRoleModal() {
        document.getElementById('inlineRoleModal').style.display = 'none';
    }

    async function submitInlineRole() {
        const nameInput = document.getElementById('inline_role_name');
        const descInput = document.getElementById('inline_role_description');
        const errBox = document.getElementById('inlineRoleError');
        const saveBtn = document.getElementById('inlineRoleSaveBtn');

        errBox.style.display = 'none';
        errBox.innerHTML = '';

        const permissions = {};
        document.querySelectorAll('.inline-role-perm:checked').forEach((cb) => {
            const mod = cb.dataset.module;
            const act = cb.dataset.action;
            if (!permissions[mod]) permissions[mod] = {};
            permissions[mod][act] = '1';
        });

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const response = await fetch('{{ route('staff-roles.store-inline') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    name: nameInput.value,
                    description: descInput.value || null,
                    permissions: permissions,
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                const messages = data.errors
                    ? Object.values(data.errors).flat()
                    : [data.message || data.error || 'Could not create role.'];
                errBox.innerHTML = '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
                errBox.style.display = 'block';
                return;
            }

            const role = data.role;
            const roleSelect = document.getElementById('staff_role_id');
            if (roleSelect && role) {
                const option = document.createElement('option');
                option.value = role.id;
                option.textContent = role.name + (role.employee_type_label ? ' (' + role.employee_type_label + ')' : '');
                option.dataset.employeeType = role.employee_type || '';
                option.selected = true;
                roleSelect.appendChild(option);
                roleSelect.value = String(role.id);
            }

            const feedback = document.getElementById('inlineRoleCreatedBadge');
            if (feedback) {
                feedback.textContent = 'Created & selected "' + role.name + '"';
                feedback.style.display = 'inline-block';
            }

            nameInput.value = '';
            descInput.value = '';
            document.querySelectorAll('.inline-role-perm').forEach(cb => { cb.checked = false; });
            closeInlineRoleModal();
        } catch (e) {
            errBox.innerHTML = '<ul><li>Network error while creating role. Please try again.</li></ul>';
            errBox.style.display = 'block';
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save & Select Role';
        }
    }
</script>
@endif

