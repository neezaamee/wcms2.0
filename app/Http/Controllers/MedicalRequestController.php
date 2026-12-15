<?php

namespace App\Http\Controllers;

use App\Models\MedicalRequest;
use App\Models\MedicalCenter;
use App\Models\City;
use App\Models\Province;
use App\Models\Citizen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Services\BarcodeService;
use Barryvdh\DomPDF\Facade\Pdf;

class MedicalRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = MedicalRequest::query();

        // Apply Search Filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('psid', 'like', "%{$search}%")
                  ->orWhereHas('citizen', function ($cQuery) use ($search) {
                      $cQuery->where('full_name', 'like', "%{$search}%")
                             ->orWhere('cnic', 'like', "%{$search}%")
                             ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('medicalCenter', function ($mQuery) use ($search) {
                      $mQuery->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('creator', function ($uQuery) use ($search) {
                      $uQuery->where('name', 'like', "%{$search}%")
                             ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('doctorActionBy', function ($dQuery) use ($search) {
                      $dQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Apply Quick Status Filter
        $filter = $request->query('filter', 'all');
        if ($filter === 'ready') {
            $query->where('payment_status', 'paid')->where('status', 'pending');
        } elseif ($filter === 'passed') {
            $query->where('status', 'passed');
        } elseif ($filter === 'failed') {
            $query->where('status', 'failed');
        } elseif ($filter === 'unpaid') {
            $query->where('payment_status', 'unpaid');
        }

        $eagerLoads = ['citizen.user', 'medicalCenter.circle', 'creator.roles', 'doctorActionBy', 'latestPayment'];

        // Apply Role-Based Constraints
        if ($user->hasRole('citizen')) {
            $citizen = Citizen::where('user_id', $user->id)->first();
            if (!$citizen) {
                // Should not happen if registered correctly, but handle safety
                $requests = MedicalRequest::where('id', 0)->paginate(10);
            } else {
                $query->where('citizen_id', $citizen->id);
                $requests = $query->with($eagerLoads)->latest()->paginate(10);
            }
        } elseif ($user->hasRole(['doctor', 'medical_assistant'])) {
            $staff = $user->staff;
            if (!$staff) {
                return redirect()->back()->with('error', 'You are not registered as staff.');
            }
            
            $posting = $staff->activeDoctorPosting;

            if (!$posting || !$posting->medical_center_id) {
                 $requests = MedicalRequest::where('id', 0)->paginate(10);
                 session()->flash('error', 'No active medical center posting found.');
            } else {
                $query->where('medical_center_id', $posting->medical_center_id);
                $requests = $query->with($eagerLoads)->latest()->paginate(10);
            }
        } elseif ($user->hasRole('cto')) {
            $staff = $user->staff;
            $cityId = $staff?->activePosting?->city_id;

            if (!$cityId) {
                $requests = MedicalRequest::where('id', 0)->paginate(10);
                session()->flash('error', 'No active city posting found for CTO.');
            } else {
                $query->whereHas('medicalCenter.circle', function ($q) use ($cityId) {
                    $q->where('city_id', $cityId);
                });
                $requests = $query->with($eagerLoads)->latest()->paginate(10);
            }
        } else {
            // Admin or others (Super Admin, etc.)
             $requests = $query->with($eagerLoads)->latest()->paginate(10);
        }

        return view('app.medical-requests.index', compact('requests'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('medical-requests:create');
        $provinces = Province::all();
        return view('app.medical-requests.create', compact('provinces'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('medical-requests:create');
        $user = Auth::user();
        $citizenId = null;
        $medicalCenterId = null;

        $isStaff = $user->is_department_user || !empty($user->staff);
        $hasActiveMedicalCenterPosting = $isStaff && !empty($user->staff?->activeDoctorPosting?->medical_center_id);

        if ($isStaff) {
            // Normalize masked CNIC and phone inputs if dashes/spaces are present
            $request->merge([
                'cnic' => preg_replace('/\D/', '', (string) $request->input('cnic')),
                'phone' => preg_replace('/\D/', '', (string) $request->input('phone')),
            ]);

            // Staff / Department Flow (Doctor, Medical Assistant, Admin, etc.)
            $request->validate([
                'full_name' => 'required|string|max:255',
                'father_name' => 'required|string|max:255',
                'cnic' => 'required|numeric|digits:13',
                'phone' => 'required|numeric|digits:11',
                'gender' => 'required|in:male,female,other',
                'medical_center_id' => $hasActiveMedicalCenterPosting ? 'nullable|exists:medical_centers,id' : 'required|exists:medical_centers,id',
            ]);

            // Find or Create Citizen (Shadow Citizen)
            $citizen = Citizen::firstOrCreate(
                ['cnic' => $request->cnic],
                [
                    'full_name' => $request->full_name,
                    'father_name' => $request->father_name,
                    'phone' => $request->phone,
                    'gender' => $request->gender,
                    'user_id' => null, // Not linked to a user account yet
                    'role_id' => \Spatie\Permission\Models\Role::where('name', 'citizen')->value('id'),
                ]
            );
            $citizenId = $citizen->id;

            // Determine Medical Center
            $medicalCenterId = $hasActiveMedicalCenterPosting 
                ? $user->staff->activeDoctorPosting->medical_center_id 
                : $request->medical_center_id;
        } else {
            // Citizen Flow (Citizen creates for themselves)
            $request->validate([
                'medical_center_id' => 'required|exists:medical_centers,id',
            ]);
            
            $citizen = Citizen::where('user_id', $user->id)->firstOrFail();
            $citizenId = $citizen->id;
            $medicalCenterId = $request->medical_center_id;
        }

        $medicalRequest = app(\App\Services\MedicalRequestService::class)
            ->createForCitizen($citizenId, (int) $medicalCenterId, $user);

        if ($medicalRequest['duplicate']) {
            return redirect()
                ->route('medical-requests.show', $medicalRequest['record']->id)
                ->with('success', 'An unpaid pending medical request for this citizen already exists for today. Showing the existing request (1Bill PSID: ' . $medicalRequest['record']->psid . ').');
        }

        return redirect()
            ->route('medical-requests.show', $medicalRequest['record']->id)
            ->with('success', 'Medical request created successfully. 1Bill PSID: ' . $medicalRequest['record']->psid);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MedicalRequest $medicalRequest)
    {
        $user = Auth::user();

        if (! $user->hasRole(['doctor', 'super_admin'])) {
            abort(403, 'Unauthorized to update examination status.');
        }

        $isSuperAdmin = $user->hasRole('super_admin');
        $isOverride = $medicalRequest->status !== 'pending';

        if ($isOverride && ! $isSuperAdmin) {
            return redirect()->back()->with('error', 'Only Super Admin can modify an already finalized examination status.');
        }

        $rules = [
            'action' => 'required|in:passed,failed',
            'vision_left' => 'nullable|string|max:20',
            'vision_right' => 'nullable|string|max:20',
            'glasses_required' => 'nullable|boolean',
            'color_vision' => 'nullable|in:normal,deficient',
            'hearing' => 'nullable|in:normal,impaired',
            'blood_pressure' => 'nullable|string|max:20',
            'blood_group' => 'nullable|string|max:10',
            'physical_deformity' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:500',
        ];

        if ($isSuperAdmin && $isOverride) {
            $rules['reason'] = 'required|string|min:5|max:500';
        }

        $validated = $request->validate($rules, [
            'reason.required' => 'Please provide a clear audit reason for changing the medical status.',
            'reason.min' => 'Audit reason must be at least 5 characters.',
        ]);

        $clinicalKeys = [
            'vision_left', 'vision_right', 'glasses_required',
            'color_vision', 'hearing', 'blood_pressure',
            'blood_group', 'physical_deformity', 'remarks',
        ];
        $clinicalData = [];
        foreach ($clinicalKeys as $key) {
            if (in_array($key, ['glasses_required', 'physical_deformity'], true) && $request->has($key)) {
                $clinicalData[$key] = $request->boolean($key);
            } elseif ($request->filled($key)) {
                $clinicalData[$key] = $validated[$key];
            }
        }

        $result = app(\App\Services\MedicalRequestService::class)->updateExamStatus(
            $medicalRequest,
            $validated['action'],
            $user,
            $validated['reason'] ?? null,
            $request->ip(),
            $clinicalData
        );

        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function getMedicalCenters(City $city)
    {
        // Assuming MedicalCenter has a relationship or way to filter by City
        // The MedicalCenter model has 'location' but not explicit city_id in fillable, 
        // but usually it's linked via Circle -> City or directly.
        // Let's check MedicalCenter model again. 
        // It belongsTo Circle. Circle belongsTo City.
        
        $centers = MedicalCenter::whereHas('circle', function($q) use ($city) {
            $q->where('city_id', $city->id);
        })->get(['id', 'name']);

        return response()->json($centers);
    }

    public function getCities(Province $province)
    {
        $cities = City::where('province_id', $province->id)->get(['id', 'name']);
        return response()->json($cities);
    }

    public function checkCitizen($cnic)
    {
        $citizen = Citizen::where('cnic', $cnic)->first();
        if ($citizen) {
            return response()->json([
                'found' => true,
                'citizen' => [
                    'full_name'   => $citizen->full_name,
                    'father_name' => $citizen->father_name,
                    'phone'       => $citizen->phone,
                    'gender'      => $citizen->gender,
                ]
            ]);
        }

        return response()->json([
            'found' => false
        ]);
    }


    /**
     * Display the specified medical request.
     */
    public function show(MedicalRequest $medicalRequest)
    {
        $this->authorizeAccess($medicalRequest);

        $medicalRequest->load([
            'citizen.user',
            'medicalCenter.circle.city',
            'creator.roles',
            'doctorActionBy.staff.rank',
            'assessment.assessor',
            'latestPayment',
            'payments'
        ]);

        $barcodeSvg = BarcodeService::getCode39Svg($medicalRequest->psid, 45, 1.1, 2.6);

        $auditHistory = \Spatie\Activitylog\Models\Activity::forSubject($medicalRequest)
            ->with('causer')
            ->latest()
            ->take(10)
            ->get();

        return view('app.medical-requests.show', compact('medicalRequest', 'barcodeSvg', 'auditHistory'));
    }

    /**
     * Display the printable 1Bill voucher slip.
     */
    public function voucher(MedicalRequest $medicalRequest, Request $request)
    {
        $this->authorizeAccess($medicalRequest);

        $medicalRequest->load([
            'citizen',
            'medicalCenter.circle.city',
            'latestPayment',
        ]);

        $barcodeSvg = BarcodeService::getCode39Svg($medicalRequest->psid, 40, 1.05, 2.5);

        $logoPath = public_path('assets/img/team/ctpf-logo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        return view('app.medical-requests.voucher', compact('medicalRequest', 'barcodeSvg', 'logoBase64'));
    }

    /**
     * Download the printable 1Bill voucher slip as a PDF.
     */
    /**
     * Display the thermal printer optimized receipt (80mm).
     */
    public function thermalReceipt(MedicalRequest $medicalRequest, Request $request)
    {
        $this->authorizeAccess($medicalRequest);

        $medicalRequest->load([
            'citizen',
            'medicalCenter.circle.city',
            'doctorActionBy.staff.rank',
            'latestPayment',
        ]);

        $barcodeSvg = BarcodeService::getCode39Svg($medicalRequest->psid, 26, 0.78, 1.85);
        $isPdf = false;

        return view('app.medical-requests.receipt-thermal', compact('medicalRequest', 'barcodeSvg', 'isPdf'));
    }

    /**
     * Download thermal printer receipt as PDF (80mm).
     */
    public function downloadThermalReceipt(MedicalRequest $medicalRequest)
    {
        $this->authorizeAccess($medicalRequest);

        $medicalRequest->load([
            'citizen',
            'medicalCenter.circle.city',
            'doctorActionBy.staff.rank',
            'latestPayment',
        ]);

        $barcodeSvg = BarcodeService::getCode39Svg($medicalRequest->psid, 26, 0.78, 1.85);
        $isPdf = true;

        $paperHeight = $medicalRequest->isPaid() ? 560 : 510;

        $pdf = Pdf::loadView('app.medical-requests.receipt-thermal', compact('medicalRequest', 'barcodeSvg', 'isPdf'))
            ->setPaper([0, 0, 226.77, $paperHeight], 'portrait');

        return $pdf->download('thermal-' . $medicalRequest->psid . '.pdf');
    }

    public function downloadVoucher(MedicalRequest $medicalRequest)
    {
        $this->authorizeAccess($medicalRequest);

        $medicalRequest->load([
            'citizen',
            'medicalCenter.circle.city',
            'latestPayment',
        ]);

        $barcodeSvg = BarcodeService::getCode39Svg($medicalRequest->psid, 32, 0.95, 2.2);

        $logoPath = public_path('assets/img/team/ctpf-logo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('app.medical-requests.voucher-pdf', compact('medicalRequest', 'barcodeSvg', 'logoBase64'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('1bill-voucher-' . $medicalRequest->psid . '.pdf');
    }

    /**
     * Display the official QR-verified Medical Fitness Certificate (browser view / print).
     */
    public function certificate(MedicalRequest $medicalRequest)
    {
        $this->authorizeAccess($medicalRequest);

        if ($medicalRequest->status !== 'passed') {
            return redirect()
                ->route('medical-requests.show', $medicalRequest->id)
                ->with('error', 'Medical Fitness Certificate is only issued for passed candidates.');
        }

        $data = $this->prepareCertificatePayload($medicalRequest, false);

        return view('app.medical-requests.certificate-pdf', $data);
    }

    /**
     * Download the official QR-verified Medical Fitness Certificate as an A4 PDF.
     */
    public function downloadCertificate(MedicalRequest $medicalRequest)
    {
        $this->authorizeAccess($medicalRequest);

        if ($medicalRequest->status !== 'passed') {
            return redirect()
                ->route('medical-requests.show', $medicalRequest->id)
                ->with('error', 'Medical Fitness Certificate is only issued for passed candidates.');
        }

        $data = $this->prepareCertificatePayload($medicalRequest, true);
        $filename = ($data['assessment']->certificate_number ?: 'medical-certificate-' . $medicalRequest->id) . '.pdf';

        return Pdf::loadView('app.medical-requests.certificate-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * Prepare data payload and ensure MedicalAssessment exists for passed certificates.
     */
    protected function prepareCertificatePayload(MedicalRequest $medicalRequest, bool $isPdf): array
    {
        $medicalRequest->load([
            'citizen',
            'medicalCenter.circle.city',
            'doctorActionBy.staff.rank',
            'assessment.assessor',
        ]);

        $assessment = $medicalRequest->assessment;
        if (! $assessment) {
            $assessment = \App\Models\MedicalAssessment::create([
                'medical_request_id' => $medicalRequest->id,
                'certificate_number' => \App\Models\MedicalAssessment::generateCertificateNumber($medicalRequest->id),
                'vision_left' => '6/6',
                'vision_right' => '6/6',
                'glasses_required' => false,
                'color_vision' => 'normal',
                'hearing' => 'normal',
                'blood_pressure' => '120/80',
                'physical_deformity' => false,
                'assessed_by' => $medicalRequest->doctor_action_by,
                'assessed_at' => $medicalRequest->doctor_action_at ?? now(),
            ]);
        } elseif (empty($assessment->certificate_number)) {
            $assessment->update([
                'certificate_number' => \App\Models\MedicalAssessment::generateCertificateNumber($medicalRequest->id),
            ]);
        }

        $verifyUrl = route('public.verify', $assessment->verification_code);
        $qrDataUri = \App\Services\QrCodeService::getDataUri($verifyUrl, 128);
        $qrSvg = \App\Services\QrCodeService::getSvg($verifyUrl, 128);

        $logoPath = public_path('assets/img/team/ctpf-logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        return compact('medicalRequest', 'assessment', 'verifyUrl', 'qrDataUri', 'qrSvg', 'logoBase64', 'isPdf');
    }

    /**
     * Authorize access to the medical request based on user role.
     */
    protected function authorizeAccess(MedicalRequest $medicalRequest): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        if ($user->hasRole(['super_admin', 'admin'])) {
            return;
        }

        if ($user->hasRole('citizen')) {
            $citizen = Citizen::where('user_id', $user->id)->first();
            if (!$citizen || $medicalRequest->citizen_id !== $citizen->id) {
                abort(403, 'Unauthorized access to this medical request.');
            }
            return;
        }

        if ($user->hasRole(['doctor', 'medical_assistant'])) {
            $staff = $user->staff;
            $posting = $staff?->activeDoctorPosting;
            if (!$posting || $medicalRequest->medical_center_id !== $posting->medical_center_id) {
                abort(403, 'Unauthorized access to medical request from another center.');
            }
            return;
        }

        if ($user->hasRole('cto')) {
            $staff = $user->staff;
            $cityId = $staff?->activePosting?->city_id;
            if (!$cityId || $medicalRequest->medicalCenter?->circle?->city_id !== $cityId) {
                abort(403, 'Unauthorized access to medical request from another city.');
            }
            return;
        }

        if (!$user->can('medical-requests:view')) {
            abort(403, 'Unauthorized access.');
        }
    }
    public function destroy(\App\Models\MedicalRequest $medicalRequest)
    {
        if (!auth()->user()->hasRole('super_admin')) {
             abort(403);
        }

        if (!$medicalRequest->isUnpaid()) {
            return back()->with('error', 'Cannot delete a paid or actioned medical request.');
        }
        
        $medicalRequest->delete(); 
        
        return back()->with('success', 'Medical Request deleted successfully.');
    }
}
