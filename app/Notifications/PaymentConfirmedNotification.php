<?php

namespace App\Notifications;

use App\Channels\SmsGatewayChannel;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $paymentId,
        public string $psid,
        public float $amount,
        public string $transactionId,
        public string $category,
        public ?string $phone = null
    ) {}

    public static function fromPayment(Payment $payment, string $category = 'Medical', ?string $phone = null): self
    {
        return new self(
            paymentId: (int) $payment->id,
            psid: (string) $payment->psid,
            amount: (float) $payment->amount,
            transactionId: (string) $payment->transaction_id,
            category: $category,
            phone: $phone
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
            ->subject("Payment Confirmed — 1Bill PSID {$this->psid}")
            ->greeting('Assalam-o-Alaikum ' . ($notifiable->name ?? 'Citizen') . ',')
            ->line("Your **{$this->category}** payment has been verified in WCMS.")
            ->line('**Amount Paid:** PKR ' . number_format($this->amount, 2))
            ->line('**Transaction ID:** ' . $this->transactionId)
            ->line('**PSID:** ' . $this->psid)
            ->action('Verify Status Online', route('public.verify', ['code' => $this->psid]))
            ->line('Thank you for using City Traffic Police digital 1Bill services.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'payment_confirmed',
            'payment_id' => $this->paymentId,
            'psid' => $this->psid,
            'amount' => $this->amount,
            'transaction_id' => $this->transactionId,
            'category' => $this->category,
            'message' => "{$this->category} payment of PKR " . number_format($this->amount) . " confirmed (Txn: {$this->transactionId}).",
        ];
    }

    public function toSmsGateway(object $notifiable): array
    {
        return [
            'to' => $this->phone,
            'message' => "CTP WCMS: {$this->category} payment Rs. " . number_format($this->amount) . " received against PSID {$this->psid} (Txn {$this->transactionId}).",
        ];
    }
}
