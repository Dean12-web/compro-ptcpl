# Panduan Implementasi Anti-Spam, Filtering Inquiry, dan Manajemen Inbox/Spam (`compro-ptcpl`)

Dokumen ini disesuaikan langsung dengan struktur, konvensi route, controller, Alpine.js, Blade component, dan model yang ada pada project **compro-ptcpl** (Laravel 11 + Tailwind CSS + Alpine.js).

---

## 1. Peta Komponen `compro-ptcpl` yang Terkait

| Bagian | File di `compro-ptcpl` | Kondisi Saat Ini |
| :--- | :--- | :--- |
| **Model & Migrasi** | `app/Models/Inquiry.php`<br>`database/migrations/2026_03_04_073814_create_inquiries_table.php` | Kolom: `name`, `company`, `country`, `email`, `phone`, `message`, `is_read`. Belum ada status spam & alasan. |
| **Form Publik Aktif** | `resources/views/front/pages/contact.blade.php`<br>`resources/views/front/pages/home.blade.php` (`#quotation`, `origin=home`) | Keduanya `POST` ke `route('contact.store', app()->getLocale())`. |
| **Form Belum Aktif** | `resources/views/front/components/modal_form.blade.php` | Belum di-`@include` di mana pun dan form-nya belum punya `action`, `method`, atau atribut `name`. |
| **Layout Publik** | `resources/views/front/layouts/app.blade.php` | Belum memiliki `@stack('scripts')` untuk memuat script Cloudflare Turnstile. |
| **Controller Publik** | `app/Http/Controllers/Front/ContactController.php` | `store()` langsung `Inquiry::create($validated)` lalu redirect dengan `__('general.contact_form_success')`. |
| **Pengaturan Email** | `app/Models/Setting.php` (`company_email`)<br>`database/seeders/SettingSeeder.php` (`info@ptcpl.com`) | Bisa dijadikan penerima notifikasi default bila `INQUIRY_NOTIFY_EMAIL` tidak diisi di `.env`. |
| **Admin Inquiries** | `app/Http/Controllers/Admin/InquiryController.php`<br>`resources/views/admin/pages/inquiries/index.blade.php`<br>`resources/views/admin/pages/inquiries/inquiry-view.blade.php`<br>`resources/views/admin/components/table.blade.php` | Memakai Alpine.js `InquiriesTable()` + `<x-admin.table :columns="$columns" />` yang fetch ke `/cpl-admin/inquiries-data` dan `/cpl-admin/inquiry-stats`. |
| **Admin Dashboard** | `app/Http/Controllers/Admin/DashboardController.php`<br>`resources/views/admin/pages/dashboard.blade.php` | Mengambil data dari `/cpl-admin/dashboard-stats` dan `/cpl-admin/dashboard-inquiry-view` (masih menghitung semua inquiry tanpa filter `is_spam = false`). |
| **Routing** | `routes/web.php` | Grup `{locale}` (`en\|id`) untuk `contact.store`, dan grup `cpl-admin` (`auth`, `verified`) untuk `inquiries` resource (`Route::resource('/inquiries', InquiryController::class)`), `cpl.inquiry-view`, `cpl.inquiries.mark-read`, dll. |

---

## 2. Langkah 1 — Konfigurasi Environment, Turnstile & Aturan Spam

### 2.1. Update `.env` dan `.env.example`
Tambahkan key berikut:
```env
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
INQUIRY_NOTIFY_EMAIL=
```
- Untuk pengembangan lokal di `APP_ENV=local`, Anda dapat memakai dummy test key resmi Cloudflare Turnstile (`1x00000000000000000000AA` untuk always-pass site key dan `1x0000000000000000000000000000000AA` untuk always-pass secret key), atau melewati verifikasi hanya saat `app()->environment('local')` jika key belum diset.
- Jika `INQUIRY_NOTIFY_EMAIL` kosong, sistem akan fallback ke `Setting::first()?->company_email` (yang dikelola dari menu **Pengaturan -> Informasi Umum** di `cpl-admin/setting`).

