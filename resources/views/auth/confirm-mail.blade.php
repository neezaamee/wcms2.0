@extends('layouts.main')
@section('page-title', 'Verify Your Email - ')
@section('main-content')
<div class="row min-vh-100 flex-center g-0 py-4">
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
                            <p class="mb-0 fs--2 text-white opacity-75">Email verification protects your official WCMS Citizen Portal account.</p>
                        </div>
                    </div>

                    <div class="col-md-7 d-flex flex-center bg-white">
                        <div class="p-4 p-md-5 flex-grow-1 text-center">
                            <img class="d-block mx-auto mb-3" src="{{ asset('assets/img/icons/spot-illustrations/16.png') }}" alt="Verify Email" width="90" />
                            <h4 class="mb-2 fw-bold text-dark">Verify Your Email Address</h4>
                            <p class="fs--1 text-700 mb-3">
                                We have sent a verification link to
                                <strong class="text-dark">{{ session('registered_email') ?: (auth()->user()?->email ?? 'your email address') }}</strong>.
                                Please open your inbox and click the verification link to activate your account and access your dashboard.
                            </p>

                            @if (session('message'))
                                <div class="alert alert-success py-2 px-3 fs--1 mb-3" role="alert">
                                    <span class="fas fa-check-circle me-1"></span>{{ session('message') }}
                                </div>
                            @endif

                            @auth
                                <div class="d-flex flex-column gap-2 mt-3 justify-content-center align-items-center">
                                    <form method="POST" action="{{ route('verification.send') }}" class="w-100">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm w-100">
                                            <span class="fas fa-paper-plane me-1"></span> Resend Verification Email
                                        </button>
                                    </form>

                                    <a class="btn btn-falcon-default btn-sm w-100" href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <span class="fas fa-sign-out-alt me-1"></span> Logout
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            @endauth

                            @guest
                                <a class="btn btn-primary btn-sm mt-3" href="{{ route('login') }}">
                                    <span class="fas fa-chevron-left me-1" data-fa-transform="shrink-4 down-1"></span>Return to Login
                                </a>
                            @endguest
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
