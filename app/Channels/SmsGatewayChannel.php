<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsGatewayChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSmsGateway')) {
            return;
        }

        $payload = $notification->toSmsGateway($notifiable);
        if (empty($payload['to']) || empty($payload['message'])) {
            return;
        }

        if (! config('notifications.sms.enabled') || empty(config('notifications.sms.webhook_url'))) {
            if (config('notifications.sms.log_when_disabled')) {
                Log::info('[WCMS-SMS] ' . $payload['to'] . ': ' . $payload['message']);
            }
            return;
        }

        try {
            $req = Http::timeout(5)->acceptJson();
            if ($token = config('notifications.sms.api_token')) {
                $req = $req->withToken($token);
            }

            $req->post(config('notifications.sms.webhook_url'), [
                'sender' => config('notifications.sms.sender_id', 'CTP-WCMS'),
                'to' => $payload['to'],
                'message' => $payload['message'],
            ]);
        } catch (\Throwable $e) {
            Log::warning('SMS Gateway delivery failed: ' . $e->getMessage());
        }
    }
}
