<!DOCTYPE html>
<html data-bs-theme="light" lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CTP Faisalabad — Welfare &amp; E-Challan Management System (WCMS)</title>

    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/img/favicons/favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,600,700%7cPoppins:300,400,500,600,700,800,900&amp;display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/theme.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/user.css') }}" rel="stylesheet">

    <style>
        body {
            padding-top: 56px;
        }
        .bg-ctp-navy {
            background-color: #1b3a6b !important;
        }
        .hero-section {
            background: linear-gradient(135deg, #1b3a6b 0%, #2c7be5 100%);
            color: #fff;
            padding: 5.5rem 0 4.5rem;
        }
        .feature-card {
            border-top: 4px solid #2c7be5 !important;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 0.75rem 1.75rem rgba(15, 23, 42, 0.1) !important;
        }
        .step-badge {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(44, 123, 229, 0.12);
            color: #2c7be5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
    </style>
</head>
<body data-bs-spy="scroll" data-bs-target="#mainNav">

    <header>
        <nav id="mainNav" class="navbar navbar-expand-lg navbar-dark bg-ctp-navy shadow-sm fixed-top">
            <div class="container">
                <a class="navbar-brand fw-bold d-flex align-items-center" href="#hero">
                    <span class="fas fa-shield-alt me-2 text-warning"></span> CTP Faisalabad — WCMS
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-2">
                        <li class="nav-item"><a class="nav-link" href="#hero">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="#services">E-Services</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('public.verify') }}"><span class="fas fa-qrcode me-1 text-warning"></span>Verify Certificate</a></li>
                        <li class="nav-item"><a class="nav-link" href="#how-it-works">1Bill Guide</a></li>
                        <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>

                        @auth
                            <li class="nav-item">
                                <a class="btn btn-primary btn-sm fw-semi-bold px-3 ms-lg-2" href="{{ route('dashboard') }}">
                                    <span class="fas fa-tachometer-alt me-1"></span> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn btn-warning btn-sm fw-semi-bold px-3" href="{{ route('logout') }}"
                                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    Logout
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </li>
                        @endauth

                        @guest
                            <li class="nav-item">
                                <a href="{{ route('register') }}" class="btn btn-outline-light btn-sm fw-semi-bold px-3 ms-lg-2">Register</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('login') }}" class="btn btn-warning btn-sm fw-semi-bold px-3">Login</a>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <section id="hero" class="hero-section text-center">
        <div class="container">
            <span class="badge bg-warning text-dark fw-semi-bold px-3 py-2 rounded-pill mb-3">
                <span class="fas fa-university me-1"></span> 1Link 1Bill Integrated Portal
            </span>
            <h1 class="display-5 fw-bold text-white mb-3">
                Digital Medical Fitness &amp; E-Challan Services
            </h1>
            <p class="lead mx-auto mb-4 text-white-50" style="max-width: 720px;">
                Official Welfare &amp; E-Challan Management System (WCMS) by City Traffic Police Faisalabad — fast 24-digit 1Bill PSID billing, transparent medical examinations, and real-time challan tracking.
            </p>

            <div class="d-grid gap-3 d-sm-flex justify-content-center mt-4">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-warning btn-lg px-4 fw-semi-bold shadow">
                        <span class="fas fa-tachometer-alt me-2"></span> Go to My Dashboard
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-warning btn-lg px-4 fw-semi-bold shadow">
                        <span class="fas fa-user-plus me-2"></span> Citizen Sign Up
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4 fw-semi-bold">
                        <span class="fas fa-sign-in-alt me-2"></span> Portal Login (Staff &amp; Citizens)
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <section id="services" class="py-5 bg-white">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold text-900">Core Digital E-Services</h2>
                <p class="text-600 mb-0">Streamlined public and departmental workflows powered by 1Link 1Bill</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card p-4 h-100 border-0 shadow-sm feature-card">
                        <span class="fas fa-file-medical fs-3 mb-3 text-primary"></span>
                        <h3 class="h5 fw-bold text-900">License Medical Fitness</h3>
                        <p class="text-700 fs--1">
                            Apply for your driving license medical examination, receive a 24-digit 1Bill PSID slip, pay via any banking app or ATM, and view your doctor's fitness decision online.
                        </p>
                        <a href="{{ auth()->check() ? route('medical-requests.create') : route('register') }}" class="stretched-link text-primary fw-semi-bold text-decoration-none mt-auto fs--1">
                            {{ auth()->check() ? 'New Medical Request' : 'Register as Citizen' }} &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card p-4 h-100 border-0 shadow-sm feature-card">
                        <span class="fas fa-receipt fs-3 mb-3 text-primary"></span>
                        <h3 class="h5 fw-bold text-900">E-Challan &amp; Impound Release</h3>
                        <p class="text-700 fs--1">
                            Digital traffic violation challans with instant 1Bill PSID generation, transparent fine tracking, and verified vehicle release management at Dumping Points.
                        </p>
                        <a href="{{ auth()->check() ? route('challans.index') : route('login') }}" class="stretched-link text-primary fw-semi-bold text-decoration-none mt-auto fs--1">
                            {{ auth()->check() ? 'View Challans' : 'Officer & Citizen Login' }} &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card p-4 h-100 border-0 shadow-sm feature-card">
                        <span class="fas fa-user-shield fs-3 mb-3 text-primary"></span>
                        <h3 class="h5 fw-bold text-900">Verified Citizen Portal</h3>
                        <p class="text-700 fs--1">
                            Sign in securely with your CNIC or verified email to download 1Bill vouchers, check payment status, and access your complete medical and challan history.
                        </p>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="stretched-link text-primary fw-semi-bold text-decoration-none mt-auto fs--1">
                            Access Portal &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="py-5 bg-100 border-top">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-900">How 1Link 1Bill Payment Works</h2>
                <p class="text-600 mb-0">Three simple steps from application to clearance</p>
            </div>

            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="card p-4 shadow-sm h-100 border-0">
                        <div class="step-badge mx-auto mb-3">1</div>
                        <h5 class="fw-bold text-900">Generate 24-Digit PSID</h5>
                        <p class="fs--1 text-600 mb-0">
                            Submit a medical examination request or receive an e-challan to get your unique 1Link 1Bill Consumer Number (PSID).
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-4 shadow-sm h-100 border-0">
                        <div class="step-badge mx-auto mb-3">2</div>
                        <h5 class="fw-bold text-900">Pay via Bank App or ATM</h5>
                        <p class="fs--1 text-600 mb-0">
                            Open any Pakistani banking app, JazzCash, Easypaisa, or ATM, select <strong>1Bill &rarr; Bill Payment</strong>, and enter your 24-digit PSID.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-4 shadow-sm h-100 border-0">
                        <div class="step-badge mx-auto mb-3">3</div>
                        <h5 class="fw-bold text-900">Instant Confirmation</h5>
                        <p class="fs--1 text-600 mb-0">
                            Your status updates automatically to <strong>Paid</strong>—proceed directly to the Medical Officer for examination or Dumping Point for vehicle release.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer id="contact" class="bg-ctp-navy pt-5 pb-3">
        <div class="container text-white">
            <div class="row">
                <div class="col-md-5 mb-4">
                    <h5 class="fw-bold mb-3 text-warning">CTP Faisalabad Welfare Project</h5>
                    <p class="fs--1 text-white-50">
                        Committed to modernizing traffic enforcement and medical fitness services with transparent digital billing and real-time accountability.
                    </p>
                </div>

                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3 text-warning">Official Contact</h5>
                    <ul class="list-unstyled fs--1">
                        <li><span class="fas fa-envelope me-2"></span> <a href="mailto:contact@ctpfsd.gop.pk" class="text-white text-decoration-none">contact@ctpfsd.gop.pk</a></li>
                        <li class="mt-1"><span class="fas fa-phone-alt me-2"></span> <a href="tel:+92419201163" class="text-white text-decoration-none">+92 (041) 920-1163</a></li>
                        <li class="mt-2 text-white-50">CTO Office, Near Civil Lines Police Station, Faisalabad</li>
                    </ul>
                </div>

                <div class="col-md-3 mb-4">
                    <h5 class="fw-bold mb-3 text-warning">Portal Links</h5>
                    <ul class="list-unstyled fs--1">
                        <li><a href="{{ route('login') }}" class="text-white text-decoration-none">Portal Login</a></li>
                        <li class="mt-1"><a href="{{ route('register') }}" class="text-white text-decoration-none">Citizen Registration</a></li>
                        <li class="mt-1"><a href="{{ route('public.verify') }}" class="text-white text-decoration-none">Verify Certificate / PSID</a></li>
                        <li class="mt-1"><a href="{{ route('password.request') }}" class="text-white text-decoration-none">Reset Password</a></li>
                    </ul>
                </div>
            </div>

            <div class="text-center border-top border-secondary pt-3">
                <p class="fs--2 text-white-50 mb-0">&copy; {{ date('Y') }} City Traffic Police Faisalabad. All rights reserved. Government of Punjab.</p>
            </div>
        </div>
    </footer>

    <script src="{{ asset('vendors/popper/popper.min.js') }}"></script>
    <script src="{{ asset('vendors/bootstrap/bootstrap.min.js') }}"></script>
    <script src="{{ asset('vendors/fontawesome/all.min.js') }}"></script>
    <script src="{{ asset('assets/js/theme.js') }}"></script>
</body>
</html>
