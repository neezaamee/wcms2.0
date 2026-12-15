@extends('layouts.main')
@section('page-title', 'Citizen Registration - ')
@section('main-content')
<div class="row min-vh-100 flex-center g-0 py-4">
    <div class="col-lg-11 col-xl-10 col-xxl-8 position-relative">
        <img class="bg-auth-circle-shape" src="{{ asset('assets/img/icons/spot-illustrations/bg-shape.png') }}" alt="" width="250">
        <img class="bg-auth-circle-shape-2" src="{{ asset('assets/img/icons/spot-illustrations/shape-1.png') }}" alt="" width="150">

        <div class="card overflow-hidden z-1 shadow-lg border-0">
            <div class="card-body p-0">
                <div class="row g-0 h-100">
                    {{-- Left Branding Panel --}}
                    <div class="col-lg-4 text-center bg-card-gradient d-flex flex-column justify-content-between">
                        <div class="position-relative p-4 pt-lg-5" data-bs-theme="light">
                            <div class="bg-holder bg-auth-card-shape" style="background-image:url({{ asset('assets/img/icons/spot-illustrations/half-circle.png') }});"></div>
                            @include('auth.components.auth-card-heading-sub-heading')

                            <div class="position-relative z-1 text-start mt-4 pt-3 border-top border-white border-opacity-25 text-white fs--1">
                                <div class="d-flex align-items-start mb-2">
                                    <span class="fas fa-check-circle me-2 mt-1 text-warning"></span>
                                    <span>Track your Medical Fitness Requests &amp; 1Bill PSIDs</span>
                                </div>
                                <div class="d-flex align-items-start mb-2">
                                    <span class="fas fa-check-circle me-2 mt-1 text-warning"></span>
                                    <span>View &amp; pay Traffic Challans online</span>
                                </div>
                                <div class="d-flex align-items-start">
                                    <span class="fas fa-shield-alt me-2 mt-1 text-warning"></span>
                                    <span>Email verification required to activate account</span>
                                </div>
                            </div>
                        </div>

                        <div class="p-4" data-bs-theme="light">
                            <p class="mb-2 text-white opacity-75 fs--1">Already have an account?</p>
                            <a class="btn btn-outline-light btn-sm px-4" href="{{ route('login') }}">
                                <span class="fas fa-sign-in-alt me-1"></span> Log In
                            </a>
                        </div>
                    </div>

                    {{-- Right Registration Form Panel --}}
                    <div class="col-lg-8 d-flex align-items-center bg-white">
                        <div class="p-4 p-md-5 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h4 class="mb-1 fw-bold text-dark">Create Citizen Account</h4>
                                    <p class="text-600 fs--1 mb-0">Fill in your official details below to register.</p>
                                </div>
                                <span class="badge badge-soft-primary fs--2 d-none d-sm-inline-block">
                                    <span class="fas fa-user-plus me-1"></span>Citizen Portal
                                </span>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger py-2 px-3 fs--1 mb-3" role="alert">
                                    <span class="fas fa-exclamation-circle me-1"></span>
                                    Please fix the highlighted errors below and try again.
                                </div>
                            @endif

                            <form id="citizen-register-form" method="POST" action="{{ route('register') }}" novalidate>
                                @csrf
                                {{-- Honeypot anti-bot field --}}
                                <div class="d-none" aria-hidden="true">
                                    <input type="text" name="website" tabindex="-1" autocomplete="off" value="">
                                </div>

                                {{-- Section 1: Personal Information --}}
                                <div class="fs--2 text-uppercase fw-bold text-500 mb-2">1. Personal Information</div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_name">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" id="reg_name" name="name" value="{{ old('name') }}"
                                            class="form-control form-control-sm @error('name') is-invalid @enderror"
                                            placeholder="e.g., Muhammad Bilal" required autocomplete="name">
                                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_father_name">Father Name <span class="text-danger">*</span></label>
                                        <input type="text" id="reg_father_name" name="father_name" value="{{ old('father_name') }}"
                                            class="form-control form-control-sm @error('father_name') is-invalid @enderror"
                                            placeholder="e.g., Aslam Khan" required>
                                        @error('father_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                {{-- Section 2: Identity & Contact --}}
                                <div class="fs--2 text-uppercase fw-bold text-500 mb-2">2. Identity &amp; Contact</div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-5">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_cnic">CNIC Number <span class="text-danger">*</span></label>
                                        <input type="text" id="reg_cnic" name="cnic" value="{{ old('cnic') }}"
                                            class="form-control form-control-sm font-monospace @error('cnic') is-invalid @enderror"
                                            placeholder="33100-1234567-1" maxlength="15" inputmode="numeric" required>
                                        @error('cnic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_phone">Mobile Number <span class="text-danger">*</span></label>
                                        <input type="text" id="reg_phone" name="phone" value="{{ old('phone') }}"
                                            class="form-control form-control-sm font-monospace @error('phone') is-invalid @enderror"
                                            placeholder="0300-1234567" maxlength="12" inputmode="numeric" required>
                                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_gender">Gender <span class="text-danger">*</span></label>
                                        <select id="reg_gender" name="gender" class="form-select form-select-sm @error('gender') is-invalid @enderror" required>
                                            <option value="">Select</option>
                                            <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                            <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                            <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_email">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" id="reg_email" name="email" value="{{ old('email') }}"
                                            class="form-control form-control-sm @error('email') is-invalid @enderror"
                                            placeholder="name@example.com" required autocomplete="email">
                                        <div class="form-text fs--2">A verification link will be sent to this email address.</div>
                                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                {{-- Section 3: Account Security --}}
                                <div class="fs--2 text-uppercase fw-bold text-500 mb-2">3. Account Security</div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_password">Password <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <input type="password" id="reg_password" name="password"
                                                class="form-control @error('password') is-invalid @enderror"
                                                placeholder="Min 8 chars (letters & numbers)" required autocomplete="new-password">
                                            <button class="btn btn-light border text-600 toggle-password" type="button" data-target="reg_password" tabindex="-1" title="Show/Hide Password">
                                                <span class="fas fa-eye"></span>
                                            </button>
                                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="progress mt-1" style="height: 4px;">
                                            <div id="password-strength-bar" class="progress-bar" role="progressbar" style="width: 0%;"></div>
                                        </div>
                                        <small id="password-strength-text" class="fs--2 text-500">Use 8+ characters with letters &amp; numbers.</small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs--1 fw-semi-bold mb-1" for="reg_password_confirmation">Confirm Password <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <input type="password" id="reg_password_confirmation" name="password_confirmation"
                                                class="form-control" placeholder="Re-enter password" required autocomplete="new-password">
                                            <button class="btn btn-light border text-600 toggle-password" type="button" data-target="reg_password_confirmation" tabindex="-1" title="Show/Hide Password">
                                                <span class="fas fa-eye"></span>
                                            </button>
                                        </div>
                                        <small id="password-match-text" class="fs--2 text-500"></small>
                                    </div>
                                </div>

                                {{-- Section 4: Human Verification Captcha --}}
                                <div class="p-3 rounded bg-100 border mb-3">
                                    <div class="row align-items-center g-2">
                                        <div class="col-sm-6">
                                            <label class="form-label fs--1 fw-semi-bold mb-1 d-block">
                                                <span class="fas fa-shield-alt text-primary me-1"></span>Security Verification <span class="text-danger">*</span>
                                            </label>
                                            <div class="d-flex align-items-center gap-2">
                                                <span id="captcha-question"
                                                    class="px-3 py-1 rounded fw-bold font-monospace fs-0 text-white user-select-none shadow-sm"
                                                    style="background: linear-gradient(135deg, #1b3a6b, #2c7be5); letter-spacing: 2px;">
                                                    {{ $captchaQuestion ?? session('register_captcha_question') }}
                                                </span>
                                                <button type="button" id="refresh-captcha-btn" class="btn btn-falcon-default btn-sm" title="Refresh Captcha">
                                                    <span class="fas fa-sync-alt"></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fs--2 text-600 mb-1" for="reg_captcha">Enter Answer</label>
                                            <input type="text" id="reg_captcha" name="captcha"
                                                class="form-control form-control-sm font-monospace @error('captcha') is-invalid @enderror"
                                                placeholder="Type result" inputmode="numeric" autocomplete="off" required>
                                            @error('captcha') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- Terms & Conditions --}}
                                <div class="form-check mb-3">
                                    <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" id="reg_terms" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
                                    <label class="form-check-label fs--1 text-700" for="reg_terms">
                                        I confirm that the provided CNIC and personal information are accurate and agree to the portal terms.
                                    </label>
                                    @error('terms') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>

                                <button id="register-submit-btn" class="btn btn-primary w-100 fw-semi-bold" type="submit">
                                    <span class="fas fa-user-check me-1"></span> Create Account &amp; Send Verification Email
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. CNIC Input Masking: 99999-9999999-9
    const cnicInput = document.getElementById('reg_cnic');
    const formatCnic = (val) => {
        const digits = val.replace(/\D/g, '').slice(0, 13);
        if (digits.length > 12) return `${digits.slice(0, 5)}-${digits.slice(5, 12)}-${digits.slice(12)}`;
        if (digits.length > 5) return `${digits.slice(0, 5)}-${digits.slice(5)}`;
        return digits;
    };
    if (cnicInput) {
        if (cnicInput.value) cnicInput.value = formatCnic(cnicInput.value);
        cnicInput.addEventListener('input', (e) => { e.target.value = formatCnic(e.target.value); });
    }

    // 2. Pakistani Mobile Input Masking: 0399-9999999
    const phoneInput = document.getElementById('reg_phone');
    const formatPhone = (val) => {
        const digits = val.replace(/\D/g, '').slice(0, 11);
        if (digits.length > 4) return `${digits.slice(0, 4)}-${digits.slice(4)}`;
        return digits;
    };
    if (phoneInput) {
        if (phoneInput.value) phoneInput.value = formatPhone(phoneInput.value);
        phoneInput.addEventListener('input', (e) => { e.target.value = formatPhone(e.target.value); });
    }

    // 3. Password Visibility Toggle
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target);
            if (!target) return;
            const isHidden = target.type === 'password';
            target.type = isHidden ? 'text' : 'password';
            btn.querySelector('span').className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
    });

    // 4. Live Password Strength & Match Indicator
    const pwdInput = document.getElementById('reg_password');
    const pwdConfirm = document.getElementById('reg_password_confirmation');
    const strengthBar = document.getElementById('password-strength-bar');
    const strengthText = document.getElementById('password-strength-text');
    const matchText = document.getElementById('password-match-text');

    const updateStrength = () => {
        const val = pwdInput.value;
        let score = 0;
        if (val.length >= 8) score++;
        if (/[a-zA-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^a-zA-Z0-9]/.test(val) || val.length >= 12) score++;

        const levels = [
            { width: '0%', cls: '', text: 'Use 8+ characters with letters & numbers.' },
            { width: '25%', cls: 'bg-danger', text: 'Weak password' },
            { width: '50%', cls: 'bg-warning', text: 'Fair — add letters & numbers' },
            { width: '75%', cls: 'bg-info', text: 'Good password' },
            { width: '100%', cls: 'bg-success', text: 'Strong password' }
        ];
        const lvl = val.length === 0 ? levels[0] : levels[score];
        strengthBar.style.width = lvl.width;
        strengthBar.className = 'progress-bar ' + lvl.cls;
        strengthText.textContent = lvl.text;
    };

    const updateMatch = () => {
        if (!pwdConfirm.value) {
            matchText.textContent = '';
            return;
        }
        if (pwdInput.value === pwdConfirm.value) {
            matchText.textContent = 'Passwords match';
            matchText.className = 'fs--2 text-success';
        } else {
            matchText.textContent = 'Passwords do not match';
            matchText.className = 'fs--2 text-danger';
        }
    };

    if (pwdInput && pwdConfirm) {
        pwdInput.addEventListener('input', () => { updateStrength(); updateMatch(); });
        pwdConfirm.addEventListener('input', updateMatch);
    }

    // 5. Captcha Refresh via AJAX
    const refreshBtn = document.getElementById('refresh-captcha-btn');
    const captchaSpan = document.getElementById('captcha-question');
    const captchaInput = document.getElementById('reg_captcha');
    if (refreshBtn && captchaSpan) {
        refreshBtn.addEventListener('click', () => {
            refreshBtn.disabled = true;
            fetch("{{ route('register.captcha') }}", { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(data => {
                    if (data.question) {
                        captchaSpan.textContent = data.question;
                        if (captchaInput) captchaInput.value = '';
                    }
                })
                .finally(() => { refreshBtn.disabled = false; });
        });
    }

    // 6. Double-Submit Protection
    const regForm = document.getElementById('citizen-register-form');
    const submitBtn = document.getElementById('register-submit-btn');
    if (regForm && submitBtn) {
        regForm.addEventListener('submit', () => {
            if (submitBtn.dataset.submitting === 'true') return;
            submitBtn.dataset.submitting = 'true';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating Account...';
        });
    }
});
</script>
@endsection
