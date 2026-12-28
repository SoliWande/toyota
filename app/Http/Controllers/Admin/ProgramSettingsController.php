<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProgramSettingsRequest;
use App\Models\ProgramSetting;
use App\Services\CompetitionTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ProgramSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.program-settings.edit', ['settings' => ProgramSetting::current()]);
    }

    public function update(UpdateProgramSettingsRequest $request): RedirectResponse
    {
        $values = $request->validated();
        $date = static function (string $key) use ($values): ?CarbonImmutable {
            if (! isset($values[$key])) {
                return null;
            }

            return CompetitionTime::storage(CarbonImmutable::createFromFormat(
                '!Y-m-d\TH:i', $values[$key], config('app.business_timezone')
            ));
        };

        try {
            ProgramSetting::upsert([[
                'id' => ProgramSetting::ID,
                'starts_at' => $date('starts_at'),
                'ends_at' => $date('ends_at'),
                'prize_details' => $values['prize_details'] ?? null,
                'hotline' => $values['hotline'] ?? null,
            ]], ['id']);
        } catch (QueryException $exception) {
            report($exception);

            return to_route('admin.program-settings.edit')->withInput()
                ->with('program_settings_error', 'Không lưu được cấu hình. Vui lòng thử lại.');
        }

        return to_route('admin.program-settings.edit')
            ->with('program_settings_saved', 'Đã lưu cấu hình chương trình.');
    }
}
