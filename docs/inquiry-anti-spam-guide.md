# Panduan Implementasi Anti-Spam, Filtering Inquiry, dan Manajemen Inbox/Spam (`compro-ptcpl`)

Dokumen ini berisi panduan lengkap **siap pakai (copy-paste)** beserta seluruh kode yang perlu dibuat atau diperbarui pada project **compro-ptcpl** (Laravel 11 + Tailwind CSS + Alpine.js).

---

## 1. Peta File di `compro-ptcpl`

| Bagian | File | Keterangan |
| :--- | :--- | :--- |
| **Konfigurasi** | `.env`, `.env.example`, `config/services.php`, `config/inquiry.php` | Konfigurasi Cloudflare Turnstile, rate limit, email tujuan, keyword spam, dan domain disposable |
| **Database & Model** | `database/migrations/..._add_spam_fields_to_inquiries_table.php`<br>`app/Models/Inquiry.php` | Kolom `is_spam`, `spam_reason`, `spam_marked_at` + query scope `inbox()` & `spam()` |
| **Services & Mail** | `app/Services/InquiryBotGuard.php`<br>`app/Services/InquirySpamDetector.php`<br>`app/Mail/NewInquiryNotification.php`<br>`resources/views/emails/inquiries/new.blade.php` | Validasi bot, deteksi konten spam, dan notifikasi email selektif |
| **Frontend & Bahasa** | `resources/views/front/layouts/app.blade.php`<br>`resources/views/front/components/inquiry_guard_fields.blade.php`<br>`resources/views/front/pages/contact.blade.php`<br>`resources/views/front/pages/home.blade.php`<br>`resources/lang/id/general.php`<br>`resources/lang/en/general.php` | Honeypot, timestamp render, widget Turnstile, dan pesan error rate limit |
| **Routing & Rate Limit** | `app/Providers/AppServiceProvider.php`<br>`routes/web.php` | Rate limiter per IP + pembatasan resource route tanpa `destroy` |
| **Controller** | `app/Http/Controllers/Front/ContactController.php`<br>`app/Http/Controllers/Admin/InquiryController.php`<br>`app/Http/Controllers/Admin/DashboardController.php` | Silent block, simpan + label spam, tab Inbox/Spam, Mark as Spam, Bukan Spam |
| **Admin Views** | `resources/views/admin/pages/inquiries/index.blade.php`<br>`resources/views/admin/pages/inquiries/inquiry-view.blade.php` | Tab Inbox & Spam + counter, aksi cepat tabel, banner alasan spam & restore |
| **Pengujian** | `tests/Feature/InquiryAntiSpamTest.php` | Pest feature tests untuk semua layer |

> **Catatan `modal_form.blade.php`**: File `resources/views/front/components/modal_form.blade.php` saat ini tidak di-`@include` di halaman mana pun. Jika suatu saat diaktifkan, hubungkan form-nya ke `route('contact.store', app()->getLocale())`, tambahkan atribut `name` di setiap input, dan sisipkan `@include('front.components.inquiry_guard_fields')`.

---

## 2. Langkah 1 — Instalasi & Setup Cloudflare Turnstile

Cloudflare Turnstile **tidak memerlukan package Composer tambahan** karena di frontend menggunakan script JS resmi Cloudflare dan di backend diverifikasi langsung memakai Laravel `Http` client.

### 2.1. Buat Widget di Dashboard Cloudflare
1. Login ke [Cloudflare Dashboard](https://dash.cloudflare.com/) → pilih menu **Turnstile** → klik **Add widget**.
2. Isi **Widget name**, misalnya: `PT CPL Inquiry Form`.
3. Pada **Hostname Management**, tambahkan domain website Anda, misalnya:
   - Domain production (mis. `ptcpl.com`, `www.ptcpl.com`)
   - Domain staging / lokal jika ingin uji langsung (mis. `localhost`, `127.0.0.1`, atau `compro-ptcpl.test`)
4. Pada **Widget Mode**, pilih:
   - **Invisible** *(disarankan jika ingin benar-benar tak terlihat oleh pengunjung)*, atau
   - **Managed** *(otomatis lolos di latar belakang dan hanya memunculkan verifikasi jika trafik mencurigakan)*.
5. Klik **Create**, lalu salin **Site Key** dan **Secret Key**.

### 2.2. Konfigurasi `.env` & `.env.example`
Tambahkan key berikut ke `.env` dan `.env.example`:
```env
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
INQUIRY_NOTIFY_EMAIL=
```

> **Dummy Test Keys untuk Pengembangan Lokal (`APP_ENV=local`)**:
> Jika belum ingin mendaftarkan domain lokal ke Cloudflare, Anda bisa memakai test key resmi Cloudflare:
> - **Selalu Lolos (Always Pass)**:
>   - `TURNSTILE_SITE_KEY=1x00000000000000000000AA`
>   - `TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA`
> - **Selalu Gagal (Always Fail - untuk tes bot block)**:
>   - `TURNSTILE_SITE_KEY=2x00000000000000000000AB`
>   - `TURNSTILE_SECRET_KEY=2x0000000000000000000000000000000AA`
>
> **Catatan Email**: Jika `INQUIRY_NOTIFY_EMAIL` dikosongkan, sistem otomatis mengambil `company_email` dari tabel `settings` (`Setting::first()?->company_email`). Pastikan juga `MAIL_MAILER` di `.env` sudah diatur ke `smtp` (bukan `log`) saat di server production.

### 2.3. Update `config/services.php`
Tambahkan key `turnstile` di bagian bawah array return `config/services.php`:
```php
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],
```

### 2.4. Buat File `config/inquiry.php`
Buat file baru `config/inquiry.php`:
```php
<?php

return [
    // Minimum waktu (detik) dari form dirender hingga disubmit
    'min_submit_seconds' => 3,

    // Rate limiting per alamat IP
    'rate_limit_max_attempts' => 5,
    'rate_limit_decay_minutes' => 10,

    // Email penerima notifikasi inquiry bersih (fallback ke Setting::first()?->company_email)
    'notify_email' => env('INQUIRY_NOTIFY_EMAIL'),

    // Kata kunci promosi/spam (dicek case-insensitive dengan word boundary)
    'suspicious_keywords' => [
        'judi',
        'slot',
        'gacor',
        'togel',
        'casino',
        'poker',
        'sbobet',
        'maxwin',
        'kripto',
        'crypto',
        'bitcoin',
        'forex',
        'binary option',
        'jasa seo',
        'seo service',
        'backlink',
        'guest post',
        'link building',
        'pinjol',
        'obat kuat',
        'viagra',
    ],

    // Daftar domain email sementara (disposable email)
    'disposable_domains' => [
        'mailinator.com',
        'tempmail.com',
        'temp-mail.org',
        '10minutemail.com',
        'guerrillamail.com',
        'yopmail.com',
        'trashmail.com',
        'getnada.com',
        'dispostable.com',
        'maildrop.cc',
        'fakeinbox.com',
    ],
];
```

---

## 3. Langkah 2 — Migrasi Database & Model `Inquiry`

### 3.1. Buat & Isi Migrasi
Jalankan command:
```bash
php artisan make:migration add_spam_fields_to_inquiries_table --table=inquiries
```

Isi file migrasi yang baru dibuat:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->boolean('is_spam')->default(false)->after('is_read')->index();
            $table->string('spam_reason')->nullable()->after('is_spam');
            $table->timestamp('spam_marked_at')->nullable()->after('spam_reason');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropIndex(['is_spam']);
            $table->dropColumn(['is_spam', 'spam_reason', 'spam_marked_at']);
        });
    }
};
```
Jalankan migrasi:
```bash
php artisan migrate
```
*(Data inquiry yang sudah ada sebelumnya otomatis bernilai `is_spam = false`, sehingga tetap masuk di Inbox Utama).*

### 3.2. Update `app/Models/Inquiry.php`
Ganti isi `app/Models/Inquiry.php` menjadi:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'name',
        'company',
        'country',
        'email',
        'phone',
        'message',
        'is_read',
        'is_spam',
        'spam_reason',
        'spam_marked_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'is_spam' => 'boolean',
        'spam_marked_at' => 'datetime',
    ];

    public function scopeInbox(Builder $query): Builder
    {
        return $query->where('is_spam', false);
    }

    public function scopeSpam(Builder $query): Builder
    {
        return $query->where('is_spam', true);
    }
}
```

