<?php

namespace App\Services;

use App\Models\Challan;
use App\Models\MedicalRequest;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\MedicalExamResultNotification;
use App\Notifications\MedicalPsidIssuedNotification;
use App\Notifications\PaymentConfirmedNotification;
use Illuminate\Support\Facades\Log;

class CitizenNotificationDispatcher
{
    public static function notifyMedicalPsidIssued(MedicalRequest $medicalRequest): void
    {
        try {
            $medicalRequest->loadMissing(['citizen.user', 'medicalCenter']);
            $user = $medicalRequest->citizen?->user
                ?? ($medicalRequest->citizen?->cnic ? User::where('cnic', $medicalRequest->citizen->cnic)->first() : null);

            if ($user) {
                $user->notify(MedicalPsidIssuedNotification::fromModel($medicalRequest));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch MedicalPsidIssuedNotification: ' . $e->getMessage());
        }
    }

    public static function notifyMedicalExamResult(MedicalRequest $medicalRequest): void
    {
        try {
            $medicalRequest->loadMissing(['citizen.user', 'assessment']);
            $user = $medicalRequest->citizen?->user
                ?? ($medicalRequest->citizen?->cnic ? User::where('cnic', $medicalRequest->citizen->cnic)->first() : null);

            if ($user) {
                $user->notify(MedicalExamResultNotification::fromModel($medicalRequest));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch MedicalExamResultNotification: ' . $e->getMessage());
        }
    }

    public static function notifyPaymentConfirmed(Payment $payment, ?MedicalRequest $medical = null, ?Challan $challan = null): void
    {
        try {
            $user = null;
            $phone = null;
            $category = '1Bill';

            if ($medical) {
                $medical->loadMissing('citizen.user');
                $category = 'Medical Examination';
                $phone = $medical->citizen?->phone;
                $user = $medical->citizen?->user
                    ?? ($medical->citizen?->cnic ? User::where('cnic', $medical->citizen->cnic)->first() : null);
            } elseif ($challan) {
                $category = 'Traffic Challan';
                $phone = $challan->violator_mobile;
                $user = $challan->violator_cnic ? User::where('cnic', $challan->violator_cnic)->first() : null;
            }

            if ($user) {
                $user->notify(PaymentConfirmedNotification::fromPayment($payment, $category, $phone));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch PaymentConfirmedNotification: ' . $e->getMessage());
        }
    }
}
