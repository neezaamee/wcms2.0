@extends('layouts.main')
@section('page-title', 'Login - ')
@section('main-content')
<div class="row min-vh-100 flex-center g-0 py-3">
    <div class="col-lg-8 col-xxl-5 py-3 position-relative">
        <img class="bg-auth-circle-shape" src="{{ asset('assets/img/icons/spot-illustrations/bg-shape.png') }}" alt="" width="250">
        <img class="bg-auth-circle-shape-2" src="{{ asset('assets/img/icons/spot-illustrations/shape-1.png') }}" alt="" width="150">
        <div class="card overflow-hidden z-1 shadow-lg border-0">
            <div class="card-body p-0">
                <div class="row g-0 h-100">
                    <div class="col-md-5 text-center bg-card-gradient d-flex flex-column justify-content-between">
                        <div class="position-relative p-4 pt-md-5 pb-md-5" data-bs-theme="light">
                            <div class="bg-holder bg-auth-card-shape" style="background-image:url({{ asset('assets/img/icons/spot-illustrations/half-circle.png') }});"></div>
                            @include('auth.components.auth-card-heading-sub-heading')
                        </div>
                        <div class="p-4" data-bs-theme="light">
                            <p class="text-white mb-2 fs--1">Don't have an account?</p>
                            <a class="btn btn-outline-light btn-sm px-4" href="{{ route('register') }}">Get started!</a>
                        </div>
                    </div>
                    <div class="col-md-7 d-flex flex-center bg-white">
                        <div class="p-4 p-md-5 flex-grow-1">
                            <div class="mb-3">
                                <h3 class="mb-1 fw-bold">Account Login</h3>
                                <p class="text-600 fs--1 mb-0">Sign in using your registered CNIC or Email.</p>
                            </div>

                            <form method="POST" action="{{ url('login') }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fs--1 fw-semi-bold" for="login_identifier">CNIC or Email</label>
                                    <input type="text" id="login_identifier" name="login" value="{{ old('login') }}"
                                        class="form-control @error('login') is-invalid @enderror"
                                        placeholder="e.g., 3310012345671 or email@example.com" required autofocus autocomplete="username">
                                    @error('login') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="mb-3" x-data="{ show: false }">
                                    <label class="form-label fs--1 fw-semi-bold" for="login_password">Password</label>
                                    <div class="input-group">
                                        <input :type="show ? 'text' : 'password'" id="login_password" name="password"
                                            class="form-control @error('password') is-invalid @enderror"
                                            placeholder="Enter your password" required autocomplete="current-password">
                                        <button class="btn btn-light border text-600" type="button" @click="show = !show" tabindex="-1" aria-label="Toggle password visibility">
                                            <span class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'"></span>
                                        </button>
                                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>

                                <div class="row flex-between-center mb-3">
                                    <div class="col-auto">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" id="remember_me" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} />
                                            <label class="form-check-label mb-0 fs--1" for="remember_me">Remember me</label>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <a class="fs--1" href="{{ route('password.request') }}">Forgot Password?</a>
                                    </div>
                                </div>

                                <button class="btn btn-primary d-block w-100 fw-semi-bold" type="submit" name="submit">
                                    <span class="fas fa-sign-in-alt me-1"></span>Log in
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
