<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Challan;
use App\Models\MedicalRequest;
use Illuminate\Support\Str;

use App\Models\Payment;
use App\Models\PaymentAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Rules\ValidPsid;

class PaymentIntegrationController extends Controller
{
    /**
     * Bank Inquiry API
     * The bank calls this to fetch consumer info before initializing payment.
     * POST /api/payment/inquiry
     */
    public function inquiry(Request $request)
    {
        // Validate Consumer Number (PSID)
        // ValidPsid rule accepts both 12-digit (V2) and 20-digit (V1) PSIDs
        // and verifies Luhn checksum — version-agnostic, no hardcoded length.
        $request->validate([
            'consumer_number' => ['required', 'string', new ValidPsid()],
        ]);

        $rawPsid = $request->consumer_number;
        $psid = \App\Services\BankService::normalizePsid($rawPsid);
        $prefixes = \App\Services\BankService::getAllBankPrefixes();
        $prefixedCandidates = array_map(fn($p) => $p . $psid, $prefixes);
        $candidates = array_values(array_unique(array_filter(array_merge(
            [$rawPsid, $psid],
            $prefixedCandidates
        ))));
        $response = null;
        $category = 'Others';

        // 3. Find Record (seamlessly matches 12-digit or 24-digit in database)
        $challan = Challan::whereIn('psid', $candidates)->first();
        if ($challan) {
            $category = (str_contains(strtolower($challan->vehicle_type), 'bike') || str_contains(strtolower($challan->vehicle_type), 'motorcycle')) ? 'Bike' : (str_contains(strtolower($challan->vehicle_type), 'car') ? 'Car' : 'Traffic');
            
            // New Flat Structure
            $response = [
                'status' => '00',
                'message' => 'Record Found',
                'consumer_number' => $rawPsid,
                'consumer_name' => $challan->violator_name,
                'amount_due' => (string) $challan->fine_amount,
                'amount_within_due_date' => (string) $challan->fine_amount,
                'amount_after_due_date' => (string) $challan->fine_amount,
                'created_at' => $challan->created_at->format('Ymd'),
                'due_date' => $challan->created_at->addDays(30)->format('Ymd'),
                'payment_status' => $challan->payment_status === 'paid' ? 'P' : 'U',
                'category' => $category
            ];

            /* 
            // Old Nested Structure
            $response = [
                'status' => '00',
                'message' => 'Record Found',
                'data' => [
                    'consumer_number' => $psid,
                    'consumer_name' => $challan->violator_name,
                    'amount_due' => $challan->fine_amount,
                    'amount_within_due_date' => $challan->fine_amount,
                    'amount_after_due_date' => $challan->fine_amount,
                    'billing_month' => $challan->created_at->format('Ym'),
                    'due_date' => $challan->created_at->addDays(30)->format('Ymd'),
                    'status' => $challan->payment_status === 'paid' ? 'P' : 'U'
                ]
            ];
            */
        }

        if (!$response) {
            $medical = MedicalRequest::whereIn('psid', $candidates)->first();
            if ($medical) {
                $category = 'Medical';
                $amount = $medical->amount ?? config('fees.medical', 200);
                
                // New Flat Structure
                $response = [
                    'status' => '00',
                    'message' => 'Record Found',
                    'consumer_number' => $rawPsid,
                    'consumer_name' => $medical->citizen ? $medical->citizen->full_name : 'Citizen',
                    'amount_due' => (string) $amount,
                    'amount_within_due_date' => (string) $amount,
                    'amount_after_due_date' => (string) $amount,
                    'created_at' => $medical->created_at->format('Ymd'),
                    'due_date' => $medical->created_at->addDays(30)->format('Ymd'),
                    'payment_status' => $medical->payment_status === 'paid' ? 'P' : 'U',
                    'category' => $category
                ];

                /*
                // Old Nested Structure
                $response = [
                    'status' => '00',
                    'message' => 'Record Found',
                    'data' => [
                        'consumer_number' => $psid,
                        'consumer_name' => $medical->citizen ? $medical->citizen->full_name : 'Citizen',
                        'amount_due' => $amount,
                        'amount_within_due_date' => $amount,
                        'amount_after_due_date' => $amount,
                        'billing_month' => $medical->created_at->format('Ym'),
                        'due_date' => $medical->created_at->addDays(30)->format('Ymd'),
                        'status' => $medical->payment_status === 'paid' ? 'P' : 'U'
                    ]
                ];
                */
            }
        }

        if ($response) {
            // Log the inquiry
            $logStatus = $response['payment_status'];
            $this->logAction($psid, 'inquiry', $logStatus, $logStatus, 'Inquiry success');
            return response()->json($response);
        }

        return response()->json([
            'status' => '01',
            'message' => 'Record Not Found'
        ], 404);
    }

