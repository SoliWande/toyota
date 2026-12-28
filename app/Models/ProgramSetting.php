<?php

namespace App\Models;

use App\Services\CompetitionTime;
use Illuminate\Database\Eloquent\Model;

class ProgramSetting extends Model
{
    public const ID = 1;

    protected $casts = [
        'starts_at' => 'immutable_datetime',
        'ends_at' => 'immutable_datetime',
    ];

    public static function current(): self
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, self::find(self::ID) ?? new self);
        }

        return $attributes->get(self::class);
    }

    public function displayPeriod(): ?string
    {
        $start = $this->starts_at ? CompetitionTime::local($this->starts_at)->format('d/m/Y H:i') : null;
        $end = $this->ends_at ? CompetitionTime::local($this->ends_at)->format('d/m/Y H:i') : null;

        return match (true) {
            $start !== null && $end !== null => $start.' – '.$end,
            $start !== null => 'Bắt đầu '.$start,
            $end !== null => 'Kết thúc '.$end,
            default => null,
        };
    }
}
