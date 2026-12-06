<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PushSubscriptionRepository;
use RuntimeException;

/**
 * Pure-PHP Web Push (RFC 8291 aes128gcm + RFC 8292 VAPID ES256) sender.
 * Zero external Composer dependencies required.
 */
final class WebPushService
{
    private ?array $vapidKeys = null;

    public function __construct(
        private readonly PushSubscriptionRepository $subscriptions,
        private readonly ?string $storageDir = null
    ) {
    }

    public function getPublicKey(): string
    {
        $keys = $this->loadOrCreateVapidKeys();
        return $keys['public_key'];
    }

    /**
     * Send a push notification to all active subscriptions for a company (or specific user).
     *
     * @return array{sent:int, failed:int, deactivated:int}
     */
    public function sendToTarget(int $companyId, ?int $userId, string $title, string $body, string $url = '/notifications'): array
    {
        $subs = $this->subscriptions->listActiveForTarget($companyId, $userId);
        if ($subs === []) {
            return ['sent' => 0, 'failed' => 0, 'deactivated' => 0];
        }

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'timestamp' => time(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return ['sent' => 0, 'failed' => count($subs), 'deactivated' => 0];
        }

        $sent = 0;
        $failed = 0;
        $deactivated = 0;

        foreach ($subs as $sub) {
            $status = $this->sendSingle(
                (string) $sub['endpoint'],
                (string) $sub['p256dh_key'],
                (string) $sub['auth_token'],
                $payload
            );

            if ($status >= 200 && $status < 300) {
                $sent++;
                $this->subscriptions->touchLastUsed((int) $sub['id']);
            } elseif ($status === 404 || $status === 410) {
                $deactivated++;
                $this->subscriptions->deactivateById((int) $sub['id']);
            } else {
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'deactivated' => $deactivated];
    }

    public function sendSingle(string $endpoint, string $p256dhB64, string $authB64, string $payload): int
    {
        if (!extension_loaded('openssl') || !extension_loaded('curl')) {
            return 0;
        }

        $keys = $this->loadOrCreateVapidKeys();
        $userPubRaw = self::base64UrlDecode($p256dhB64);
        $authSecret = self::base64UrlDecode($authB64);

        if (strlen($userPubRaw) !== 65 || strlen($authSecret) < 16) {
            return 400;
        }

        $encryptedBody = $this->encryptPayload($payload, $userPubRaw, $authSecret);
        $jwt = $this->createVapidJwt($endpoint, $keys);

        $ch = curl_init($endpoint);
        if ($ch === false) {
            return 0;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $encryptedBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/octet-stream',
                'Content-Encoding: aes128gcm',
                'TTL: 86400',
                'Authorization: vapid t=' . $jwt . ', k=' . $keys['public_key'],
            ],
        ]);

        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode;
    }

    private function encryptPayload(string $payload, string $userPubRaw, string $authSecret): string
    {
        $localKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if ($localKey === false) {
            throw new RuntimeException('Failed to generate ephemeral EC key.');
        }

        $localDetails = openssl_pkey_get_details($localKey);
        if ($localDetails === false || !isset($localDetails['ec']['x'], $localDetails['ec']['y'])) {
            throw new RuntimeException('Failed to read ephemeral EC key details.');
        }

        $localPubRaw = "\x04"
            . str_pad($localDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            . str_pad($localDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        $userPubPem = self::ecPublicKeyRawToPem($userPubRaw);
        $userPubKey = openssl_pkey_get_public($userPubPem);
        if ($userPubKey === false) {
            throw new RuntimeException('Invalid subscriber p256dh public key.');
        }

        $sharedSecret = openssl_pkey_derive($userPubKey, $localKey, 32);
        if ($sharedSecret === false) {
            throw new RuntimeException('ECDH key derivation failed.');
        }

        $salt = random_bytes(16);

        // RFC 8291 Section 3.3 / 3.4
        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00" . $userPubRaw . $localPubRaw;
        $ikm = hash_hmac('sha256', $keyInfo . "\x01", $prkKey, true);

        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        $tag = '';
        $ciphertext = openssl_encrypt(
            $payload . "\x02",
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );

        if ($ciphertext === false) {
            throw new RuntimeException('AES-128-GCM encryption failed.');
        }

        // aes128gcm header: salt (16) + rs (4, 4096) + idlen (1, 65) + keyid (65)
        return $salt . pack('N', 4096) . chr(65) . $localPubRaw . $ciphertext . $tag;
    }

    private function createVapidJwt(string $endpoint, array $keys): string
    {
        $parts = parse_url($endpoint);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $aud = $scheme . '://' . $host . $port;

        $header = self::base64UrlEncode((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::base64UrlEncode((string) json_encode([
            'aud' => $aud,
            'exp' => time() + 43200,
            'sub' => $keys['subject'],
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header . '.' . $claims;
        $privPem = self::ecPrivateKeyRawToPem(
            self::base64UrlDecode($keys['private_key']),
            self::base64UrlDecode($keys['public_key'])
        );

        $derSig = '';
        if (!openssl_sign($signingInput, $derSig, $privPem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Failed to sign VAPID JWT.');
        }

        $rawSig = self::derToRawSignature($derSig);
        return $signingInput . '.' . self::base64UrlEncode($rawSig);
    }

    /**
     * @return array{public_key:string, private_key:string, subject:string}
     */
    private function loadOrCreateVapidKeys(): array
    {
        if ($this->vapidKeys !== null) {
            return $this->vapidKeys;
        }

        $envPub = getenv('VAPID_PUBLIC_KEY') ?: ($_ENV['VAPID_PUBLIC_KEY'] ?? '');
        $envPriv = getenv('VAPID_PRIVATE_KEY') ?: ($_ENV['VAPID_PRIVATE_KEY'] ?? '');
        $envSub = getenv('VAPID_SUBJECT') ?: ($_ENV['VAPID_SUBJECT'] ?? 'mailto:admin@sbmstone.local');

        if ($envPub !== '' && $envPriv !== '') {
            $this->vapidKeys = [
                'public_key' => $envPub,
                'private_key' => $envPriv,
                'subject' => $envSub,
            ];
            return $this->vapidKeys;
        }

        $dir = $this->storageDir ?? (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $file = $dir . DIRECTORY_SEPARATOR . 'vapid_keys.json';

        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded) && !empty($decoded['public_key']) && !empty($decoded['private_key'])) {
                $this->vapidKeys = [
                    'public_key' => (string) $decoded['public_key'],
                    'private_key' => (string) $decoded['private_key'],
                    'subject' => (string) ($decoded['subject'] ?? $envSub),
                ];
                return $this->vapidKeys;
            }
        }

        $res = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if ($res === false) {
            throw new RuntimeException('Unable to generate VAPID EC keypair.');
        }

        $details = openssl_pkey_get_details($res);
        if ($details === false || !isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            throw new RuntimeException('Unable to extract VAPID EC keypair details.');
        }

        $pubRaw = "\x04"
            . str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            . str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $privRaw = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

        $this->vapidKeys = [
            'public_key' => self::base64UrlEncode($pubRaw),
            'private_key' => self::base64UrlEncode($privRaw),
            'subject' => $envSub,
        ];

        @file_put_contents($file, json_encode($this->vapidKeys, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return $this->vapidKeys;
    }

    private static function ecPublicKeyRawToPem(string $raw65): string
    {
        // ASN.1 SubjectPublicKeyInfo header for prime256v1 (secp256r1)
        $der = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00" . $raw65;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function ecPrivateKeyRawToPem(string $priv32, string $pub65): string
    {
        // SEC1 ECPrivateKey for prime256v1
        $der = "\x30\x77\x02\x01\x01\x04\x20" . $priv32
            . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"
            . "\xa1\x44\x03\x42\x00" . $pub65;
        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    private static function derToRawSignature(string $der): string
    {
        $offset = 2;
        if (ord($der[1]) & 0x80) {
            $offset += ord($der[1]) & 0x7f;
        }
        $rLen = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLen);
        $offset += 2 + $rLen;
        $sLen = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
        return substr($r, -32) . substr($s, -32);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }
}
