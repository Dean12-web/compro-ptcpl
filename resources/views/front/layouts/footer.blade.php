<footer x-data="{ privacyOpen: false }" class="bg-slate-900 text-white py-12 border-t border-white/10">
    <div class="max-w-7xl mx-auto px-6 md:px-20">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
            <div class="col-span-1 md:col-span-1 flex flex-col gap-4">
                <div class="flex items-center gap-3 text-primary">
                    <div class="size-20">
                        <img src="{{ asset('images/logo/logo_cpl_black.png') }}" alt="log_cendana_paper_egg_tray">
                    </div>
                    <h2 class="text-white font-bold uppercase tracking-tight">Cendana Putera Lestari</h2>
                </div>
                <p class="text-slate-400 text-xs leading-relaxed">
                    {{ __('general.footer_title') }}
                </p>
            </div>
            <div>
                <h4 class="text-white font-bold mb-6">{{ __('general.footer_quick_links') }}</h4>
                <ul class="flex flex-col gap-3 text-slate-400 text-sm">
                    <li><a class="hover:text-primary transition-colors" href="{{ route('about', app()->getLocale()) }}">{{ __('general.footer_about_us') }}</a>
                    </li>
                    <li><a class="hover:text-primary transition-colors"
                            href="{{ route('products', app()->getLocale()) }}">{{ __('general.footer_our_products') }}</a></li>
                    <li><a class="hover:text-primary transition-colors"
                            href="{{ route('production', app()->getLocale()) }}">{{ __('general.footer_production_process') }}</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('exports', app()->getLocale()) }}">{{ __('general.footer_export') }}</a>
                    </li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-6">{{ __('general.footer_complience') }}</h4>
                <ul class="flex flex-col gap-3 text-slate-400 text-sm">
                    <li><a class="hover:text-primary transition-colors"
                            href="{{ route('sustainability', app()->getLocale()) }}">{{ __('general.footer_sustainability') }}</a></li>
                    <li><button type="button" @click="privacyOpen = true"
                            class="hover:text-primary transition-colors text-left">{{ __('general.footer_pricacy_policy') }}</button></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-6">{{ __('general.footer_social_media') }}</h4>
                @php
                    $socialLinks = [
                        'facebook' => $setting?->facebook,
                        'instagram' => $setting?->instagram,
                        'tiktok' => $setting?->tiktok,
                    ];
                @endphp
                <div class="flex gap-6 items-center">
                    @foreach ($socialLinks as $network => $url)
                        @if ($url)
                            <a href="{{ $url }}" class="hover:opacity-80 transition" target="_blank" rel="noreferrer noopener">
                                <img src="https://cdn.simpleicons.org/{{ $network }}/ffffff" alt="{{ $network }}"
                                    class="w-10 h-10">
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        <div
            class="pt-8 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-4 text-slate-500 text-xs">
            <p>© 2026 PT Cendana Putera Lestari. All rights reserved.</p>
        </div>
    </div>

    <div x-cloak x-show="privacyOpen" x-transition.opacity
        @keydown.escape.window="privacyOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 px-4"
        role="dialog" aria-modal="true" aria-labelledby="privacy-modal-title">
        <div @click.outside="privacyOpen = false"
            class="w-full max-w-lg rounded-2xl bg-white p-6 md:p-8 text-slate-800 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h3 id="privacy-modal-title" class="text-xl font-bold text-slate-900">{{ __('general.privacy_modal_title') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">{{ __('general.privacy_modal_updated') }}</p>
                </div>
                <button type="button" @click="privacyOpen = false"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="space-y-3 text-sm text-slate-600 leading-relaxed">
                <p>{{ __('general.privacy_modal_intro') }}</p>
                <div>
                    <h4 class="font-bold text-slate-900">{{ __('general.privacy_modal_collect_title') }}</h4>
                    <p>{{ __('general.privacy_modal_collect_desc') }}</p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900">{{ __('general.privacy_modal_use_title') }}</h4>
                    <p>{{ __('general.privacy_modal_use_desc') }}</p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900">{{ __('general.privacy_modal_contact_title') }}</h4>
                    <p>{{ __('general.privacy_modal_contact_desc') }}</p>
                </div>
            </div>
            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="button" @click="privacyOpen = false"
                    class="rounded-lg bg-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-primary/90 transition">
                    {{ __('general.close') }}
                </button>
            </div>
        </div>
    </div>
</footer>
