<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessProfileVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const TAG = '<meta name="business-profile-verification" content="RS2AlP_2bIIFMZpq_04m4s8kpwDVtNtcHls75D4Ul2Q">';

    public function test_homepage_head_carries_the_verification_tag(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString(self::TAG, $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, self::TAG));
    }
}