### 2.2. Update `config/services.php`
Tambahkan konfigurasi Turnstile di `config/services.php`:
```php
'turnstile' => [
    'site_key' => env('TURNSTILE_SITE_KEY'),
    'secret_key' => env('TURNSTILE_SECRET_KEY'),
],
```

### 2.3. Buat `config/inquiry.php`
Buat file konfigurasi baru `config/inquiry.php` agar aturan filter bisa disesuaikan tanpa mengubah kode controller:
```php
<?php

return [
    // Minimum waktu (detik) antara halaman/form dirender sampai disubmit
    'min_submit_seconds' => 3,

    // Rate limit per IP
    'rate_limit_max_attempts' => 5,
    'rate_limit_decay_minutes' => 10,

    // Email tujuan notifikasi inquiry bersih (fallback ke Setting::first()->company_email)
    'notify_email' => env('INQUIRY_NOTIFY_EMAIL'),

    // Kata kunci promosi/spam (case-insensitive, dicek dengan word boundary)
    'suspicious_keywords' => [
        'judi', 'slot', 'gacor', 'togel', 'casino', 'poker', 'sbobet',
        'kripto', 'crypto', 'bitcoin', 'forex', 'binary option',
        'jasa seo', 'seo service', 'backlink', 'guest post', 'link building',
        'pinjol', 'obat kuat', 'viagra',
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
    ],
];
```

---

## 3. Langkah 2 — Migrasi Database & Model `Inquiry`

### 3.1. Buat Migrasi
Jalankan:
```bash
php artisan make:migration add_spam_fields_to_inquiries_table --table=inquiries
```
Isi migrasi (`up()` dan `down()`):
```php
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
```
Lalu jalankan `php artisan migrate`. Data inquiry yang sudah ada sebelumnya (termasuk hasil `InquiriesSeeder`) otomatis bernilai `is_spam = false` sehingga tetap aman berada di Inbox Utama.

### 3.2. Update `app/Models/Inquiry.php`
Sesuaikan `$fillable`, `$casts`, dan tambahkan *scope* agar seragam di `ContactController`, `InquiryController`, dan `DashboardController`:
```php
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

public function scopeInbox($query)
{
    return $query->where('is_spam', false);
}

public function scopeSpam($query)
{
    return $query->where('is_spam', true);
}
```

---

## 4. Langkah 3 — Layer 1: Validasi Tak Terlihat, Rate Limiting & Silent Block

### 4.1. Update Layout Publik (`resources/views/front/layouts/app.blade.php`)
Tambahkan `@stack('scripts')` tepat sebelum `</body>` agar halaman yang memiliki form inquiry (`home` dan `contact`) dapat memuat script Cloudflare Turnstile tanpa duplikasi:
```blade
        @include('front.layouts.footer')
    </div>
    @stack('scripts')
</body>
```

### 4.2. Buat Partial Form Guard (`resources/views/front/components/inquiry_guard_fields.blade.php`)
Karena `compro-ptcpl` memiliki 2 form aktif (`contact.blade.php` dan `home.blade.php`), buat satu partial Blade agar tidak terjadi duplikasi markup:
```blade
{{-- Honeypot: jangan gunakan type="hidden", sembunyikan secara visual & aksesibilitas --}}
<div style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;" aria-hidden="true">
    <label for="website_url">Website</label>
    <input type="text" id="website_url" name="website" value="" tabindex="-1" autocomplete="off">
</div>

{{-- Timestamp terenkripsi saat form dirender --}}
<input type="hidden" name="_form_rendered_at" value="{{ encrypt(now()->timestamp) }}">

{{-- Widget Cloudflare Turnstile --}}
@if(config('services.turnstile.site_key'))
    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
@endif

@once
    @push('scripts')
        @if(config('services.turnstile.site_key'))
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
    @endpush
@endonce
```
Lalu sisipkan `@include('front.components.inquiry_guard_fields')` di dalam `<form>` pada:
1. `resources/views/front/pages/contact.blade.php` (sebelum tombol `<button type="submit">`).
2. `resources/views/front/pages/home.blade.php` (sebelum tombol `<button type="submit">`).
   > **Catatan minor pada `home.blade.php`**: saat ini `<textarea name="message" ...>` di baris 245–250 memiliki spasi/newline di sekitar `{{ old('message') }}`. Rapikan menjadi `<textarea ...>{{ old('message') }}</textarea>` agar tidak muncul spasi awal di input pesan.
   > **Catatan `modal_form.blade.php`**: file `resources/views/front/components/modal_form.blade.php` saat ini tidak dipakai di halaman mana pun. Jika suatu saat diaktifkan, hubungkan ke `route('contact.store', app()->getLocale())`, tambahkan `name="..."` pada input, serta `@include('front.components.inquiry_guard_fields')`.

