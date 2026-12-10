@extends('layout.app')

@section('title', 'My Profile')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Profile</h1>
        <p class="page-subtitle">Manage your personal account details and update your login password</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 24px; max-width: 1000px;">
    <!-- Profile Information Card -->
    <div class="erp-card" style="margin-bottom: 0;">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-user-pen" style="color: var(--primary);"></i>
                Personal Information
            </div>
        </div>

        @if(session('success'))
            <div style="padding: 12px 16px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 8px; font-size: 0.88rem; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 16px;">
                <label class="form-label required" for="name">Full Name</label>
                <input type="text" id="name" name="name" class="form-control-erp @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                @error('name')
                    <div style="color: var(--danger); font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label required" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control-erp @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                @error('email')
                    <div style="color: var(--danger); font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="phone">Phone / Mobile Number</label>
                <input type="text" id="phone" name="phone" class="form-control-erp @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="e.g. +91 98765 43210">
                @error('phone')
                    <div style="color: var(--danger); font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 20px;">
                <label class="form-label">System Role</label>
                <input type="text" class="form-control-erp" value="{{ $user->role->display_name ?? 'User' }} ({{ strtoupper($user->role->name ?? '') }})" disabled style="background: #f1f5f9; cursor: not-allowed; color: #64748b; font-weight: 600;">
                <small style="color: #94a3b8; font-size: 0.78rem;">Role assignment is managed by administrators.</small>
            </div>

            <button type="submit" class="btn-erp btn-erp-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Changes
            </button>
        </form>
    </div>

    <!-- Password Change Card -->
    <div class="erp-card" style="margin-bottom: 0;">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-key" style="color: var(--warning);"></i>
                Change Password
            </div>
        </div>

        @if(session('password_success'))
            <div style="padding: 12px 16px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 8px; font-size: 0.88rem; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-circle-check"></i> {{ session('password_success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 16px;">
                <label class="form-label required" for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" class="form-control-erp @error('current_password') is-invalid @enderror" required placeholder="Enter your current password">
                @error('current_password')
                    <div style="color: var(--danger); font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label class="form-label required" for="password">New Password</label>
                <input type="password" id="password" name="password" class="form-control-erp @error('password') is-invalid @enderror" required placeholder="Minimum 6 characters">
                @error('password')
                    <div style="color: var(--danger); font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 20px;">
                <label class="form-label required" for="password_confirmation">Confirm New Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control-erp" required placeholder="Re-type new password">
            </div>

            <button type="submit" class="btn-erp btn-erp-primary" style="background: #0284c7;">
                <i class="fa-solid fa-shield-halved"></i> Update Password
            </button>
        </form>
    </div>
</div>
@endsection
