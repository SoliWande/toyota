<?php

namespace Tests\Unit;

use App\Services\FacebookUrlNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FacebookProfileUrlTest extends TestCase
{
    #[DataProvider('validProfiles')]
    public function test_profile_normalization(string $url, string $expected): void
    {
        $normalizer = new FacebookUrlNormalizer;
        $this->assertSame($expected, $normalizer->normalize($url));
        $this->assertSame($expected, $normalizer->normalize($expected));
    }

    public static function validProfiles(): array
    {
        return [
            ['https://www.facebook.com/share/1KD64WXaP1/', 'https://www.facebook.com/share/1KD64WXaP1/'],
            ['https://m.facebook.com/share/aBc9?mibextid=test', 'https://www.facebook.com/share/aBc9/'],
            ['facebook.com/Alice.Example', 'https://www.facebook.com/alice.example'],
            ['http://m.facebook.com/Alice.Example/?ref=share#about', 'https://www.facebook.com/alice.example'],
            [' https://FACEBOOK.com/Alice.Example ', 'https://www.facebook.com/alice.example'],
            ['https://mbasic.facebook.com/profile.php?ref=share&id=00123456', 'https://www.facebook.com/profile.php?id=123456'],
            ['https://web.facebook.com/profile.php?id=123456&ref=share#about', 'https://www.facebook.com/profile.php?id=123456'],
            ['https://mobile.facebook.com/Alice.Example/?utm_source=test', 'https://www.facebook.com/alice.example'],
            ['https://www.facebook.com/123456', 'https://www.facebook.com/123456'],
        ];
    }

    #[DataProvider('invalidProfiles')]
    public function test_invalid_or_ambiguous_urls_are_rejected(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new FacebookUrlNormalizer)->normalize($url);
    }

    public static function invalidProfiles(): array
    {
        return array_map(fn ($url) => [$url], [
            'https://facebook.com.evil.test/alice',
            'https://evil.test/?url=https://facebook.com/alice',
            'javascript:alert(1)',
            'https://user:pass@facebook.com/alice',
            'https://facebook.com:443/alice',
            'https://www.facebook.com/groups/toyota',
            'https://www.facebook.com/share/',
            'https://www.facebook.com/share/p/abc',
            'https://www.facebook.com/share/r/abc',
            'https://www.facebook.com/share/a%2Fb',
            'https://www.facebook.com/share/'.str_repeat('a', 224),
            'https://www.facebook.com/alice/photos',
            'https://www.facebook.com/profile.php',
            'https://www.facebook.com/profile.php?id=0',
            'https://www.facebook.com/profile.php?id=123&id=456',
            'https://www.facebook.com/profile.php?id[]=123',
            'https://www.facebook.com/profile.php?id=notnumeric',
            'https://www.facebook.com/',
            'ftp://facebook.com/alice',
            '//facebook.com/alice',
            'https://www.facebook.com/profile.php?id=123&%69d=456',
            'https://www.facebook.com/profile.php?id=123&id%5B%5D=456',
            'https://www.facebook.com/alice%2Fphotos',
            'https://www.facebook.com/'.str_repeat('a', 101),
            'https://www.facebook.com/alice?tracking='.str_repeat('a', 2048),
        ]);
    }
}