---

## 4. Langkah 3 — Services & Mailable

### 4.1. Buat `app/Services/InquiryBotGuard.php`
File ini menangani pengecekan honeypot, waktu minimum pengisian form, dan verifikasi token Cloudflare Turnstile:
```php
<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InquiryBotGuard
{
    public function isBot(Request $request): bool
    {
        // 1. Honeypot terisi => pasti bot
        if ($request->filled('website')) {
            return true;
        }

        // 2. Waktu pengisian terlalu cepat atau token waktu tidak valid
        if ($this->isSubmittedTooFast($request)) {
            return true;
        }

        // 3. Verifikasi Cloudflare Turnstile
        if (! $this->verifyTurnstile($request)) {
            return true;
        }

        return false;
    }

    protected function isSubmittedTooFast(Request $request): bool
    {
        $encryptedTimestamp = $request->input('_form_rendered_at');

        if (! is_string($encryptedTimestamp) || $encryptedTimestamp === '') {
            return true;
        }

        try {
            $renderedAt = (int) decrypt($encryptedTimestamp);
        } catch (DecryptException) {
            return true;
        }

        $elapsed = now()->timestamp - $renderedAt;
        $minSeconds = (int) config('inquiry.min_submit_seconds', 3);

        return $elapsed < $minSeconds;
    }

    protected function verifyTurnstile(Request $request): bool
    {
        $secret = config('services.turnstile.secret_key');

        // Saat lokal/testing tanpa secret key, lewati verifikasi agar development tetap berjalan.
        // Di production, secret key wajib diisi (fail-closed jika kosong).
        if (blank($secret)) {
            if (app()->environment(['local', 'testing'])) {
                return true;
            }

            Log::warning('Turnstile secret key belum dikonfigurasi di environment production.');
            return false;
        }

        $token = $request->input('cf-turnstile-response');

        if (! is_string($token) || trim($token) === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable $e) {
            Log::warning('Gagal memverifikasi Cloudflare Turnstile.', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
```

### 4.2. Buat `app/Services/InquirySpamDetector.php`
File ini memeriksa isi pesan, nama perusahaan, dan domain email berdasarkan `config/inquiry.php`:
```php
<?php

namespace App\Services;

use Illuminate\Support\Str;

class InquirySpamDetector
{
    /**
     * Periksa isi inquiry dan tentukan apakah termasuk spam beserta alasannya.
     *
     * @param  array<string, mixed>  $data
     * @return array{is_spam: bool, spam_reason: string|null, spam_marked_at: \Illuminate\Support\Carbon|null}
     */
    public function inspect(array $data): array
    {
        $reasons = [];

        $textToCheck = trim(
            ($data['message'] ?? '') . ' ' . ($data['company'] ?? '')
        );

        // 1. Deteksi tautan / URL
        if ($this->containsUrl($textToCheck)) {
            $reasons[] = 'Mengandung tautan/URL';
        }

        // 2. Deteksi kata kunci mencurigakan
        $matchedKeywords = $this->findSuspiciousKeywords($textToCheck);
        if ($matchedKeywords !== []) {
            $reasons[] = 'Kata kunci mencurigakan: ' . implode(', ', $matchedKeywords);
        }

        // 3. Deteksi domain email sementara (disposable email)
        $disposableDomain = $this->findDisposableDomain((string) ($data['email'] ?? ''));
        if ($disposableDomain !== null) {
            $reasons[] = "Domain email sementara ({$disposableDomain})";
        }

        $isSpam = $reasons !== [];

        return [
            'is_spam' => $isSpam,
            'spam_reason' => $isSpam ? implode('; ', $reasons) : null,
            'spam_marked_at' => $isSpam ? now() : null,
        ];
    }

    protected function containsUrl(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        return (bool) preg_match(
            '/(https?:\/\/|www\.)\S+|\b[a-z0-9-]+\.(com|net|org|xyz|top|info|click|bid|site|online|shop|club|vip|io|co|id|co\.id)\b(\/\S*)?/i',
            $text
        );
    }

    /**
     * @return array<int, string>
     */
    protected function findSuspiciousKeywords(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $matched = [];
        $keywords = config('inquiry.suspicious_keywords', []);

        foreach ($keywords as $keyword) {
            $keyword = trim((string) $keyword);
            if ($keyword === '') {
                continue;
            }

            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/iu', $text)) {
                $matched[] = $keyword;
            }
        }

        return array_values(array_unique($matched));
    }

    protected function findDisposableDomain(string $email): ?string
    {
        if (! str_contains($email, '@')) {
            return null;
        }

        $domain = Str::lower(trim(Str::afterLast($email, '@')));
        $disposableDomains = array_map(
            static fn ($item) => Str::lower(trim((string) $item)),
            config('inquiry.disposable_domains', [])
        );

        return in_array($domain, $disposableDomains, true) ? $domain : null;
    }
}
```