### 4.3. Rate Limiting Berbasis IP
1. Di `app/Providers/AppServiceProvider.php` (dalam `boot()`):
   ```php
   use Illuminate\Cache\RateLimiting\Limit;
   use Illuminate\Http\Request;
   use Illuminate\Support\Facades\RateLimiter;

   RateLimiter::for('contact-inquiry', function (Request $request) {
       $max = (int) config('inquiry.rate_limit_max_attempts', 5);
       $minutes = (int) config('inquiry.rate_limit_decay_minutes', 10);

       return Limit::perMinutes($minutes, $max)->by($request->ip());
   });
   ```
2. Di `routes/web.php`, pasang middleware `throttle:contact-inquiry` pada route `contact.store`:
   ```php
   Route::post('/contact', [ContactController::class, 'store'])
       ->middleware('throttle:contact-inquiry')
       ->name('contact.store');
   ```
   *(Jika Anda ingin saat limit terlampaui pengunjung diarahkan kembali dengan pesan error ramah sesuai locale `id`/`en` alih-alih halaman 429 standar, tambahkan response callback berikut pada `Limit::perMinutes(...)` dan tambahkan key `'contact_rate_limited'` di `resources/lang/id/general.php` dan `resources/lang/en/general.php`):*
   ```php
   ->response(function (Request $request, array $headers) {
       return back()
           ->withErrors(['rate_limit' => __('general.contact_rate_limited')])
           ->withInput($request->except(['website', '_form_rendered_at', 'cf-turnstile-response']));
   });
   ```
   - `resources/lang/id/general.php`: `'contact_rate_limited' => 'Terlalu banyak pengiriman pesan dalam waktu singkat. Silakan coba lagi beberapa menit lagi.'`
   - `resources/lang/en/general.php`: `'contact_rate_limited' => 'Too many inquiries submitted in a short time. Please try again in a few minutes.'`

### 4.4. Service Bot Guard (`app/Services/InquiryBotGuard.php`)
Buat `app/Services/InquiryBotGuard.php` dengan method `isBot(Request $request): bool`:
1. **Cek Honeypot**: jika `$request->filled('website')` → `return true`.
2. **Cek Waktu Pengisian Form**:
   - Ambil `$request->input('_form_rendered_at')`, dekripsi dengan `decrypt(...)` di dalam `try/catch (DecryptException)`.
   - Jika tidak ada, gagal dekripsi, atau `(now()->timestamp - (int) $renderedAt) < config('inquiry.min_submit_seconds', 3)` → `return true`.
3. **Cek Cloudflare Turnstile**:
   - Jika `config('services.turnstile.secret_key')` terisi:
     - Ambil `$token = $request->input('cf-turnstile-response')`. Jika kosong → `return true`.
     - Kirim request via `Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', ['secret' => ..., 'response' => $token, 'remoteip' => $request->ip()])`.
     - Jika `! $response->successful()` atau `! $response->json('success', false)` → `return true`.
   - *(Jika secret key kosong dan bukan environment `local`, anggap gagal atau log warning sesuai kebijakan deployment Anda).*

### 4.5. Silent Block di `ContactController::store`
Pada `app/Http/Controllers/Front/ContactController.php`:
1. Di awal `store(Request $request, $locale, InquiryBotGuard $botGuard, InquirySpamDetector $spamDetector)`:
   ```php
   if ($botGuard->isBot($request)) {
       return $this->successRedirect($request, $locale);
   }
   ```
   Di mana `successRedirect()` mengembalikan redirect ke `home` (jika `$request->input('origin') === 'home'`) atau `contact` dengan `->with('success', __('general.contact_form_success'))` — **tanpa validasi lanjutan, tanpa `Inquiry::create()`, dan tanpa mengirim email**.

