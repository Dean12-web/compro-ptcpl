<?php

use App\Mail\NewInquiryNotification;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

function validPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Budi Santoso',
        'company' => 'PT Maju Jaya',
        'country' => 'Indonesia',
        'email' => 'budi@majujaya.co.id',
        'phone' => '+628123456789',
        'message' => 'Kami membutuhkan penawaran harga egg tray ukuran standar untuk ekspor.',
        'website' => '',
        '_form_rendered_at' => encrypt(now()->subSeconds(10)->timestamp),
        'cf-turnstile-response' => 'valid-token',
    ], $overrides);
}

beforeEach(function () {
    Mail::fake();

    Setting::create([
        'company_name' => 'PT Cendana Putera Lestari',
        'company_email' => 'sales@ptcpl.com',
        'company_phone' => '+6281271299825',
        'company_address' => 'Deli Serdang',
    ]);

    config([
        'services.turnstile.site_key' => 'test-site-key',
        'services.turnstile.secret_key' => 'test-secret-key',
        'inquiry.notify_email' => null,
    ]);

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
    ]);
});

it('renders guard fields partial and notification email without syntax errors', function () {
    $guardHtml = view('front.components.inquiry_guard_fields', ['guardId' => 'contact'])->render();

    expect($guardHtml)
        ->toContain('name="website"')
        ->toContain('name="_form_rendered_at"')
        ->toContain('class="cf-turnstile"');

    $inquiry = Inquiry::create([
        'name' => 'Budi Santoso',
        'company' => 'PT Maju Jaya',
        'country' => 'Indonesia',
        'email' => 'budi@majujaya.co.id',
        'phone' => '+628123456789',
        'message' => 'Mohon informasi harga egg tray.',
        'is_spam' => false,
    ]);

    $mailHtml = (new NewInquiryNotification($inquiry))->render();

    expect($mailHtml)
        ->toContain('Inquiry Baru Masuk')
        ->toContain(route('inquiries.show', $inquiry));
});

it('blocks bots silently when honeypot is filled', function () {
    $response = $this->post(route('contact.store', 'id'), validPayload([
        'website' => 'https://spam-bot.example',
    ]));

    $response->assertRedirect(route('contact', 'id'));
    $response->assertSessionHas('success');
    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('blocks bots silently when submitted too fast', function () {
    $response = $this->post(route('contact.store', 'en'), validPayload([
        '_form_rendered_at' => encrypt(now()->timestamp),
    ]));

    $response->assertRedirect(route('contact', 'en'));
    $response->assertSessionHas('success');
    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('blocks bots silently when turnstile verification fails', function () {
    Http::swap(new HttpFactory());
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 200),
    ]);

    $response = $this->post(route('contact.store', 'en'), validPayload());

    $response->assertRedirect(route('contact', 'en'));
    $response->assertSessionHas('success');
    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('rate limits repeated submissions from the same IP with translated error', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('contact.store', 'en'), validPayload())->assertRedirect();
    }

    $sixth = $this->post(route('contact.store', 'en'), validPayload());
    $sixth->assertSessionHasErrors([
        'rate_limit' => trans('general.contact_rate_limited', [], 'en'),
    ]);
});

it('stores clean inquiry in inbox and sends notification email', function () {
    $response = $this->post(route('contact.store', 'id'), validPayload());

    $response->assertRedirect(route('contact', 'id'));
    $response->assertSessionHas('success');

    $inquiry = Inquiry::first();
    expect($inquiry)->not->toBeNull()
        ->and($inquiry->is_spam)->toBeFalse()
        ->and($inquiry->spam_reason)->toBeNull();

    Mail::assertSent(NewInquiryNotification::class, function ($mail) {
        return $mail->hasTo('sales@ptcpl.com');
    });
});

