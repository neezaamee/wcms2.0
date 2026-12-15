<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CTP Faisalabad — Welfare &amp; E-Challan Management System (WCMS)</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ctp-navy: #1b3a6b;
            --ctp-blue: #2c7be5;
            --ctp-amber: #FFC000;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F8F9FA;
            padding-top: 56px;
        }

        .bg-ctp-navy { background-color: var(--ctp-navy) !important; }
        .text-ctp-blue { color: var(--ctp-blue) !important; }
        .btn-ctp-primary {
            background-color: var(--ctp-blue);
            border-color: var(--ctp-blue);
            color: #fff;
            transition: transform 0.25s, box-shadow 0.25s;
        }
        .btn-ctp-primary:hover {
            background-color: #1a68d1;
            border-color: #1a68d1;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(44, 123, 229, 0.35);
        }

        .hero-section {
            background: linear-gradient(135deg, #1b3a6b 0%, #2c7be5 100%);
            color: #fff;
            padding: 6rem 0 5rem;
        }

        .feature-card {
            border-top: 4px solid var(--ctp-blue);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease;
        }
        .feature-card:hover {
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.1);
            transform: translateY(-4px);
        }

        .step-badge {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(44, 123, 229, 0.12);
            color: var(--ctp-blue);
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
                    <i class="bi bi-shield-check me-2 text-warning"></i> CTP Faisalabad — WCMS
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-2">
                        <li class="nav-item"><a class="nav-link" href="#hero">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="#services">E-Services</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('public.verify') }}"><i class="bi bi-qr-code-scan me-1 text-warning"></i>Verify Certificate</a></li>
                        <li class="nav-item"><a class="nav-link" href="#how-it-works">1Bill Guide</a></li>
                        <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>

                        @auth
                            <li class="nav-item">
                                <a class="btn btn-ctp-primary btn-sm fw-semibold px-3 ms-lg-2" href="{{ route('dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn btn-warning btn-sm fw-semibold px-3" href="{{ route('logout') }}"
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
                                <a href="{{ route('register') }}" class="btn btn-outline-light btn-sm fw-semibold px-3 ms-lg-2">Register</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('login') }}" class="btn btn-warning btn-sm fw-semibold px-3">Login</a>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <section id="hero" class="hero-section text-center">
        <div class="container">
            <span class="badge bg-warning text-dark fw-semibold px-3 py-2 rounded-pill mb-3">
                <i class="bi bi-bank me-1"></i> 1Link 1Bill Integrated Portal
            </span>
            <h1 class="display-5 fw-bold mb-3">
                Digital Medical Fitness &amp; E-Challan Services
            </h1>
            <p class="lead mx-auto mb-4 text-white-50" style="max-width: 720px;">
                Official Welfare &amp; E-Challan Management System (WCMS) by City Traffic Police Faisalabad — fast 24-digit 1Bill PSID billing, transparent medical examinations, and real-time challan tracking.
            </p>

            <div class="d-grid gap-3 d-sm-flex justify-content-center mt-4">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-warning btn-lg px-4 fw-semibold shadow">
                        <i class="bi bi-speedometer2 me-2"></i> Go to My Dashboard
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-warning btn-lg px-4 fw-semibold shadow">
                        <i class="bi bi-person-plus me-2"></i> Citizen Sign Up
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Portal Login (Staff &amp; Citizens)
                    </a>
                @endauth
            </div>
        </div>
    </section>

    <section id="services" class="py-5 bg-white">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: var(--ctp-navy);">Core Digital E-Services</h2>
                <p class="text-muted mb-0">Streamlined public and departmental workflows powered by 1Link 1Bill</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card p-4 h-100 border-0 feature-card">
                        <i class="bi bi-file-medical-fill fs-1 mb-3 text-ctp-blue"></i>
                        <h3 class="card-title h5 fw-bold" style="color: var(--ctp-navy);">License Medical Fitness</h3>
                        <p class="card-text text-muted small">
                            Apply for your driving license medical examination, receive a 24-digit 1Bill PSID slip, pay via any banking app or ATM, and view your doctor's fitness decision online.
                        </p>
                        <a href="{{ auth()->check() ? route('medical-requests.create') : route('register') }}" class="stretched-link text-ctp-blue fw-semibold text-decoration-none mt-auto">
                            {{ auth()->check() ? 'New Medical Request' : 'Register as Citizen' }} &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card p-4 h-100 border-0 feature-card">
                        <i class="bi bi-receipt-cutoff fs-1 mb-3 text-ctp-blue"></i>
                        <h3 class="card-title h5 fw-bold" style="color: var(--ctp-navy);">E-Challan &amp; Impound Release</h3>
                        <p class="card-text text-muted small">
                            Digital traffic violation challans with instant 1Bill PSID generation, transparent fine tracking, and verified vehicle release management at Dumping Points.
                        </p>
                        <a href="{{ auth()->check() ? route('challans.index') : route('login') }}" class="stretched-link text-ctp-blue fw-semibold text-decoration-none mt-auto">
                            {{ auth()->check() ? 'View Challans' : 'Officer & Citizen Login' }} &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card p-4 h-100 border-0 feature-card">
                        <i class="bi bi-shield-lock-fill fs-1 mb-3 text-ctp-blue"></i>
                        <h3 class="card-title h5 fw-bold" style="color: var(--ctp-navy);">Verified Citizen Portal</h3>
                        <p class="card-text text-muted small">
                            Sign in securely with your CNIC or verified email to download 1Bill vouchers, check payment status, and access your complete medical and challan history.
                        </p>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="stretched-link text-ctp-blue fw-semibold text-decoration-none mt-auto">
                            Access Portal &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="py-5 bg-light border-top">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="fw-bold" style="color: var(--ctp-navy);">How 1Link 1Bill Payment Works</h2>
                <p class="text-muted mb-0">Three simple steps from application to clearance</p>
            </div>

            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="bg-white p-4 rounded shadow-sm h-100">
                        <div class="step-badge mb-3">1</div>
                        <h5 class="fw-bold" style="color: var(--ctp-navy);">Generate 24-Digit PSID</h5>
                        <p class="small text-muted mb-0">
                            Submit a medical examination request or receive an e-challan to get your unique 1Link 1Bill Consumer Number (PSID).
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-white p-4 rounded shadow-sm h-100">
                        <div class="step-badge mb-3">2</div>
                        <h5 class="fw-bold" style="color: var(--ctp-navy);">Pay via Bank App or ATM</h5>
                        <p class="small text-muted mb-0">
                            Open any Pakistani banking app, JazzCash, Easypaisa, or ATM, select <strong>1Bill → Bill Payment</strong>, and enter your 24-digit PSID.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-white p-4 rounded shadow-sm h-100">
                        <div class="step-badge mb-3">3</div>
                        <h5 class="fw-bold" style="color: var(--ctp-navy);">Instant Confirmation</h5>
                        <p class="small text-muted mb-0">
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
                    <p class="small text-white-50">
                        Committed to modernizing traffic enforcement and medical fitness services with transparent digital billing and real-time accountability.
                    </p>
                </div>

                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3 text-warning">Official Contact</h5>
                    <ul class="list-unstyled small">
                        <li><i class="bi bi-envelope-fill me-2"></i> <a href="mailto:contact@ctpfsd.gop.pk" class="text-white text-decoration-none">contact@ctpfsd.gop.pk</a></li>
                        <li class="mt-1"><i class="bi bi-telephone-fill me-2"></i> <a href="tel:+92419201163" class="text-white text-decoration-none">+92 (041) 920-1163</a></li>
                        <li class="mt-2 text-white-50">CTO Office, Near Civil Lines Police Station, Faisalabad</li>
                    </ul>
                </div>

                <div class="col-md-3 mb-4">
                    <h5 class="fw-bold mb-3 text-warning">Portal Links</h5>
                    <ul class="list-unstyled small">
                        <li><a href="{{ route('login') }}" class="text-white text-decoration-none">Portal Login</a></li>
                        <li class="mt-1"><a href="{{ route('register') }}" class="text-white text-decoration-none">Citizen Registration</a></li>
                        <li class="mt-1"><a href="{{ route('public.verify') }}" class="text-white text-decoration-none">Verify Certificate / PSID</a></li>
                        <li class="mt-1"><a href="{{ route('password.request') }}" class="text-white text-decoration-none">Reset Password</a></li>
                    </ul>
                </div>
            </div>

            <div class="text-center border-top border-secondary pt-3">
                <p class="small text-white-50 mb-0">&copy; {{ date('Y') }} City Traffic Police Faisalabad. All rights reserved. Government of Punjab.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
