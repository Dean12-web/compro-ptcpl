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