---

## 5. Langkah 4 — Layer 2: Pemeriksaan Isi Pesan & Notifikasi Selektif

### 5.1. Service Deteksi Konten (`app/Services/InquirySpamDetector.php`)
Buat `app/Services/InquirySpamDetector.php` dengan method `inspect(array $data): array`:
1. Inisialisasi `$reasons = []`.
2. Gabungkan teks yang diperiksa (`$content = trim(($data['message'] ?? '') . ' ' . ($data['company'] ?? ''))`).
3. **Deteksi URL / Tautan**:
   - Gunakan regex seperti `/(https?:\/\/|www\.)\S+|\b[a-z0-9-]+\.(com|net|org|xyz|top|info|click|bid|site|online|id|co\.id)\/\S*/i`.
   - Jika cocok → tambahkan `"Mengandung tautan/URL"` ke `$reasons`.
4. **Deteksi Kata Kunci Mencurigakan**:
   - Loop `config('inquiry.suspicious_keywords', [])`:
   - Gunakan `preg_match('/\b' . preg_quote($keyword, '/') . '\b/iu', $content)`.
   - Jika cocok → tambahkan `"Kata kunci mencurigakan: {$keyword}"` ke `$reasons`.
5. **Deteksi Domain Email Sementara**:
   - Ambil domain dari `$data['email']` (`Str::lower(Str::after($data['email'], '@'))`).
   - Jika berada dalam `config('inquiry.disposable_domains', [])` → tambahkan `"Domain email sementara ({$domain})"` ke `$reasons`.
6. Kembalikan:
   ```php
   return [
       'is_spam' => count($reasons) > 0,
       'spam_reason' => count($reasons) > 0 ? implode('; ', $reasons) : null,
       'spam_marked_at' => count($reasons) > 0 ? now() : null,
   ];
   ```

### 5.2. Mailable Notifikasi (`app/Mail/NewInquiryNotification.php`)
Buat Mailable:
```bash
php artisan make:mail NewInquiryNotification --markdown=emails.inquiries.new
```
- Terima `public Inquiry $inquiry` pada constructor.
- Subject contoh: `Inquiry Baru dari {$inquiry->name} - PT Cendana Putera Lestari`.
- Template `resources/views/emails/inquiries/new.blade.php` menampilkan nama, perusahaan, negara, email, telepon, isi pesan, serta tombol tautan ke `route('inquiries.show', $inquiry)`.

### 5.3. Simpan & Notifikasi Selektif di `ContactController::store`
Setelah lolos bot guard dan `$request->validate(...)`:
```php
$spamResult = $spamDetector->inspect($validated);

$inquiry = Inquiry::create([
    ...$validated,
    'is_spam' => $spamResult['is_spam'],
    'spam_reason' => $spamResult['spam_reason'],
    'spam_marked_at' => $spamResult['spam_marked_at'],
]);

if (! $inquiry->is_spam) {
    $recipient = config('inquiry.notify_email') ?: Setting::first()?->company_email;

    if ($recipient) {
        Mail::to($recipient)->send(new NewInquiryNotification($inquiry));
    }
}

return $this->successRedirect($request, $locale);
```
> **Catatan**: Periksa `MAIL_MAILER` di `.env` saat deploy. Pada project ini default `.env.example` adalah `MAIL_MAILER=log`.

---

## 6. Langkah 5 — Layer 3: Admin Inbox & Spam, Mark/Restore, dan Arsip Permanen

### 6.1. Sesuaikan `routes/web.php`
Di dalam grup `Route::prefix('cpl-admin')->middleware(['auth', 'verified'])->group(...)`:
1. Batasi resource route agar **tidak ada route `destroy`** (menjamin arsip permanen):
   ```php
   Route::resource('/inquiries', InquiryController::class)->only(['index', 'show']);
   ```
