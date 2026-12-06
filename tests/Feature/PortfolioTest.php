<?php

namespace Tests\Feature;

use App\Jobs\NotifyContact;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    public function test_pages_and_security_headers(): void
    {
        foreach (['/', '/privacy', '/report', '/sitemap.xml', '/robots.txt'] as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertMatchesRegularExpression("/script-src 'nonce-[^']+'/", $policy);
            $this->assertStringNotContainsString('unsafe-inline', $policy);
            $this->assertStringNotContainsString('unsafe-eval', $policy);
        }
        $this->get('/missing')->assertNotFound()->assertSee('Page not found');
    }

    public function test_evidence_from_configuration_is_rendered(): void
    {
        config(['portfolio.scope' => 'Fixture scope for this run']);
        $response = $this->get('/')->assertOk()->assertSee('Fixture scope for this run');
        $p = config('portfolio');
        foreach ([$p['project'], $p['limits'], $p['automation'], $p['bio'], ...$p['modules'], ...$p['strategy'], ...$p['pipeline'], ...$p['lessons']] as $value) {
            $response->assertSee($value);
        }
        foreach ($p['cases'] as $case) {
            $response->assertSee($case[0])->assertSee($case[2])->assertSee($case[6]);
        }
        foreach ($p['findings'] as $bug) {
            $response->assertSee($bug['id'])->assertSee($bug['actual']);
        }
        foreach ($p['gallery'] as $item) {
            $response->assertSee($item['alt']);
            $this->assertFileExists(public_path('media/'.$item['slug'].'-full.webp'));
        }
        foreach ($p['stats'] as [$value,$label]) {
            $response->assertSee($value)->assertSee($label);
        }
    }

    private function payload(): array
    {
        return ['name' => 'Example Sender', 'email' => 'sender@example.test', 'message' => 'I would like to discuss a QA role.'];
    }

    public function test_valid_contact_is_encrypted_and_queued_for_delivery(): void
    {
        Queue::fake();
        $this->get('/');
        $this->travel(4)->seconds();
        $this->post('/contact', $this->payload())->assertRedirect('/#contact')->assertSessionHas('sent');
        $contact = ContactMessage::sole();
        $this->assertSame($this->payload()['message'], $contact->message);
        $this->assertNotSame($contact->message, $contact->getRawOriginal('message'));
        $this->artisan('contact:deliver')->assertSuccessful();
        Queue::assertPushed(NotifyContact::class, fn ($job) => $job->messageId === $contact->id);
    }

    public function test_invalid_fields_and_header_newlines_are_rejected(): void
    {
        $this->withSession(['contact_started' => now()->subMinute()->timestamp])
            ->post('/contact', ['name' => "Name\r\nBcc: other", 'email' => 'invalid', 'message' => 'x'])
            ->assertSessionHasErrors(['name', 'email', 'message']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_honeypot_and_fast_or_missing_session_are_rejected(): void
    {
        $this->post('/contact', $this->payload())->assertSessionHasErrors('form');
        $this->get('/');
        $this->post('/contact', $this->payload())->assertSessionHasErrors('form');
        $this->travel(5)->seconds();
        $this->post('/contact', $this->payload() + ['website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_minute_and_daily_rate_limits(): void
    {
        for ($batch = 0; $batch < 4; $batch++) {
            for ($i = 0; $i < 5; $i++) {
                $this->post('/contact', [])->assertRedirect();
            }
            $this->post('/contact', [])->assertTooManyRequests();
            $this->travel(61)->seconds();
        }
        $this->post('/contact', [])->assertTooManyRequests();
    }

    public function test_retention_removes_only_expired_messages(): void
    {
        $expired = ContactMessage::create($this->payload());
        $this->travel(31)->days();
        ContactMessage::create($this->payload());
        $this->artisan('contact:prune')->assertSuccessful();
        $this->assertDatabaseMissing('contact_messages', ['id' => $expired->id]);
        $this->assertDatabaseCount('contact_messages',1);
    }
}
