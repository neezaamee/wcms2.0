<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Challan;
use App\Models\Warning;
use App\Services\BankService;
use App\Services\ChallanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnforcementController extends Controller
{
    /**
     * Issue an idempotent traffic e-challan from a mobile device.
     * POST /api/v2/challans
     */
    public function storeChallan(Request $request, ChallanService $challanService): JsonResponse
    {
        if (! $request->user()->can('challans:create')) {
            abort(403, 'Unauthorized to issue challans.');
        }

        $request->merge([
            'violator_cnic' => preg_replace('/\D/', '', (string) $request->input('violator_cnic')),
            'violator_mobile' => preg_replace('/\D/', '', (string) $request->input('violator_mobile')),
        ]);

        $validated = $request->validate([
            'dumping_point_id' => 'required|exists:dumping_points,id',
            'pick_up_point_id' => 'required|exists:pick_up_points,id',
            'violator_name' => 'required|string|max:255',
            'violator_cnic' => 'required|digits:13',
            'violator_mobile' => 'required|digits:11',
            'vehicle_type' => 'required|in:car,bike,motorcycle,other',
            'vehicle_number' => 'required|string|max:30',
            'violation_code' => 'nullable|string|exists:violation_types,code',
            'violation_name' => 'required_without:violation_code|nullable|string|max:255',
            'fine_amount' => 'nullable|numeric|min:1',
            'client_reference' => 'nullable|string|max:64',
            'photo' => 'nullable|image|max:5120',
        ]);

        if ($request->hasFile('photo')) {
            $validated['evidence_photo_path'] = $request->file('photo')->store('challans/evidence', 'public');
        }

        $result = $challanService->issueChallan($validated, $request->user());
        $challan = $result['challan'];

        return response()->json([
            'duplicate' => $result['duplicate'],
            'message' => $result['duplicate']
                ? 'Existing challan returned for idempotent client_reference.'
                : 'Traffic challan issued successfully.',
            'challan' => [
                'id' => $challan->id,
                'psid' => $challan->psid,
                'vehicle_type' => $challan->vehicle_type,
                'vehicle_number' => $challan->vehicle_number,
                'violation_name' => $challan->violation_name,
                'fine_amount' => (float) $challan->fine_amount,
                'status' => $challan->status,
                'payment_status' => $challan->payment_status,
                'client_reference' => $challan->client_reference,
                'verify_url' => route('public.verify', ['code' => $challan->psid]),
                'created_at' => $challan->created_at?->toIso8601String(),
            ],
        ], $result['duplicate'] ? 200 : 201);
    }

    /**
     * Issue an idempotent road-safety warning notice from a mobile device.
     * POST /api/v2/warnings
     */
    public function storeWarning(Request $request): JsonResponse
    {
        if (! $request->user()->can('warnings:create')) {
            abort(403, 'Unauthorized to issue warnings.');
        }

        $request->merge([
            'violator_cnic' => preg_replace('/\D/', '', (string) $request->input('violator_cnic')),
            'violator_mobile' => $request->filled('violator_mobile')
                ? preg_replace('/\D/', '', (string) $request->input('violator_mobile'))
                : null,
        ]);

        $validated = $request->validate([
            'circle_id' => 'nullable|exists:circles,id',
            'sector_id' => 'nullable|exists:sectors,id',
            'violator_name' => 'required|string|max:255',
            'violator_cnic' => 'required|digits:13',
            'violator_mobile' => 'nullable|digits:11',
            'vehicle_type' => 'required|in:car,bike,motorcycle,other',
            'vehicle_number' => 'required|string|max:30',
            'violation_name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:500',
            'client_reference' => 'nullable|string|max:64',
            'photo' => 'nullable|image|max:5120',
        ]);

        $user = $request->user();
        $clientRef = ! empty($validated['client_reference']) ? trim($validated['client_reference']) : null;

        if ($clientRef !== null) {
            $existing = Warning::where('officer_id', $user->id)
                ->where('client_reference', $clientRef)
                ->first();

            if ($existing) {
                return response()->json([
                    'duplicate' => true,
                    'message' => 'Existing warning returned for idempotent client_reference.',
                    'warning' => $existing,
                ], 200);
            }
        }

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('warnings/evidence', 'public')
            : null;

        $posting = $user->staff?->activePosting;

        $warning = Warning::create([
            'officer_id' => $user->id,
            'circle_id' => $validated['circle_id'] ?? $posting?->circle_id,
            'sector_id' => $validated['sector_id'] ?? $posting?->sector_id,
            'violator_name' => trim($validated['violator_name']),
            'violator_cnic' => $validated['violator_cnic'],
            'violator_mobile' => $validated['violator_mobile'] ?? null,
            'vehicle_type' => strtolower($validated['vehicle_type']),
            'vehicle_number' => strtoupper(trim($validated['vehicle_number'])),
            'violation_name' => $validated['violation_name'],
            'location' => $validated['location'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'client_reference' => $clientRef,
            'evidence_photo_path' => $photoPath,
        ]);

        return response()->json([
            'duplicate' => false,
            'message' => 'Warning notice issued successfully.',
            'warning' => $warning,
        ], 201);
    }

    /**
     * Roadside lookup by PSID, Vehicle Number, or Violator CNIC (includes repeat-offender summary).
     * GET /api/v2/challans/lookup
     */
    public function lookup(Request $request): JsonResponse
    {
        if (! $request->user()->can('challans:view') && ! $request->user()->can('warnings:view')) {
            abort(403, 'Unauthorized to perform roadside lookup.');
        }

        $request->validate([
            'psid' => 'nullable|string|max:30',
            'vehicle_number' => 'nullable|string|max:30',
            'cnic' => 'nullable|string|max:20',
        ]);

        if (! $request->anyFilled(['psid', 'vehicle_number', 'cnic'])) {
            return response()->json([
                'message' => 'Provide at least one search parameter: psid, vehicle_number, or cnic.',
            ], 422);
        }

        $challanQuery = Challan::with(['dumpingPoint:id,name', 'pickUpPoint:id,name']);
        $warningQuery = Warning::query();

        if ($request->filled('psid')) {
            $digits = preg_replace('/\D/', '', (string) $request->query('psid'));
            $normalized = BankService::normalizePsid($digits);
            $candidates = array_values(array_unique(array_merge(
                [$digits, $normalized],
                array_map(fn (string $p) => $p . $normalized, BankService::getAllBankPrefixes())
            )));
            $challanQuery->whereIn('psid', $candidates);
        }

        if ($request->filled('vehicle_number')) {
            $veh = strtoupper(trim((string) $request->query('vehicle_number')));
            $challanQuery->where('vehicle_number', $veh);
            $warningQuery->where('vehicle_number', $veh);
        }

        if ($request->filled('cnic')) {
            $cnic = preg_replace('/\D/', '', (string) $request->query('cnic'));
            $challanQuery->where('violator_cnic', $cnic);
            $warningQuery->where('violator_cnic', $cnic);
        }

        $challans = $challanQuery->latest()->take(20)->get();
        $warnings = ($request->filled('vehicle_number') || $request->filled('cnic'))
            ? $warningQuery->latest()->take(10)->get()
            : collect();

        return response()->json([
            'summary' => [
                'challans_count' => $challans->count(),
                'unpaid_challans_count' => $challans->where('payment_status', 'unpaid')->count(),
                'warnings_count' => $warnings->count(),
            ],
            'challans' => $challans,
            'warnings' => $warnings,
        ]);
    }
}