2. Pertahankan route existing dan tambahkan route spam/restore:
   ```php
   Route::patch('/inquiries/{inquiry}/mark-read', [InquiryController::class, 'markRead'])->name('cpl.inquiries.mark-read');
   Route::patch('/inquiries/{inquiry}/mark-spam', [InquiryController::class, 'markSpam'])->name('cpl.inquiries.mark-spam');
   Route::patch('/inquiries/{inquiry}/restore', [InquiryController::class, 'restore'])->name('cpl.inquiries.restore');
   Route::get('/inquiry-stats', [InquiryController::class, 'stats']);
   Route::get('/inquiries-data', [InquiryController::class, 'view'])->name('cpl.inquiries-data');
   Route::get('/inquiry-view', [InquiryController::class, 'index'])->name('cpl.inquiry-view');
   ```

### 6.2. Update `app/Http/Controllers/Admin/InquiryController.php`
Sesuaikan dengan struktur tabel `<x-admin.table :columns="$columns" />` yang sudah ada:
1. **`index()`**:
   - Tambahkan kolom atau tampilkan info alasan spam di kolom `message` / kolom `status` agar cocok dengan desktop & mobile view di `resources/views/admin/components/table.blade.php` (yang merender `row['key']` untuk setiap `$columns`).
   - Opsi paling bersih tanpa merusak struktur tabel Inbox: tetap gunakan 6 kolom (`name`, `message`, `country`, `is_read`, `created_at`, `action`), lalu pada `message` sertakan badge kecil `spam_reason` ketika `$inquiry->is_spam === true`, dan pada `is_read` tampilkan badge `Spam` bila `$inquiry->is_spam === true`.
2. **`view(Request $request)`**:
   - Ambil `$tab = $request->get('tab', 'inbox');` (`inbox` atau `spam`).
   - Terapkan filter:
     ```php
     if ($tab === 'spam') {
         $query->spam();
     } else {
         $query->inbox();
     }
     ```
   - Terapkan filter `read`/`unread` hanya saat `$tab === 'inbox'` (atau tetap izinkan keduanya).
   - Pada pencarian (`search`), selain `name`, `company`, `country`, `email`, boleh tambahkan `orWhere('message', 'like', $searchTerm)` dan `orWhere('spam_reason', 'like', $searchTerm)`.
   - Pada `action` di JSON row (mengikuti pola `@click` di `ProductApiController.php` & `TestimonialController.php` yang bekerja langsung di dalam `<x-admin.table>`):
     - Selalu ada `<a href="{$showUrl}">Lihat Pesan</a>`.
     - Jika `$inquiry->is_spam`: tambahkan tombol quick action **"Bukan Spam"** dengan `@click="restoreInquiry(' . $inquiry->id . ')"`.
     - Jika `! $inquiry->is_spam`: tambahkan tombol quick action **"Mark as Spam"** dengan `@click="markAsSpam(' . $inquiry->id . ')"`.
   - Untuk kolom `message` / `is_read` saat `$inquiry->is_spam`: tampilkan badge alasan `$inquiry->spam_reason` dan waktu `$inquiry->spam_marked_at?->locale('id')->translatedFormat('d M Y · H:i')` agar admin bisa langsung melihat alasan & waktu penandaan.
3. **`stats()`**:
   Kembalikan total per tab dan status baca di Inbox:
   ```php
   return response()->json([
       'inbox_count' => Inquiry::inbox()->count(),
       'spam_count' => Inquiry::spam()->count(),
       'new_inquiry' => Inquiry::inbox()->where('is_read', false)->count(),
       'read_inquiry' => Inquiry::inbox()->where('is_read', true)->count(),
   ]);
   ```
4. **`markSpam(Request $request, Inquiry $inquiry)`**:
   ```php
   $inquiry->update([
       'is_spam' => true,
       'spam_reason' => $request->input('reason') ?: 'Ditandai manual oleh admin',
       'spam_marked_at' => now(),
   ]);
   ```
   Kembalikan JSON (`message`, `is_spam`, `spam_reason`, `spam_marked_at`) jika `request()->wantsJson()`, atau `back()->with('success', ...)`.
5. **`restore(Inquiry $inquiry)`**:
   ```php
   $inquiry->update([
       'is_spam' => false,
       'spam_reason' => null,
       'spam_marked_at' => null,
   ]);
   ```
   Kembalikan JSON (`message`, `is_spam`) jika `request()->wantsJson()`, atau `back()->with('success', ...)`.
