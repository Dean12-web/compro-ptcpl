@extends('admin.layouts.app')
@section('title', 'Spam Inquiry')
@section('page-header')
    <h2 class="text-lg font-bold text-red-600">SPAM</h2>
@endsection
@section('content')
    <div x-data="InquiriesTable('spam')" x-init="init()" class="flex-1 overflow-y-auto p-8">
        <div x-data="{ show: false, message: '' }"
            @notify.window="message=$event.detail; show=true; setTimeout(()=>show=false,3000)" x-show="show" x-transition
            class="mt-4 mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700 flex justify-between">
            <span x-text="message"></span>
            <button @click="show=false">✕</button>
        </div>

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">Spam</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700"
                        x-text="stats.spam_count + ' Pesan'"></span>
                </div>
                <p class="text-slate-500 mt-1">Berisi inquiry yang terdeteksi atau ditandai sebagai spam. Pesan tetap tersimpan sebagai arsip dan dapat dipulihkan ke Inbox.</p>
            </div>
            <div class="flex items-center shrink-0">
                <a href="{{ route('cpl.inquiry-view') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold bg-white dark:bg-slate-800 text-primary border border-primary/20 hover:bg-primary/5 transition-colors">
                    <span class="material-symbols-outlined !text-lg">
                        arrow_back
                    </span>
                    <span>Kembali ke Inbox</span>
                </a>
            </div>
        </div>

        <!-- Search -->
        <div class="bg-white dark:bg-background-dark border border-primary/10 rounded-xl p-4 mb-6 shadow-sm">
            <div class="flex flex-col lg:flex-row gap-4">
                <div class="flex-1 relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                        search
                    </span>
                    <input type="text" placeholder="Cari nama, email, perusahaan, isi pesan, atau alasan spam..." x-model.debounce.400ms="search"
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
                    spam inquiries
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

@include('admin.pages.inquiries._table_script')
