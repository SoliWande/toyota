@props(['program'])
@php
    $questions = array_filter(require resource_path('content/competition-faq.php'), fn ($item) => $item[1] !== null);
    $columns = array_chunk($questions, (int) ceil(count($questions) / 2), true);
@endphp
<section id="the-le" class="wc-container wc-section wc-rules" aria-labelledby="rules-heading">
    <div class="wc-rules-heading"><x-competition.heading eyebrow="MINH BẠCH & CÔNG BẰNG" id="rules-heading">Thể lệ chương trình</x-competition.heading><a href="{{ route('campaign.rules') }}">Xem thể lệ đầy đủ <span aria-hidden="true">→</span></a></div>
    <div class="wc-rules-columns">
        @foreach ($columns as $column)
            <div class="wc-accordion">
                @foreach ($column as $key => [$question, $answer])
                    <details><summary>{{ $question }}<span class="wc-accordion-toggle"><x-competition.icon name="plus" :size="16" /></span></summary><div class="wc-accordion-answer"><p>{{ $answer }}</p>@if ($key === 'prize')<a href="{{ route('awards.index') }}">Xem lịch sử vinh danh</a>@elseif ($key === 'support')<a href="{{ route('dealers.index') }}">Đại lý tham gia</a>@endif</div></details>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