6. **Hapus method `destroy()`** dari `InquiryController` agar tidak ada fitur hapus permanen.

### 6.3. Update `app/Http/Controllers/Admin/DashboardController.php`
Agar pesan spam tidak mengotori angka statistik dan daftar *"Pesan Terbaru"* di dashboard:
- Di `stats()`: ubah query `$new_inquiry` dan `$inquiry_this_month` menjadi `Inquiry::inbox()->where('is_read', false)...`.
- Di `inquiry_view()`: ubah menjadi `Inquiry::inbox()->where('is_read', false)->latest()->paginate(5)` (sekalian tambahkan `latest()` agar yang tampil benar-benar pesan terbaru).

### 6.4. Update View `resources/views/admin/pages/inquiries/index.blade.php`
1. **Tambahkan Tab Inbox & Tab Spam** (mengikuti gaya tab `border-b border-primary/10` seperti di `resources/views/admin/pages/content-blocks/index.blade.php`) di atas kartu statistik/filter, lengkap dengan badge penghitung (`stats.inbox_count` dan `stats.spam_count`):
   - Klik tab **Inbox** → `switchTab('inbox')` (reset `page = 1`, panggil `load()` dan `loadStats()`).
   - Klik tab **Spam** → `switchTab('spam')` (reset `filter = 'all'`, `page = 1`, panggil `load()` dan `loadStats()`).
2. **Kartu Statistik "Baru" & "Sudah Dibaca"**:
   - Bungkus dengan `x-show="tab === 'inbox'"` agar hanya muncul saat melihat Inbox Utama.
3. **Update AlpineJS `InquiriesTable()`**:
   - Tambah state `tab: new URLSearchParams(window.location.search).get('tab') === 'spam' ? 'spam' : 'inbox'` dan properti `stats: { inbox_count: 0, spam_count: 0, new_inquiry: 0, read_inquiry: 0 }`.
   - Kirim `tab: this.tab` di `URLSearchParams` pada `load()`.
   - Tambah fungsi `markAsSpam(id)` (`PATCH /cpl-admin/inquiries/${id}/mark-spam` dengan `X-CSRF-TOKEN`) dan `restoreInquiry(id)` (`PATCH /cpl-admin/inquiries/${id}/restore`), lalu panggil `this.load()`, `this.loadStats()`, dan dispatch event `notify` yang sudah ada di baris 8–16 `index.blade.php`.

### 6.5. Update View `resources/views/admin/pages/inquiries/inquiry-view.blade.php`
1. **Tampilkan Notifikasi Toast** (salin blok `@notify.window` seperti di `index.blade.php` agar tombol aksi di halaman detail memunculkan feedback visual).
2. **Banner Informasi Spam**:
   - Jika `$inquiry->is_spam`: tampilkan box peringatan (`bg-amber-50 border-amber-200 text-amber-900`) berisi:
     - Label alasan spam: `{{ $inquiry->spam_reason }}`
     - Waktu ditandai spam: `{{ $inquiry->spam_marked_at?->locale('id')->translatedFormat('d M Y · H:i') }}`
3. **Tombol Aksi di Header**:
   - Jika `$inquiry->is_spam`: tampilkan tombol **"Bukan Spam"** (memanggil `PATCH {{ route('cpl.inquiries.restore', $inquiry) }}`).
   - Jika `! $inquiry->is_spam`: tampilkan tombol **"Mark as Spam"** (memanggil `PATCH {{ route('cpl.inquiries.mark-spam', $inquiry) }}`) di samping tombol **"Tandai Sebagai Dibaca"**.
4. **Perbaikan kecil existing pada `inquiry-view.blade.php`**:
   - Perbaiki teks JS `badge.textContent = 'Read'` (baris 127) menjadi `'Sudah Dibaca'` agar konsisten dengan label PHP di baris 8.
   - Link **Kembali** di baris 93 bisa mengarah ke `route('cpl.inquiry-view')` (atau tambahkan query `?tab=spam` jika berasal dari spam agar kembali ke tab yang tepat).

---

## 7. Langkah 6 — Verifikasi & Feature Test (Pest)

