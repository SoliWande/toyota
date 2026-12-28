<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DealerSlugs;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PrivacyPolicyPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_open_the_public_page_directly(): void
    {
        $this->assertSame('/bao-mat-thong-tin', route('campaign.privacy', absolute: false));
        $this->assertContains('bao-mat-thong-tin', DealerSlugs::RESERVED);
        $this->get('/bao-mat-thong-tin')->assertOk()->assertViewIs('campaign.privacy')
            ->assertSee('<link rel="canonical" href="'.route('campaign.privacy').'">', false)
            ->assertSee('<h1 id="privacy-title">Bảo mật thông tin</h1>', false)
            ->assertSeeText('Nội dung đang được cập nhật.');
        $this->assertGuest();
    }

    public function test_both_footers_link_to_the_internal_page_without_adding_navigation(): void
    {
        foreach (['home', 'campaign.rules', 'campaign.privacy'] as $name) {
            $html = $this->get(route($name))->assertOk()->getContent();
            $page = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
            $links = $page->querySelectorAll('a[href="'.route('campaign.privacy').'"]');
            $this->assertSame(1, $links->length);
            $this->assertSame('Bảo mật thông tin', trim($links->item(0)->textContent));
            $this->assertNotNull($links->item(0)->closest('footer'));
            $this->assertNotNull($page->querySelector('footer a[href="'.route('campaign.rules').'"]'));
        }
    }

    public function test_signed_in_user_keeps_their_account_navigation(): void
    {
        $user = User::factory()->active()->create();
        $this->actingAs($user)->get(route('campaign.privacy'))->assertOk()
            ->assertSeeText('Nội dung đang được cập nhật.')
            ->assertSee(route($user->homeRoute()));
        $this->assertAuthenticatedAs($user);
    }
}
