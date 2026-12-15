<?php

namespace App\Notifications;

use App\Channels\SmsGatewayChannel;
use App\Models\MedicalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MedicalExamResultNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $medicalRequestId,
        public string $status,
        public string $psid,
        public ?string $certificateNumber = null,
        public ?string $verificationCode = null,
        public ?string $phone = null
    ) {}

    public static function fromModel(MedicalRequest $request): self
    {
        $request->loadMissing(['citizen', 'assessment']);

        return new self(
            medicalRequestId: (int) $request->id,
            status: (string) $request->status,
            psid: (string) $request->psid,
            certificateNumber: $request->assessment?->certificate_number,
            verificationCode: $request->assessment?->verification_code,
            phone: $request->citizen?->phone
        );
    }

    public function via(object $notifiable): array
    {
        $channels = ['database', 'mail'];
        if (config('notifications.sms.enabled')) {
            $channels[] = SmsGatewayChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $passed = $this->status === 'passed';
        $resultLabel = $passed ? 'PASSED (Medically Fit)' : 'FAILED (Medically Unfit)';

        $mail = (new MailMessage)
            ->subject("Medical Fitness Result: {$resultLabel}")
            ->greeting('Assalam-o-Alaikum ' . ($notifiable->name ?? 'Citizen') . ',')
            ->line("Your Driving License Medical Examination result has been recorded: **{$resultLabel}**.");

        if ($passed && $this->certificateNumber) {
            $mail->line("**Certificate No.:** {$this->certificateNumber}")
                ->line("**Verification Code:** {$this->verificationCode}")
                ->action('Verify Fitness Certificate', route('public.verify', $this->verificationCode));
        } else {
            $mail->action('View Examination Record', route('medical-requests.show', $this->medicalRequestId));
        }

        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'medical_exam_result',
            'medical_request_id' => $this->medicalRequestId,
            'status' => $this->status,
            'psid' => $this->psid,
            'certificate_number' => $this->certificateNumber,
            'verification_code' => $this->verificationCode,
            'message' => 'Medical Fitness Exam result: ' . strtoupper($this->status)
                . ($this->certificateNumber ? " (Cert: {$this->certificateNumber})" : ''),
        ];
    }

    public function toSmsGateway(object $notifiable): array
    {
        $statusText = strtoupper($this->status);
        $cert = $this->certificateNumber ? " Cert: {$this->certificateNumber}." : '';

        return [
            'to' => $this->phone,
            'message' => "CTP WCMS: Medical Fitness result is {$statusText} for PSID {$this->psid}.{$cert}",
        ];
    }
}
