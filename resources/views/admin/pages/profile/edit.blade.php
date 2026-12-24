@extends('admin.layouts.admin-master')

@section('title', 'My Profile')

@section('content')
    <div class="heading">
        <div>
            <small>MY ACCOUNT</small>
            <h1>My Profile & Security</h1>
            <p>View and update your personal profile details or change your account password.</p>
        </div>
        <div>
            <a href="{{ route('admin.dashboard') }}" class="btn light">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="alert-custom alert-custom-danger">
            <div>
                <strong>Please resolve the following issues:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center mb-4" role="alert"
            style="border-radius: 8px; border: none; background-color: #ecfdf5; color: #065f46;">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    {{-- Profile Summary Card --}}
    <div class="card form-card mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                @if ($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                        class="rounded-circle object-fit-cover border" style="width: 64px; height: 64px;">
                @else
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold fs-4"
                        style="width: 64px; height: 64px;">
                        {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <h4 class="mb-1 fw-bold">{{ $user->name }}</h4>
                    <div class="text-muted small">{{ $user->email }}</div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill mt-1">
                        {{ $user->role?->name ?? 'Staff' }}
                    </span>
                </div>
            </div>
            <div class="text-muted small text-md-end">
                <div><strong>Status:</strong> {{ $user->is_active ? 'Active' : 'Inactive' }}</div>
                <div><strong>Member Since:</strong> {{ $user->created_at?->format('M d, Y') }}</div>
            </div>
        </div>
    </div>

    {{-- Form 1: Personal Profile & Bio --}}
    <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card form-card">
            <h3 class="form-card-title">Personal Information</h3>

            <div class="row">
                <div class="col-md-9">
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                                placeholder="+880 1700-000000" class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Job Title / Designation</label>
                            <input type="text" name="designation"
                                value="{{ old('designation', $user->profile?->designation) }}"
                                placeholder="e.g. Senior Developer" class="form-input">
                        </div>
                    </div>

                    <div class="form-group mt-3">
                        <label class="form-label">Short Bio</label>
                        <textarea name="short_bio" rows="3" class="form-input" placeholder="Brief professional biography...">{{ old('short_bio', $user->profile?->short_bio) }}</textarea>
                    </div>
                </div>

                <div class="col-md-3 mb-4 mb-md-0">
                    <x-admin.components.forms.image-upload name="avatar" label="Profile Avatar" :current="$user->avatar ? asset('storage/' . $user->avatar) : null"
                        aspect="square" />
                </div>
            </div>

            @php
                $socials = $user->profile?->social_links ?? [];
            @endphp

            <hr class="my-4">
            <h4 class="form-card-title mb-3">Social Links <span
                    style="font-weight:normal; font-size:14px; color:#6b7280;">(Optional)</span></h4>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">LinkedIn URL</label>
                    <input type="url" name="social_links[linkedin]"
                        value="{{ old('social_links.linkedin', $socials['linkedin'] ?? '') }}"
                        placeholder="https://linkedin.com/in/username" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label">Twitter/X URL</label>
                    <input type="url" name="social_links[twitter]"
                        value="{{ old('social_links.twitter', $socials['twitter'] ?? '') }}"
                        placeholder="https://twitter.com/username" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label">Facebook URL</label>
                    <input type="url" name="social_links[facebook]"
                        value="{{ old('social_links.facebook', $socials['facebook'] ?? '') }}"
                        placeholder="https://facebook.com/username" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label">GitHub URL</label>
                    <input type="url" name="social_links[github]"
                        value="{{ old('social_links.github', $socials['github'] ?? '') }}"
                        placeholder="https://github.com/username" class="form-input">
                </div>
            </div>

            <div class="form-actions mt-4">
                <button type="submit" class="btn primary">
                    <i class="bi bi-check2 me-1"></i> Save Profile
                </button>
            </div>
        </div>
    </form>

    {{-- Form 2: Change Password --}}
    <form action="{{ route('admin.profile.password') }}" method="POST" id="password">
        @csrf
        @method('PUT')

        <div class="card form-card">
            <h3 class="form-card-title mb-4">Change Password</h3>
            <span class="form-card-subtitle">
                Enter your current password to confirm your identity before setting a new password.
            </span>

            @if (session('password_success'))
                <div class="alert alert-success d-flex align-items-center mt-3 mb-3" role="alert"
                    style="border-radius: 8px; border: none; background-color: #ecfdf5; color: #065f46;">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <div>{{ session('password_success') }}</div>
                </div>
            @endif

            <div class="form-group mt-3 mb-3" style="max-width: 480px;">
                <label class="form-label">Current Password *</label>
                <input type="password" name="current_password" required placeholder="Enter your current password"
                    class="form-input">
                @error('current_password')
                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">New Password *</label>
                    <input type="password" name="password" required placeholder="Minimum 8 characters"
                        class="form-input">
                    @error('password')
                        <small class="text-danger d-block mt-1">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password *</label>
                    <input type="password" name="password_confirmation" required placeholder="Re-type new password"
                        class="form-input">
                </div>
            </div>

            <div class="form-actions mt-4">
                <button type="submit" class="btn primary">
                    <i class="bi bi-shield-lock me-1"></i> Update Password
                </button>
            </div>
        </div>
    </form>
@endsection
