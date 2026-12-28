<?php

namespace App\Services;

use App\Models\Dealer;
use Illuminate\Support\Facades\Storage;

final class DealerSharingMetadata
{
    public const DEFAULT_IMAGE = 'competition/hero-desktop.png';

    public function __construct(private DealerProfile $profile) {}

    public function forDealer(Dealer $dealer): array
    {
        $image = $this->imageFor($dealer);
        $location = filled($dealer->province) ? ' ('.$dealer->province.')' : '';

        return [
            'title' => $dealer->name.' – Cộng đồng Toyota Veloz & Hilux',
            'description' => 'Tham gia cộng đồng Toyota, đăng ký thông tin và kết nối cùng đại lý '.$dealer->name.$location.'.',
            'type' => 'website',
            'site_name' => 'Cộng đồng Toyota Veloz & Hilux',
            'locale' => 'vi_VN',
            'url' => $this->profile->url($dealer),
            'image' => $image['url'],
            'image:secure_url' => str_starts_with($image['url'], 'https://') ? $image['url'] : null,
            'image:width' => $image['width'],
            'image:height' => $image['height'],
        ];
    }

    /** @return array{url: string, width: ?int, height: ?int} */
    public function imageFor(?Dealer $dealer): array
    {
        $photo = $dealer === null ? null : $this->photo($dealer);
        $path = $photo ? route('dealers.share-image', [
            'dealer' => $dealer->id,
            // New uploads have unique filenames. Change the URL without exposing the filename.
            'v' => hash('sha256', $dealer->photo_path),
        ], absolute: false) : '/'.self::DEFAULT_IMAGE;
        $dimensions = $photo ?? $this->readImage(public_path(self::DEFAULT_IMAGE));

        return [
            'url' => $this->profile->baseUrl().$path,
            'width' => $dimensions['width'] ?? null,
            'height' => $dimensions['height'] ?? null,
        ];
    }

    /** @return array{path: string, width: int, height: int, mime: string}|null */
    public function photo(Dealer $dealer): ?array
    {
        $name = $dealer->photo_path;
        if (! is_string($name) || $name === '' || strpbrk($name, "/\\\0") !== false) {
            return null;
        }

        return $this->readImage(Storage::disk('dealer_photos')->path($name));
    }

    private function readImage(string $path): ?array
    {
        $size = is_file($path) ? @getimagesize($path) : false;
        if (! $size || $size[0] < 1 || $size[1] < 1 || ! in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return ['path' => $path, 'width' => $size[0], 'height' => $size[1], 'mime' => $size['mime']];
    }
}
