<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_describe_profit_only_model_with_a_fixed_date()
    {
        $this->get(route('legal.terms'))->assertOk()
            ->assertSee('Last updated: December 9, 2026')
            ->assertSee('We are not a party to the agreements members make with each other', false)
            ->assertDontSee('wallet funding')
            ->assertDontSee('escrow/disputes');
    }

    public function test_privacy_policy_no_longer_mentions_wallet_funding()
    {
        $this->get(route('legal.privacy'))->assertOk()
            ->assertSee('October 23, 2026')
            ->assertDontSee('wallet funding')
            ->assertSee('We never see or store your full card details.');
    }
}
