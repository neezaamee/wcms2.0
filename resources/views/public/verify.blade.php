<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Document &amp; PSID Verification — CTP Faisalabad WCMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --ctp-navy: #1b3a6b;
            --ctp-blue: #2c7be5;
        }
        body {
            background-color: #f4f7fb;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            color: #1e293b;
        }
        .bg-ctp-navy { background-color: var(--ctp-navy) !important; }
        .verify-hero {
            background: linear-gradient(135deg, #1b3a6b 0%, #2c7be5 100%);
            color: #ffffff;
            padding: 3rem 0 4rem;
        }
        .verify-card {
            margin-top: -2.25rem;
            border: 0;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }
        .kv-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .kv-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-ctp-navy shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="{{ route('home') }}">
                <i class="bi bi-shield-check me-2 text-warning"></i> CTP Faisalabad — WCMS
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('home') }}" class="btn btn-outline-light btn-sm">Home</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-warning btn-sm fw-semibold">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-warning btn-sm fw-semibold">Portal Login</a>
                @endauth
            </div>
        </div>
    </nav>

    <section class="verify-hero text-center">
        <div class="container">
            <span class="badge bg-warning text-dark fw-semibold px-3 py-2 rounded-pill mb-2">
                <i class="bi bi-qr-code-scan me-1"></i> Official Verification Service
            </span>
            <h1 class="h2 fw-bold mb-2">Verify Medical Certificate or 1Bill PSID</h1>
            <p class="text-white-50 mb-0 mx-auto" style="max-width: 640px;">
                Confirm the authenticity of a Driving License Medical Fitness Certificate, Verification Code, or 24-digit 1Link 1Bill Consumer Number (PSID).
            </p>
        </div>
    </section>

    <main class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card verify-card p-4 mb-4">
                    <form action="{{ route('public.verify') }}" method="GET" class="row g-2 align-items-center">
                        <div class="col-sm-9">
                            <label for="verifyCodeInput" class="visually-hidden">Verification Code, Certificate No., or PSID</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light"><i class="bi bi-search text-primary"></i></span>
                                <input
                                    type="text"
                                    id="verifyCodeInput"
                                    name="code"
                                    value="{{ $query }}"
                                    class="form-control font-monospace"
                                    placeholder="e.g. WCMS-ABCD-1234, MFC-20261215-00001, or 24-digit PSID"
                                    required
                                >
                            </div>
                        </div>
                        <div class="col-sm-3 d-grid">
                            <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                Verify Now
                            </button>
                        </div>
                    </form>
                    <div class="text-muted small mt-2">
                        <i class="bi bi-lock-fill me-1"></i> Citizen CNIC numbers are automatically masked to protect personal privacy.
                    </div>
                </div>

                @if($searched)
                    @if($result)
                        <div class="card border-0 shadow-sm overflow-hidden">
                            <div class="card-header bg-success text-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-patch-check-fill fs-3 me-2"></i>
                                    <div>
                                        <div class="fw-bold fs-6">VERIFIED OFFICIAL RECORD</div>
                                        <small class="text-white-50">{{ $result['title'] }}</small>
                                    </div>
                                </div>
                                <span class="badge bg-white text-{{ $result['status_badge'] }} fs-6 px-3 py-2">
                                    {{ $result['status'] }}
                                </span>
                            </div>

                            <div class="card-body p-4">
                                @if($result['type'] === 'medical')
                                    <div class="row g-3">
                                        @if(!empty($result['certificate_number']))
                                            <div class="col-sm-6">
                                                <div class="kv-label">Certificate Number</div>
                                                <div class="kv-value font-monospace text-primary">{{ $result['certificate_number'] }}</div>
                                            </div>
                                        @endif
                                        @if(!empty($result['verification_code']))
                                            <div class="col-sm-6">
                                                <div class="kv-label">Verification Code</div>
                                                <div class="kv-value font-monospace">{{ $result['verification_code'] }}</div>
                                            </div>
                                        @endif
                                        <div class="col-sm-6">
                                            <div class="kv-label">Candidate Name</div>
                                            <div class="kv-value">{{ $result['holder_name'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Masked CNIC</div>
                                            <div class="kv-value font-monospace">{{ $result['masked_cnic'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Medical Center</div>
                                            <div class="kv-value">{{ $result['center'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">1Bill Payment Status</div>
                                            <div class="kv-value">
                                                <span class="badge bg-{{ $result['payment_status'] === 'PAID' ? 'success' : 'danger' }}">
                                                    {{ $result['payment_status'] }}
                                                </span>
                                                <span class="text-muted small ms-1">(Rs. {{ $result['amount'] }})</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">1Bill PSID</div>
                                            <div class="kv-value font-monospace small">{{ $result['psid'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Examination Date</div>
                                            <div class="kv-value">{{ $result['examined_at'] ?? 'Pending Examination' }}</div>
                                        </div>
                                        @if(!empty($result['doctor_name']))
                                            <div class="col-sm-6">
                                                <div class="kv-label">Examining Medical Officer</div>
                                                <div class="kv-value">{{ $result['doctor_name'] }}</div>
                                            </div>
                                        @endif
                                        @if($result['glasses_required'] !== null)
                                            <div class="col-sm-6">
                                                <div class="kv-label">Driving Vision Restriction</div>
                                                <div class="kv-value">
                                                    {{ $result['glasses_required'] ? 'Corrective Glasses Required' : 'None (Unaided Vision Fit)' }}
                                                    @if(!empty($result['blood_group']))
                                                        &bull; Blood Group: {{ $result['blood_group'] }}
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="kv-label">Challan Reference</div>
                                            <div class="kv-value font-monospace text-primary">{{ $result['reference_no'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">1Bill PSID</div>
                                            <div class="kv-value font-monospace small">{{ $result['psid'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Violator / Owner</div>
                                            <div class="kv-value">{{ $result['holder_name'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Masked CNIC</div>
                                            <div class="kv-value font-monospace">{{ $result['masked_cnic'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Vehicle</div>
                                            <div class="kv-value">{{ $result['vehicle'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Violation</div>
                                            <div class="kv-value">{{ $result['violation'] }}</div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Fine Amount &amp; Payment</div>
                                            <div class="kv-value">
                                                Rs. {{ $result['amount'] }}
                                                <span class="badge bg-{{ $result['payment_status'] === 'PAID' ? 'success' : 'warning text-dark' }} ms-1">
                                                    {{ $result['payment_status'] }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="kv-label">Issued At</div>
                                            <div class="kv-value">{{ $result['issued_at'] }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="card border-danger border-2 shadow-sm">
                            <div class="card-body p-4 text-center">
                                <i class="bi bi-exclamation-octagon-fill text-danger fs-1 mb-2 d-block"></i>
                                <h5 class="fw-bold text-danger">No Matching Official Record Found</h5>
                                <p class="text-muted mb-0">
                                    We could not find any certificate, verification code, or 1Bill PSID matching
                                    <strong class="font-monospace text-dark">{{ $query }}</strong>.
                                    Please double-check the code or QR scan and try again.
                                </p>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </main>
</body>
</html>
