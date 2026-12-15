@extends('layouts.app')
@section('page-title', 'Create Medical Request - ')
@section('cms-main-content')
    <div class="container mt-4">
        <div class="card mb-3 shadow-sm border-0">
            <div class="card-header bg-light">
                <h5 class="mb-0 fw-bold text-dark"><span class="fas fa-file-medical text-primary me-2"></span>Create Medical Request</h5>
            </div>
            <div class="card-body p-4">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 px-3 fs--1 mb-3" role="alert">
                        <span class="fas fa-exclamation-circle me-1"></span>Please fix the highlighted errors below and submit again.
                    </div>
                @endif

                <form id="medical-request-form" method="POST" action="{{ route('medical-requests.store') }}">
                    @csrf
                    @if (auth()->user()->is_department_user || auth()->user()->staff)
                        <div class="alert alert-info py-2 px-3 fs--1">
                            <strong>Note:</strong> You are creating a request on behalf of a citizen. Enter CNIC to search for existing records.
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label fs--1 fw-semi-bold" for="cnic">CNIC (13 digits) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" id="cnic" name="cnic" value="{{ old('cnic') }}"
                                        class="form-control font-monospace @error('cnic') is-invalid @enderror"
                                        maxlength="15" inputmode="numeric" required placeholder="33100-1234567-1">
                                    <button class="btn btn-outline-secondary" type="button" id="btn-check-cnic">Search</button>
                                    @error('cnic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <small class="text-600" id="cnic-feedback"></small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fs--1 fw-semi-bold" for="full_name">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}"
                                    class="form-control @error('full_name') is-invalid @enderror" required>
                                @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fs--1 fw-semi-bold" for="father_name">Father Name <span class="text-danger">*</span></label>
                                <input type="text" id="father_name" name="father_name" value="{{ old('father_name') }}"
                                    class="form-control @error('father_name') is-invalid @enderror" required>
                                @error('father_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fs--1 fw-semi-bold" for="phone">Phone (03xx-xxxxxxx) <span class="text-danger">*</span></label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                                    class="form-control font-monospace @error('phone') is-invalid @enderror"
                                    maxlength="12" inputmode="numeric" placeholder="0300-1234567" required>
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fs--1 fw-semi-bold" for="gender">Gender <span class="text-danger">*</span></label>
                                <select id="gender" name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    @endif

                    @if (!(auth()->user()->is_department_user || auth()->user()->staff) || !auth()->user()->staff?->activeDoctorPosting?->medical_center_id)
                        <!-- Province -->
                        <div class="mb-3">
                            <label class="form-label fs--1 fw-semi-bold" for="province_id">{{ __('Province') }}</label>
                            <select id="province_id" name="province_id" class="form-select">
                                <option value="">Select Province</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province->id }}" {{ old('province_id') == $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- City -->
                        <div class="mb-3">
                            <label class="form-label fs--1 fw-semi-bold" for="city_id">{{ __('City') }}</label>
                            <select id="city_id" name="city_id" class="form-select" disabled>
                                <option value="">Select City</option>
                            </select>
                        </div>

                        <!-- Medical Center -->
                        <div class="mb-3">
                            <label class="form-label fs--1 fw-semi-bold" for="medical_center_id">{{ __('Medical Center') }} <span class="text-danger">*</span></label>
                            <select id="medical_center_id" name="medical_center_id" class="form-select @error('medical_center_id') is-invalid @enderror" disabled>
                                <option value="">Select Medical Center</option>
                            </select>
                            @error('medical_center_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('medical-requests.index') }}" class="btn btn-falcon-default">Cancel</a>
                        <button type="submit" id="submit-request-btn" class="btn btn-primary">
                            {{ __('Submit Request') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cnicInput = document.getElementById('cnic');
            const btnCheckCnic = document.getElementById('btn-check-cnic');
            const fullNameInput = document.getElementById('full_name');
            const fatherNameInput = document.getElementById('father_name');
            const phoneInput = document.getElementById('phone');
            const genderSelect = document.getElementById('gender');
            const cnicFeedback = document.getElementById('cnic-feedback');

            const formatCnic = (val) => {
                const digits = val.replace(/\D/g, '').slice(0, 13);
                if (digits.length > 12) return `${digits.slice(0, 5)}-${digits.slice(5, 12)}-${digits.slice(12)}`;
                if (digits.length > 5) return `${digits.slice(0, 5)}-${digits.slice(5)}`;
                return digits;
            };
            const formatPhone = (val) => {
                const digits = val.replace(/\D/g, '').slice(0, 11);
                if (digits.length > 4) return `${digits.slice(0, 4)}-${digits.slice(4)}`;
                return digits;
            };

            if (cnicInput) {
                if (cnicInput.value) cnicInput.value = formatCnic(cnicInput.value);
                cnicInput.addEventListener('input', (e) => { e.target.value = formatCnic(e.target.value); });
            }
            if (phoneInput) {
                if (phoneInput.value) phoneInput.value = formatPhone(phoneInput.value);
                phoneInput.addEventListener('input', (e) => { e.target.value = formatPhone(e.target.value); });
            }

            if (cnicInput && btnCheckCnic) {
                let lastLookedUpCnic = '';
                const checkCnic = (forceOverwrite = false) => {
                    const rawCnic = cnicInput.value.replace(/\D/g, '');
                    if (rawCnic.length === 13) {
                        if (!forceOverwrite && rawCnic === lastLookedUpCnic) return;
                        lastLookedUpCnic = rawCnic;
                        cnicFeedback.textContent = 'Searching...';
                        cnicFeedback.className = 'text-600';
                        fetch(`/api/citizens/check/${rawCnic}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.found) {
                                    cnicFeedback.textContent = 'Citizen found. Details populated.';
                                    cnicFeedback.className = 'text-success';

                                    if (forceOverwrite || !fullNameInput.value) fullNameInput.value = data.citizen.full_name || '';
                                    if (forceOverwrite || !fatherNameInput.value) fatherNameInput.value = data.citizen.father_name || '';
                                    if (forceOverwrite || !phoneInput.value) phoneInput.value = formatPhone(data.citizen.phone || '');
                                    if (forceOverwrite || !genderSelect.value) genderSelect.value = data.citizen.gender || '';
                                } else {
                                    cnicFeedback.textContent = 'Citizen not found. Please enter details.';
                                    cnicFeedback.className = 'text-info';
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                cnicFeedback.textContent = 'Error checking CNIC.';
                                cnicFeedback.className = 'text-danger';
                            });
                    } else if (rawCnic.length > 0) {
                        cnicFeedback.textContent = 'Please enter a valid 13-digit CNIC.';
                        cnicFeedback.className = 'text-danger';
                    }
                };

                btnCheckCnic.addEventListener('click', () => checkCnic(true));
                cnicInput.addEventListener('blur', () => checkCnic(false));
            }

            // Citizen Flow: Location Dropdowns
            const provinceSelect = document.getElementById('province_id');
            const citySelect = document.getElementById('city_id');
            const centerSelect = document.getElementById('medical_center_id');

            if (provinceSelect) {
                provinceSelect.addEventListener('change', function() {
                    const provinceId = this.value;
                    citySelect.innerHTML = '<option value="">Select City</option>';
                    citySelect.disabled = true;
                    centerSelect.innerHTML = '<option value="">Select Medical Center</option>';
                    centerSelect.disabled = true;

                    if (provinceId) {
                        fetch(`/api/provinces/${provinceId}/cities`)
                            .then(response => {
                                if (!response.ok) throw new Error('Network response was not ok');
                                return response.json();
                            })
                            .then(data => {
                                data.forEach(city => {
                                    const option = document.createElement('option');
                                    option.value = city.id;
                                    option.textContent = city.name;
                                    citySelect.appendChild(option);
                                });
                                citySelect.disabled = false;
                            })
                            .catch(error => console.error('Error:', error));
                    }
                });
            }

            if (citySelect) {
                citySelect.addEventListener('change', function() {
                    const cityId = this.value;
                    centerSelect.innerHTML = '<option value="">Select Medical Center</option>';
                    centerSelect.disabled = true;

                    if (cityId) {
                        fetch(`/api/cities/${cityId}/medical-centers`)
                            .then(response => response.json())
                            .then(data => {
                                data.forEach(center => {
                                    const option = document.createElement('option');
                                    option.value = center.id;
                                    option.textContent = center.name;
                                    centerSelect.appendChild(option);
                                });
                                centerSelect.disabled = false;
                            })
                            .catch(error => console.error('Error:', error));
                    }
                });
            }

            // Prevent accidental double submissions on slow connections
            const requestForm = document.getElementById('medical-request-form');
            const submitBtn = document.getElementById('submit-request-btn');
            if (requestForm && submitBtn) {
                requestForm.addEventListener('submit', function(e) {
                    if (submitBtn.dataset.submitting === 'true') {
                        e.preventDefault();
                        return false;
                    }
                    submitBtn.dataset.submitting = 'true';
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Submitting...';
                });
            }
        });
    </script>
@endsection
