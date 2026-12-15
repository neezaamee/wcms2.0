<?php

namespace App\Notifications;

use App\Channels\SmsGatewayChannel;
use App\Models\MedicalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MedicalPsidIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $medicalRequestId,
        public string $psid,
        public float $amount,
        public string $centerName,
        public ?string $phone = null
    ) {}

    public static function fromModel(MedicalRequest $request): self
    {
        $request->loadMissing(['citizen', 'medicalCenter']);

        return new self(
            medicalRequestId: (int) $request->id,
            psid: (string) $request->psid,
            amount: (float) $request->amount,
            centerName: (string) ($request->medicalCenter?->name ?? 'CTP Medical Center'),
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
        return (new MailMessage)
            ->subject('1Bill PSID Generated — Driving License Medical Request')
            ->greeting('Assalam-o-Alaikum ' . ($notifiable->name ?? 'Citizen') . ',')
            ->line("Your medical examination request at **{$this->centerName}** has been created.")
            ->line('**1Link 1Bill PSID:** ' . chunk_split($this->psid, 4, ' '))
            ->line('**Fee Amount:** PKR ' . number_format($this->amount, 2))
            ->action('View Request & Voucher', route('medical-requests.show', $this->medicalRequestId))
            ->line('Pay via any mobile banking app or ATM under 1Bill (Invoices/Vouchers) to enter the doctor examination queue.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'medical_psid_issued',
            'medical_request_id' => $this->medicalRequestId,
            'psid' => $this->psid,
            'amount' => $this->amount,
            'center_name' => $this->centerName,
            'message' => "1Bill PSID {$this->psid} (PKR " . number_format($this->amount) . ") generated for {$this->centerName}.",
        ];
    }

    public function toSmsGateway(object $notifiable): array
    {
        return [
            'to' => $this->phone,
            'message' => "CTP WCMS: Medical Request PSID {$this->psid} (Rs. " . number_format($this->amount) . ") issued for {$this->centerName}. Pay via 1Link 1Bill.",
        ];
    }
}
