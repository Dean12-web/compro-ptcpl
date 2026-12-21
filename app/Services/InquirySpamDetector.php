<?php

namespace App\Services;

use Illuminate\Support\Str;

class InquirySpamDetector
{
    public function inspect(array $data): array
    {
        $reasons = [];

        $textToCheck = trim(
            ($data['message'] ?? '') . ' ' . ($data['company'] ?? '')
        );

        // Deteksi tautan / URL
        if ($this->containsUrl($textToCheck)) {
            $reasons[] = 'Mengandung tautan/URL';
        }

        // Deteksi kata kunci mencurigakan
        $matchedKeywords = $this->findSuspiciousKeywords($textToCheck);
        if ($matchedKeywords !== []) {
            $reasons[] = 'Kata kunci mencurigakan: ' . implode(', ', $matchedKeywords);
        }

        // Deteksi domain email temp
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
        if (!str_contains($email, '@')) {
            return null;
        }

        $domain = Str::lower(trim(Str::afterLast($email, '@')));
        $disposableDomains = array_map(
            static fn($item) => Str::lower(trim((string) $item)),
            config('inquiry.disposable_domains', [])
        );

        return in_array($domain, $disposableDomains, true) ? $domain : null;
    }
}