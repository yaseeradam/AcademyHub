<?php

namespace App\Jobs;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a WhatsApp attendance alert to a student's guardian.
 * Supports both arrival (check-in) and departure (check-out) alerts.
 * Dispatched from ZkTecoController or Biometrics index.
 */
class SendWhatsAppAttendanceAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(
        public Student $student,
        public string $punchTimeStr,
        public string $status,
        public string $action = 'checkin', // 'checkin' or 'checkout'
    ) {}

    public function handle(): void
    {
        // Automated WhatsApp attendance alerts are disabled to protect the school's WhatsApp number from bans.
        return;
    }

    /**
     * Send direct message for instant testing.
     */
    public static function sendDirectMessage(string $phone, string $message): array
    {
        $cleanPhone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($cleanPhone, '0') && strlen($cleanPhone) === 11) {
            $cleanPhone = '234' . substr($cleanPhone, 1);
        }

        if (config('services.whatsapp.provider', 'evolution') === 'evolution') {
            $sent = \App\Support\WhatsAppService::sendMessage($cleanPhone, $message);
            return $sent
                ? ['status' => 'success', 'message' => "WhatsApp message successfully delivered to {$cleanPhone} via Evolution Gateway!"]
                : ['status' => 'error', 'message' => "Evolution Gateway could not deliver to {$cleanPhone}. Check that WhatsApp is connected in Settings → WhatsApp Gateway."];
        }

        $token   = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.phone_number_id');

        if (empty($token) || empty($phoneId)) {
            Log::info("WhatsApp Test Direct Message [SIMULATION] to {$cleanPhone}:\n{$message}");
            return [
                'status'  => 'simulated',
                'message' => "WhatsApp API credentials are in simulation mode. Alert logged successfully to {$cleanPhone}.",
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ])->timeout(10)->connectTimeout(5)->post(
                "https://graph.facebook.com/v19.0/{$phoneId}/messages",
                [
                    'messaging_product' => 'whatsapp',
                    'to'                => $cleanPhone,
                    'type'              => 'text',
                    'text'              => ['body' => $message],
                ]
            );

            if ($response->successful()) {
                return [
                    'status'  => 'success',
                    'message' => "WhatsApp message successfully delivered to {$cleanPhone}!",
                ];
            }

            return [
                'status'  => 'error',
                'message' => "Meta API error (HTTP {$response->status()}): " . $response->body(),
            ];
        } catch (\Throwable $e) {
            return [
                'status'  => 'error',
                'message' => "Connection exception: " . $e->getMessage(),
            ];
        }
    }
}
