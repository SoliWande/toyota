@props(['breadcrumb'])
<header class="ad-topbar"><p>{{ $breadcrumb }}</p><span class="ad-timezone">{{ \App\Services\CompetitionTime::LABEL }}</span><span class="ad-notification" role="img" aria-label="Thông báo"><x-admin.icon name="bell" :size="18" /></span></header>
