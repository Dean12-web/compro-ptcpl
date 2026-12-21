@extends('admin.layouts.app')
@section('title', 'Pertanyaan')
@section('page-header')
    <h2 class="text-lg font-bold text-primary">Pertanyaan</h2>
@endsection
@section('content')
    <div x-data="InquiriesTable('inbox')" x-init="init()" class="flex-1 overflow-y-auto p-8">
        <div x-data="{ show: false, message: '' }"
            @notify.window="message=$event.detail; show=true; setTimeout(()=>show=false,3000)" x-show="show" x-transition
            class="mt-4 mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700 flex justify-between">
            <span x-text="message"></span>
            <button @click="show=false">✕</button>
        </div>

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">Pertanyaan</h1>
                <p class="text-slate-500 mt-1">Pertanyaan dari pelanggan tentang produk atau layanan.</p>
            </div>
            <div class="flex items-center shrink-0">
                <a href="{{ route('cpl.inquiry-spam') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-950/40 dark:text-red-400 dark:border-red-900/50 dark:hover:bg-red-950/70 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined !text-lg">
                        report
                    </span>
                    <span>SPAM</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-red-600 text-white"
                        x-text="stats.spam_count"></span>
                </a>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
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

@include('admin.pages.inquiries._table_script')
