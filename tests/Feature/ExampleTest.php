<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_sitemap_includes_berita_route(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee(route('berita'), false);
    }

    public function test_contact_form_submission_succeeds(): void
    {
        $response = $this->post(route('kontak.store'), [
            'nama' => 'Ahmad',
            'email' => 'ahmad@example.com',
            'subjek' => 'Informasi Kajian',
            'pesan' => 'Assalamualaikum, kapan jadwal kajian pekan ini?',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
    }

    public function test_consultation_form_submission_succeeds(): void
    {
        $response = $this->post(route('konsultasi.store'), [
            'nama' => 'Siti',
            'email' => 'siti@example.com',
            'kategori' => 'fiqih',
            'pertanyaan' => 'Bagaimana tata cara zakat profesi?',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
    }
}
