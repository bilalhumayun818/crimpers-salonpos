@extends('layouts.app')
@section('title', 'Edit Employee')

@section('content')
    <style>
        :root {
            --y1: #F7DF79;
            --y2: #FBEFBC;
            --yd: #c9a800;
            --yk: #a07800;
            --ybg: #fffdf0;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 28px;
        }

        .back-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #f4f4f5;
            border: 1.5px solid #e4e4e7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #52525b;
            text-decoration: none;
            transition: .2s;
            flex-shrink: 0;
        }

        .back-btn:hover {
            background: #e4e4e7;
            color: #18181b;
        }

        .page-title {
            font-size: 1.4rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 3px;
        }

        .page-sub {
            font-size: .85rem;
            color: #64748b;
            margin: 0;
        }

        .form-wrap {
            max-width: 740px;
        }

        .form-card {
            background: #fff;
            border: 1.5px solid #e9e0c0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(199, 168, 0, .08);
            margin-bottom: 16px;
        }

        .form-card-head {
            padding: 16px 22px;
            background: var(--ybg);
            border-bottom: 1.5px solid #f0e8b0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-card-head-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--y1), var(--yd));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #18181b;
            flex-shrink: 0;
        }

        .form-card-head-title {
            font-size: .9rem;
            font-weight: 700;
            color: #18181b;
        }

        .form-card-body {
            padding: 22px;
        }

        .f-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .f-grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
        }

        @media(max-width:600px) {

            .f-grid-2,
            .f-grid-3 {
                grid-template-columns: 1fr;
            }
        }

        .f-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .f-label {
            font-size: .85rem;
            font-weight: 600;
            color: #334155;
        }

        .f-label span {
            font-weight: 400;
            color: #94a3b8;
        }

        .f-input,
        .f-select,
        .f-textarea {
            width: 100%;
            padding: 10px 13px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-family: 'Outfit', sans-serif;
            font-size: .9rem;
            color: #18181b;
            background: #fff;
            outline: none;
            transition: .2s;
            box-sizing: border-box;
        }

        .f-input:focus,
        .f-select:focus,
        .f-textarea:focus {
            border-color: var(--yd);
            box-shadow: 0 0 0 3px rgba(199, 168, 0, .12);
        }

        .f-textarea {
            resize: vertical;
            min-height: 80px;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 8px;
        }

        .service-check {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 9px 13px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: .2s;
        }

        .service-check:hover {
            border-color: var(--yd);
            background: var(--ybg);
        }

        .service-check input[type=checkbox] {
            width: 16px;
            height: 16px;
            accent-color: var(--yd);
            cursor: pointer;
            flex-shrink: 0;
        }

        .service-check span {
            font-size: .83rem;
            color: #374151;
        }

        .toggle-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .toggle-row input[type=checkbox] {
            width: 18px;
            height: 18px;
            accent-color: var(--yd);
            cursor: pointer;
        }

        .toggle-row span {
            font-size: .9rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
        }

        .error-box {
            background: #fef2f2;
            border: 1.5px solid #fecaca;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }

        .error-box ul {
            margin: 0;
            padding-left: 18px;
            color: #ef4444;
            font-size: .85rem;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            padding-top: 4px;
        }

        .btn-cancel {
            flex: 1;
            padding: 11px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            text-align: center;
            color: #64748b;
            font-weight: 700;
            text-decoration: none;
            font-family: 'Outfit', sans-serif;
            font-size: .9rem;
            transition: .2s;
            background: #fff;
        }

        .btn-cancel:hover {
            background: #f4f4f5;
            border-color: #d4d4d8;
            color: #18181b;
        }

        .btn-save {
            flex: 1;
            padding: 11px;
            background: linear-gradient(135deg, var(--y1), var(--yd));
            border: none;
            border-radius: 10px;
            color: #18181b;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-size: .9rem;
            box-shadow: 0 3px 12px rgba(199, 168, 0, .25);
            transition: .2s;
        }

        .btn-save:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 18px rgba(199, 168, 0, .35);
        }

        .role-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }

        .role-row .f-select {
            flex: 1;
        }

        .role-add-btn {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--ybg);
            border: 1.5px solid #e9e0c0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--yk);
            text-decoration: none;
            transition: .2s;
            flex-shrink: 0;
        }

        .role-add-btn:hover {
            background: var(--y2);
            border-color: var(--yd);
        }

        /* Danger Zone */
        .danger-zone {
            background: #fff;
            border: 1.5px solid #fca5a5;
            border-radius: 18px;
            overflow: hidden;
            margin-top: 8px;
        }

        .danger-zone-head {
            padding: 16px 22px;
            background: #fef2f2;
            border-bottom: 1.5px solid #fecaca;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .danger-zone-head-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #fee2e2;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ef4444;
            flex-shrink: 0;
        }

        .danger-zone-head-title {
            font-size: .9rem;
            font-weight: 700;
            color: #dc2626;
        }

        .danger-zone-body {
            padding: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .danger-zone-desc {
            font-size: .875rem;
            color: #64748b;
            line-height: 1.5;
        }

        .btn-delete {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            background: #ef4444;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-size: .875rem;
            box-shadow: 0 3px 10px rgba(239, 68, 68, .25);
            transition: .2s;
            white-space: nowrap;
        }

        .btn-delete:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        @keyframes modalIn {
            from {
                opacity: 0;
                transform: translateY(12px) scale(.97)
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1)
            }
        }
    </style>

    <div class="form-wrap">
        <div class="page-header">
            <a href="{{ route('staff.index') }}" class="back-btn">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
            </a>
            <div>
                <div class="page-title">Edit Employee</div>
                <div class="page-sub">{{ $staff->name }} &mdash; {{ $staff->role->name ?? 'General Staff' }}</div>
            </div>
        </div>

        @if($errors->any())
            <div class="error-box">
                <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('staff.update', $staff) }}" method="POST">
            @csrf @method('PUT')

            {{-- Personal Info --}}
            <div class="form-card">
                <div class="form-card-head">
                    <div class="form-card-head-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                    </div>
                    <span class="form-card-head-title">Personal Information</span>
                </div>
                <div class="form-card-body">
                    <div class="f-grid-2" style="margin-bottom:16px;">
                        <div class="f-group">
                            <label class="f-label">Full Name <span>*</span></label>
                            <input type="text" name="name" value="{{ old('name', $staff->name) }}" required class="f-input">
                        </div>
                        <div class="f-group">
                            <label class="f-label">Date of Birth <span>*</span></label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $staff->date_of_birth?->format('Y-m-d')) }}" required class="f-input">
                        </div>
                    </div>
                    <div class="f-grid-2">
                        <div class="f-group">
                            <label class="f-label">Phone Number <span>*</span></label>
                            <input type="text" name="phone" value="{{ old('phone', $staff->phone) }}" required class="f-input">
                        </div>
                        <div class="f-group">
                            <label class="f-label">Emergency Number <span>*</span></label>
                            <input type="text" name="emergency_number" value="{{ old('emergency_number', $staff->emergency_number) }}" required class="f-input">
                        </div>
                    </div>
                    <div class="f-grid-2">
                        <div class="f-group">
                            <label class="f-label">CNIC <span>*</span></label>
                            <input type="text" name="cnic" value="{{ old('cnic', $staff->cnic) }}" required class="f-input">
                        </div>
                        <div class="f-group">
                            <label class="f-label">Monthly Salary (PKR) <span>*</span></label>
                            <input type="number" name="salary" value="{{ old('salary', $staff->salary) }}" min="0" step="0.01" required class="f-input">
                        </div>
                    </div>
                    <div class="f-group" style="margin-top:16px;">
                        <label class="f-label">Home Address <span>*</span></label>
                        <textarea name="address" required class="f-textarea">{{ old('address', $staff->address) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Role & Employee Type --}}
            <div class="form-card">
                <div class="form-card-head">
                    <div class="form-card-head-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                        </svg>
                    </div>
                    <span class="form-card-head-title">Role &amp; Employment</span>
                </div>
                <div class="form-card-body">
                    <div class="f-group">
                        <label class="f-label" for="staff_role_id">Assigned Role <span>(optional)</span></label>
                        <div class="role-row">
                            <select name="staff_role_id" id="staff_role_id" class="f-select">
                                <option value="">— No Role Assigned —</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}"
                                        data-employee-type="{{ $role->employee_type ?? '' }}"
                                        {{ in_array($role->id, $assignedRoleIds, true) ? 'disabled' : '' }}
                                        {{ (string) old('staff_role_id', $staff->staff_role_id) === (string) $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}{{ $role->employee_type_label ? ' (' . $role->employee_type_label . ')' : '' }}{{ in_array($role->id, $assignedRoleIds, true) ? ' — Already assigned' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @if(auth()->user()?->hasPermission('admin', 'all'))
                                <button type="button" class="role-add-btn" onclick="openInlineRoleModal()" title="Create New Role" style="width:auto;padding:0 12px;font-weight:700;font-size:.8rem;cursor:pointer;gap:5px;">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <line x1="12" y1="5" x2="12" y2="19"/>
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                    </svg>
                                    Create New Role
                                </button>
                            @endif
                        </div>
                        <span id="inlineRoleCreatedBadge" style="display:none;font-size:.76rem;font-weight:700;color:#15803d;margin-top:4px;"></span>
                    </div>

                    @php
                        $rolePerms = $staff->role?->permissions ?? [];
                    @endphp
                    <input type="hidden" name="module_access_submitted" value="1">
                    <div class="f-group" style="margin-top:16px;">
                        <label class="f-label">POS &amp; Payment Module Access <span>(optional)</span></label>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
                            <label class="service-check">
                                <input type="checkbox" name="module_access[pos]" value="1" {{ old('module_access.pos', ($rolePerms['pos']['access'] ?? null) == '1') ? 'checked' : '' }}>
                                <span>POS Terminal</span>
                            </label>
                            <label class="service-check">
                                <input type="checkbox" name="module_access[payment]" value="1" {{ old('module_access.payment', ($rolePerms['payment']['access'] ?? null) == '1') ? 'checked' : '' }}>
                                <span>Payment</span>
                            </label>
                            <label class="service-check">
                                <input type="checkbox" name="module_access[pos_review]" value="1" {{ old('module_access.pos_review', ($rolePerms['pos_review']['access'] ?? null) == '1') ? 'checked' : '' }}>
                                <span>POS Review</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Login Credentials --}}
            @if(auth()->user()?->isAdmin())
            <div class="form-card">
                <div class="form-card-head">
                    <div class="form-card-head-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <rect x="3" y="11" width="18" height="11" rx="2"/>
                            <path d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                    </div>
                    <span class="form-card-head-title">CRM Login Account</span>
                </div>
                <div class="form-card-body">
                    <div class="f-group" style="margin-bottom:16px;">
                        <label class="f-label" for="staff_email">Login Email</label>
                        <input type="email" name="email" id="staff_email" value="{{ old('email', $staff->user?->email ?? $staff->email) }}" class="f-input" placeholder="e.g. employee@salon.com">
                        @error('email')<span class="f-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="f-group">
                        <label class="f-label" for="staff_mobile_number">Login Number (digits only, max 11)</label>
                        <input type="text" name="mobile_number" id="staff_mobile_number"
                            value="{{ old('mobile_number', $staff->user?->mobile_number) }}" class="f-input"
                            inputmode="numeric" pattern="[0-9]{1,11}" maxlength="11" placeholder="e.g. 4223">
                        @error('mobile_number')<span class="f-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="f-group" style="margin-top:16px;">
                        <label class="f-label" for="staff_password">Set / reset password <span>(leave blank to keep current)</span></label>
                        <input type="password" name="password" id="staff_password" class="f-input" minlength="8" autocomplete="new-password">
                        @error('password')<span class="f-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="f-group">
                        <label class="f-label" for="staff_password_confirmation">Confirm password</label>
                        <input type="password" name="password_confirmation" id="staff_password_confirmation" class="f-input" minlength="8" autocomplete="new-password">
                    </div>
                    <p style="font-size:.8rem;color:#64748b;margin-top:10px;">Only an administrator can set or reset this password.</p>
                </div>
            </div>
            @endif

            {{-- Commission Settings --}}
            <div class="form-card">
                <div class="form-card-head">
                    <div class="form-card-head-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>
                        </svg>
                    </div>
                    <span class="form-card-head-title">Commission Settings</span>
                </div>
                <div class="form-card-body">
                    <div style="background:#fffbeb; border:1.5px solid #fde68a; border-radius:10px; padding:10px 14px; margin-bottom:16px; font-size:.82rem; color:#92400e;">
                        <strong>ℹ️ Commission Info:</strong> Commission is earned as a <strong>% of each service/package</strong> amount. If a discount is given on the invoice, commission is reduced proportionally.
                    </div>
                    <div class="f-group">
                        <label class="f-label">Commission per Service <span>(%)</span></label>
                        <input type="number" name="commission_per_service" value="{{ old('commission_per_service', $staff->commission_per_service) }}" min="0" max="100" step="0.1" class="f-input" placeholder="e.g. 10">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="form-actions">
                <a href="{{ route('staff.index') }}" class="btn-cancel">Cancel</a>
                <button type="submit" class="btn-save">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"
                        style="display:inline;vertical-align:middle;margin-right:5px;">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                        <polyline points="7 3 7 8 15 8" />
                    </svg>
                    Save Changes
                </button>
            </div>
        </form>

        {{-- Danger Zone --}}
        <div class="danger-zone">
            <div class="danger-zone-head">
                <div class="danger-zone-head-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <span class="danger-zone-head-title">Danger Zone</span>
            </div>
            <div class="danger-zone-body">
                <div class="danger-zone-desc">
                    <strong style="color:#dc2626;">Delete this employee</strong><br>
                    Permanently removes {{ $staff->name }} and all associated records. This cannot be undone.
                </div>
                <button type="button" class="btn-delete" onclick="openDeleteModal()">Delete Employee</button>
            </div>
        </div>
    </div>

    <!-- Delete Form -->
    <form id="delete-form" method="POST" action="{{ route('staff.destroy', $staff) }}" style="display:none;">
        @csrf @method('DELETE')
    </form>

    <!-- Delete Modal -->
    @include('staff.partials.inline-role-modal')
    <div id="deleteModal"
        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(4px);">
        <div
            style="background:#fff;padding:32px 28px;border-radius:20px;width:100%;max-width:400px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.15);animation:modalIn .2s ease-out;margin:16px;">
            <div
                style="width:56px;height:56px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;">
                <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="3 6 5 6 21 6" />
                    <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6" />
                    <path d="M10 11v6M14 11v6" />
                    <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" />
                </svg>
            </div>
            <h3 style="margin:0 0 8px;font-size:1.25rem;font-weight:800;color:#0f172a;">Delete Employee?</h3>
            <p style="margin:0 0 24px;color:#64748b;font-size:.9rem;line-height:1.6;">You are about to permanently delete
                <strong style="color:#0f172a;">{{ $staff->name }}</strong> and all their records.<br>This <strong>cannot be
                    undone</strong>.
            </p>
            <div style="display:flex;gap:12px;">
                <button type="button" onclick="closeDeleteModal()"
                    style="flex:1;padding:11px;border:1.5px solid #e2e8f0;border-radius:10px;background:#fff;color:#64748b;font-weight:700;cursor:pointer;font-family:'Outfit',sans-serif;font-size:.9rem;">Cancel</button>
                <button type="button" onclick="document.getElementById('delete-form').submit()"
                    style="flex:1;padding:11px;border:none;border-radius:10px;background:#ef4444;color:#fff;font-weight:700;cursor:pointer;font-family:'Outfit',sans-serif;font-size:.9rem;box-shadow:0 4px 14px rgba(239,68,68,.3);">Yes,
                    Delete</button>
            </div>
        </div>
    </div>

    <script>
        function openDeleteModal() { document.getElementById('deleteModal').style.display = 'flex'; }
        function closeDeleteModal() { document.getElementById('deleteModal').style.display = 'none'; }
    </script>
@endsection
