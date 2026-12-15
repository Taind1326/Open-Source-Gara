<?php

namespace Tests\Feature;

use App\Models\DichVu;
use App\Services\DichVuImageStorage;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GarageServiceImageTest extends TestCase
{
    public function test_cloudinary_upload_returns_a_url_that_the_model_can_render(): void
    {
        $this->configureCloudinary();
        $url = 'https://res.cloudinary.com/garage-test/image/upload/v1/service.png';
        Http::preventStrayRequests();
        Http::fake([
            'https://api.cloudinary.com/v1_1/garage-test/image/upload' => Http::response(['secure_url' => $url]),
        ]);

        $image = app(DichVuImageStorage::class)->store($this->imageFile());

        $this->assertSame($url, $image['path']);
        $this->assertSame($url, (new DichVu(['HinhAnh' => $image['path']]))->imageUrl());
        Http::assertSent(fn (Request $request): bool => $request->hasFile('file')
            && str_contains($request->body(), $image['cloudId'])
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-key:test-secret')));
    }

    public function test_discard_uses_the_cloudinary_public_id(): void
    {
        $this->configureCloudinary();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.cloudinary.com/v1_1/garage-test/image/destroy' => Http::response(['result' => 'ok']),
        ]);

        app(DichVuImageStorage::class)->discard(['path' => '', 'cloudId' => 'garage-image-for-rollback']);

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/destroy')
            && $request['public_id'] === 'garage-image-for-rollback');
    }

    public function test_a_failed_upload_is_reported_on_the_image_field(): void
    {
        $this->configureCloudinary();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.cloudinary.com/v1_1/garage-test/image/upload' => Http::response(['error' => 'Unavailable'], 401),
        ]);

        try {
            app(DichVuImageStorage::class)->store($this->imageFile());
            $this->fail('Expected validation to fail on the image field.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('HinhAnh', $exception->errors());
        }

        Http::assertSentCount(1);
    }

    public function test_local_images_are_still_stored_and_rendered_when_cloudinary_is_disabled(): void
    {
        config(['services.cloudinary.enabled' => false]);
        Storage::fake('public');
        Http::preventStrayRequests();

        $image = app(DichVuImageStorage::class)->store($this->imageFile());

        $this->assertNull($image['cloudId']);
        Storage::disk('public')->assertExists($image['path']);
        $this->assertSame(asset('storage/'.$image['path']), (new DichVu(['HinhAnh' => $image['path']]))->imageUrl());
        $this->assertNull((new DichVu)->imageUrl());
        Http::assertNothingSent();
    }

    private function configureCloudinary(): void
    {
        config(['services.cloudinary' => [
            'enabled' => true,
            'cloud_name' => 'garage-test',
            'api_key' => 'test-key',
            'api_secret' => 'test-secret',
        ]]);
    }

    private function imageFile(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'service.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j2VQAAAAASUVORK5CYII=')
        );
    }
}
