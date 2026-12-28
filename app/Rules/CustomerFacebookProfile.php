<?php

namespace App\Rules;

use App\Services\FacebookUrlNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

final class CustomerFacebookProfile implements ValidationRule
{
    public const MESSAGE = 'Vui lòng nhập đường dẫn trang Facebook cá nhân hợp lệ.';

    private const HOSTS = ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com'];

    public static function withScheme(string $value): string
    {
        $value = trim($value);

        return preg_match('~^https?://~i', $value) ? $value : 'https://'.$value;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = is_string($value) ? self::withScheme($value) : '';
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        if (! in_array($host, self::HOSTS, true) || str_contains($path, '//')
            || ! str_starts_with(strtolower($url), strtolower($parts['scheme']).'://'.$host.'/')) {
            $fail(self::MESSAGE);
            return;
        }

        try {
            // Reuse the identity rules without tightening reads of historical records.
            (new FacebookUrlNormalizer)->normalize($url);
        } catch (InvalidArgumentException) {
            $fail(self::MESSAGE);
            return;
        }

        $name = strtolower(trim($path, '/'));
        if ($name === 'profile.php' || str_starts_with($name, 'share/')) {
            return;
        }

        if (strlen(str_replace('.', '', $name)) < 5 || str_ends_with($name, '.php')
            || str_ends_with($name, '.') || str_contains($name, '..')
            || in_array($name, ['posts', 'video', 'friends', 'messages', 'notifications', 'bookmarks',
                'saved', 'groups', 'pages', 'business', 'privacy', 'policies', 'terms', 'about', 'public',
                'recover', 'signup', 'logout', 'dialog', 'share', 'sharer', 'permalink', 'directory'], true)) {
            $fail(self::MESSAGE);
        }
    }
}
