<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessProfileVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const TAG = '<meta name="business-profile-verification" content="tZxbFqy2v91fs1kCE2Mw7j4hl7w5O8hVQC7RcG5M9NE">';

    public function test_homepage_head_carries_the_verification_tag(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString(self::TAG, $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, self::TAG));
    }
}