### 4.3. Buat Mailable `app/Mail/NewInquiryNotification.php` & View Email
Jalankan:
```bash
php artisan make:mail NewInquiryNotification --markdown=emails.inquiries.new
```

Isi `app/Mail/NewInquiryNotification.php`:
```php
<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewInquiryNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Inquiry $inquiry
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [$this->inquiry->email],
            subject: 'Inquiry Baru dari ' . $this->inquiry->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.inquiries.new',
        );
    }
}
```

Isi `resources/views/emails/inquiries/new.blade.php`:
```blade
<x-mail::message>
# Inquiry Baru Masuk

Ada pesan inquiry baru melalui website **PT Cendana Putera Lestari**:

- **Nama:** {{ $inquiry->name }}
- **Perusahaan:** {{ $inquiry->company ?: '-' }}
- **Negara:** {{ $inquiry->country ?: '-' }}
- **Email:** {{ $inquiry->email }}
- **Telepon:** {{ $inquiry->phone ?: '-' }}
- **Tanggal:** {{ $inquiry->created_at?->format('d M Y H:i') }}

**Pesan:**

{{ $inquiry->message }}

<x-mail::button :url="route('inquiries.show', $inquiry)">
Lihat di Admin Panel
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
```

---

## 5. Langkah 4 — Frontend Forms, Terjemahan & Rate Limiting

### 5.1. Tambahkan Key Terjemahan Rate Limit
1. Di `resources/lang/id/general.php`, tambahkan:
   ```php
   'contact_rate_limited' => 'Terlalu banyak pengiriman pesan dalam waktu singkat. Silakan tunggu beberapa menit sebelum mencoba lagi.',
   ```
2. Di `resources/lang/en/general.php`, tambahkan:
   ```php
   'contact_rate_limited' => 'Too many inquiries submitted in a short time. Please wait a few minutes before trying again.',
   ```

### 5.2. Update `resources/views/front/layouts/app.blade.php`
Tambahkan `@stack('scripts')` tepat sebelum `</body>`:
```blade
        @include('front.layouts.footer')
    </div>
    @stack('scripts')
</body>
```

### 5.3. Buat Partial `resources/views/front/components/inquiry_guard_fields.blade.php`
Buat file baru `resources/views/front/components/inquiry_guard_fields.blade.php`:
```blade
{{-- Kolom Honeypot (disembunyikan via CSS agar tetap bisa dijebak oleh bot, bukan type="hidden") --}}
<div style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;" aria-hidden="true">
    <label for="website_{{ $guardId ?? 'inquiry' }}">Website</label>
    <input
        type="text"
        id="website_{{ $guardId ?? 'inquiry' }}"
        name="website"
        value=""
        tabindex="-1"
        autocomplete="off"
    >
</div>

{{-- Waktu render form terenkripsi --}}
<input type="hidden" name="_form_rendered_at" value="{{ encrypt(now()->timestamp) }}">

{{-- Widget Cloudflare Turnstile --}}
@if(config('services.turnstile.site_key'))
    <div class="pt-1">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
    </div>
@endif

@once
    @push('scripts')
        @if(config('services.turnstile.site_key'))
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
    @endpush
@endonce
```

### 5.4. Pasang Partial pada Form Publik
1. **`resources/views/front/pages/contact.blade.php`**:
   Tambahkan tepat sebelum `<button ... type="submit">` (sekitar baris 113):
   ```blade
   @include('front.components.inquiry_guard_fields', ['guardId' => 'contact'])
   ```
2. **`resources/views/front/pages/home.blade.php`**:
   Tambahkan tepat sebelum `<button ... type="submit">` (sekitar baris 257):
   ```blade
   @include('front.components.inquiry_guard_fields', ['guardId' => 'home'])
   ```
   Sekalian rapikan `<textarea name="message">` di baris 245–250 agar tidak ada spasi bawaan:
   ```blade
   <textarea
       name="message"
       class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-slate-900"
       placeholder="{{ __('general.placeholder_message') }}" rows="4">{{ old('message') }}</textarea>
   ```

### 5.5. Update `app/Providers/AppServiceProvider.php` (Rate Limiter)
Tambahkan definisi `RateLimiter::for('contact-inquiry', ...)` di dalam `boot()`:
```php
<?php

namespace App\Providers;

use App\Models\SeoPage;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('contact-inquiry', function (Request $request) {
            $max = (int) config('inquiry.rate_limit_max_attempts', 5);
            $minutes = (int) config('inquiry.rate_limit_decay_minutes', 10);

            return Limit::perMinutes($minutes, $max)
                ->by($request->ip())
                ->response(function (Request $request) {
                    return back()
                        ->withErrors(['rate_limit' => __('general.contact_rate_limited')])
                        ->withInput($request->except(['website', '_form_rendered_at', 'cf-turnstile-response']));
                });
        });

        View::composer('front.layouts.footer', fn($view) => $view->with('setting', Setting::first()));

        View::composer('*', function ($view) {
            $routeName = request()->route()?->getName();

            if (!$routeName) return;

            $fallbacks = config('seo.route_fallbacks', []);
            $seoKey = $fallbacks[$routeName] ?? $routeName;

            $locale = app()->getLocale();
            $cacheKey = "seo_page:{$seoKey}:{$locale}";

            $seo = Cache::remember($cacheKey, now()->addHour(), fn () => SeoPage::where('page', $seoKey)
                ->where('locale', $locale)
                ->first()
            );

            $view->with('seo', $seo);
        });
    }
}
```
> *(Catatan: Jika Anda ingin test / API menerima HTTP `429` standar dari middleware throttle tanpa redirect, hapus bagian `->response(...)` dan biarkan default Laravel mengembalikan `429 Too Many Requests`.)*

---

## 6. Langkah 5 — Controller Publik & Routing

