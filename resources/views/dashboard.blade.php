@extends('layouts.app')

@section('title', 'Dashboard - Smart Savings')

@section('content')
<!-- Header Section -->
<div class="mb-8">
    <div class="flex flex-wrap items-center gap-3 mb-2">
        <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-[#1b1b18] dark:text-white">Dashboard IoT Smart Savings</h1>
        @if(auth()->user()->role === 'admin')
            <span class="px-3 py-1 bg-amber-50 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400 border border-amber-200 dark:border-amber-800 rounded-full text-xs font-bold flex items-center gap-1.5">
                <i class="fa-solid fa-chalkboard-user"></i> {{ auth()->user()->assigned_class_label }}
            </span>
        @endif
    </div>
    <p class="text-sm text-[#706f6c] dark:text-zinc-400">
        @if(auth()->user()->role === 'admin')
            Pantau aktivitas tabungan siswa <b>{{ auth()->user()->assigned_class_label }}</b> secara real-time.
        @elseif(auth()->user()->role === 'siswa')
            Pantau aktivitas tabungan Anda secara real-time.
        @else
            Pantau aktivitas tabungan siswa SD Kelas 4, 5, dan 6 secara real-time.
        @endif
    </p>
</div>

<!-- Total Tabungan per Kelas (dipisah, tidak digabung) -->
<div class="mb-8">
    <div class="mb-4">
        <h2 class="text-lg font-bold text-[#1b1b18] dark:text-white">Total Tabungan per Kelas</h2>
        <p class="text-sm text-[#706f6c] dark:text-zinc-400 mt-0.5">
            @if(auth()->user()->role === 'admin')
                Akumulasi tabungan siswa {{ auth()->user()->assigned_class_label }}.
            @elseif(auth()->user()->role === 'siswa')
                Akumulasi tabungan Anda.
            @else
                Akumulasi tabungan dipisah per kelas (Kelas 4, 5, dan 6) tanpa digabung.
            @endif
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($classSummaries as $summary)
            <div class="bg-white dark:bg-zinc-900 rounded-xl p-6 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="{{ $summary['bg_badge'] }} text-white w-11 h-11 rounded-xl flex items-center justify-center font-bold text-lg shrink-0">
                            {{ $summary['grade'] }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Total Tabungan</p>
                            <h3 class="font-bold text-[#1b1b18] dark:text-white truncate">{{ $summary['name'] }}</h3>
                        </div>
                    </div>
                    <div class="{{ $summary['box_bg'] }} {{ $summary['text_color'] }} p-2.5 rounded-lg border shrink-0">
                        <i class="fa-solid fa-piggy-bank text-lg"></i>
                    </div>
                </div>

                <h3 class="text-2xl font-bold {{ $summary['text_color'] }}">Rp {{ number_format($summary['total_saved'], 0, ',', '.') }}</h3>

                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2 text-xs text-[#706f6c] dark:text-zinc-400">
                    @if(auth()->user()->role === 'siswa')
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-piggy-bank text-[10px]"></i>
                            Tabungan pribadi
                        </span>
                    @else
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-users text-[10px]"></i>
                            {{ $summary['students_count'] }} siswa menabung
                        </span>
                    @endif
                    <span class="flex items-center gap-1.5 font-semibold {{ $summary['text_color'] }}">
                        <i class="fa-solid fa-arrow-trend-up text-[10px]"></i>
                        Rp {{ number_format($summary['daily_income'], 0, ',', '.') }} hari ini
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Metrics Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 {{ auth()->user()->role === 'siswa' ? 'lg:grid-cols-2' : 'lg:grid-cols-3' }} gap-6 mb-8">

    <!-- Card 1: Pemasukan Hari Ini -->
    <div class="bg-white dark:bg-zinc-900 rounded-xl p-6 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
        <div class="flex justify-between items-start mb-4">
            <div>
                <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Pemasukan Hari Ini</p>
                <h3 class="text-2xl font-bold mt-1 text-blue-600 dark:text-blue-400">Rp {{ number_format($dailyIncome, 0, ',', '.') }}</h3>
            </div>
            <div class="bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 p-2.5 rounded-lg">
                <i class="fa-solid fa-calendar-day text-lg"></i>
            </div>
        </div>
        <div class="text-xs text-[#706f6c] dark:text-zinc-400">
            <span>Total uang masuk hari ini</span>
        </div>
    </div>

    <!-- Card 2: Pemasukan Minggu Ini -->
    <div class="bg-white dark:bg-zinc-900 rounded-xl p-6 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
        <div class="flex justify-between items-start mb-4">
            <div>
                <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Pemasukan Minggu Ini</p>
                <h3 class="text-2xl font-bold mt-1 text-purple-600 dark:text-purple-400">Rp {{ number_format($weeklyIncome, 0, ',', '.') }}</h3>
            </div>
            <div class="bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 p-2.5 rounded-lg">
                <i class="fa-solid fa-calendar-week text-lg"></i>
            </div>
        </div>
        <div class="text-xs text-[#706f6c] dark:text-zinc-400">
            <span>Total uang masuk 7 hari terakhir</span>
        </div>
    </div>

    <!-- Card 3: Total Siswa Menabung (khusus admin & superadmin) -->
    @if(auth()->user()->role !== 'siswa')
        <div class="bg-white dark:bg-zinc-900 rounded-xl p-6 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Siswa yang Menabung</p>
                    <h3 class="text-2xl font-bold mt-1 text-[#f53003] dark:text-rose-400">{{ $totalStudentsSaving }} Siswa</h3>
                </div>
                <div class="bg-rose-50 dark:bg-rose-950/40 text-[#f53003] dark:text-rose-400 p-2.5 rounded-lg">
                    <i class="fa-solid fa-users text-lg"></i>
                </div>
            </div>
            <div class="text-xs text-[#706f6c] dark:text-zinc-400">
                @if(auth()->user()->role === 'admin')
                    <span>Siswa {{ auth()->user()->assigned_class_label }} yang aktif menabung</span>
                @else
                    <span>Jumlah siswa terdaftar yang aktif menabung</span>
                @endif
            </div>
        </div>
    @endif
</div>

<div class="grid grid-cols-1 {{ auth()->user()->role === 'siswa' ? '' : 'lg:grid-cols-3' }} gap-8">
    <!-- Left 2 Columns: Savings Goals & Transactions -->
    <div class="{{ auth()->user()->role === 'siswa' ? '' : 'lg:col-span-2' }} space-y-8">
        
        <!-- Recent Transactions Section -->
        <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800 overflow-hidden">
            <div class="px-6 py-5 border-b border-[#19140015] dark:border-zinc-800 bg-white dark:bg-zinc-900 flex justify-between items-center">
                <h3 class="font-bold text-lg text-[#1b1b18] dark:text-white">Riwayat Transaksi Masuk Mesin</h3>
                <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-[#059669] dark:text-emerald-400 hover:underline">
                    Lihat Selengkapnya &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-zinc-800/40 text-[#706f6c] dark:text-zinc-400 text-xs font-semibold uppercase border-b border-gray-100 dark:border-zinc-800">
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Nama Siswa</th>
                            <th class="px-6 py-4">Kelas</th>
                            <th class="px-6 py-4 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#19140010] dark:divide-zinc-800 text-sm">
                        @forelse($recentTransactions as $transaction)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-[#706f6c] dark:text-zinc-400">
                                    {{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d M Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-[#1b1b18] dark:text-white">
                                    {{ $transaction->user->name ?? 'IoT Guest' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-[#706f6c] dark:text-zinc-400">
                                    {{ $transaction->user->class ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-emerald-600 dark:text-emerald-400">
                                    + Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-[#706f6c] dark:text-zinc-400">
                                    @if(auth()->user()->role === 'admin')
                                        Belum ada setoran masuk dari siswa {{ auth()->user()->assigned_class_label }}.
                                    @else
                                        Belum ada setoran masuk.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()->role !== 'siswa')
        <!-- Right Column: Sidebar Class Summary widget -->
        <div class="space-y-8">
            
            <!-- Class Savings Summary Widget -->
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800 p-6">
                <h3 class="font-bold text-lg mb-1 text-[#1b1b18] dark:text-white">Pemasukan Hari Ini</h3>
                <p class="text-xs text-[#706f6c] dark:text-zinc-400 mb-6">
                    @if(auth()->user()->role === 'admin')
                        Ringkasan tabungan masuk siswa {{ auth()->user()->assigned_class_label }}
                    @else
                        Ringkasan tabungan masuk siswa Kelas 4, 5, dan 6
                    @endif
                </p>
                
                <div class="space-y-5">
                    @forelse($classSummaries as $summary)
                        <div class="p-4 {{ $summary['box_bg'] }} border rounded-2xl flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="{{ $summary['bg_badge'] }} text-white w-9 h-9 rounded-xl flex items-center justify-center font-bold">
                                    {{ $summary['grade'] }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-sm text-[#1b1b18] dark:text-white">{{ $summary['name'] }}</h4>
                                    <p class="text-xs text-[#706f6c] dark:text-zinc-400">Setoran masuk hari ini</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="font-bold {{ $summary['text_color'] }} text-sm">Rp {{ number_format($summary['daily_income'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-xs text-[#706f6c] dark:text-zinc-400">
                            Tidak ada ringkasan kelas.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    @endif
</div>
@endsection
