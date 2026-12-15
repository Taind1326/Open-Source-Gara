<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DichVuImageStorage
{
    /** @return array{path: string, cloudId: string|null} */
    public function store(UploadedFile $file): array
    {
        if (! config('services.cloudinary.enabled')) {
            $path = $file->store('dich-vu', 'public');

            if ($path === false) {
                throw ValidationException::withMessages([
                    'HinhAnh' => 'Không lưu được ảnh. Vui lòng thử lại.',
                ]);
            }

            return ['path' => $path, 'cloudId' => null];
        }

        $client = $this->cloudinaryClient();
        $publicId = 'garage-dich-vu-'.Str::uuid();

        try {
            $response = $client
                ->attach('file', $file->getContent(), $file->hashName())
                ->post('upload', ['public_id' => $publicId, 'overwrite' => 'false']);
        } catch (ConnectionException) {
            $this->discard(['path' => '', 'cloudId' => $publicId]);

            throw $this->cloudUploadFailed();
        }

        if (! $response->successful()) {
            Log::warning('Cloudinary từ chối tải ảnh dịch vụ.', ['status' => $response->status()]);

            if ($response->serverError()) {
                $this->discard(['path' => '', 'cloudId' => $publicId]);
            }

            throw $this->cloudUploadFailed();
        }

        $url = $response->json('secure_url');

        // HinhAnh trong database hiện là VARCHAR(255).
        if (! is_string($url) || strlen($url) > 255
            || ! str_starts_with($url, 'https://') || ! filter_var($url, FILTER_VALIDATE_URL)) {
            $this->discard(['path' => '', 'cloudId' => $publicId]);

            throw $this->cloudUploadFailed();
        }

        return ['path' => $url, 'cloudId' => $publicId];
    }

    /** @param array{path: string, cloudId: string|null} $image */
    public function discard(array $image): void
    {
        try {
            if ($image['cloudId'] === null) {
                Storage::disk('public')->delete($image['path']);

                return;
            }

            $response = $this->cloudinaryClient()->asForm()->post('destroy', [
                'public_id' => $image['cloudId'],
            ]);

            if ($response->successful() && in_array($response->json('result'), ['ok', 'not found'], true)) {
                return;
            }
        } catch (Throwable) {
            // Giữ lỗi gốc của thao tác tạo hoặc cập nhật dịch vụ.
        }

        Log::warning('Không dọn được ảnh dịch vụ vừa tải lên.', ['cloud_id' => $image['cloudId']]);
    }

    private function cloudinaryClient(): PendingRequest
    {
        $cloud = config('services.cloudinary.cloud_name');
        $key = config('services.cloudinary.api_key');
        $secret = config('services.cloudinary.api_secret');

        if (blank($cloud) || blank($key) || blank($secret)) {
            throw ValidationException::withMessages([
                'HinhAnh' => 'Máy chủ chưa cấu hình đủ thông tin Cloudinary.',
            ]);
        }

        return Http::baseUrl('https://api.cloudinary.com/v1_1/'.rawurlencode((string) $cloud).'/image')
            ->withBasicAuth((string) $key, (string) $secret)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function cloudUploadFailed(): ValidationException
    {
        return ValidationException::withMessages([
            'HinhAnh' => 'Không tải được ảnh lên Cloudinary. Vui lòng thử lại.',
        ]);
    }
}