### 6.1. Update `app/Http/Controllers/Front/ContactController.php`
Ganti isi `app/Http/Controllers/Front/ContactController.php` menjadi:
```php
<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Mail\NewInquiryNotification;
use App\Models\ContentBlock;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Services\InquiryBotGuard;
use App\Services\InquirySpamDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function index($locale)
    {
        $contact_hero = ContentBlock::where('key', 'contact_hero_section')
            ->where('locale', $locale)
            ->where('is_active', true)
            ->with('items')
            ->first();

        $contact_form = ContentBlock::where('key', 'contact_form_section')
            ->where('locale', $locale)
            ->where('is_active', true)
            ->with('items')
            ->first();

        $contact_information = ContentBlock::where('key', 'contact_information_section')
            ->where('locale', $locale)
            ->where('is_active', true)
            ->with('items')
            ->first();

        $contact_detail = Setting::first();

        return view('front.pages.contact', compact('contact_hero', 'contact_form', 'contact_information', 'contact_detail'));
    }

    public function store(
        Request $request,
        string $locale,
        InquiryBotGuard $botGuard,
        InquirySpamDetector $spamDetector
    ): RedirectResponse {
        // Layer 1: Silent block untuk bot (sukses palsu, tanpa simpan DB & tanpa email)
        if ($botGuard->isBot($request)) {
            return $this->successRedirect($request, $locale);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'message' => 'required|string|max:2000',
        ]);

        // Layer 2: Pemeriksaan isi pesan & pelabelan status
        $spamAnalysis = $spamDetector->inspect($validated);

        $inquiry = Inquiry::create([
            ...$validated,
            'is_spam' => $spamAnalysis['is_spam'],
            'spam_reason' => $spamAnalysis['spam_reason'],
            'spam_marked_at' => $spamAnalysis['spam_marked_at'],
        ]);

        // Notifikasi selektif: hanya kirim email jika berstatus Inbox Utama (is_spam = false)
        if (! $inquiry->is_spam) {
            $recipient = config('inquiry.notify_email') ?: Setting::first()?->company_email;

            if ($recipient) {
                Mail::to($recipient)->send(new NewInquiryNotification($inquiry));
            }
        }

        return $this->successRedirect($request, $locale);
    }

    protected function successRedirect(Request $request, string $locale): RedirectResponse
    {
        $successMessage = __('general.contact_form_success');

        if ($request->input('origin') === 'home') {
            return redirect()->route('home', $locale)
                ->with('success', $successMessage);
        }

        return redirect()->route('contact', $locale)
            ->with('success', $successMessage);
    }
}
```

### 6.2. Update `routes/web.php`
1. Pada grup `{locale}`, tambahkan middleware `throttle:contact-inquiry` pada `contact.store`:
   ```php
   Route::post('/contact', [ContactController::class, 'store'])
       ->middleware('throttle:contact-inquiry')
       ->name('contact.store');
   ```
2. Pada grup `cpl-admin`, batasi `inquiries` resource agar **tidak memiliki route `destroy`** (arsip permanen), dan tambahkan route `mark-spam` & `restore`:
   ```php
   Route::resource('/inquiries', InquiryController::class)->only(['index', 'show']);
   Route::patch('/inquiries/{inquiry}/mark-read', [InquiryController::class, 'markRead'])->name('cpl.inquiries.mark-read');
   Route::patch('/inquiries/{inquiry}/mark-spam', [InquiryController::class, 'markSpam'])->name('cpl.inquiries.mark-spam');
   Route::patch('/inquiries/{inquiry}/restore', [InquiryController::class, 'restore'])->name('cpl.inquiries.restore');
   Route::get('/inquiry-stats', [InquiryController::class, 'stats']);
   Route::get('/inquiries-data', [InquiryController::class, 'view'])->name('cpl.inquiries-data');
   Route::get('/inquiry-view', [InquiryController::class, 'index'])->name('cpl.inquiry-view');
   ```

---

## 7. Langkah 6 — Admin Controllers & Views

