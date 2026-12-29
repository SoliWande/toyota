<?php

namespace App\Services;

use App\Enums\UserRole;
use Illuminate\Http\Request;

final class PublicAnalytics
{
    // Analytics paths are fixed so route parameters, query strings and fragments never enter GA4.
    private const PAGES = [
        'home' => '/',
        'campaign.rules' => '/chuong-trinh/the-le',
        'campaign.privacy' => '/bao-mat-thong-tin',
        'leaderboard' => '/leaderboard',
        'dealers.index' => '/dealers',
        'dealers.competition' => '/dealers/:dealer/profile',
        'awards.index' => '/awards',
        'awards.show' => '/awards/:award',
        'sales.public.show' => '/sales/:profile',
        'login' => '/login',
        'password.request' => '/forgot-password',
        'register' => '/register',
        'account.status' => '/account/status',
        'dealers.profile' => '/:dealer',
        'dealers.registrations.step-two' => '/:dealer/registrations/step-two',
        'dealers.registrations.success' => '/:dealer/registrations/success',
        'dealers.lookup.show' => '/:dealer/registrations/lookup',
        'dealers.lookup.store' => '/:dealer/registrations/lookup',
        'dealers.lookup.supplement' => '/:dealer/registrations/lookup',
        'dealers.lookup.supplemented' => '/:dealer/registrations/lookup/supplemented',
    ];

    public function forPage(Request $request): ?array
    {
        $id = trim((string) config('analytics.ga4_measurement_id'));
        $page = self::PAGES[$request->route()?->getName()] ?? null;

        if (! app()->environment('production') || ! preg_match('/^G-[A-Z0-9]+$/D', $id) || $page === null) {
            return null;
        }

        $host = rtrim($request->getHost(), '.');
        if (! str_contains($host, '.') || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || filter_var($host, FILTER_VALIDATE_IP)
            || preg_match('/\.(localhost|localdomain|local|test|invalid|example|internal|lan|home|home\.arpa)$/iD', $host)) {
            return null;
        }

        if ($request->routeIs('account.status') && ! in_array($request->user()?->role, [UserRole::Sales, UserRole::Dealer], true)) {
            return null;
        }

        $event = null;
        if ($request->routeIs('account.status') && $request->user()->role === UserRole::Sales
            && $request->session()->get('sales_registered') === true) {
            $event = 'sign_up';
        }
        if ($request->routeIs('dealers.registrations.success', 'dealers.profile')
            && $request->session()->has('ga4_customer_registered')
            && $request->session()->get('ga4_customer_registered') === $request->route('slug')) {
            $request->session()->forget('ga4_customer_registered');
            $event = 'generate_lead';
        }

        return [
            'id' => $id,
            'pageLocation' => $request->getSchemeAndHttpHost().$page,
            'pageTitle' => $request->routeIs('dealers.lookup.*') ? 'dealers.lookup' : $request->route()->getName(),
            'successEvent' => $event,
        ];
    }
}
