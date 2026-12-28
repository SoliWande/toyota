<?php

// Default group for links without a customer profile.
$officialGroupUrl = 'https://www.facebook.com/groups/376631239337942';
$configuredGroupUrl = trim((string) env('TOYOTA_COMMUNITY_GROUP_URL', $officialGroupUrl));

// Other campaign values remain optional and are not replaced by demo data.
return [
    // Legacy configuration retained for tooling compatibility; call buttons use dealers.phone only.
    'approved_call_phones' => json_decode((string) env('TOYOTA_DEALER_APPROVED_CALL_PHONES', '{}'), true) ?: [],
    // Avatar fallback permission only: stable Dealer slug => its active Manager account ID.
    'manager_contacts' => json_decode((string) env('TOYOTA_DEALER_MANAGER_CONTACTS', '{}'), true) ?: [],
    'receipt_cleanup_enabled' => env('TOYOTA_RECEIPT_CLEANUP_ENABLED', false),
    'group_url' => rtrim($configuredGroupUrl, '/') === $officialGroupUrl ? $configuredGroupUrl : $officialGroupUrl,
    'veloz_group_url' => 'https://web.facebook.com/groups/toyotavnveloz',
    'hilux_group_url' => 'https://web.facebook.com/groups/376631239337942',
    'group_name' => env('TOYOTA_COMMUNITY_GROUP_NAME'),
    'member_count' => env('TOYOTA_COMMUNITY_MEMBER_COUNT'),
    'campaign_start' => env('TOYOTA_COMMUNITY_CAMPAIGN_START'),
    'campaign_end' => env('TOYOTA_COMMUNITY_CAMPAIGN_END'),
    'terms_url' => env('TOYOTA_COMMUNITY_TERMS_URL'),
    'hotline' => env('TOYOTA_COMMUNITY_HOTLINE'),
];