Project `compro-ptcpl` menggunakan **Pest** (`tests/Pest.php`, PHPUnit). Buat `tests/Feature/InquiryAntiSpamTest.php` untuk menguji seluruh alur:

1. **Bot Filter (Silent Block)**:
   - Honeypot `website` terisi → redirect sukses palsu ke `contact` / `home`, `Inquiry::count()` tetap `0`, `Mail::assertNothingSent()`.
   - `_form_rendered_at` baru `< 3` detik (atau invalid) → redirect sukses palsu, tidak tersimpan di DB, `Mail::assertNothingSent()`.
   - Verifikasi Turnstile gagal (`Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])])`) → redirect sukses palsu, tidak tersimpan di DB, `Mail::assertNothingSent()`.
2. **Rate Limiting**:
   - Kirim `> 5` request valid berturut-turut dari IP yang sama dalam 10 menit → request ke-6 mengembalikan status `429`.
3. **Content Filter & Notifikasi Selektif**:
   - Inquiry bersih (Turnstile `success: true`, durasi `>= 3` detik) → tersimpan dengan `is_spam = false`, `Mail::assertSent(NewInquiryNotification::class)` ke `Setting::first()->company_email` (atau `config('inquiry.notify_email')`).
   - Inquiry mengandung URL (`https://...`), kata kunci (`judi`, `jasa SEO`, `crypto`), atau email disposable (`test@mailinator.com`) → tetap tersimpan dengan `is_spam = true`, `spam_reason` terisi, `spam_marked_at` terisi, dan `Mail::assertNothingSent()`.
4. **Admin Inbox / Spam / Restore / Arsip Permanen**:
   - `/cpl-admin/inquiries-data?tab=inbox` hanya mengembalikan `is_spam = false`; `?tab=spam` hanya mengembalikan `is_spam = true`.
   - `/cpl-admin/inquiry-stats` mengembalikan `inbox_count`, `spam_count`, `new_inquiry`, `read_inquiry` dengan akurat.
   - `PATCH /cpl-admin/inquiries/{inquiry}/mark-spam` mengubah `is_spam = true`, mengisi `spam_marked_at`, dan memindahkannya ke tab Spam.
   - `PATCH /cpl-admin/inquiries/{inquiry}/restore` mengembalikan `is_spam = false` dan mengosongkan `spam_reason` & `spam_marked_at`.
   - `DELETE /cpl-admin/inquiries/{inquiry}` tidak tersedia (`405 Method Not Allowed`).
   - `/cpl-admin/dashboard-stats` dan `/cpl-admin/dashboard-inquiry-view` tidak menghitung atau menampilkan inquiry yang berstatus `is_spam = true`.

Jalankan test:
```bash
php artisan test tests/Feature/InquiryAntiSpamTest.php
```

---

## 8. Checklist Pemenuhan Spesifikasi

| Kebutuhan | Cakupan di Dokumen |
| :--- | :--- |
| Validasi Tak Terlihat (Honeypot, Waktu Buka Halaman, Cloudflare Turnstile) | Bagian **4.1, 4.2, 4.4** |
| Pembatasan Frekuensi (Rate Limiting per IP) | Bagian **2.3, 4.3** |
| Pemblokiran Otomatis untuk Bot + Pesan Sukses Palsu (Tanpa Simpan DB) | Bagian **4.5** |
| Pemeriksaan Isi Pesan (URL, Kata Kunci, Email Sementara) | Bagian **2.3, 5.1** |
| Pelabelan Status (`is_spam`, `spam_reason`, tetap tersimpan di DB) | Bagian **3.1, 3.2, 5.1, 5.3** |
| Pengiriman Notifikasi Selektif (Hanya Inbox Utama) | Bagian **5.2, 5.3** |
| Pemisahan Tampilan (Tab Inbox & Tab Spam + Counter) | Bagian **6.2, 6.3, 6.4** |
| Tindakan Manual "Mark as Spam" + Catatan Waktu | Bagian **6.1, 6.2, 6.4, 6.5** |
| Pemulihan Data "Bukan Spam" (Restore ke Inbox Utama) | Bagian **6.1, 6.2, 6.4, 6.5** |
| Arsip Permanen (Tanpa Hapus Permanen) | Bagian **6.1, 6.2** |
