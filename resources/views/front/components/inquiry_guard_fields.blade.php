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
@if (config('services.turnstile.site_key'))
    <div class="pt-1">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
    </div>
@endif

@once
    @push('scripts')
        @if (config('services.turnstile.site_key'))
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
    @endpush
@endonce
