<?php

namespace App\Http\Controllers;

use App\Models\MedicalRequest;
use App\Models\Citizen;
use Illuminate\Support\Facades\Auth;

class RoleDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->getRoleNames()->first() ?? 'default';
        
        $data = match($role) {
            'super_admin' => $this->getSuperAdminData(),
            'admin'       => $this->getAdminData(),
            'doctor'      => $this->getDoctorData(),
            'medical_assistant' => $this->getMedicalAssistantData(),
            'cto'         => $this->getCTOData(),
            'lifter_challan_officer' => $this->getLifterChallanOfficerData(),
            'warning_officer' => $this->getWarningOfficerData(),
            'duty_officer'    => $this->getDutyOfficerData(),
            'accountant'  => $this->getAccountantData(),
            'citizen'     => $this->getCitizenData(),
            default       => [],
        };

        $data['role'] = $role;

        return view('app.dashboards.dashboard', $data);
    }

    private function getSuperAdminData()
    {
        $today = today();
        $totalBackups = 0;
        $lastBackupAt = null;

        try {
            $backupPath = storage_path('app/backups');
            if (is_dir($backupPath)) {
                $files = glob($backupPath . '/*') ?: [];
                $totalBackups = count($files);
                if ($totalBackups > 0) {
                    $latestMtime = max(array_map('filemtime', $files));
                    $lastBackupAt = \Carbon\Carbon::createFromTimestamp($latestMtime)->diffForHumans();
                }
            }
        } catch (\Exception $e) {}

        $medicalToday = MedicalRequest::whereDate('created_at', $today)->count();
        $medicalPaidToday = MedicalRequest::whereDate('created_at', $today)->where('payment_status', 'paid')->count();
        $medicalEntertainedToday = MedicalRequest::whereDate('doctor_action_at', $today)->whereIn('status', ['passed', 'failed'])->count();

        $challansToday = \App\Models\Challan::whereDate('created_at', $today)->count();
        $boundedTotal = \App\Models\Challan::bounded()->count();
        $releasedToday = \App\Models\Challan::whereDate('released_at', $today)->count();

        $warningsToday = \App\Models\Warning::whereDate('created_at', $today)->count();
        $warningsTotal = \App\Models\Warning::count();

        $revenueToday = \App\Models\Payment::where('status', 'success')->whereDate('paid_at', $today)->sum('amount');
        $revenueMonth = \App\Models\Payment::where('status', 'success')->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->sum('amount');

        $centerSummaryToday = \App\Models\MedicalCenter::query()
            ->withCount([
                'medicalRequests as requests_today_count' => fn($q) => $q->whereDate('created_at', $today),
                'medicalRequests as entertained_today_count' => fn($q) => $q->whereDate('doctor_action_at', $today)->whereIn('status', ['passed', 'failed']),
                'medicalRequests as pending_paid_count' => fn($q) => $q->where('status', 'pending')->where('payment_status', 'paid'),
            ])
            ->orderByDesc('requests_today_count')
            ->take(8)
            ->get();

        return [
            'medicalToday' => $medicalToday,
            'medicalPaidToday' => $medicalPaidToday,
            'medicalEntertainedToday' => $medicalEntertainedToday,
            'challansToday' => $challansToday,
            'boundedTotal' => $boundedTotal,
            'releasedToday' => $releasedToday,
            'warningsToday' => $warningsToday,
            'warningsTotal' => $warningsTotal,
            'revenueToday' => $revenueToday,
            'revenueMonth' => $revenueMonth,
            'totalUsers' => \App\Models\User::count(),
            'totalRoles' => \Spatie\Permission\Models\Role::count(),
            'totalCenters' => \App\Models\MedicalCenter::count(),
            'totalStaff' => \App\Models\Staff::count(),
            'totalLogs' => \Spatie\Activitylog\Models\Activity::count(),
            'logsToday' => \Spatie\Activitylog\Models\Activity::whereDate('created_at', $today)->count(),
            'totalBackups' => $totalBackups,
            'lastBackupAt' => $lastBackupAt,
            'centerSummaryToday' => $centerSummaryToday,
            'recentLogs' => \Spatie\Activitylog\Models\Activity::with('causer')->latest()->take(8)->get(),
        ];
    }

    private function getAdminData()
    {
        $today = today();

        $centerReadiness = \App\Models\MedicalCenter::query()
            ->withCount([
                'medicalRequests as pending_paid_count' => fn($q) => $q->where('status', 'pending')->where('payment_status', 'paid'),
                'medicalRequests as entertained_today_count' => fn($q) => $q->whereDate('doctor_action_at', $today)->whereIn('status', ['passed', 'failed']),
                'medicalRequests as requests_today_count' => fn($q) => $q->whereDate('created_at', $today),
            ])
            ->orderByDesc('pending_paid_count')
            ->take(8)
            ->get();

        return [
            'totalCenters' => \App\Models\MedicalCenter::count(),
            'totalStaff' => \App\Models\Staff::count(),
            'activePostings' => \App\Models\StaffPosting::where('status', 'active')->count(),
            'unlinkedStaff' => \App\Models\Staff::unlinked()->count(),
            'totalRequests' => MedicalRequest::count(),
            'requestsToday' => MedicalRequest::whereDate('created_at', $today)->count(),
            'paidToday' => MedicalRequest::whereDate('created_at', $today)->where('payment_status', 'paid')->count(),
            'todayCollection' => \App\Models\Payment::where('status', 'success')->whereDate('paid_at', $today)->sum('amount'),
            'totalDumpingPoints' => \App\Models\DumpingPoint::count(),
            'boundedVehicles' => \App\Models\Challan::bounded()->count(),
            'challansToday' => \App\Models\Challan::whereDate('created_at', $today)->count(),
            'warningsToday' => \App\Models\Warning::whereDate('created_at', $today)->count(),
            'warningsThisMonth' => \App\Models\Warning::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'totalCitizens' => Citizen::count(),
            'centerReadiness' => $centerReadiness,
            'recentLogs' => \Spatie\Activitylog\Models\Activity::with('causer')->latest()->take(6)->get(),
        ];
    }

    private function getCTOData()
    {
        $user = Auth::user();
        $staff = $user->staff;

        $data = [
            'pendingUnpaid' => 0,
            'pendingPaid' => 0,
            'passedThisMonth' => 0,
            'failedThisMonth' => 0,
            'recentRequests' => collect(),
            'cityName' => 'All Locations',
        ];

        if ($staff && $staff->activePosting) {
            $posting = $staff->activePosting;
            $cityId = $posting->city_id ?? ($posting->circle?->city_id ?? ($posting->medicalCenter?->circle?->city_id ?? null));

            if ($cityId) {
                $city = \App\Models\City::find($cityId);
                $data['cityName'] = $city ? $city->name : 'N/A';

                $baseQuery = MedicalRequest::whereHas('medicalCenter.circle', function ($query) use ($cityId) {
                    $query->where('city_id', $cityId);
                });

                $data['pendingUnpaid'] = (clone $baseQuery)->where('status', 'pending')->where('payment_status', 'unpaid')->count();
                $data['pendingPaid'] = (clone $baseQuery)->where('status', 'pending')->where('payment_status', 'paid')->count();
                $data['passedThisMonth'] = (clone $baseQuery)->where('status', 'passed')->whereMonth('doctor_action_at', now()->month)->whereYear('doctor_action_at', now()->year)->count();
                $data['failedThisMonth'] = (clone $baseQuery)->where('status', 'failed')->whereMonth('doctor_action_at', now()->month)->whereYear('doctor_action_at', now()->year)->count();
                $data['recentRequests'] = (clone $baseQuery)->with(['citizen', 'medicalCenter'])->latest()->take(10)->get();
            }
        }

        return $data;
    }

    private function getDoctorData()
    {
        $user = Auth::user();
        $staff = $user->staff ?? null;

        $data = [
            'pendingUnpaid' => 0,
            'pendingPaid' => 0,
            'passedThisMonth' => 0,
            'failedThisMonth' => 0,
            'myTodayTotal' => 0,
            'myTodayPassed' => 0,
            'myTodayFailed' => 0,
            'myMonthTotal' => 0,
            'myMonthPassRate' => 0,
            'actionableQueue' => collect(),
            'myRecentDecisions' => collect(),
            'medicalCenter' => null,
            'cityName' => 'N/A',
        ];

        if ($staff && $staff->activeDoctorPosting) {
            $medicalCenterId = $staff->activeDoctorPosting->medical_center_id;
            $data['medicalCenter'] = $staff->activeDoctorPosting->medicalCenter;
            $data['cityName'] = $data['medicalCenter']?->circle?->city?->name ?? 'N/A';

            $baseQuery = MedicalRequest::where('medical_center_id', $medicalCenterId);

            // Center Queue & Monthly Totals
            $data['pendingUnpaid'] = (clone $baseQuery)->where('status', 'pending')->where('payment_status', 'unpaid')->count();
            $data['pendingPaid'] = (clone $baseQuery)->where('status', 'pending')->where('payment_status', 'paid')->count();
            $data['passedThisMonth'] = (clone $baseQuery)->where('status', 'passed')->whereMonth('doctor_action_at', now()->month)->whereYear('doctor_action_at', now()->year)->count();
            $data['failedThisMonth'] = (clone $baseQuery)->where('status', 'failed')->whereMonth('doctor_action_at', now()->month)->whereYear('doctor_action_at', now()->year)->count();

            // Personal Doctor Stats (Today & This Month)
            $myTodayQuery = (clone $baseQuery)
                ->where('doctor_action_by', $user->id)
                ->whereDate('doctor_action_at', today())
                ->whereIn('status', ['passed', 'failed']);

            $data['myTodayPassed'] = (clone $myTodayQuery)->where('status', 'passed')->count();
            $data['myTodayFailed'] = (clone $myTodayQuery)->where('status', 'failed')->count();
            $data['myTodayTotal'] = $data['myTodayPassed'] + $data['myTodayFailed'];

            $myMonthQuery = (clone $baseQuery)
                ->where('doctor_action_by', $user->id)
                ->whereMonth('doctor_action_at', now()->month)
                ->whereYear('doctor_action_at', now()->year)
                ->whereIn('status', ['passed', 'failed']);

            $myMonthPassed = (clone $myMonthQuery)->where('status', 'passed')->count();
            $myMonthTotal = (clone $myMonthQuery)->count();
            $data['myMonthTotal'] = $myMonthTotal;
            $data['myMonthPassRate'] = $myMonthTotal > 0 ? round(($myMonthPassed / $myMonthTotal) * 100, 1) : 0;

            // Oldest-first actionable queue (Paid & Pending)
            $data['actionableQueue'] = (clone $baseQuery)
                ->where('status', 'pending')
                ->where('payment_status', 'paid')
                ->with('citizen')
                ->oldest()
                ->take(10)
                ->get();

            // My Recent Decisions
            $data['myRecentDecisions'] = (clone $baseQuery)
                ->where('doctor_action_by', $user->id)
                ->whereIn('status', ['passed', 'failed'])
                ->with('citizen')
                ->orderByDesc('doctor_action_at')
                ->take(8)
                ->get();
        }

        return $data;
    }

    private function getMedicalAssistantData()
    {
        $user = Auth::user();
        $staff = $user->staff ?? null;

        $data = [
            'todayTotal' => 0,
            'todayPaid' => 0,
            'todayUnpaid' => 0,
            'todayEntertained' => 0,
            'todayPassed' => 0,
            'todayFailed' => 0,
            'todayCollection' => 0,
            'pendingUnpaid' => 0,
            'pendingPaid' => 0,
            'passedThisMonth' => 0,
            'failedThisMonth' => 0,
            'passRateThisMonth' => 0,
            'doctorStatsToday' => collect(),
            'recentRequests' => collect(),
            'medicalCenter' => null,
            'cityName' => 'N/A',
        ];

        if ($staff && $staff->activeDoctorPosting && $staff->activeDoctorPosting->medical_center_id) {
            $medicalCenterId = $staff->activeDoctorPosting->medical_center_id;
            $data['medicalCenter'] = $staff->activeDoctorPosting->medicalCenter;
            $data['cityName'] = $data['medicalCenter']?->circle?->city?->name ?? 'N/A';

            $baseQuery = MedicalRequest::where('medical_center_id', $medicalCenterId);

            // Queue & Monthly KPIs
            $data['pendingUnpaid'] = (clone $baseQuery)->where('status', 'pending')->where('payment_status', 'unpaid')->count();
            $data['pendingPaid'] = (clone $baseQuery)->where('status', 'pending')->where('payment_status', 'paid')->count();
            $data['passedThisMonth'] = (clone $baseQuery)->where('status', 'passed')->whereMonth('doctor_action_at', now()->month)->whereYear('doctor_action_at', now()->year)->count();
            $data['failedThisMonth'] = (clone $baseQuery)->where('status', 'failed')->whereMonth('doctor_action_at', now()->month)->whereYear('doctor_action_at', now()->year)->count();

            $monthlyTotal = $data['passedThisMonth'] + $data['failedThisMonth'];
            $data['passRateThisMonth'] = $monthlyTotal > 0 ? round(($data['passedThisMonth'] / $monthlyTotal) * 100, 1) : 0;

            // Today's KPIs
            $todayCreated = (clone $baseQuery)->whereDate('created_at', today());
            $data['todayTotal'] = (clone $todayCreated)->count();
            $data['todayPaid'] = (clone $todayCreated)->where('payment_status', 'paid')->count();
            $data['todayUnpaid'] = (clone $todayCreated)->where('payment_status', 'unpaid')->count();

            $data['todayCollection'] = \App\Models\Payment::where('status', 'success')
                ->whereDate('paid_at', today())
                ->whereHas('medicalRequest', function ($q) use ($medicalCenterId) {
                    $q->where('medical_center_id', $medicalCenterId);
                })
                ->sum('amount');

            // Today's entertained requests by doctors at this center
            $todayEntertainedRequests = (clone $baseQuery)
                ->whereNotNull('doctor_action_by')
                ->whereDate('doctor_action_at', today())
                ->whereIn('status', ['passed', 'failed'])
                ->with('doctorActionBy')
                ->get();

            $data['todayPassed'] = $todayEntertainedRequests->where('status', 'passed')->count();
            $data['todayFailed'] = $todayEntertainedRequests->where('status', 'failed')->count();
            $data['todayEntertained'] = $todayEntertainedRequests->count();

            // Build per-doctor stats for today (include all active doctors posted at this center + any doctor who acted today)
            $doctorMap = [];

            $postedDoctors = \App\Models\StaffPosting::where('medical_center_id', $medicalCenterId)
                ->where('status', 'active')
                ->whereHas('staff.user', function ($q) {
                    $q->role('doctor');
                })
                ->with('staff.user')
                ->get();

            foreach ($postedDoctors as $posting) {
                $docUser = $posting->staff?->user;
                if ($docUser) {
                    $doctorMap[$docUser->id] = [
                        'doctor_id' => $docUser->id,
                        'doctor_name' => $docUser->name,
                        'passed' => 0,
                        'failed' => 0,
                        'total' => 0,
                        'last_action_at' => null,
                    ];
                }
            }

            foreach ($todayEntertainedRequests->groupBy('doctor_action_by') as $doctorId => $items) {
                $first = $items->first();
                $doctorName = $first->doctorActionBy?->name ?? 'Unknown Doctor';
                $passed = $items->where('status', 'passed')->count();
                $failed = $items->where('status', 'failed')->count();
                $lastActionAt = $items->max('doctor_action_at');

                $doctorMap[$doctorId] = [
                    'doctor_id' => $doctorId,
                    'doctor_name' => $doctorName,
                    'passed' => $passed,
                    'failed' => $failed,
                    'total' => $passed + $failed,
                    'last_action_at' => $lastActionAt,
                ];
            }

            $data['doctorStatsToday'] = collect($doctorMap)
                ->sortByDesc('total')
                ->values();

            $data['recentRequests'] = (clone $baseQuery)
                ->with(['citizen', 'doctorActionBy'])
                ->latest()
                ->take(10)
                ->get();
        }

        return $data;
    }

    private function getLifterChallanOfficerData()
    {
        $user = Auth::user();
        return [
            'totalChallans' => \App\Models\Challan::where('officer_id', $user->id)->count(),
            'unpaidChallans' => \App\Models\Challan::where('officer_id', $user->id)->where('payment_status', 'unpaid')->count(),
            'todayChallans' => \App\Models\Challan::where('officer_id', $user->id)->whereDate('created_at', now()->today())->count(),
        ];
    }

    private function getWarningOfficerData()
    {
        $user = Auth::user();
        return [
            'totalWarnings' => \App\Models\Warning::where('officer_id', $user->id)->count(),
            'todayWarnings' => \App\Models\Warning::where('officer_id', $user->id)->whereDate('created_at', now()->today())->count(),
            'recentWarnings' => \App\Models\Warning::where('officer_id', $user->id)->latest()->take(5)->get(),
        ];
    }

    private function getDutyOfficerData()
    {
        $user = Auth::user();
        $staff = $user->staff;

        $data = [
            'totalBounded' => 0,
            'paidBounded' => 0,
            'unpaidBounded' => 0,
            'boundedVehicles' => collect(),
            'dumpingPoint' => null,
        ];

        if ($staff && $staff->activePosting) {
            $dumpingPointId = $staff->activePosting->dumping_point_id;
            
            if ($dumpingPointId) {
                $data['dumpingPoint'] = \App\Models\DumpingPoint::find($dumpingPointId);
                
                $baseQuery = \App\Models\Challan::where('dumping_point_id', $dumpingPointId)
                    ->bounded();

                $data['totalBounded'] = (clone $baseQuery)->count();
                $data['paidBounded'] = (clone $baseQuery)->where('payment_status', 'paid')->count();
                $data['unpaidBounded'] = (clone $baseQuery)->where('payment_status', 'unpaid')->count();
                $data['boundedVehicles'] = (clone $baseQuery)->with(['officer', 'pickUpPoint'])->latest()->take(10)->get();
            }
        }

        return $data;
    }

    private function getAccountantData()
    {
        $today = today();
        $month = now()->month;
        $year = now()->year;

        $successBase = \App\Models\Payment::where('status', 'success');

        $todayRevenue = (clone $successBase)->whereDate('paid_at', $today)->sum('amount');
        $todayCount = (clone $successBase)->whereDate('paid_at', $today)->count();
        $monthlyRevenue = (clone $successBase)->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->sum('amount');
        $totalRevenue = (clone $successBase)->sum('amount');

        $todayMedicalRevenue = (clone $successBase)->whereDate('paid_at', $today)->whereNotNull('medical_request_id')->sum('amount');
        $todayChallanRevenue = (clone $successBase)->whereDate('paid_at', $today)->whereNotNull('challan_id')->sum('amount');
        $monthlyMedicalRevenue = (clone $successBase)->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->whereNotNull('medical_request_id')->sum('amount');
        $monthlyChallanRevenue = (clone $successBase)->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->whereNotNull('challan_id')->sum('amount');

        $unpaidMedicalAmount = MedicalRequest::where('payment_status', 'unpaid')->sum('amount');
        $unpaidChallanAmount = \App\Models\Challan::where('payment_status', 'unpaid')->sum('fine_amount');

        $pendingRefunds = \App\Models\Refund::where('status', 'pending')->count();
        $pendingRefundAmount = \App\Models\Refund::where('status', 'pending')->sum('amount');

        $failedTodayCount = \App\Models\Payment::where('status', 'failed')->whereDate('created_at', $today)->count();
        $failedTotalCount = \App\Models\Payment::where('status', 'failed')->count();

        $methodBreakdown = (clone $successBase)
            ->whereMonth('paid_at', $month)
            ->whereYear('paid_at', $year)
            ->get()
            ->groupBy('payment_method')
            ->map(function ($items, $method) {
                return [
                    'method' => $method ?: 'unknown',
                    'count' => $items->count(),
                    'total' => $items->sum('amount'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return [
            'todayRevenue' => $todayRevenue,
            'todayCount' => $todayCount,
            'monthlyRevenue' => $monthlyRevenue,
            'totalRevenue' => $totalRevenue,
            'todayMedicalRevenue' => $todayMedicalRevenue,
            'todayChallanRevenue' => $todayChallanRevenue,
            'monthlyMedicalRevenue' => $monthlyMedicalRevenue,
            'monthlyChallanRevenue' => $monthlyChallanRevenue,
            'unpaidMedicalAmount' => $unpaidMedicalAmount,
            'unpaidChallanAmount' => $unpaidChallanAmount,
            'unpaidReceivables' => $unpaidMedicalAmount + $unpaidChallanAmount,
            'pendingRefunds' => $pendingRefunds,
            'pendingRefundAmount' => $pendingRefundAmount,
            'failedTodayCount' => $failedTodayCount,
            'failedTotalCount' => $failedTotalCount,
            'methodBreakdown' => $methodBreakdown,
            'recentPayments' => (clone $successBase)->with(['medicalRequest', 'challan'])->orderByDesc('paid_at')->take(10)->get(),
        ];
    }

    private function getCitizenData()
    {
        $user = Auth::user();
        $cnic = $user->cnic;

        $data = [
            'totalRequests' => 0,
            'pendingRequests' => 0,
            'approvedRequests' => 0,
            'unpaidRequests' => 0,
            'recentRequests' => collect(),  // Medical
            'recentChallans' => collect(),  // Traffic
        ];

        if ($cnic) {
            // 1. Medical Requests (via associated Citizen record for strict relationship, or by CNIC)
            $medicalQuery = MedicalRequest::whereHas('citizen', function($q) use ($cnic) {
                $q->where('cnic', $cnic);
            });

            // 2. Traffic Challans (via violator_cnic)
            $challanQuery = \App\Models\Challan::where('violator_cnic', $cnic);

            // Combined Stats
            $data['totalRequests'] = $medicalQuery->count() + $challanQuery->count();
            
            // Pending/Processing
            $data['pendingRequests'] = $medicalQuery->clone()->where('status', 'pending')->count() + 
                                     $challanQuery->clone()->whereNotIn('status', ['paid', 'released'])->count();
            
            // Approved/Passed/Released
            $data['approvedRequests'] = $medicalQuery->clone()->where('status', 'passed')->count() + 
                                      $challanQuery->clone()->where('status', 'released')->count();
            
            // Unpaid
            $data['unpaidRequests'] = $medicalQuery->clone()->where('payment_status', 'unpaid')->count() + 
                                    $challanQuery->clone()->where('payment_status', 'unpaid')->count();

            // Recent Lists
            $data['recentRequests'] = $medicalQuery->with('medicalCenter')->latest()->take(5)->get();
            $data['recentChallans'] = $challanQuery->latest()->take(5)->get();
        }

        return $data;
    }
}
