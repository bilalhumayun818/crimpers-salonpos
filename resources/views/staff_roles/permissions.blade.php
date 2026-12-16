@extends('layouts.app')
@section('title', 'Business Settings')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
.perm-card{background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:32px;box-shadow:0 1px 3px rgba(0,0,0,.03);}
.perm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-top:24px;}
.perm-group{padding:20px;border:1.5px solid #f1f5f9;border-radius:16px;background:#fcfcfc;transition:.2s;}
.perm-group:hover{border-color:#F7DF79;background:#fff;}
.perm-group-title{font-size:.92rem;font-weight:700;color:#1e293b;margin-bottom:14px;display:flex;align-items:center;gap:8px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;}
.perm-group-title svg{color:#a07800;}
.perm-item{display:flex;align-items:center;justify-content:space-between;padding:6px 0;}
.perm-label{font-size:.85rem;color:#475569;font-weight:500;}
.perm-toggle{position:relative;display:inline-block;width:38px;height:20px;}
.perm-toggle input{opacity:0;width:0;height:0;}
.slider{position:absolute;cursor:pointer;inset:0;background-color:#e2e8f0;transition:.3s;border-radius:34px;}
.slider:before{position:absolute;content:"";height:14px;width:14px;left:3px;bottom:3px;background-color:white;transition:.3s;border-radius:50%;}
input:checked + .slider{background-color:#c9a800;}
input:checked + .slider:before{transform:translateX(18px);}

.role-selector{background:#fff;border:1px solid #e2e8f0;border-radius:15px;padding:20px;margin-bottom:24px;display:flex;align-items:center;gap:15px;}
.role-select{flex:1;padding:12px;border:1.5px solid #f0e8a0;border-radius:12px;font-family:'Outfit',sans-serif;font-size:1rem;background:var(--ybg);outline:none;}
.btn-load{padding:12px 24px;background:#18181b;color:#fff;border:none;border-radius:12px;font-weight:700;cursor:pointer;transition:.2s;}
.btn-load:hover{background:#3f3f46;}
.branch-map{height:250px;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;z-index:0;}
.branch-location-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;}
.branch-location-grid label{font-size:.72rem;font-weight:700;color:#64748b;text-transform:uppercase;}
.branch-location-grid input{width:100%;margin-top:5px;padding:9px 10px;border:1px solid #e2e8f0;border-radius:8px;font:inherit;}
.branch-map-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:.75rem;color:#64748b;}
.branch-map-actions button{border:1px solid #e2e8f0;background:#fff;border-radius:8px;padding:8px 12px;color:#334155;font-weight:700;cursor:pointer;}
@media(max-width:600px){.branch-location-grid{grid-template-columns:1fr 1fr}.branch-location-grid label:last-child{grid-column:span 2}}
</style>

<div style="max-width:960px;margin:0 auto;padding:24px 0;">
    <div style="margin-bottom:28px;">
        <h1 style="font-size:1.6rem;font-weight:800;color:#0f172a;margin:0 0 4px;letter-spacing:-.02em;">Business Settings</h1>
        <p style="font-size:.9rem;color:#64748b;margin:0;">Configure global operating hours and role permissions</p>
    </div>

    @if($errors->any())
        <div style="padding:12px 16px;margin-bottom:18px;border:1px solid #fecaca;border-radius:10px;background:#fef2f2;color:#b91c1c;">
            <ul style="margin:0;padding-left:18px;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Operating Hours Settings --}}
    <div class="perm-card" style="margin-bottom: 24px; padding: 24px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
            <div style="width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,var(--y1),var(--yd));display:flex;align-items:center;justify-content:center;color:#18181b;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <h2 style="font-size:1.1rem;font-weight:800;color:#1e293b;margin:0;">Branch Operating Hours</h2>
        </div>
        
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;">
            @foreach(\App\Models\Branch::all() as $branch)
            <form action="{{ route('branches.update-hours', $branch) }}" method="POST" style="background:#fcfcfc;border:1.5px solid #f1f5f9;border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:12px;">
                @csrf @method('PUT')
                <div style="font-weight:800;color:#334155;font-size:.95rem;"> {{ $branch->name }}</div>
                <div style="display:flex;gap:10px;align-items:center;">
                    <div style="flex:1;">
                        <label style="font-size:.75rem;font-weight:700;color:#64748b;text-transform:uppercase;">Opening Time</label>
                        <input type="time" name="opening_time" value="{{ \Carbon\Carbon::parse($branch->opening_time)->format('H:i') }}" style="width:100%;padding:10px;border:1.5px solid #e2e8f0;border-radius:8px;font-family:'Outfit',sans-serif;outline:none;">
                    </div>
                    <div style="flex:1;">
                        <label style="font-size:.75rem;font-weight:700;color:#64748b;text-transform:uppercase;">Closing Time</label>
                        <input type="time" name="closing_time" value="{{ \Carbon\Carbon::parse($branch->closing_time)->format('H:i') }}" style="width:100%;padding:10px;border:1.5px solid #e2e8f0;border-radius:8px;font-family:'Outfit',sans-serif;outline:none;">
                    </div>
                </div>
                <div style="font-size:.78rem;font-weight:800;color:#334155;margin-top:4px;">Branch Location &amp; Attendance Radius</div>
                <div class="branch-location-grid">
                    <label>Latitude
                        <input type="number" step="any" min="-90" max="90" name="latitude" value="{{ old('latitude', $branch->latitude) }}" placeholder="e.g. 31.5204">
                    </label>
                    <label>Longitude
                        <input type="number" step="any" min="-180" max="180" name="longitude" value="{{ old('longitude', $branch->longitude) }}" placeholder="e.g. 74.3587">
                    </label>
                    <label>Allowed radius (m)
                        <input type="number" name="allowed_radius_m" value="{{ old('allowed_radius_m', $branch->allowed_radius_m ?? 100) }}" min="1" max="50000" required>
                    </label>
                </div>
                <div class="branch-map-actions">
                    <span>Click the map to set the branch coordinates, or enter them above.</span>
                    <button type="button" class="branch-locate-me">Use my location</button>
                </div>
                <div class="branch-map" id="branch-map-{{ $branch->id }}"
                    data-lat="{{ $branch->latitude ?? '' }}"
                    data-lng="{{ $branch->longitude ?? '' }}"
                    data-fallback-lat="30.3753"
                    data-fallback-lng="69.3451"></div>
                <button type="submit" class="btn-load" style="padding:10px;font-size:.85rem;margin-top:4px;">Update Hours</button>
            </form>
            @endforeach
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.querySelectorAll('.branch-map').forEach(function (mapElement) {
            const form = mapElement.closest('form');
            const latitudeInput = form.querySelector('[name="latitude"]');
            const longitudeInput = form.querySelector('[name="longitude"]');
            const radiusInput = form.querySelector('[name="allowed_radius_m"]');
            const initialLat = parseFloat(mapElement.dataset.lat);
            const initialLng = parseFloat(mapElement.dataset.lng);
            const hasSavedPoint = Number.isFinite(initialLat) && Number.isFinite(initialLng);
            const center = hasSavedPoint
                ? [initialLat, initialLng]
                : [parseFloat(mapElement.dataset.fallbackLat), parseFloat(mapElement.dataset.fallbackLng)];
            const map = L.map(mapElement).setView(center, hasSavedPoint ? 16 : 5);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            let marker = hasSavedPoint ? L.marker(center).addTo(map) : null;
            let radiusCircle = hasSavedPoint
                ? L.circle(center, { radius: Number(radiusInput.value) || 100, color: '#16a34a', fillOpacity: 0.12 }).addTo(map)
                : null;
            function setPoint(latitude, longitude, zoom) {
                latitudeInput.value = latitude.toFixed(7);
                longitudeInput.value = longitude.toFixed(7);
                const point = [latitude, longitude];
                if (marker) marker.setLatLng(point);
                else marker = L.marker(point).addTo(map);
                if (radiusCircle) radiusCircle.setLatLng(point);
                else radiusCircle = L.circle(point, { radius: Number(radiusInput.value) || 100, color: '#16a34a', fillOpacity: 0.12 }).addTo(map);
                if (zoom) map.setView(point, 16);
            }
            radiusInput.addEventListener('change', function () {
                if (radiusCircle) radiusCircle.setRadius(Number(radiusInput.value) || 100);
            });

            map.on('click', function (event) {
                setPoint(event.latlng.lat, event.latlng.lng, false);
            });
            [latitudeInput, longitudeInput].forEach(function (input) {
                input.addEventListener('change', function () {
                    const latitude = parseFloat(latitudeInput.value);
                    const longitude = parseFloat(longitudeInput.value);
                    if (Number.isFinite(latitude) && Number.isFinite(longitude)) {
                        setPoint(latitude, longitude, true);
                    }
                });
            });
            form.querySelector('.branch-locate-me').addEventListener('click', function () {
                if (!navigator.geolocation) {
                    alert('Location is not supported by this browser.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(function (position) {
                    setPoint(position.coords.latitude, position.coords.longitude, true);
                }, function () {
                    alert('Could not access your location. You can still click the map or enter coordinates.');
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        });
    </script>

    {{-- Service Places Management --}}
    <div class="perm-card" style="margin-bottom: 24px; padding: 24px;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,var(--y1),var(--yd));display:flex;align-items:center;justify-content:center;color:#18181b;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
                <div>
                    <h2 style="font-size:1.1rem;font-weight:800;color:#1e293b;margin:0;">POS Service Places</h2>
                    <p style="font-size:.78rem;color:#64748b;margin:0;">Add, rename, or disable rooms/chairs selectable in POS</p>
                </div>
            </div>
            <form action="{{ route('business-settings.places.store') }}" method="POST" style="display:flex;gap:8px;align-items:center;">
                @csrf
                <input type="text" name="name" required maxlength="120" placeholder="New place name..." style="padding:9px 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:'Outfit',sans-serif;font-size:.85rem;">
                <button type="submit" class="btn-load" style="padding:9px 16px;font-size:.82rem;">+ Add Place</button>
            </form>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:12px;">
            @foreach(\App\Models\Place::orderBy('sort_order')->orderBy('id')->get() as $place)
                <div style="background:#fcfcfc;border:1.5px solid {{ $place->is_active ? '#f0e8b0' : '#e2e8f0' }};border-radius:12px;padding:12px;display:flex;flex-direction:column;gap:8px;opacity:{{ $place->is_active ? '1' : '.65' }};">
                    <form action="{{ route('business-settings.places.update', $place) }}" method="POST" style="display:flex;gap:6px;">
                        @csrf @method('PUT')
                        <input type="text" name="name" value="{{ $place->name }}" required maxlength="120" style="flex:1;padding:7px 10px;border:1px solid #e2e8f0;border-radius:8px;font-family:'Outfit',sans-serif;font-size:.83rem;">
                        <button type="submit" style="padding:7px 12px;border:1px solid #e2e8f0;background:#fff;border-radius:8px;font-size:.76rem;font-weight:700;cursor:pointer;">Save</button>
                    </form>
                    <div style="display:flex;align-items:center;justify-content:space-between;">
                        <span style="font-size:.72rem;font-weight:700;color:{{ $place->is_active ? '#15803d' : '#64748b' }};">
                            {{ $place->is_active ? 'Active' : 'Disabled' }}
                        </span>
                        <form action="{{ route('business-settings.places.toggle', $place) }}" method="POST">
                            @csrf @method('PATCH')
                            <button type="submit" style="padding:4px 10px;border-radius:99px;border:1px solid {{ $place->is_active ? '#fca5a5' : '#86efac' }};background:{{ $place->is_active ? '#fef2f2' : '#f0fdf4' }};color:{{ $place->is_active ? '#b91c1c' : '#15803d' }};font-size:.72rem;font-weight:700;cursor:pointer;">
                                {{ $place->is_active ? 'Disable' : 'Enable' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Role Selector --}}
    <form action="{{ route('business-settings.index') }}" method="GET" class="role-selector">
        <div style="font-weight:700;color:#1e293b;font-size:.9rem;white-space:nowrap;">Select Role to Configure:</div>
        <select name="role_id" class="role-select" onchange="this.form.submit()">
            <option value="">— Choose a Role —</option>
            @foreach($roles as $role)
            <option value="{{ $role->id }}" {{ (request('role_id') == $role->id) ? 'selected' : '' }}>{{ $role->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-load">Load Permissions</button>
    </form>

    @if($selectedRole)
    <form action="{{ route('business-settings.update', $selectedRole) }}" method="POST">
        @csrf
        <div class="perm-card">
            <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:18px;border-bottom:1px solid #f1f5f9;margin-bottom:24px;">
                <div>
                    <span style="font-size:.75rem;text-transform:uppercase;font-weight:800;color:#a1a1aa;letter-spacing:.05em;">Currently Modifying</span>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:#1e293b;margin:0;">{{ $selectedRole->name }}</h2>
                        <span style="display:inline-flex; align-items:center; gap:5px; font-size:0.6rem; font-weight:800; padding:2px 10px; border-radius:99px; background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; text-transform:uppercase;">
                            @if(is_null($selectedRole->branch_id))
                                <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                Global
                            @else
                                <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                {{ $selectedRole->branch->name }}
                            @endif
                        </span>
                    </div>
                </div>
                
                {{-- Branch Assignment --}}
                <div style="flex:1; max-width:240px; margin-left:40px;">
                    <label style="display:flex; align-items:center; gap:6px; font-size:0.65rem; font-weight:800; color:#94a3b8; text-transform:uppercase; margin-bottom:6px;">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        Operational Scope
                    </label>
                    <select name="role_branch_id" style="width:100%; padding:10px 14px; border:1.5px solid #f0e8a0; border-radius:12px; font-size:0.85rem; font-weight:700; background:#fffdf8; outline:none; font-family:inherit; color:#1e293b; cursor:pointer;">
                        <option value="all" {{ is_null($selectedRole->branch_id) ? 'selected' : '' }}>All Branches (Global)</option>
                        @foreach(\App\Models\Branch::all() as $br)
                            <option value="{{ $br->id }}" {{ $selectedRole->branch_id == $br->id ? 'selected' : '' }}>{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" style="padding:10px 24px;background:linear-gradient(135deg,#c9a800,#a07800);border:none;border-radius:11px;color:#fff;font-weight:700;font-size:.85rem;cursor:pointer;box-shadow:0 4px 12px rgba(160,120,0,.25);">
                    Save Sanctions
                </button>
            </div>

            @php
                $perms = $selectedRole->permissions ?? [];
                $isSet = function($mod, $act) use ($perms) {
                    return isset($perms[$mod][$act]) && $perms[$mod][$act] == '1';
                };
            @endphp

            <div class="perm-grid">
                 {{-- Dashboard --}}
                 <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Dashboard
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">View Statistics & Charts</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[dashboard][view]" value="1" {{ $isSet('dashboard','view') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Reports --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Reports
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Access Analytics Reports</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[reports][view]" value="1" {{ $isSet('reports','view') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Appointments --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Appointments
                    </div>
                    @foreach(['view','create','edit','delete'] as $act)
                    <div class="perm-item">
                        <span class="perm-label">{{ ucfirst($act) }} Appointments</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[appointments][{{$act}}]" value="1" {{ $isSet('appointments',$act) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach
                </div>

                 {{-- Customers --}}
                 <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87m-4-12a4 4 0 010 7.75"/></svg>
                        Customers
                    </div>
                    @foreach(['view','create','edit','delete'] as $act)
                    <div class="perm-item">
                        <span class="perm-label">{{ ucfirst($act) }} Customers</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[customers][{{$act}}]" value="1" {{ $isSet('customers',$act) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach
                </div>

                {{-- Suppliers --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                        Suppliers
                    </div>
                    @foreach(['view','create','edit','delete'] as $act)
                    <div class="perm-item">
                        <span class="perm-label">{{ ucfirst($act) }} Suppliers</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[suppliers][{{$act}}]" value="1" {{ $isSet('suppliers',$act) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach
                </div>

                {{-- POS --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        Point of Sale
                    </div>

                    {{-- POS sub-label --}}
                    <div style="font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:#a07800;margin:4px 0 8px;padding-bottom:4px;border-bottom:1px dashed #fde68a;">
                        ⚡ Point of Sale
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Access POS Terminal</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[pos][access]" value="1" {{ $isSet('pos','access') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Access Payment</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[payment][access]" value="1" {{ $isSet('payment','access') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Access POS Review</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[pos_review][access]" value="1" {{ $isSet('pos_review','access') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Cash Reconciliation</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[reconciliation][access]" value="1" {{ $isSet('reconciliation','access') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Expenses --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                        Expenses
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Record Expenses</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[expenses][create]" value="1" {{ $isSet('expenses','create') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Enterprise History --}}
                <div class="perm-group" style="background:#f8fafc; border-color:#e2e8f0;">
                    <div class="perm-group-title" style="color:#475569; border-color:#e2e8f0;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Enterprise History
                    </div>
                    
                    <div class="perm-item" style="border-bottom: 1px dashed #e2e8f0; padding-bottom: 12px; margin-bottom: 12px;">
                        <span class="perm-label" style="font-weight:800; color:#1e293b;">Master History Access</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[history][access]" value="1" {{ $isSet('history','access') ? 'checked' : '' }} onchange="toggleSubPerms(this, 'history-subs')">
                            <span class="slider"></span>
                        </label>
                    </div>

                    <div id="history-subs" style="display: {{ $isSet('history','access') ? 'block' : 'none' }}; padding-left: 10px; border-left: 2px solid #f1f5f9; margin-left: 5px;">
                        <div class="perm-item">
                            <span class="perm-label" style="font-size:0.75rem;">View Sales History</span>
                            <label class="perm-toggle">
                                <input type="checkbox" name="permissions[sales][view]" value="1" {{ $isSet('sales','view') ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <div class="perm-item">
                            <span class="perm-label" style="font-size:0.75rem;">View Purchase History</span>
                            <label class="perm-toggle">
                                <input type="checkbox" name="permissions[purchases][view]" value="1" {{ $isSet('purchases','view') ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <div class="perm-item">
                            <span class="perm-label" style="font-size:0.75rem;">View Reconciliation History</span>
                            <label class="perm-toggle">
                                <input type="checkbox" name="permissions[reconciliation][view]" value="1" {{ $isSet('reconciliation','view') ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <div class="perm-item">
                            <span class="perm-label" style="font-size:0.75rem;">View Expense History</span>
                            <label class="perm-toggle">
                                <input type="checkbox" name="permissions[expenses][view]" value="1" {{ $isSet('expenses','view') ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <script>
                function toggleSubPerms(master, subId) {
                    document.getElementById(subId).style.display = master.checked ? 'block' : 'none';
                }
                </script>

                {{-- Inventory --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        Inventory Management
                    </div>
                    @foreach(['view','create','edit','delete'] as $act)
                    <div class="perm-item">
                        <span class="perm-label">{{ ucfirst($act) }} Products</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[inventory][{{$act}}]" value="1" {{ $isSet('inventory',$act) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach
                </div>

                {{-- Employees --}}
                <div class="perm-group">
                    <div class="perm-group-title">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                        Employee Management
                    </div>
                    @foreach(['view','create','edit','delete'] as $act)
                    <div class="perm-item">
                        <span class="perm-label">{{ ucfirst($act) }} Employees</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[staff][{{$act}}]" value="1" {{ $isSet('staff',$act) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                    @endforeach
                    <div class="perm-item">
                        <span class="perm-label">Manage Attendance</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[staff][attendance]" value="1" {{ $isSet('staff','attendance') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Business --}}
                <div class="perm-group" style="background:#f0f9ff;border-color:#bae6fd;">
                    <div class="perm-group-title" style="color:#0369a1;border-color:#bae6fd;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Business Settings
                    </div>
                    <div class="perm-item">
                        <span class="perm-label">Manage Roles & Permissions</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[business][view]" value="1" {{ $isSet('business','view') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Security --}}
                <div class="perm-group" style="background:#fff6f6;border-color:#fee2e2;">
                    <div class="perm-group-title" style="color:#ef4444;border-color:#fee2e2;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                        Security & Root
                    </div>
                    <div class="perm-item">
                        <span class="perm-label" style="color:#ef4444;font-weight:700;">Full Settings Access</span>
                        <label class="perm-toggle">
                            <input type="checkbox" name="permissions[admin][all]" value="1" {{ $isSet('admin','all') ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Role Users & Logins --}}
        <div class="perm-card" style="margin-top: 30px;">
            <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:18px;border-bottom:1px solid #f1f5f9;margin-bottom:24px;">
                <div>
                    <h2 style="font-size:1.1rem;font-weight:800;color:#1e293b;margin:0;">Authorized Logins</h2>
                    <p style="font-size:0.8rem; color:#64748b;">Manage login details and reset account passwords for {{ $selectedRole->name }} users.</p>
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:2px solid #f1f5f9;">
                            <th style="padding:12px; text-align:left; font-size:0.8rem; color:#64748b; font-weight:700; text-transform:uppercase;">User Name</th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; color:#64748b; font-weight:700; text-transform:uppercase;">Login Email</th>
                            <th style="padding:12px; text-align:left; font-size:0.8rem; color:#64748b; font-weight:700; text-transform:uppercase;">Login Number</th>
                            <th style="padding:12px; text-align:right; font-size:0.8rem; color:#64748b; font-weight:700; text-transform:uppercase;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Master Role Login (Generic Role Login) --}}
                        @php
                            $roleUsers = \App\Models\User::where('staff_role_id', $selectedRole->id)->get();
                            $masterRoleUser = $roleUsers->first(function ($user) use ($selectedRole) {
                                return ($selectedRole->email && $user->email_lookup === \App\Models\User::emailLookupFor($selectedRole->email))
                                    || ($selectedRole->mobile_number && $user->mobile_number === $selectedRole->mobile_number);
                            });
                            $individualRoleUsers = $roleUsers->reject(fn ($user) => $masterRoleUser && $user->is($masterRoleUser));
                        @endphp
                        @if($selectedRole->email || $selectedRole->mobile_number || auth()->user()->isAdmin())
                        <tr style="border-bottom:1px solid #f1f5f9; background:#fffcf0;">
                            <td style="padding:16px 12px; font-weight:800; color:#854d0e;">
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 15V3m0 12l-4-4m4 4l4-4"/></svg>
                                    Master Role Account
                                </div>
                            </td>
                            <td style="padding:16px 12px;">
                                @if(auth()->user()->isAdmin())
                                    <input type="email" name="role_email" value="{{ $selectedRole->email }}" style="padding:8px 12px; border:1.5px solid #fde047; border-radius:8px; font-size:0.85rem; width:220px; font-weight:700; color:#854d0e;">
                                @else
                                    {{ $selectedRole->email ?: '—' }}
                                @endif
                            </td>
                            <td style="padding:16px 12px;">
                                @if(auth()->user()->isAdmin())
                                    <input type="text" name="role_mobile_number" value="{{ $selectedRole->mobile_number }}" inputmode="numeric" pattern="[0-9]{1,11}" maxlength="11" style="padding:8px 12px; border:1.5px solid #fde047; border-radius:8px; font-size:0.85rem; width:180px;">
                                @else
                                    {{ $selectedRole->mobile_number ?: '—' }}
                                @endif
                            </td>
                            <td style="padding:16px 12px; text-align:right;">
                                @if(auth()->user()->isAdmin())
                                    <input type="password" name="role_password" minlength="8" autocomplete="new-password"
                                        placeholder="Set shared password" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;width:180px;">
                                    <input type="password" name="role_password_confirmation" minlength="8" autocomplete="new-password"
                                        placeholder="Confirm password" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;width:180px;margin-top:6px;">
                                    @error('role_password')<div style="font-size:.75rem;color:#dc2626;">{{ $message }}</div>@enderror
                                @else
                                    <span style="font-size:0.7rem; color:#a16207; background:#fefce8; padding:4px 10px; border-radius:30px; font-weight:800;">SHARED TERMINAL</span>
                                @endif
                            </td>
                        </tr>
                        @endif

                        @forelse($individualRoleUsers as $u)
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:16px 12px; font-weight:700; color:#1e293b;">
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/></svg>
                                    {{ $u->name }}
                                </div>
                            </td>
                            <td style="padding:16px 12px;">
                                @if(auth()->user()->isAdmin())
                                    <input type="email" name="user_emails[{{ $u->id }}]" value="{{ $u->email }}" style="padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px; font-size:0.85rem; width:220px; font-family:'Outfit',sans-serif;">
                                @else
                                    {{ $u->email ?: '—' }}
                                @endif
                            </td>
                            <td style="padding:16px 12px;">
                                @if(auth()->user()->isAdmin())
                                    <input type="text" name="user_mobile_numbers[{{ $u->id }}]" value="{{ $u->mobile_number }}" inputmode="numeric" pattern="[0-9]{1,11}" maxlength="11" style="padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px; font-size:0.85rem; width:180px; font-family:'Outfit',sans-serif;">
                                @else
                                    {{ $u->mobile_number ?: '—' }}
                                @endif
                            </td>
                            <td style="padding:16px 12px; text-align:right;">
                                @if(auth()->user()->isAdmin())
                                    <input type="password" name="user_passwords[{{ $u->id }}]" minlength="8" autocomplete="new-password"
                                        placeholder="Set new password" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;width:180px;">
                                    <input type="password" name="user_password_confirmations[{{ $u->id }}]" minlength="8" autocomplete="new-password"
                                        placeholder="Confirm password" style="padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;width:180px;margin-top:6px;">
                                    @error('user_passwords.' . $u->id)<div style="font-size:.75rem;color:#dc2626;">{{ $message }}</div>@enderror
                                @else
                                    <span style="font-size:0.75rem; color:#94a3b8; font-weight:600;">Individual Account</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        @if(!$masterRoleUser)
                        <tr>
                            <td colspan="4" style="padding:30px; text-align:center; color:#94a3b8; font-style:italic;">No logins assigned to this role yet.</td>
                        </tr>
                        @endif
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    @else
    <div style="padding:60px;background:#fff;border-radius:20px;border:2px dashed #e2e8f0;text-align:center;">
        <svg width="48" height="48" fill="none" stroke="#64748b" stroke-width="1.5" viewBox="0 0 24 24" style="margin-bottom:16px;opacity:.4;"><path d="M12 15V3m0 12l-4-4m4 4l4-4M2 17l.621 2.485A2 2 0 004.561 21h14.878a2 2 0 001.94-1.515L22 17"/></svg>
        <p style="color:#64748b;font-weight:600;">Please select a role from the dropdown above to manage its permissions.</p>
    </div>
    @endif
</div>
@endsection