### 7.1. Update `app/Http/Controllers/Admin/InquiryController.php`
Ganti isi `app/Http/Controllers/Admin/InquiryController.php` menjadi:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class InquiryController extends Controller
{
    public function index()
    {
        $columns = [
            [
                'key' => 'name',
                'label' => 'Pengirim',
                'sortable' => true,
            ],
            [
                'key' => 'message',
                'label' => 'Pesan',
            ],
            [
                'key' => 'country',
                'label' => 'Negara',
            ],
            [
                'key' => 'is_read',
                'label' => 'Status',
            ],
            [
                'key' => 'created_at',
                'label' => 'Tanggal',
            ],
            [
                'key' => 'action',
                'label' => 'Aksi',
                'sortable' => false,
            ],
        ];

        $rows = [];

        return view('admin.pages.inquiries.index', compact('columns', 'rows'));
    }

    public function view(Request $request)
    {
        $query = Inquiry::query();

        $tab = $request->get('tab', 'inbox');
        if ($tab === 'spam') {
            $query->spam();
        } else {
            $query->inbox();
        }

        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($builder) use ($searchTerm) {
                $builder->where('name', 'like', $searchTerm)
                    ->orWhere('company', 'like', $searchTerm)
                    ->orWhere('country', 'like', $searchTerm)
                    ->orWhere('email', 'like', $searchTerm)
                    ->orWhere('message', 'like', $searchTerm)
                    ->orWhere('spam_reason', 'like', $searchTerm);
            });
        }

        $filter = $request->get('filter', 'all');
        if ($tab === 'inbox') {
            if ($filter === 'read') {
                $query->where('is_read', true);
            } elseif ($filter === 'unread' || $filter === 'new') {
                $query->where('is_read', false);
            }
        }

        $allowedSorts = ['name', 'company', 'country', 'email', 'created_at'];
        $sort = $request->get('sort', 'created_at');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $direction = $request->get('direction', 'desc');
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $query->orderBy($sort, $direction);

        $inquiries = $query->paginate(10);

        return response()->json([
            'rows' => $inquiries->map(function ($inquiry) {
                $showUrl = e(route('inquiries.show', $inquiry));

                $messageHtml = $inquiry->message
                    ? '<p class="text-sm text-slate-700 dark:text-slate-300">' . e(Str::limit($inquiry->message, 45)) . '</p>'
                    : '<span class="text-slate-400">-</span>';

                if ($inquiry->is_spam && $inquiry->spam_reason) {
                    $markedAt = $inquiry->spam_marked_at
                        ? ' · ' . e(Carbon::parse($inquiry->spam_marked_at)->locale('id')->translatedFormat('d M Y H:i'))
                        : '';

                    $messageHtml .= '<p class="mt-1 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-amber-800">'
                        . e($inquiry->spam_reason) . $markedAt
                        . '</p>';
                }

                if ($inquiry->is_spam) {
                    $statusHtml = '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Spam</span>';
                    $toggleSpamAction = '<button type="button" @click="restoreInquiry(' . $inquiry->id . ')" class="text-xs font-bold uppercase tracking-wide text-emerald-600 hover:underline">Bukan Spam</button>';
                } else {
                    $statusHtml = $inquiry->is_read
                        ? '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Sudah dibaca</span>'
                        : '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Baru</span>';
                    $toggleSpamAction = '<button type="button" @click="markAsSpam(' . $inquiry->id . ')" class="text-xs font-bold uppercase tracking-wide text-amber-600 hover:underline">Mark as Spam</button>';
                }

                return [
                    'id' => $inquiry->id,
                    'name' => '
                    <div class="flex items-center gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">' . e($inquiry->name) . '</p>
                            <p class="text-xs text-slate-500 truncate">' . e($inquiry->email) . '</p>
                        </div>
                    </div>',
                    'message' => $messageHtml,
                    'country' => $inquiry->country ? e($inquiry->country) : '<span class="text-slate-400">-</span>',
                    'is_read' => $statusHtml,
                    'created_at' => Carbon::parse($inquiry->created_at)
                        ->locale('id')
                        ->translatedFormat('d M Y'),
                    'action' => '
                    <div class="flex items-center gap-3 whitespace-nowrap">
                        <a href="' . $showUrl . '" class="text-xs font-bold uppercase tracking-wide text-primary hover:underline">Lihat Pesan</a>
                        ' . $toggleSpamAction . '
                    </div>',
                ];
            }),
            'pagination' => [
                'current_page' => $inquiries->currentPage(),
                'last_page' => $inquiries->lastPage(),
                'total' => $inquiries->total(),
                'from' => $inquiries->firstItem(),
                'to' => $inquiries->lastItem(),
            ],
        ]);
    }

    public function stats()
    {
        return response()->json([
            'inbox_count' => Inquiry::inbox()->count(),
            'spam_count' => Inquiry::spam()->count(),
            'new_inquiry' => Inquiry::inbox()->where('is_read', false)->count(),
            'read_inquiry' => Inquiry::inbox()->where('is_read', true)->count(),
        ]);
    }

    public function show(Inquiry $inquiry)
    {
        return view('admin.pages.inquiries.inquiry-view', compact('inquiry'));
    }

    public function markRead(Inquiry $inquiry)
    {
        if (! $inquiry->is_read) {
            $inquiry->is_read = true;
            $inquiry->save();
        }

        if (request()->wantsJson()) {
            return response()->json([
                'message' => 'Inquiry ditandai sudah dibaca.',
                'is_read' => $inquiry->is_read,
            ]);
        }

        return back()->with('success', 'Inquiry ditandai sudah dibaca.');
    }

    public function markSpam(Request $request, Inquiry $inquiry)
    {
        $inquiry->update([
            'is_spam' => true,
            'spam_reason' => $request->input('reason') ?: 'Ditandai manual oleh admin',
            'spam_marked_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil dipindahkan ke folder Spam.',
                'is_spam' => $inquiry->is_spam,
                'spam_reason' => $inquiry->spam_reason,
                'spam_marked_at' => $inquiry->spam_marked_at?->locale('id')->translatedFormat('d M Y · H:i'),
            ]);
        }

        return back()->with('success', 'Pesan berhasil dipindahkan ke folder Spam.');
    }

    public function restore(Inquiry $inquiry)
    {
        $inquiry->update([
            'is_spam' => false,
            'spam_reason' => null,
            'spam_marked_at' => null,
        ]);

        if (request()->wantsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil dipulihkan ke Inbox Utama.',
                'is_spam' => $inquiry->is_spam,
            ]);
        }

        return back()->with('success', 'Pesan berhasil dipulihkan ke Inbox Utama.');
    }
}
```

### 7.2. Update `app/Http/Controllers/Admin/DashboardController.php`
Pada `DashboardController.php`, pastikan hanya inquiry bersih (`Inquiry::inbox()`) yang dihitung dan ditampilkan:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Product;
use App\Models\Visitor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.pages.dashboard');
    }

    public function stats()
    {
        $today = Carbon::today();
        $todayVisitors = Visitor::where('date', $today)->count();
        $monthVisitors = Visitor::whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->count();
        $totalVisitors = Visitor::count();

        $product_active = Product::where('is_active', true)->count();

        $new_inquiry = Inquiry::inbox()->where('is_read', false)->count();

        $product_this_month = Product::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->where('is_active', true)
            ->count();

        $inquiry_this_month = Inquiry::inbox()
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->where('is_read', false)
            ->count();

        $todayLabel = $today->locale('id')->translatedFormat('d F Y');
        $monthLabel = Carbon::now()->locale('id')->translatedFormat('F Y');

        $trendStart = $today->copy()->subDays(6);
        $visitorsByDate = Visitor::selectRaw('date, COUNT(*) as total')
            ->whereBetween('date', [$trendStart->toDateString(), $today->toDateString()])
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date');

        $trendLabels = [];
        $trendValues = [];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $today->copy()->subDays($daysAgo);
            $trendLabels[] = $date->locale('id')->translatedFormat('d M');
            $trendValues[] = (int) ($visitorsByDate[$date->toDateString()] ?? 0);
        }

        return response()->json([
            'product_active' => $product_active,
            'new_inquiry' => $new_inquiry,
            'product_this_month' => $product_this_month,
            'inquiry_this_month' => $inquiry_this_month,
            'today_visitor' => $todayVisitors,
            'today_label' => $todayLabel,
            'monthly_visitor' => $monthVisitors,
            'month_label' => $monthLabel,
            'total_visitor' => $totalVisitors,
            'visitor_trend' => [
                'labels' => $trendLabels,
                'data' => $trendValues,
            ],
        ]);
    }

    public function inquiry_view()
    {
        $inquiries = Inquiry::inbox()
            ->where('is_read', false)
            ->latest()
            ->paginate(5);

        return response()->json([
            'rows' => $inquiries->map(function ($inquiry) {
                return [
                    'id' => $inquiry->id,
                    'pengirim' => '<div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">'
                        . e($inquiry->name) . '
                            </p>
                            <p class="text-xs text-slate-500 truncate">'
                        . e($inquiry->email) . '
                            </p>
                        </div>',
                    'pesan' => $inquiry->message ? e(Str::limit($inquiry->message, 30)) : '<span class="text-slate-400">-</span>',
                    'negara' => $inquiry->country ? e($inquiry->country) : '<span class="text-slate-400">-</span>',
                    'status' => $inquiry->is_read
                        ? '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Sudah dibaca</span>'
                        : '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Baru</span>',
                    'tanggal' => Carbon::parse($inquiry->created_at)->locale('id')->translatedFormat('d M Y'),
                ];
            }),
            'pagination' => [
                'current_page' => $inquiries->currentPage(),
                'last_page' => $inquiries->lastPage(),
                'total' => $inquiries->total(),
                'from' => $inquiries->firstItem(),
                'to' => $inquiries->lastItem(),
            ],
        ]);
    }
}
```

