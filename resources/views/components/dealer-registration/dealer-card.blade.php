@props(['dealer', 'compact' => false, 'label' => null, 'photoUrl' => null])
@php($callPhones = app(\App\Services\DealerCallPhone::class)->allForDealer($dealer))
@if (! $compact)
    @php($contactPhoto = app(\App\Services\DealerIntroductionContact::class)->photoFor($dealer))
    @php($photoUrl = ($contactPhoto['manager'] ?? false) ? route('dealers.photo', $dealer->id) : $photoUrl)
@endif
<section class="dr-dealer-card {{ $compact ? 'dr-dealer-compact' : 'dr-referring-dealer' }}" aria-label="Đại lý giới thiệu">
    <span class="dr-dealer-symbol">
        @if ($compact)<x-dealer-registration.icon name="dealer" :size="22" />@else<img class="dr-icon" src="{{ asset('dealer-registration/referring-dealer-store.png') }}" width="28" height="28" alt="">@endif
        @if (! $compact && $photoUrl)<img class="dr-dealer-photo" src="{{ $photoUrl }}" alt="" width="64" height="64" loading="lazy" data-fallback-image>@endif
    </span>
    <div class="dr-dealer-copy"><small>
        @if ($compact)
            {{ $label ?? 'ĐẠI LÝ GIỚI THIỆU' }}
        @else
            <span class="dr-referring-desktop-label">ĐẠI LÝ GIỚI THIỆU</span><span class="dr-referring-mobile-label">Đăng ký qua đại lý</span>
        @endif
    </small><h2>{{ $dealer->name }}</h2>
        @if (! $compact)<div class="dr-dealer-meta">
            @if ($dealer->address)<span><img class="dr-icon" src="{{ asset('dealer-registration/referring-dealer-location.png') }}" width="16" height="16" alt="">{{ $dealer->address }}</span>@endif
            @if (filled($dealer->province))<span>{{ $dealer->province }}</span>@endif
            @if ($dealer->opening_hours)<span><img class="dr-icon" src="{{ asset('dealer-registration/referring-dealer-clock.png') }}" width="16" height="16" alt="">{{ $dealer->opening_hours }}</span>@endif
        </div>@endif
        @if ($compact && filled($dealer->province))<p class="dr-dealer-meta">{{ $dealer->province }}</p>@endif
    </div>
    @if ($callPhones)<div class="dr-dealer-calls">@foreach ($callPhones as $callPhone)<a class="dr-button dr-button-muted dr-dealer-call" href="tel:{{ $callPhone }}" aria-label="Gọi đại lý {{ $callPhone }}">@if ($compact)<x-dealer-registration.icon name="phone" :size="18" />@else<img class="dr-icon" src="{{ asset('dealer-registration/referring-dealer-phone.png') }}" width="18" height="18" alt="">@endif<span>Gọi đại lý {{ $callPhone }}</span></a>@endforeach</div>@endif
</section>
