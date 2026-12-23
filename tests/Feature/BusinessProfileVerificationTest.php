<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessProfileVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const TAG = '<meta name="business-profile-verification" content="E5KanvBRl0jTqdwfDBqwXN5pvSE4xJ_cSDRvXxlz5FA">';

    public function test_homepage_head_carries_the_verification_tag(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString(self::TAG, $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, self::TAG));
    }
}
