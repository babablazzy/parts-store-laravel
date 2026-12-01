<?php

namespace Tests\Feature;

use App\Contracts\MediaStorage;
use App\Models\ProductImage;
use App\Services\Media\CloudinaryMediaStorage;
use App\Services\Media\LocalMediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTestImages;
use Tests\TestCase;

class CloudinaryMediaStorageTest extends TestCase
{
    use CreatesTestImages, RefreshDatabase;

    private function configureCloudinary(): void
    {
        config(['services.cloudinary' => ['cloud_name' => 'demo-cloud', 'api_key' => 'key-123', 'api_secret' => 'secret-xyz', 'folder' => 'store']]);
    }

    public function test_local_storage_is_used_when_cloudinary_is_not_configured(): void
    {
        config(['services.cloudinary.cloud_name' => null]);

        $this->assertInstanceOf(LocalMediaStorage::class, app(MediaStorage::class));
    }

    public function test_uploads_are_signed_on_the_server_and_metadata_is_returned(): void
    {
        $this->configureCloudinary();
        Http::fake(['api.cloudinary.com/*' => Http::response([
            'public_id' => 'store/products/abc', 'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1/store/products/abc.png',
            'resource_type' => 'image', 'width' => 300, 'height' => 300, 'format' => 'png', 'bytes' => 1234,
        ])]);

        $storage = app(MediaStorage::class);
        $media = $storage->store($this->pngUpload(), 'products');

        $this->assertInstanceOf(CloudinaryMediaStorage::class, $storage);
        $this->assertSame('cloudinary', $media->disk);
        $this->assertSame('store/products/abc', $media->publicId);
        $this->assertSame(300, $media->width);

        Http::assertSent(function (Request $request): bool {
            $body = $request->body();

            return $request->url() === 'https://api.cloudinary.com/v1_1/demo-cloud/image/upload'
                && str_contains($body, 'key-123')
                && ! str_contains($body, 'secret-xyz');
        });
    }

    public function test_deletion_sends_a_signed_destroy_request(): void
    {
        $this->configureCloudinary();
        Http::fake(['api.cloudinary.com/*' => Http::response(['result' => 'ok'])]);

        app(MediaStorage::class)->delete('store/products/abc');

        Http::assertSent(function (Request $request): bool {
            $timestamp = $request['timestamp'];

            return $request->url() === 'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy'
                && $request['public_id'] === 'store/products/abc'
                && $request['signature'] === sha1("public_id=store/products/abc&timestamp={$timestamp}secret-xyz");
        });
    }

    public function test_cloudinary_images_are_delivered_with_transformations(): void
    {
        $this->configureCloudinary();
        $image = new ProductImage(['disk' => 'cloudinary', 'cloudinary_public_id' => 'store/products/abc', 'url' => 'https://example.test/x.png']);

        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/c_limit,w_480,f_auto,q_auto/store/products/abc', $image->src('card'));
        $this->assertStringContainsString('w_160', $image->srcset());
    }
}