### 7.3. Update `resources/views/admin/pages/inquiries/index.blade.php`
Ganti isi `resources/views/admin/pages/inquiries/index.blade.php` menjadi:
```blade
@extends('admin.layouts.app')
@section('title', 'Pertanyaan')
@section('page-header')
    <h2 class="text-lg font-bold text-primary">Pertanyaan</h2>
@endsection
@section('content')
    <div x-data="InquiriesTable()" x-init="init()" class="flex-1 overflow-y-auto p-8">
        <div x-data="{ show: false, message: '' }"
            @notify.window="message=$event.detail; show=true; setTimeout(()=>show=false,3000)" x-show="show" x-transition
            class="mt-4 mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700 flex justify-between">
            <span x-text="message"></span>
            <button @click="show=false">✕</button>
        </div>

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">Pertanyaan</h1>
                <p class="text-slate-500 mt-1">Pertanyaan dari pelanggan tentang produk atau layanan.</p>
            </div>
        </div>

        <!-- Tabs: Inbox Utama & Spam -->
        <div class="flex border-b border-primary/10 gap-8 mb-6">
            <button type="button" @click="switchTab('inbox')"
                :class="tab === 'inbox' ? 'border-b-2 border-primary text-primary font-bold' : 'text-slate-400 hover:text-slate-600 font-medium'"
                class="pb-3 text-sm flex items-center gap-2 transition-colors">
                <span>Inbox Utama</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold"
                    :class="tab === 'inbox' ? 'bg-primary text-white' : 'bg-slate-200 text-slate-600'"
                    x-text="stats.inbox_count"></span>
            </button>
            <button type="button" @click="switchTab('spam')"
                :class="tab === 'spam' ? 'border-b-2 border-red-500 text-red-600 font-bold' : 'text-slate-400 hover:text-slate-600 font-medium'"
                class="pb-3 text-sm flex items-center gap-2 transition-colors">
                <span>Spam</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold"
                    :class="tab === 'spam' ? 'bg-red-500 text-white' : 'bg-slate-200 text-slate-600'"
                    x-text="stats.spam_count"></span>
            </button>
        </div>

        <!-- Stat Cards (Hanya di Tab Inbox) -->
        <div x-show="tab === 'inbox'" class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div @click="setFilter('unread')" role="button" :aria-pressed="filter === 'unread'"
                class="cursor-pointer bg-white dark:bg-slate-800/50 p-6 rounded-xl border border-primary/10 shadow-sm transition"
                :class="filter === 'unread' ? 'ring-2 ring-primary/30 border-primary/50 bg-primary/5 shadow-lg' : ''">
                <p class="text-sm text-slate-500 font-medium">Baru</p>
                <h3 class="text-3xl font-black mt-1" x-text="stats.new_inquiry"></h3>
                <div class="mt-2 flex items-center gap-1 text-xs text-primary font-bold">
                    <span x-text="'Ada ' + stats.new_inquiry + ' Pesan Belum Dibaca'"></span>
                </div>
            </div>
            <div @click="setFilter('read')" role="button" :aria-pressed="filter === 'read'"
                class="cursor-pointer bg-white dark:bg-slate-800/50 p-6 rounded-xl border border-primary/10 shadow-sm transition"
                :class="filter === 'read' ? 'ring-2 ring-primary/30 border-primary/50 bg-primary/5 shadow-lg' : ''">
                <p class="text-sm text-slate-500 font-medium">Sudah Dibaca</p>
                <h3 class="text-3xl font-black mt-1 text-primary" x-text="stats.read_inquiry"></h3>
                <div class="mt-2 flex items-center gap-1 text-xs text-slate-400">
                    <span x-text="'Ada ' + stats.read_inquiry + ' Pesan Sudah Dibaca'"></span>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="bg-white dark:bg-background-dark border border-primary/10 rounded-xl p-4 mb-6 shadow-sm">
            <div class="flex flex-col lg:flex-row gap-4">
                <div class="flex-1 relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                        search
                    </span>
                    <input type="text" placeholder="Cari nama, email, perusahaan, atau isi pesan..." x-model.debounce.400ms="search"
                        class="w-full pl-10 pr-4 py-2 border border-primary/10 rounded-lg focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none bg-background-light/30 transition-all text-sm">
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white dark:bg-background-dark border border-primary/10 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <x-admin.table :columns="$columns" />
            </div>

            <!-- Pagination -->
            <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-t border-primary/10">
                <p class="text-xs text-slate-500 text-center sm:text-left">
                    Showing
                    <span x-text="pagination.from ?? 0"></span>
                    to
                    <span x-text="pagination.to ?? 0"></span>
                    of
                    <span x-text="pagination.total ?? 0"></span>
                    inquiries
                </p>

                <div class="flex items-center justify-center sm:justify-end gap-1 flex-wrap">
                    <button @click="goTo(pagination.current_page - 1)" :disabled="pagination.current_page <= 1"
                        class="px-2 py-1 rounded border border-primary/10 text-slate-400 hover:bg-primary/5 transition-colors">
                        <span class="material-symbols-outlined !text-lg">chevron_left</span>
                    </button>

                    <template x-for="page in pagination.last_page" :key="page">
                        <button @click="goTo(page)" :class="page === pagination.current_page ? 'bg-primary text-white' : 'border'"
                            class="px-3 py-1 rounded text-xs">
                            <span x-text="page"></span>
                        </button>
                    </template>

                    <button @click="goTo(pagination.current_page + 1)"
                        :disabled="pagination.current_page >= pagination.last_page"
                        class="px-2 py-1 rounded border border-primary/10 text-slate-400 hover:bg-primary/5 transition-colors">
                        <span class="material-symbols-outlined !text-lg">chevron_right</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

<script>
    function InquiriesTable() {
        return {
            rows: [],
            pagination: {
                current_page: 1,
                last_page: 1,
                total: 0,
                from: 0,
                to: 0
            },

            stats: {
                inbox_count: 0,
                spam_count: 0,
                new_inquiry: 0,
                read_inquiry: 0
            },

            tab: new URLSearchParams(window.location.search).get('tab') === 'spam' ? 'spam' : 'inbox',
            search: '',
            sort: 'created_at',
            direction: 'desc',
            page: 1,
            filter: 'all',

            init() {
                this.$watch('search', () => {
                    this.page = 1
                    this.load()
                    this.loadStats()
                })

                this.load()
                this.loadStats()
            },

            async load() {
                try {
                    const params = new URLSearchParams({
                        tab: this.tab,
                        search: this.search,
                        sort: this.sort,
                        direction: this.direction,
                        page: this.page,
                        filter: this.filter
                    })

                    const res = await fetch(`/cpl-admin/inquiries-data?${params}`)
                    if (!res.ok) {
                        throw new Error(`Request failed with status ${res.status}`)
                    }

                    const data = await res.json()
                    this.rows = data.rows ?? []
                    this.pagination = data.pagination ?? this.pagination
                } catch (error) {
                    console.error('Error Loading Inquiries:', error)
                }
            },

            switchTab(nextTab) {
                if (this.tab === nextTab) return
                this.tab = nextTab
                this.filter = 'all'
                this.page = 1
                this.load()
                this.loadStats()
            },

            setFilter(filterValue) {
                const nextFilter = this.filter === filterValue ? 'all' : filterValue
                this.filter = nextFilter
                this.page = 1
                this.load()
            },

            async loadStats() {
                const res = await fetch('/cpl-admin/inquiry-stats')
                if (res.ok) {
                    this.stats = await res.json()
                }
            },

            async markAsSpam(id) {
                await this.sendPatchAction(`/cpl-admin/inquiries/${id}/mark-spam`, 'Pesan dipindahkan ke Spam.')
            },

            async restoreInquiry(id) {
                await this.sendPatchAction(`/cpl-admin/inquiries/${id}/restore`, 'Pesan dipulihkan ke Inbox Utama.')
            },

            async sendPatchAction(url, fallbackMessage) {
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        }
                    })

                    if (!res.ok) {
                        throw new Error(`Action failed with status ${res.status}`)
                    }

                    const data = await res.json()
                    await Promise.all([this.load(), this.loadStats()])

                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: data.message || fallbackMessage
                    }))
                } catch (error) {
                    console.error(error)
                }
            },

            changeSort(field) {
                if (this.sort === field) {
                    this.direction = this.direction === 'asc' ? 'desc' : 'asc'
                } else {
                    this.sort = field
                    this.direction = 'asc'
                }

                this.page = 1
                this.load()
                this.loadStats()
            },

            goTo(page) {
                const lastPage = this.pagination.last_page ?? 1
                if (!page || page < 1 || page > lastPage || page === this.pagination.current_page) {
                    return
                }

                this.page = page
                this.load()
                this.loadStats()
            }
        }
    }
</script>
```

