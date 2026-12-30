<?php

namespace Tests\Feature;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ContactSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicit_notification_email_takes_precedence_and_blank_uses_the_public_address(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/admin/settings', [
            'email' => 'public@example.test',
            'notification_email' => 'inbox@example.test',
        ])->assertSessionHasNoErrors();
        $this->post('/contact', $this->enquiry())->assertSessionHas('success');
        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('inbox@example.test'));

        $this->put('/admin/settings', ['notification_email' => ''])->assertSessionHasNoErrors();
        Once::flush();
        $this->get('/admin/settings')->assertOk()->assertSee('name="notification_email" value=""', false);

        $this->post('/contact', $this->enquiry())->assertSessionHas('success');
        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('public@example.test'));
        Mail::assertSentCount(2);
    }

    public function test_whatsapp_can_be_saved_or_cleared_independently_of_click_to_call(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings', ['phone' => '+94 711 000 111', 'phone_link' => '+94 722 000 222'])
            ->assertSessionHasNoErrors();

        $this->get('/contact')->assertOk()
            ->assertSee('href="tel:+94711000111"', false)
            ->assertSee('href="https://wa.me/94722000222"', false)
            ->assertDontSee('href="tel:+94722000222"', false);

        $this->put('/admin/settings', ['phone_link' => ''])->assertSessionHasNoErrors();
        Once::flush();
        $this->get('/admin/settings')->assertOk()->assertSee('name="phone_link" value=""', false);
        $this->put('/admin/settings', ['phone' => '+94 733 000 333', 'phone_link' => ''])
            ->assertSessionHasNoErrors();
        $this->put('/admin/settings', ['phone' => '+94 744 000 444'])->assertSessionHasNoErrors();
        Once::flush();

        $this->assertNull(SiteSetting::current()->phone_link);
        $this->get('/contact')->assertOk()
            ->assertDontSee('https://wa.me/', false)
            ->assertSee('href="tel:+94744000444"', false);
    }

    public function test_mail_failure_keeps_the_enquiry_and_logs_only_safe_context(): void
    {
        $pending = Mockery::mock(PendingMail::class);
        $pending->shouldReceive('send')->once()->andThrow(new RuntimeException('Private transport details'));
        Mail::shouldReceive('to')->once()->andReturn($pending);
        Log::spy();

        $this->post('/contact', $this->enquiry())->assertRedirect('/contact')->assertSessionHas('success');
        $message = ContactMessage::query()->sole();
        $this->assertSame('new', $message->status);
        $this->assertSame('Test enquiry', $message->subject);
        Log::shouldHaveReceived('warning')->once()->with('Contact notification email failed.', [
            'message_id' => $message->id,
            'exception_type' => RuntimeException::class,
        ]);
    }

    private function enquiry(): array
    {
        return [
            'name' => 'Test Visitor', 'email' => 'visitor@example.test',
            'subject' => 'Test enquiry', 'message' => 'A test enquiry for the team.',
        ];
    }
}
