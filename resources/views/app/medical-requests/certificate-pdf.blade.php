<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Medical Fitness Certificate - {{ $assessment->certificate_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 0;
            background: {{ $isPdf ? '#ffffff' : '#f3f4f6' }};
        }
        .toolbar {
            max-width: 780px;
            margin: 18px auto 12px;
            padding: 10px 16px;
            background: #1b3a6b;
            color: #ffffff;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .toolbar a, .toolbar button {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            margin-left: 6px;
        }
        .btn-back { background: #374151; color: #ffffff; }
        .btn-print { background: #ffc000; color: #111827; }
        .btn-pdf { background: #10b981; color: #ffffff; }
        .page-sheet {
            max-width: {{ $isPdf ? '100%' : '780px' }};
            margin: {{ $isPdf ? '0' : '0 auto 30px' }};
            background: #ffffff;
            border: 3px double #1b3a6b;
            padding: {{ $isPdf ? '20px 22px' : '28px 32px' }};
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #1b3a6b;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .org-title {
            font-size: 18px;
            font-weight: bold;
            color: #1b3a6b;
            text-transform: uppercase;
            margin: 0 0 3px 0;
        }
        .org-subtitle {
            font-size: 11px;
            color: #4b5563;
            margin: 0 0 4px 0;
        }
        .cert-banner {
            display: inline-block;
            background: #1b3a6b;
            color: #ffffff;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.8px;
            padding: 5px 14px;
            border-radius: 3px;
            margin-top: 6px;
            text-transform: uppercase;
        }
        .meta-bar {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-bar td {
            padding: 8px 10px;
            font-size: 11px;
            border-right: 1px solid #e2e8f0;
        }
        .meta-bar td:last-child {
            border-right: none;
        }
        .label-sm {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }
        .val-strong {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
        }
        .section-heading {
            background: #eff6ff;
            border-left: 4px solid #2c7be5;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: bold;
            color: #1b3a6b;
            text-transform: uppercase;
            margin: 14px 0 8px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            text-align: left;
            font-size: 11px;
        }
        .data-table th {
            background: #f8fafc;
            color: #475569;
            width: 22%;
            font-weight: bold;
        }
        .data-table td {
            color: #0f172a;
            width: 28%;
        }
        .fit-box {
            border: 2px solid #059669;
            background: #ecfdf5;
            padding: 12px 14px;
            margin: 16px 0;
            text-align: center;
            border-radius: 4px;
        }
        .fit-status {
            font-size: 15px;
            font-weight: bold;
            color: #065f46;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .fit-statement {
            font-size: 11px;
            color: #047857;
            margin: 0;
        }
        .footer-table {
            width: 100%;
            margin-top: 18px;
            border-top: 1px solid #cbd5e1;
            padding-top: 14px;
        }
        .qr-box {
            border: 1px solid #cbd5e1;
            padding: 6px;
            display: inline-block;
            background: #ffffff;
            text-align: center;
        }
        .verify-code {
            font-family: Courier, monospace;
            font-weight: bold;
            font-size: 11px;
            color: #1b3a6b;
            margin-top: 4px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            width: 200px;
            margin-left: auto;
            padding-top: 6px;
            text-align: center;
            font-size: 11px;
        }
        .disclaimer {
            margin-top: 14px;
            font-size: 9.5px;
            color: #64748b;
            text-align: center;
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
        }
        @media print {
            body { background: #ffffff; }
            .no-print { display: none !important; }
            .page-sheet { margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    @if(!$isPdf)
        <div class="toolbar no-print">
            <div>
                <strong>Official Medical Fitness Certificate</strong> &mdash; {{ $assessment->certificate_number }}
            </div>
            <div>
                <a href="{{ route('medical-requests.show', $medicalRequest->id) }}" class="btn-back">&larr; Back</a>
                <button type="button" onclick="window.print()" class="btn-print">Print Certificate</button>
                <a href="{{ route('medical-requests.certificate.download', $medicalRequest->id) }}" class="btn-pdf">Download PDF</a>
            </div>
        </div>
    @endif

    <div class="page-sheet">
        <table class="header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 75px; vertical-align: middle;">
                    @if(!empty($logoBase64))
                        <img src="{{ $logoBase64 }}" alt="CTP Logo" style="width: 64px; height: auto;">
                    @else
                        <div style="width:58px;height:58px;border:2px solid #1b3a6b;border-radius:50%;text-align:center;line-height:54px;font-weight:bold;color:#1b3a6b;">CTP</div>
                    @endif
                </td>
                <td style="text-align: center; vertical-align: middle;">
                    <p class="org-title">City Traffic Police &mdash; Welfare &amp; Medical Wing</p>
                    <p class="org-subtitle">
                        {{ $medicalRequest->medicalCenter->name ?? 'Authorized Medical Examination Center' }}
                        @if($medicalRequest->medicalCenter?->circle?->city)
                            &bull; {{ $medicalRequest->medicalCenter->circle->city->name }}
                        @endif
                    </p>
                    <div class="cert-banner">Driving License Medical Fitness Certificate</div>
                </td>
                <td style="width: 75px; text-align: right; vertical-align: top; font-size: 10px; color: #64748b;">
                    <strong>WCMS 2.0</strong><br>
                    Form M-Fit
                </td>
            </tr>
        </table>

        <table class="meta-bar">
            <tr>
                <td>
                    <span class="label-sm">Certificate No.</span>
                    <span class="val-strong">{{ $assessment->certificate_number }}</span>
                </td>
                <td>
                    <span class="label-sm">Verification Code</span>
                    <span class="val-strong" style="font-family: Courier, monospace;">{{ $assessment->verification_code }}</span>
                </td>
                <td>
                    <span class="label-sm">1Bill PSID</span>
                    <span class="val-strong" style="font-family: Courier, monospace;">{{ $medicalRequest->psid }}</span>
                </td>
                <td>
                    <span class="label-sm">Examination Date</span>
                    <span class="val-strong">{{ ($medicalRequest->doctor_action_at ?? $assessment->assessed_at ?? now())->format('d M Y, h:i A') }}</span>
                </td>
            </tr>
        </table>

        <div class="section-heading">1. Candidate Particulars</div>
        <table class="data-table">
            <tr>
                <th>Candidate Name</th>
                <td><strong>{{ \Illuminate\Support\Str::title($medicalRequest->citizen->full_name ?? 'N/A') }}</strong></td>
                <th>Father / Husband</th>
                <td>{{ \Illuminate\Support\Str::title($medicalRequest->citizen->father_name ?? 'N/A') }}</td>
            </tr>
            <tr>
                <th>CNIC Number</th>
                <td style="font-family: Courier, monospace; font-weight: bold;">{{ $medicalRequest->citizen->cnic ?? 'N/A' }}</td>
                <th>Gender / Contact</th>
                <td>{{ ucfirst($medicalRequest->citizen->gender ?? 'N/A') }} &bull; {{ $medicalRequest->citizen->phone ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Medical Center</th>
                <td>{{ $medicalRequest->medicalCenter->name ?? 'N/A' }}</td>
                <th>Fee Status</th>
                <td>PAID (Rs. {{ number_format((float) $medicalRequest->amount, 2) }})</td>
            </tr>
        </table>

        <div class="section-heading">2. Clinical Examination &amp; Vitals Summary</div>
        <table class="data-table">
            <tr>
                <th>Visual Acuity (Left)</th>
                <td>{{ $assessment->vision_left ?? '6/6' }}</td>
                <th>Visual Acuity (Right)</th>
                <td>{{ $assessment->vision_right ?? '6/6' }}</td>
            </tr>
            <tr>
                <th>Corrective Glasses</th>
                <td>{{ $assessment->glasses_required ? 'Required (With Glasses)' : 'Not Required' }}</td>
                <th>Color Vision</th>
                <td>{{ ucfirst($assessment->color_vision ?? 'normal') }}</td>
            </tr>
            <tr>
                <th>Hearing Assessment</th>
                <td>{{ ucfirst($assessment->hearing ?? 'normal') }}</td>
                <th>Blood Pressure</th>
                <td>{{ $assessment->blood_pressure ?? '120/80' }} mmHg</td>
            </tr>
            <tr>
                <th>Blood Group</th>
                <td><strong>{{ $assessment->blood_group ?: 'Not Recorded' }}</strong></td>
                <th>Physical Deformity</th>
                <td>{{ $assessment->physical_deformity ? 'Observed (See Remarks)' : 'None Observed' }}</td>
            </tr>
            @if(!empty($assessment->remarks))
                <tr>
                    <th>Medical Remarks</th>
                    <td colspan="3">{{ $assessment->remarks }}</td>
                </tr>
            @endif
        </table>

        <div class="fit-box">
            <div class="fit-status">&#10004; Certified Medically Fit for Driving License</div>
            <p class="fit-statement">
                This is to certify that the candidate named above has been clinically examined and found medically fit to hold a Motor Vehicle Driving License in accordance with applicable traffic safety standards.
            </p>
        </div>

        <table class="footer-table" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 55%; vertical-align: middle;">
                    <table cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="vertical-align: middle; padding-right: 12px;">
                                <div class="qr-box">
                                    <img src="{{ $qrDataUri }}" alt="Verification QR" style="width: 108px; height: 108px; display: block;">
                                </div>
                            </td>
                            <td style="vertical-align: middle; font-size: 10.5px; color: #334155;">
                                <strong style="color: #1b3a6b; font-size: 11.5px;">Scan QR to Verify Authenticity</strong><br>
                                Verification Code:<br>
                                <span class="verify-code">{{ $assessment->verification_code }}</span><br>
                                <span style="font-size: 9.5px; color: #64748b; word-break: break-all;">{{ $verifyUrl }}</span>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 45%; vertical-align: bottom; text-align: right;">
                    <div style="margin-bottom: 26px; font-size: 11px; color: #1e293b;">
                        <strong>{{ \Illuminate\Support\Str::title($medicalRequest->doctorActionBy->name ?? $assessment->assessor?->name ?? 'Authorized Medical Officer') }}</strong><br>
                        @if($medicalRequest->doctorActionBy?->staff?->rank)
                            <span style="font-size: 10px; color: #64748b;">{{ $medicalRequest->doctorActionBy->staff->rank->name }}</span><br>
                        @endif
                        <span style="font-size: 10px; color: #059669;">Digitally Signed &amp; Verified in WCMS</span>
                    </div>
                    <div class="sig-line">
                        Authorized Medical Officer<br>
                        <span style="font-size: 9.5px; color: #64748b;">{{ $medicalRequest->medicalCenter->name ?? 'CTP Medical Center' }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <div class="disclaimer">
            This is a digitally generated official certificate verifiable online via QR scan or verification code <strong>{{ $assessment->verification_code }}</strong>. Any tampering or unauthorized alteration renders this certificate void.
        </div>
    </div>

    @if(!$isPdf && request()->boolean('print'))
        <script>
            window.addEventListener('load', function () { window.print(); });
        </script>
    @endif
</body>
</html>