### 7.4. Update `resources/views/admin/pages/inquiries/inquiry-view.blade.php`
Ganti isi `resources/views/admin/pages/inquiries/inquiry-view.blade.php` menjadi:
```blade
@extends('admin.layouts.app')
@section('title', 'Inquiry')
@section('page-header')
    <h2 class="text-lg font-bold text-primary">Inquiry</h2>
@endsection
@section('content')
    @php
        $statusLabel = $inquiry->is_read ? 'Sudah Dibaca' : 'Baru';
        $statusClasses = $inquiry->is_read
            ? 'bg-slate-100 text-slate-700'
            : 'bg-primary/20 text-primary';
    @endphp

    <div class="flex-1 overflow-y-auto bg-background-light dark:bg-background-dark p-6 md:p-10">
        <!-- Toast Notification -->
        <div x-data="{ show: false, message: '' }"
            @notify.window="message=$event.detail; show=true; setTimeout(()=>show=false,3000)" x-show="show" x-transition
            class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700 flex justify-between">
            <span x-text="message"></span>
            <button @click="show=false">✕</button>
        </div>

        @if (session('success'))
            <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($inquiry->is_spam)
            <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-sm font-bold flex items-center gap-2">
                        <span class="material-symbols-outlined text-base text-amber-600">warning</span>
                        Pesan ini berada di folder Spam
                    </p>
                    <p class="text-xs mt-1">
                        <strong>Alasan:</strong> {{ $inquiry->spam_reason ?: '-' }}
                        @if ($inquiry->spam_marked_at)
                            · <strong>Ditandai pada:</strong> {{ $inquiry->spam_marked_at->locale('id')->translatedFormat('d M Y · H:i') }}
                        @endif
                    </p>
                </div>
                <form action="{{ route('cpl.inquiries.restore', $inquiry) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition-colors">
                        Bukan Spam (Pulihkan ke Inbox)
                    </button>
                </form>
            </div>
        @endif

        <!-- Header Actions -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-3 flex-wrap">
                    <h2 class="text-3xl font-black text-slate-900 dark:text-slate-100 tracking-tight leading-none">
                        {{ $inquiry->name }}
                    </h2>
                    <span id="inquiry-status-badge"
                        class="text-xs font-bold px-2.5 py-1 rounded uppercase tracking-wide {{ $statusClasses }}">{{ $statusLabel }}</span>
                    @if ($inquiry->is_spam)
                        <span class="text-xs font-bold px-2.5 py-1 rounded uppercase tracking-wide bg-red-100 text-red-700">Spam</span>
                    @endif
                </div>
                <p class="text-slate-500 dark:text-slate-400 flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">event</span>
                    Received on {{ $inquiry->created_at->format('F j, Y · H:i') }}
                    {{ config('app.timezone') ? '· ' . config('app.timezone') : '' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (! $inquiry->is_spam)
                    <form action="{{ route('cpl.inquiries.mark-spam', $inquiry) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="px-5 h-11 bg-amber-500 text-white font-bold rounded-lg hover:bg-amber-600 transition-all flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-lg">report</span>
                            Mark as Spam
                        </button>
                    </form>
                @endif
                <button id="mark-read-button"
                    type="button"
                    onclick="markInquiryAsRead('{{ route('cpl.inquiries.mark-read', $inquiry) }}')"
                    @disabled($inquiry->is_read)
                    class="flex-1 md:flex-none px-6 h-11 bg-primary text-white font-bold rounded-lg hover:bg-primary/90 disabled:opacity-50 transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-lg">mark_email_read</span>
                    Tandai Sebagai Dibaca
                </button>
            </div>
        </div>

        <!-- Inquiry Details Card -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Buyer Information -->
            <div class="lg:col-span-1 flex flex-col gap-6">
                <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-primary/5">
                    <h3 class="text-xs font-bold text-primary uppercase tracking-widest mb-4">Profile Pengirim</h3>
                    <div class="space-y-4 text-slate-900 dark:text-slate-100">
                        <div>
                            <p class="text-xs text-slate-400 font-medium uppercase mb-1">Perusahaan</p>
                            <p class="text-sm font-bold">{{ $inquiry->company ?: '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 font-medium uppercase mb-1">Negara</p>
                            <p class="text-sm font-bold flex items-center gap-2">
                                {{ $inquiry->country ?: '-' }}
                                <span class="material-symbols-outlined text-sm text-slate-400">flag</span>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 font-medium uppercase mb-1">Email</p>
                            <a class="text-sm font-bold text-primary hover:underline"
                                href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400 font-medium uppercase mb-1">Nomor Telepon</p>
                            <p class="text-sm font-bold">{{ $inquiry->phone ?: '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message Content -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-xl p-8 shadow-sm border border-primary/5 min-h-[400px] md:min-h-[500px]">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-primary/5">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Isi Pesan</h3>
                        <span class="material-symbols-outlined text-slate-300">format_quote</span>
                    </div>

                    <div class="prose dark:prose-invert max-w-none text-slate-700 dark:text-slate-300 leading-relaxed">
                        {!! nl2br(e($inquiry->message)) !!}
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Navigation -->
        <div class="mt-8 pt-6 border-t border-primary/10 flex justify-between items-center text-sm">
            <a href="{{ route('cpl.inquiry-view', $inquiry->is_spam ? ['tab' => 'spam'] : []) }}"
                class="flex items-center gap-2 text-slate-500 hover:text-primary transition-colors">
                <span class="material-symbols-outlined">chevron_left</span>
                Kembali
            </a>
        </div>
    </div>

    <script>
        function markInquiryAsRead(url) {
            if (!url) return

            const tokenElement = document.querySelector('meta[name="csrf-token"]')
            const token = tokenElement ? tokenElement.getAttribute('content') : ''

            fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                }
            })
                .then((response) => {
                    if (!response.ok) {
                        return response.text().then((body) => {
                            throw new Error(body || 'Unable to mark inquiry as read.')
                        })
                    }
                    return response.json()
                })
                .then((payload) => {
                    const badge = document.getElementById('inquiry-status-badge')
                    if (badge) {
                        badge.textContent = 'Sudah Dibaca'
                        badge.classList.remove('bg-primary/20', 'text-primary')
                        badge.classList.add('bg-slate-100', 'text-slate-700')
                    }

                    const button = document.getElementById('mark-read-button')
                    if (button) {
                        button.disabled = true
                    }

                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: payload.message || 'Inquiry ditandai sudah dibaca.'
                    }))
                })
                .catch((error) => {
                    console.error(error)
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: 'Gagal memperbarui status inquiry.'
                    }))
                })
        }
    </script>
@endsection
```

