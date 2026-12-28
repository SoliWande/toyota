<?php

namespace Tests\Feature;

use App\Actions\ReviewAccountRegistration;
use App\Enums\UserStatus;
use App\Mail\StaffAccountApproved;
use App\Models\CustomerSubmission;
use App\Models\Dealer;
use App\Models\ModerationReview;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class StaffRegistrationNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
    }

    private function registration(): array
    {
        return ['name' => 'Nguyễn Minh Anh', 'dealer_id' => Dealer::factory()->create()->id, 'role' => 'sales',
            'phone' => '+84 (901) 234-567', 'email' => 'SALES@example.test',
            'password' => 'synthetic-password', 'password_confirmation' => 'synthetic-password'];
    }

    public function test_registration_shows_success_without_sending_mail_or_requiring_verification(): void
    {
        User::factory()->create(['phone' => '0901234567']);
        $this->post(route('register'), $this->registration())->assertRedirect(route('account.status'));
        $user = User::whereEmail('sales@example.test')->sole();
        $this->assertSame('0901234567', $user->phone);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertNull($user->email_verified_at);
        $this->get(route('account.status'))->assertOk()->assertSee('Đăng ký tài khoản thành công!')
            ->assertSee('Tài khoản của bạn đang chờ Quản lý đại lý hoặc Ban quản trị phê duyệt.')
            ->assertSee('Bạn sẽ nhận được email thông báo ngay khi tài khoản được phê duyệt. Vui lòng không đăng ký lại.')
            ->assertDontSee('Gửi lại email');
        Mail::assertNothingOutgoing();
        Notification::assertNothingSent();
    }

    public function test_duplicate_email_is_read_only_and_only_pending_gets_a_specific_notice(): void
    {
        $data = $this->registration();
        foreach (UserStatus::cases() as $status) {
            $user = User::factory()->create(['status' => $status, 'email' => $status->value.'@example.test']);
            $before = $user->fresh()->getRawOriginal();
            $data['email'] = ' '.strtoupper($user->email).' ';
            $this->postJson(route('register'), $data)->assertUnprocessable()
                ->assertJsonPath('errors.email.0', $status === UserStatus::Pending
                    ? 'Tài khoản này đã được đăng ký và đang chờ phê duyệt. Vui lòng chờ thông báo qua email.'
                    : 'Email này đã được đăng ký.')
                ->assertDontSee($user->name)->assertDontSee($user->dealer->name);
            $this->assertSame($before, $user->fresh()->getRawOriginal());
        }
        $this->assertDatabaseCount('users', count(UserStatus::cases()));
        $this->assertDatabaseCount('moderation_reviews', 0);
        $this->assertGuest();
        Mail::assertNothingOutgoing();
        Notification::assertNothingSent();
    }

    public static function phones(): array
    {
        return [[null, true], ['', true], ['   ', true], ["\u{00a0}", true], ['---', false],
            ['123456789', false], ['+12025550101', false], ['090123456a', false]];
    }

    #[DataProvider('phones')]
    public function test_invalid_registration_phone(mixed $phone, bool $missing): void
    {
        $data = $this->registration();
        $data['phone'] = $phone;
        $this->postJson(route('register'), $data)->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', $missing ? 'Vui lòng nhập số điện thoại.' : 'Số điện thoại không hợp lệ.');
        $this->assertDatabaseCount('users', 0);
    }

    public static function reviewers(): array
    {
        return [['dealer'], ['admin']];
    }

    #[DataProvider('reviewers')]
    public function test_both_approval_routes_send_exactly_one_mail_after_outer_commit(string $role): void
    {
        config(['app.url' => 'https://community.example.test/']);
        $sales = User::factory()->create();
        $actor = $role === 'admin' ? User::factory()->admin()->create()
            : User::factory()->dealer()->create(['dealer_id' => $sales->dealer_id]);
        $url = $role === 'admin' ? route('admin.dealer-registrations.staff', [$sales, 'override'])
            : route('dealer.staff.review', [$sales, 'approve']);
        DB::beginTransaction();
        $this->actingAs($actor)->post($url)->assertRedirect()->assertSessionHasNoErrors();
        Mail::assertNothingOutgoing();
        DB::commit();
        $this->postJson($url)->assertUnprocessable();
        Mail::assertSentCount(1);
        Mail::assertSent(StaffAccountApproved::class, function ($mail) use ($sales) {
            $mail->assertHasSubject('[Toyota Community] Tài khoản của bạn đã được phê duyệt');
            $mail->assertSeeInHtml('Xin chào '.$sales->name.',');
            $mail->assertSeeInHtml('Tài khoản nhân viên bán hàng của bạn tại '.$sales->dealer->name.' đã được phê duyệt thành công.');
            $mail->assertSeeInHtml('Bạn có thể đăng nhập và bắt đầu sử dụng hệ thống Toyota Community.');
            $mail->assertSeeInHtml('Đăng nhập ngay');
            $mail->assertSeeInHtml('href="https://community.example.test/login"', false);
            $mail->assertDontSeeInHtml($sales->password);
            return $mail->hasTo($sales->email);
        });
        $this->assertSame($actor->id, ModerationReview::sole()->reviewed_by);
    }

    public function test_rollback_rejection_manager_approval_and_reactivation_do_not_send_sales_mail(): void
    {
        $review = app(ReviewAccountRegistration::class);
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->dealer()->create(['status' => 'pending']);
        $review->execute($admin, $manager, 'approve');
        $sales = User::factory()->create(['dealer_id' => $manager->dealer_id]);
        DB::beginTransaction();
        $review->execute($admin, $sales, 'override');
        DB::rollBack();
        $this->assertSame(UserStatus::Pending, $sales->fresh()->status);
        $review->execute($manager->fresh(), $sales, 'reject');
        $blocked = User::factory()->create(['dealer_id' => $manager->dealer_id, 'status' => 'blocked']);
        $review->execute($manager->fresh(), $blocked, 'reactivate');
        Mail::assertNothingOutgoing();
    }

    public function test_smtp_failure_preserves_approval_and_logs_only_safe_identifiers(): void
    {
        $sales = User::factory()->create();
        $admin = User::factory()->admin()->create();
        Log::spy();
        Mail::shouldReceive('to')->once()->with($sales->email)->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('private transport details'));
        $this->actingAs($admin)->postJson(route('admin.dealer-registrations.staff', [$sales, 'override']))->assertOk();
        $this->assertSame(UserStatus::Active, $sales->fresh()->status);
        $audit = ModerationReview::sole();
        Log::shouldHaveReceived('error')->once()->with('Staff approval email failed.', [
            'review_id' => $audit->id, 'sales_id' => $sales->id, 'exception_type' => TransportException::class,
        ]);
    }

    public static function profiles(): array
    {
        return array_map(fn ($path) => ['https://'.$path], [
            'www.facebook.com/username', 'facebook.com/username', 'web.facebook.com/username', 'm.facebook.com/username',
            'www.facebook.com/profile.php?id=123456789', 'www.facebook.com/share/xxxxx/',
            'www.facebook.com/username?mibextid=xxxxx', 'www.facebook.com/username/',
        ]);
    }

    #[DataProvider('profiles')]
    public function test_staff_can_save_facebook_profiles_without_http_requests(string $url): void
    {
        Http::fake();
        Storage::fake('submission_evidence');
        $this->actingAs(User::factory()->active()->create())->post(route('sales.submissions.store'), [
            'customer_name' => 'Test', 'facebook_url' => '  '.$url.' ', 'vehicle_model' => 'veloz',
            'first_registration_year' => 2024, 'vehicle_color' => 'Test', 'license_plate' => '51A12345',
            'evidence_image' => UploadedFile::fake()->image('test.jpg'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($url, CustomerSubmission::sole()->facebook_url);
        Http::assertNothingSent();
    }

    public function test_unsafe_facebook_links_have_the_same_error(): void
    {
        Http::fake();
        $this->actingAs(User::factory()->active()->create());
        foreach (['javascript:alert(1)', 'data:text/html,test', 'https://facebook.com.evil.test/name', 'https://facebook.com@evil.test/name'] as $url) {
            $this->postJson(route('sales.submissions.store'), ['facebook_url' => $url])->assertUnprocessable()
                ->assertJsonPath('errors.facebook_url.0', 'Vui lòng nhập đường dẫn trang Facebook cá nhân hợp lệ.');
        }
        Http::assertNothingSent();
    }
}