    /**
     * Bank Payment Notification (Webhook)
     * POST /api/payment/callback
     */
    public function paymentCallback(Request $request)
    {
        // Validate payload
        // ValidPsid rule accepts both 12-digit (V2) and 20-digit (V1) PSIDs
        // and verifies Luhn checksum — version-agnostic, no hardcoded length.
        $request->validate([
            'consumer_number'  => ['required', 'string', new ValidPsid()],
            'transaction_id'   => 'required|string',
            'amount_paid'      => 'required|numeric',
            'transaction_date' => 'sometimes|string',
        ]);

        $rawPsid = $request->consumer_number;
        $psid = \App\Services\BankService::normalizePsid($rawPsid);
        $prefixes = \App\Services\BankService::getAllBankPrefixes();
        $prefixedCandidates = array_map(fn($p) => $p . $psid, $prefixes);
        $candidates = array_values(array_unique(array_filter(array_merge(
            [$rawPsid, $psid],
            $prefixedCandidates
        ))));

        try {
            return DB::transaction(function () use ($psid, $rawPsid, $candidates, $request) {
                // Strict transaction_id idempotency guard against duplicate bank webhook retries
                if (Payment::withoutGlobalScope('jurisdiction')->where('transaction_id', $request->transaction_id)->where('status', 'success')->exists()) {
                    return response()->json(['status' => '00', 'message' => 'Already Paid']);
                }

                $challan = Challan::whereIn('psid', $candidates)->lockForUpdate()->first();
                $medical = null;
                $target = $challan;

                if (!$challan) {
                    $medical = MedicalRequest::withoutGlobalScope('jurisdiction')->whereIn('psid', $candidates)->lockForUpdate()->first();
                    $target = $medical;
                }

                if (!$target) {
                    return response()->json(['status' => '01', 'message' => 'Record Not Found'], 404);
                }

                if ($target->payment_status === 'paid') {
                    return response()->json(['status' => '00', 'message' => 'Already Paid']);
                }

                // Update Target Model
                if ($challan) {
                    $challan->update([
                        'payment_status' => 'paid',
                        'status' => 'paid',
                        'transaction_id' => $request->transaction_id
                    ]);
                } else {
                    $medical->update([
                        'payment_status' => 'paid'
                    ]);
                }

                // Create Payment Record
                $payment = Payment::create([
                    'medical_request_id' => $medical ? $medical->id : null,
                    'challan_id' => $challan ? $challan->id : null,
                    'psid' => $psid,
                    'amount' => $request->amount_paid,
                    'transaction_id' => $request->transaction_id,
                    'payment_method' => 'bank_transfer',
                    'status' => 'success',
                    'payment_gateway_response' => $request->all(),
                    'paid_at' => now(),
                ]);

                // Audit Log
                $this->logAction($psid, 'payment', 'U', 'P', 'Payment successful via bank API', $payment->id);

                \App\Services\CitizenNotificationDispatcher::notifyPaymentConfirmed($payment, $medical, $challan);

                return response()->json(['status' => '00', 'message' => 'Payment Successful']);
            });

        } catch (\Exception $e) {
            Log::error("Payment Callback Error: " . $e->getMessage());
            return response()->json(['status' => '99', 'message' => 'System Error'], 500);
        }
    }

    private function logAction(string $psid, string $action, string $oldStatus, string $newStatus, string $reason, ?int $paymentId = null): void
    {
        try {
            PaymentAuditLog::create([
                'payment_id' => $paymentId,
                'action' => $action,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $psid . ': ' . $reason,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'metadata' => ['psid' => $psid]
            ]);
        } catch (\Exception $e) {
            Log::warning("Could not log payment action: " . $e->getMessage());
        }
    }
}
