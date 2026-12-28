@props(['award'])
{{ $award->period_type->label() }} {{ $award->period_type === \App\Enums\AwardPeriod::Monthly ? \App\Services\CompetitionTime::local($award->period_start)->format('n/Y') : \App\Services\CompetitionTime::local($award->period_start)->format('d/m/Y').' – '.\App\Services\CompetitionTime::local($award->period_end)->subDay()->format('d/m/Y') }}
