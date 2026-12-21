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
        $columns = $this->tableColumns();
        $rows = [];

        return view('admin.pages.inquiries.index', compact('columns', 'rows'));
    }

    public function spam()
    {
        $columns = $this->tableColumns();
        $rows = [];

        return view('admin.pages.inquiries.spam', compact('columns', 'rows'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function tableColumns(): array
    {
        return [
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
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $direction = $request->get('direction', 'desc');
        if (!in_array($direction, ['asc', 'desc'], true)) {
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
                    $toggleSpamAction = '<button type="button" @click="markAsSpam(' . $inquiry->id . ')" class="text-xs font-bold uppercase tracking-wide text-amber-600 hover:underline">Tandai sebagai Spam</button>';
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
        if (!$inquiry->is_read) {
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
