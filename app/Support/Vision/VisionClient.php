<?php

namespace App\Support\Vision;

use App\Models\PlatformAiSetting;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;

class VisionClient
{
    public const MAX_BYTES = 4 * 1024 * 1024;

    public const DIMENSIONS = 512;

    public static function validUrl(string $url): bool
    {
        return (bool) preg_match('~\Ahttps://[a-z0-9]+\.lambda-url\.[a-z0-9-]+\.on\.aws/?\z~D', $url);
    }

    public static function configured(PlatformAiSetting $settings): bool
    {
        return static::validUrl((string) $settings->vision_url)
            && is_string($settings->vision_token)
            && (bool) preg_match('/\A[\x21-\x7E]{16,512}\z/D', $settings->vision_token)
            && filled($settings->vision_model);
    }

    public static function tenantAllowed(int $tenantId): bool
    {
        $tenant = Tenant::find($tenantId);

        return $tenant && $tenant->isActive() && $tenant->telegram_enabled && $tenant->ai_enabled;
    }

    public static function available(int $tenantId): bool
    {
        $settings = PlatformAiSetting::current();

        return static::tenantAllowed($tenantId) && $settings->vision_enabled && static::configured($settings);
    }

    public function health(PlatformAiSetting $settings): string
    {
        $data = $this->request($settings);
        if (($data['ok'] ?? null) !== true || ($data['model'] ?? null) !== $settings->vision_model) {
            throw new VisionException(__('Lambda returned an unexpected model or response.'));
        }

        return $data['model'];
    }

    public function embed(string $bytes, string $mime, PlatformAiSetting $settings): array
    {
        if (! $settings->vision_enabled) {
            throw new VisionException(__('Photo search is switched off.'));
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || strlen($bytes) > self::MAX_BYTES || ! in_array($mime, ['image/jpeg', 'image/png'], true)
            || ($info['mime'] ?? null) !== $mime || min($info[0], $info[1]) < 32 || max($info[0], $info[1]) > 8000) {
            throw new VisionException(__('Use a JPEG or PNG photo up to 4 MB and 8000 pixels.'));
        }
        $data = $this->request($settings, $bytes, $mime);
        $vector = $data['vector'] ?? null;
        if (($data['model'] ?? null) !== $settings->vision_model || ($data['dim'] ?? null) !== self::DIMENSIONS
            || ! is_array($vector) || ! array_is_list($vector) || count($vector) !== self::DIMENSIONS
            || ! is_bool($data['blurry'] ?? null) || ! is_bool($data['too_dark'] ?? null)) {
            throw new VisionException(__('Lambda returned an unexpected model or response.'));
        }
        $norm = 0.0;
        foreach ($vector as $value) {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || abs($value) > 1.01) {
                throw new VisionException(__('Lambda returned an unexpected model or response.'));
            }
            $norm += $value * $value;
        }
        if ($norm < 0.000001 || abs(sqrt($norm) - 1) > 0.05) {
            throw new VisionException(__('Lambda returned an unexpected model or response.'));
        }
        $quality = ['blurry' => $data['blurry'], 'too_dark' => $data['too_dark']];
        foreach (['sharpness', 'brightness', 'ms'] as $field) {
            $value = $data[$field] ?? null;
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || $value < 0) {
                throw new VisionException(__('Lambda returned an unexpected model or response.'));
            }
            $quality[$field] = $value;
        }

        return ['model' => $data['model'], 'vector' => $vector, 'quality' => $quality];
    }

    private function request(PlatformAiSetting $settings, ?string $bytes = null, ?string $mime = null): array
    {
        if (! static::configured($settings)) {
            throw new VisionException(__('Save a valid Lambda URL and token first.'));
        }
        try {
            $http = Http::acceptJson()->connectTimeout(5)->timeout(75)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders(['X-Vision-Token' => $settings->vision_token]);
            $response = $bytes === null ? $http->get($settings->vision_url)
                : $http->withBody($bytes, $mime)->post($settings->vision_url);
            if (! $response->successful() || strlen($response->body()) > 65536) {
                throw new \RuntimeException;
            }
            $data = $response->json();
            if (! is_array($data)) {
                throw new \RuntimeException;
            }
        } catch (\Throwable) {
            throw new VisionException(__('Lambda connection failed. Check its URL, token and CloudWatch logs.'));
        }

        return $data;
    }
}
