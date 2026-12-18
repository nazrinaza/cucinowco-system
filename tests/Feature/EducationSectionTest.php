<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EducationSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_shorts_use_vertical_cards_and_thumbnails(): void
    {
        config(['education.videos' => [['youtube' => 'https://youtube.com/shorts/khECXfUMSWk', 'title' => 'Vacuum', 'summary' => '']]]);

        $this->get(route('home'))->assertOk()
            ->assertSee('education-card is-short', false)
            ->assertSee('https://i.ytimg.com/vi/khECXfUMSWk/oar2.jpg', false)
            ->assertSee('href="https://www.youtube.com/shorts/khECXfUMSWk"', false);
    }

    public function test_section_is_hidden_until_a_video_link_is_set(): void
    {
        config(['education.videos' => [['youtube' => '', 'title' => 'Placeholder', 'summary' => '']]]);

        $this->get(route('home'))->assertOk()->assertDontSee('id="education"', false);
    }

    public function test_videos_render_as_click_to_play_before_the_experience_section(): void
    {
        config(['education.videos' => [
            ['youtube' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'Carpet deep cleaning', 'summary' => 'Step by step.'],
            ['youtube' => 'not a link', 'title' => 'Skipped video', 'summary' => ''],
        ]]);

        $html = $this->get(route('home'))->assertOk()
            ->assertSee('data-youtube-facade="dQw4w9WgXcQ"', false)
            ->assertSee('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', false)
            ->assertSee('Carpet deep cleaning')
            ->assertDontSee('Skipped video')
            // No YouTube player is loaded until the visitor presses play.
            ->assertDontSee('<iframe', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'Thursina profile experience'), strpos($html, 'id="education"'));
        $this->assertGreaterThan(strpos($html, 'id="about"'), strpos($html, 'id="education"'));
    }
}