it('flags inquiry containing URL or spam keyword in message or company as spam without sending email', function () {
    $this->post(route('contact.store', 'id'), validPayload([
        'message' => 'Promo jasa SEO dan backlink murah kunjungi https://promo.xyz sekarang!',
    ]))->assertSessionHas('success');

    $first = Inquiry::first();
    expect($first)->not->toBeNull()
        ->and($first->is_spam)->toBeTrue()
        ->and($first->spam_reason)->toContain('Mengandung tautan/URL')
        ->and($first->spam_marked_at)->not->toBeNull();

    $this->post(route('contact.store', 'id'), validPayload([
        'company' => 'Agency Backlink Casino',
        'message' => 'Halo tim sales, mohon penawaran.',
    ]))->assertSessionHas('success');

    $second = Inquiry::find($first->id + 1);
    expect($second)->not->toBeNull()
        ->and($second->is_spam)->toBeTrue()
        ->and($second->spam_reason)->toContain('backlink')
        ->and($second->spam_reason)->toContain('casino');

    Mail::assertNothingSent();
});

it('flags inquiry using disposable email domain as spam without sending email', function () {
    $this->post(route('contact.store', 'id'), validPayload([
        'email' => 'promo@mailinator.com',
    ]))->assertSessionHas('success');

    $inquiry = Inquiry::first();
    expect($inquiry)->not->toBeNull()
        ->and($inquiry->is_spam)->toBeTrue()
        ->and($inquiry->spam_reason)->toContain('Domain email sementara');

    Mail::assertNothingSent();
});

it('separates inbox and spam tabs, excludes spam from dashboard, supports mark as spam and restore, and disallows delete', function () {
    $admin = User::factory()->create();

    $clean = Inquiry::create([
        'name' => 'Clean Buyer',
        'email' => 'buyer@company.com',
        'message' => 'Need quotation.',
        'is_spam' => false,
    ]);

    $spam = Inquiry::create([
        'name' => 'Drive Link Client',
        'email' => 'client@company.com',
        'message' => 'Spec file: https://drive.google.com/example',
        'is_spam' => true,
        'spam_reason' => 'Mengandung tautan/URL',
        'spam_marked_at' => now(),
    ]);

    $this->actingAs($admin)
        ->getJson('/cpl-admin/inquiry-stats')
        ->assertOk()
        ->assertJson([
            'inbox_count' => 1,
            'spam_count' => 1,
            'new_inquiry' => 1,
            'read_inquiry' => 0,
        ]);

    $this->actingAs($admin)
        ->get(route('cpl.inquiry-view'))
        ->assertOk()
        ->assertSee('SPAM')
        ->assertSee(route('cpl.inquiry-spam'));

    $this->actingAs($admin)
        ->get(route('cpl.inquiry-spam'))
        ->assertOk()
        ->assertSee('Spam')
        ->assertSee(route('cpl.inquiry-view'));

    $this->actingAs($admin)
        ->getJson('/cpl-admin/inquiries-data?tab=inbox')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonPath('rows.0.id', $clean->id);

    $this->actingAs($admin)
        ->getJson('/cpl-admin/inquiries-data?tab=spam')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonPath('rows.0.id', $spam->id);

    $this->actingAs($admin)
        ->get(route('inquiries.show', $spam))
        ->assertOk()
        ->assertSee('Pesan ini berada di folder Spam')
        ->assertSee('Bukan Spam (Pulihkan ke Inbox)')
        ->assertSee(route('cpl.inquiry-spam'));

    $this->actingAs($admin)
        ->getJson('/cpl-admin/dashboard-stats')
        ->assertOk()
        ->assertJsonPath('new_inquiry', 1);

    $this->actingAs($admin)
        ->getJson('/cpl-admin/dashboard-inquiry-view')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1);

    // Mark as Spam
    $this->actingAs($admin)
        ->patchJson(route('cpl.inquiries.mark-spam', $clean))
        ->assertOk()
        ->assertJsonPath('is_spam', true);

    expect($clean->fresh()->is_spam)->toBeTrue()
        ->and($clean->fresh()->spam_marked_at)->not->toBeNull();

    // Restore ("Bukan Spam")
    $this->actingAs($admin)
        ->patchJson(route('cpl.inquiries.restore', $spam))
        ->assertOk()
        ->assertJsonPath('is_spam', false);

    expect($spam->fresh()->is_spam)->toBeFalse()
        ->and($spam->fresh()->spam_reason)->toBeNull()
        ->and($spam->fresh()->spam_marked_at)->toBeNull();

    // Arsip permanen: route DELETE tidak tersedia
    $this->actingAs($admin)
        ->delete("/cpl-admin/inquiries/{$clean->id}")
        ->assertStatus(405);
});
