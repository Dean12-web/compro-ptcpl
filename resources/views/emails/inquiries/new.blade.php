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
