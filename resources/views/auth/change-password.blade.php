@extends('layouts.app')
@section('title', 'Set Your Password')

@section('content')
    <div style="max-width:520px;margin:32px auto;background:#fff;border:1px solid #e9e0c0;border-radius:16px;padding:24px;box-shadow:0 4px 18px rgba(15,23,42,.06);">
        <h1 style="font-size:1.35rem;font-weight:800;color:#0f172a;margin-bottom:8px;">
            {{ $user->isAdmin() ? 'Set a new password' : 'Contact your administrator' }}
        </h1>

        @if($errors->any())
            <div role="alert" style="margin-bottom:16px;padding:11px 13px;border:1px solid #fecaca;border-radius:10px;background:#fef2f2;color:#b91c1c;font-size:.88rem;font-weight:600;">
                {{ $errors->first() }}
            </div>
        @endif

        @if(!$user->isAdmin())
            <p style="font-size:.9rem;color:#64748b;line-height:1.5;margin-bottom:20px;">
                An administrator must set or reset your password. Please contact your manager before continuing.
            </p>
        @else
            <p style="font-size:.9rem;color:#64748b;line-height:1.5;margin-bottom:20px;">
                Use at least 8 characters and don’t use your email or mobile number.
            </p>
        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            <div style="margin-bottom:14px;">
                <label for="password" style="display:block;margin-bottom:6px;color:#334155;font-size:.86rem;font-weight:700;">New password</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                    style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:9px;font:inherit;">
            </div>
            <div style="margin-bottom:18px;">
                <label for="password_confirmation" style="display:block;margin-bottom:6px;color:#334155;font-size:.86rem;font-weight:700;">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                    style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:9px;font:inherit;">
            </div>
            <button type="submit" style="width:100%;padding:13px;border:0;border-radius:10px;background:linear-gradient(135deg,#F7DF79,#c9a800);color:#18181b;font:800 .95rem 'Outfit',sans-serif;cursor:pointer;">
                Save new password
            </button>
        </form>
        @endif

        <form method="POST" action="{{ route('logout') }}" style="margin-top:12px;text-align:center;">
            @csrf
            <button type="submit" style="border:0;background:none;color:#64748b;font:600 .85rem 'Outfit',sans-serif;cursor:pointer;">Sign out instead</button>
        </form>
    </div>
@endsection
