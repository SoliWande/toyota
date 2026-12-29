@props(['downloadRoute', 'parameters' => [], 'admin' => false])

<details>
    <summary>Khổ in khác</summary>
    <ul role="list" style="list-style: none; padding-inline-start: 0; margin-block: 4px 0;">
        @foreach (app(\App\Services\DealerStandee::class)->sizes() as $size => $paper)
            @continue($size === 'a4')
            @php($label = $paper['label'].' '.$paper['width_mm'].' × '.$paper['height_mm'].' mm')
            <li>
                @if ($paper['ready'])
                    <a href="{{ route($downloadRoute, $parameters + ['size' => $size]) }}"
                        @if ($admin) data-dc-download data-dc-toast="Đang tải {{ $label }} (PDF)" @endif>
                        Tải {{ $label }} (PDF)
                    </a>
                @else
                    {{ $label }} · Chờ cập nhật mẫu
                @endif
            </li>
        @endforeach
    </ul>
</details>
