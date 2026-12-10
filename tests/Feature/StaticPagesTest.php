<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Explore Bikes')->assertSee('/service/book', false);
        $this->get('/about')->assertOk()->assertSee('Our story');
        $this->get('/contact')->assertOk()->assertSee('Send a message');
        $this->get('/faq')->assertOk()->assertSee('Frequently asked');
    }

    public function test_unknown_route_renders_branded_404(): void
    {
        $this->get('/definitely-not-here')->assertNotFound()->assertSee('Off the map');
    }

    public function test_contact_form_validates_and_saves(): void
    {
        $this->post('/contact', [])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->post('/contact', [
            'name' => 'Rider One', 'email' => 'rider@example.com', 'subject' => 'Test ride',
            'message' => 'I would like to book a test ride please.',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', ['email' => 'rider@example.com']);
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_contact_honeypot_rejects_bots(): void
    {
        $this->post('/contact', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'subject' => 'Spam', 'message' => 'Buy cheap stuff now!!',
            'website' => 'http://spam.test',
        ])->assertSessionHasErrors('website');
    }
}
