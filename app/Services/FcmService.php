<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Send push notification to user's registered devices.
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): bool
    {
        $tokens = $user->deviceTokens()->pluck('token')->filter()->all();

        if (empty($tokens)) {
            return false;
        }

        return $this->sendNotification($tokens, $title, $body, $data);
    }

    /**
     * Send push notification to specific device token(s).
     */
    public function sendNotification(array|string $tokens, string $title, string $body, array $data = []): bool
    {
        $tokens = (array) $tokens;
        if (empty($tokens)) {
            return false;
        }

        $serverKey = config('services.fcm.key') ?? env('FCM_SERVER_KEY');

        // If no server key configured (e.g. testing / local without firebase key), log and return success
        if (empty($serverKey)) {
            Log::info("FCM Notification (simulated): {$title} - {$body}", [
                'tokens_count' => count($tokens),
                'data' => $data,
            ]);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'registration_ids' => array_values($tokens),
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'sound' => 'default',
                ],
                'data' => array_merge($data, [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]),
                'priority' => 'high',
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('FCM notification dispatch failed: ' . $e->getMessage(), [
                'title' => $title,
                'tokens' => $tokens,
            ]);
            return false;
        }
    }
}
