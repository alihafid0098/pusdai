<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_answers_opening_hours_question(): void
    {
        $response = $this->postJson(route('api.chat'), [
            'message' => 'masjid buka jam berapa',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $reply = (string) $response->json('reply');
        $this->assertStringContainsString('08.00', $reply);
        $this->assertStringContainsString('5 waktu', $reply);
    }

    public function test_assistant_answers_parking_and_facilities_questions(): void
    {
        $response = $this->postJson(route('api.chat'), [
            'message' => 'ada parkir mobil ga sama tempat wudhu?',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $reply = (string) $response->json('reply');
        $this->assertStringContainsString('Parkir', $reply);
        $this->assertStringContainsString('Wudhu', $reply);
    }

    public function test_assistant_answers_friday_prayer_and_directions(): void
    {
        $jumat = $this->postJson(route('api.chat'), [
            'message' => 'jumatan jam berapa ya',
        ]);

        $jumat->assertOk();
        $this->assertStringContainsString('Shalat Jumat', (string) $jumat->json('reply'));

        $rute = $this->postJson(route('api.chat'), [
            'message' => 'gimana cara ke pusdai dari stasiun bandung?',
        ]);

        $rute->assertOk();
        $this->assertStringContainsString('Diponegoro', (string) $rute->json('reply'));
    }

    public function test_assistant_uses_history_for_short_followup_questions(): void
    {
        $response = $this->postJson(route('api.chat'), [
            'message' => 'biayanya berapa?',
            'history' => [
                ['role' => 'user', 'text' => 'mau tanya sewa ruang seminar besar'],
                ['role' => 'model', 'text' => 'PUSDAI menyewakan fasilitas...'],
            ],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('2.000.000', (string) $response->json('reply'));
    }
}
