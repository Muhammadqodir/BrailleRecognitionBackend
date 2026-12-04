<?php

namespace App\Services\Push;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends one notification per token through FCM HTTP v1.
 *
 * Authenticates with a Google service account of the Firebase project; the
 * Play one (focus-21575) is allowed to send, so no extra key is needed.
 */
class FcmSender
{
    public const OK = 'ok';
    /** The token no longer exists (app removed, or Firebase replaced it). */
    public const GONE = 'gone';
    public const FAILED = 'failed';

    private ?string $accessToken = null;
    private ?string $project = null;

    public static function configured(): bool
    {
        $path = (string) config('services.fcm.service_account_path');

        return $path !== '' && is_readable($path);
    }

    /**
     * @param  array<string, string>  $data  extra keys the app reads when the push is opened
     * @return array{0: string, 1: string} [status, detail]
     */
    public function send(string $token, string $title, string $body, array $data = []): array
    {
        $message = [
            'token' => $token,
            'notification' => ['title' => $title, 'body' => $body],
            'android' => ['priority' => 'normal', 'notification' => ['channel_id' => 'news']],
            'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
        ];
        if ($data !== []) {
            $message['data'] = array_map('strval', $data);
        }

        $response = Http::withToken($this->token())->timeout(20)
            ->post("https://fcm.googleapis.com/v1/projects/{$this->project}/messages:send", ['message' => $message]);

        if ($response->successful()) {
            return [self::OK, (string) $response->json('name')];
        }
        $code = (string) ($response->json('error.details.0.errorCode') ?? $response->json('error.status'));
        $gone = $response->status() === 404 || $code === 'UNREGISTERED'
            || ($code === 'INVALID_ARGUMENT' && str_contains((string) $response->json('error.message'), 'registration token'));

        return [$gone ? self::GONE : self::FAILED, $code.' '.$response->json('error.message')];
    }

    private function token(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }
        $account = json_decode((string) file_get_contents((string) config('services.fcm.service_account_path')), true);
        if (!isset($account['client_email'], $account['private_key'], $account['project_id'])) {
            throw new RuntimeException('The FCM service account file has no client_email, private_key or project_id.');
        }
        $this->project = (string) config('services.fcm.project') ?: $account['project_id'];

        $assertion = JWT::encode([
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $account['private_key'], 'RS256');

        $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ])->throw();

        return $this->accessToken = (string) $response->json('access_token');
    }
}