---

## 8. Langkah 7 — Feature Tests (`tests/Feature/InquiryAntiSpamTest.php`)

Buat file baru `tests/Feature/InquiryAntiSpamTest.php` menggunakan Pest:
```php
<?php

use App\Mail\NewInquiryNotification;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\User;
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
    ]);

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
    ]);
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
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 200),
    ]);

    $response = $this->post(route('contact.store', 'en'), validPayload());

    $response->assertRedirect(route('contact', 'en'));
    $response->assertSessionHas('success');
    expect(Inquiry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('rate limits repeated submissions from the same IP', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('contact.store', 'en'), validPayload())->assertRedirect();
    }

    $sixth = $this->post(route('contact.store', 'en'), validPayload());
    $sixth->assertSessionHasErrors('rate_limit');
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

it('flags inquiry containing URL or spam keyword as spam without sending email', function () {
    $this->post(route('contact.store', 'id'), validPayload([
        'message' => 'Promo jasa SEO dan backlink murah kunjungi https://promo.xyz sekarang!',
    ]))->assertSessionHas('success');

    $inquiry = Inquiry::first();
    expect($inquiry)->not->toBeNull()
        ->and($inquiry->is_spam)->toBeTrue()
        ->and($inquiry->spam_reason)->toContain('Mengandung tautan/URL')
        ->and($inquiry->spam_marked_at)->not->toBeNull();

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

it('separates inbox and spam tabs, supports mark as spam and restore, and disallows delete', function () {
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
```

Jalankan test:
```bash
php artisan test tests/Feature/InquiryAntiSpamTest.php
```

---

## 9. Checklist Pemenuhan Spesifikasi

| Kebutuhan | Lokasi Implementasi |
| :--- | :--- |
| Validasi Tak Terlihat (Honeypot, Waktu Buka Halaman, Cloudflare Turnstile) | Bagian **2, 4.1, 5.2, 5.3, 5.4** |
| Pembatasan Frekuensi (Rate Limiting per IP) | Bagian **2.4, 5.1, 5.5, 6.2** |
| Pemblokiran Otomatis untuk Bot + Pesan Sukses Palsu (Tanpa Simpan DB) | Bagian **4.1, 6.1** |
| Pemeriksaan Isi Pesan (URL, Kata Kunci, Email Sementara) | Bagian **2.4, 4.2** |
| Pelabelan Status (`is_spam`, `spam_reason`, tetap tersimpan di DB) | Bagian **3.1, 3.2, 4.2, 6.1** |
| Pengiriman Notifikasi Selektif (Hanya Inbox Utama) | Bagian **4.3, 6.1** |
| Pemisahan Tampilan (Tab Inbox & Tab Spam + Counter) | Bagian **7.1, 7.2, 7.3** |
| Tindakan Manual "Mark as Spam" + Catatan Waktu | Bagian **6.2, 7.1, 7.3, 7.4** |
| Pemulihan Data "Bukan Spam" (Restore ke Inbox Utama) | Bagian **6.2, 7.1, 7.3, 7.4** |
| Arsip Permanen (Tanpa Hapus Permanen) | Bagian **6.2, 7.1** |
