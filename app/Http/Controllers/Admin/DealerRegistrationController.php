<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewAccountRegistration;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewDealerRegistrationRequest;
use App\Http\Requests\Admin\StaffApprovalRequest;
use App\Models\User;
use App\Notifications\StaffApprovalReminder;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class DealerRegistrationController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('reviewDealerRegistrations', User::class);

        $tab = $request->validate(['tab' => ['nullable', 'in:pending,overdue']])['tab'] ?? 'pending';
        $now = CarbonImmutable::now(config('app.timezone'));
        $manager = fn ($query) => $query->where('status', UserStatus::Active->value);
        $pending = User::where('role', UserRole::Dealer->value)->where('status', UserStatus::Pending->value);
        // Same operational clock as C01: latest account resubmission, falling back to initial registration.
        $waitingSince = "COALESCE((SELECT MAX(reviewed_at) FROM moderation_reviews WHERE sales_id = users.id AND customer_submission_id IS NULL AND to_status = 'pending'), users.created_at)";
        $pendingSales = User::where('role', UserRole::Sales->value)->where('status', UserStatus::Pending->value)
            ->select(['id', 'name', 'dealer_id', 'role', 'status'])->selectRaw($waitingSince.' AS waiting_since')
            ->with(['dealer.manager' => $manager])->orderBy('waiting_since')->orderBy('id')->get();
        foreach ($pendingSales as $sales) {
            $sales->waiting_days = (int) CarbonImmutable::parse($sales->waiting_since, config('app.timezone'))->diffInDays($now);
        }

        return view('admin.dealer-registrations', [
            'tab' => $tab,
            'pendingCount' => (clone $pending)->count(),
            // Repeat the designed card for every pending account; no invented pagination controls.
            'accounts' => $tab === 'pending' ? $pending->with(['dealer.manager' => $manager])->orderBy('id')->get() : collect(),
            'pendingSales' => $pendingSales,
        ]);
    }

    public function staff(StaffApprovalRequest $request, User $account, string $action, ReviewAccountRegistration $review): JsonResponse|RedirectResponse
    {
        if ($action === 'override') {
            $review->execute($request->user(), $account, 'override');
            $message = 'Đã duyệt thay cho '.$account->name.'.';
        } else {
            if (! $request->user()->can('remindStaffManager', $account)) {
                throw ValidationException::withMessages(['action' => 'Không còn yêu cầu chờ duyệt hoặc chưa có quản lý hợp lệ.']);
            }
            try {
                $account->dealer->manager->notify(new StaffApprovalReminder);
            } catch (TransportExceptionInterface|\InvalidArgumentException $error) {
                throw ValidationException::withMessages(['action' => 'Không thể gửi email nhắc quản lý. Vui lòng thử lại sau.']);
            }
            $message = 'Đã chuyển yêu cầu nhắc quản lý đến hệ thống gửi thư.';
        }

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('success', $message);
    }

    public function review(ReviewDealerRegistrationRequest $request, User $account, string $action, ReviewAccountRegistration $review): JsonResponse|RedirectResponse
    {
        // This adapter is only used by the Admin route. The shared Sales/Manager controller is unchanged.
        $this->authorize('reviewDealerRegistrations', User::class);
        abort_unless($account->role === UserRole::Dealer, 403);
        $review->execute($request->user(), $account, $action, $request->validated());
        if ($request->expectsJson()) {
            return response()->json(['message' => $action === 'approve'
                ? 'Đã duyệt '.$account->name.' làm quản lý '.$account->dealer->name : null]);
        }

        return back()->with('success', 'Đã cập nhật trạng thái tài khoản.');
    }
}
