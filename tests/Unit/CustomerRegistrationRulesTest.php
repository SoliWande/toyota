<?php

namespace Tests\Unit;

use App\Rules\CustomerFacebookProfile;
use App\Rules\CustomerLicensePlate;
use Illuminate\Contracts\Validation\ValidationRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CustomerRegistrationRulesTest extends TestCase
{
    public static function plates(): iterable
    {
        foreach (['51D-123.45', '30A-123.45', '51D12345', '51d-123.45', '30A-1234', ' 30a1234 ',
            '51k - 987.65', '51LD-123.45', '51X12345'] as $value) {
            yield [$value, true];
        }
        foreach (['51D-xxx.xx', '51D-XXX.XX', '51D-123.XX', '51D-**.***', '51D-12', '123456789',
            'ABC-123.45', 'test', 'xxxxx', '51D-12?45', '51D-123456', '51D--12345', '51D-12.345',
            '51D-12-345', '51D-123.4', '51D-123*45', '51D-12/345', '51D-12345.', '51DX1234', []] as $value) {
            yield [$value, false];
        }
    }

    #[DataProvider('plates')]
    public function test_plate(mixed $value, bool $valid): void
    {
        $this->check(new CustomerLicensePlate, $value, $valid);
    }

    public static function profiles(): iterable
    {
        foreach (['https://www.facebook.com/nguyenvana', 'facebook.com/nguyenvana',
            'https://m.facebook.com/nguyenvana', 'https://web.facebook.com/nguyenvana',
            'https://www.facebook.com/profile.php?id=123456789', 'https://www.facebook.com/nguyenvana?mibextid=xxxxx',
            ' facebook.com/a.b.c.d.e/ ', 'http://facebook.com/user1', 'facebook.com/profile.php?ref=test&id=007',
            'facebook.com/share/A1bC/?mibextid=xxx'] as $value) {
            yield [$value, true];
        }
        foreach (['facebook.com/h', 'facebook.com/abc', 'facebook.com/a.b.c.d', 'facebook.com/',
            'facebook.com/groups/123456', 'facebook.com/reel/123456', 'facebook.com/profile.php?id=abc',
            'facebook.com.fake.com/username', 'google.com/username', 'javascript:alert(1)', 'data:text/html,profile',
            'https://evil.test@facebook.com/username', 'ftp://facebook.com/username', 'mbasic.facebook.com/username',
            'mobile.facebook.com/username', 'facebook.com/profile.php?id=0', 'facebook.com/profile.php?id=1&id=2',
            'facebook.com/share/p/abc', 'facebook.com/videos', 'facebook.com/marketplace', 'facebook.com/settings',
            'facebook.com/messages', 'facebook.com/username/posts/12345', 'facebook.com/username.php',
            'facebook.com//username', 'facebook.com/username/../other', 'facebook.com:443/username', []] as $value) {
            yield [$value, false];
        }
    }

    #[DataProvider('profiles')]
    public function test_profile(mixed $value, bool $valid): void
    {
        $this->check(new CustomerFacebookProfile, $value, $valid);
    }

    private function check(ValidationRule $rule, mixed $value, bool $valid): void
    {
        $errors = [];
        $rule->validate('field', $value, function ($message) use (&$errors) {
            $errors[] = $message;
        });
        $this->assertSame($valid ? [] : [$rule::MESSAGE], $errors);
    }
}
