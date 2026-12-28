@props(['award'])
Tháng {{ \App\Services\CompetitionTime::local($award->period_start)->format('n/Y') }}
