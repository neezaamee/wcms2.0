<?php

namespace App\Http\Controllers;

use App\Models\Challan;
use App\Models\MedicalRequest;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class ProfileController extends Controller
{
    /**
     * Show the logged-in user's enhanced, role-aware profile page.
     */
    public function edit()
    {
        $user = Auth::user()->load([
            'roles',
            'permissions',
            'citizen',
            'staff.rank',
            'staff.designation',
            'staff.activePosting.medicalCenter',
            'staff.activePosting.dumpingPoint',
            'staff.activePosting.sector',
            'staff.activePosting.circle',
            'staff.activePosting.city',
            'staff.activePosting.province',
        ]);

        $isAdmin = $user->hasRole(['super_admin', 'admin']);
        $isCitizenOnly = $user->hasRole('citizen') && ! $isAdmin && ! $user->staff;

        $staff = $user->staff;
        $citizen = $isCitizenOnly ? $user->citizen : null;
        $activePosting = $staff?->activePosting;

        $roleName = $user->getRoleNames()->first() ?? 'user';
        $formattedRole = ucwords(str_replace(['_', '-'], ' ', $roleName));

        $postingPlace = null;
        if ($activePosting) {
            if ($activePosting->medicalCenter) {
                $postingPlace = $activePosting->medicalCenter->name;
            } elseif ($activePosting->dumpingPoint) {
                $postingPlace = $activePosting->dumpingPoint->name;
            } elseif ($activePosting->sector) {
                $postingPlace = $activePosting->sector->name;
            } elseif ($activePosting->circle) {
                $postingPlace = $activePosting->circle->name;
            } elseif ($activePosting->city) {
                $postingPlace = $activePosting->city->name;
            } elseif ($activePosting->province) {
                $postingPlace = $activePosting->province->name;
            }
        }

        if (empty($postingPlace)) {
            if ($isAdmin) {
                $postingPlace = 'Headquarters';
            } elseif ($isCitizenOnly) {
                $postingPlace = 'Citizen Portal';
            }
        }

        $recentActivities = Activity::causedBy($user)
            ->latest()
            ->take(6)
            ->get();

        $lastLogin = Activity::causedBy($user)
            ->where('description', 'User Logged In')
            ->latest()
            ->first();

        $permissionCount = $user->hasRole('super_admin')
            ? \Spatie\Permission\Models\Permission::count()
            : $user->getAllPermissions()->count();

        $citizenStats = null;
        if ($isCitizenOnly && ($citizen?->cnic || $user->cnic)) {
            $cnic = $citizen?->cnic ?? $user->cnic;
            $citizenStats = [
                'medical_requests' => MedicalRequest::whereHas('citizen', fn($q) => $q->where('cnic', $cnic))->count(),
                'challans' => Challan::where('violator_cnic', $cnic)->count(),
            ];
        }

        return view('app.profile.edit', compact(
            'user',
            'isAdmin',
            'isCitizenOnly',
            'staff',
            'citizen',
            'activePosting',
            'postingPlace',
            'formattedRole',
            'recentActivities',
            'lastLogin',
            'permissionCount',
            'citizenStats'
        ));
    }
}
