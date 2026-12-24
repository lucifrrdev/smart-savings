@extends('layouts.app')

@section('title', 'Kalibrasi Sensor - Smart Savings')

@section('content')
<div id="calibration-page"
     data-start-url="{{ route('iot.calibration.start') }}"
     data-cancel-url="{{ route('iot.calibration.cancel') }}"
     data-device-id="{{ $deviceId }}"
     data-device-online="{{ $deviceOnline ? '1' : '0' }}"
     data-active-session="{{ $activeSession?->session_id }}"
     data-active-nominal="{{ $activeSession?->nominal }}"
     data-active-samples="{{ $activeSession?->samples_requested ?? $samplesRequested }}"
     data-samples="{{ $samplesRequested }}">

    {{-- Header --}}
    <div class="mb-8">
        <div class="flex flex-wrap items-center gap-3 mb-2">
            <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-[#1b1b18] dark:text-white">Kalibrasi Sensor Warna (TCS230)</h1>
        </div>
        <p class="text-sm text-[#706f6c] dark:text-zinc-400">
            Data kalibrasi nominal uang kertas disimpan di database. Klik <b>Kalibrasi Ulang</b> untuk memerintahkan mesin membaca ulang warna uang.
        </p>
    </div>

    {{-- Alert --}}
    <div id="cal-alert" class="hidden mb-6 px-4 py-3 rounded-xl text-sm font-semibold border"></div>

    {{-- Status perangkat & kesiapan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-white dark:bg-zinc-900 rounded-xl p-5 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Status Perangkat</p>
                    <h2 class="font-bold text-lg text-[#1b1b18] dark:text-white mt-0.5">{{ $deviceId }}</h2>
                </div>
                <span id="cal-device-status"
                      class="px-3 py-1 rounded-full text-xs font-bold {{ $deviceOnline ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400' }}">
                    {{ $deviceOnline ? 'Online' : 'Offline' }}
                </span>
            </div>
            <p id="cal-device-detail" class="text-xs text-[#706f6c] dark:text-zinc-400 mt-3">
                Terakhir terlihat:
                {{ $device?->last_seen_at ? $device->last_seen_at->format('d M Y H:i:s') : '-' }}
                &middot; State: <span id="cal-device-state">{{ $device->state ?? '-' }}</span>
                &middot; RSSI: <span id="cal-device-rssi">{{ $device->rssi ?? '-' }}</span> dBm
            </p>
        </div>

        <div class="bg-white dark:bg-zinc-900 rounded-xl p-5 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
            <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Kesiapan Mesin Setor</p>
            <div id="cal-readiness" class="font-bold text-lg mt-0.5 {{ $allCalibrated ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                {{ $allCalibrated ? 'Siap dipakai' : 'Belum lengkap ('.count(array_filter($nominals, fn ($n) => $calibrations->has($n))).'/'.count($nominals).' nominal)' }}
            </div>
            <p class="text-xs text-[#706f6c] dark:text-zinc-400 mt-3">
                Mesin hanya menerima setoran jika keempat nominal sudah terkalibrasi dan perangkat online.
            </p>
        </div>
    </div>

    {{-- Live IoT: MQTT -> Laravel Reverb -> Browser --}}
    <div id="iot-live" class="mb-8 bg-white dark:bg-zinc-900 rounded-xl p-5 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-tower-broadcast text-emerald-600 dark:text-emerald-400"></i>
                <h2 class="font-bold text-sm text-[#1b1b18] dark:text-white">Live IoT (MQTT &rarr; WebSocket)</h2>
            </div>
            <span id="iot-live-status" class="px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">Menghubungkan...</span>
        </div>
        <p id="iot-live-message" class="text-sm text-[#706f6c] dark:text-zinc-400">Menunggu pesan dari perangkat IoT...</p>
        <ul id="iot-live-log" class="mt-3 text-xs text-[#706f6c] dark:text-zinc-400"></ul>
    </div>

    {{-- Sesi kalibrasi aktif --}}
    <div id="cal-session-panel" class="mb-8 bg-white dark:bg-zinc-900 rounded-xl p-5 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-emerald-200 dark:border-emerald-900/50 {{ $activeSession ? '' : 'hidden' }}">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div>
                <p class="text-xs font-semibold text-[#706f6c] dark:text-zinc-400 uppercase tracking-wider">Sesi Kalibrasi Berjalan</p>
                <h3 class="font-bold text-lg text-[#1b1b18] dark:text-white">Nominal Rp <span id="cal-session-nominal">{{ $activeSession ? number_format($activeSession->nominal, 0, ',', '.') : '-' }}</span></h3>
            </div>
            <button id="cal-cancel-btn" type="button"
                    class="px-4 py-2 rounded-lg text-sm font-semibold bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 dark:bg-rose-950/30 dark:text-rose-400 dark:border-rose-900 transition-colors">
                Batalkan Kalibrasi
            </button>
        </div>
        <p id="cal-session-status" class="text-sm text-[#706f6c] dark:text-zinc-400 mb-3">
            {{ $activeSession ? 'Menunggu data dari mesin...' : '' }}
        </p>
        <div class="w-full h-2 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
            <div id="cal-session-progress" class="h-2 bg-emerald-500 rounded-full transition-all duration-300" style="width: 0%"></div>
        </div>
    </div>

    {{-- Kartu nominal --}}
    <div class="mb-8">
        <div class="mb-4">
            <h2 class="text-lg font-bold text-[#1b1b18] dark:text-white">Data Kalibrasi per Nominal</h2>
            <p class="text-sm text-[#706f6c] dark:text-zinc-400 mt-0.5">Rasio warna (R/C, G/C, B/C) dipakai ESP32 untuk mencocokkan warna uang kertas.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
            @foreach($nominals as $nominal)
                @php $cal = $calibrations->get($nominal); @endphp
                <div data-nominal-card="{{ $nominal }}"
                     class="bg-white dark:bg-zinc-900 rounded-xl p-5 shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800 flex flex-col">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-bold text-lg text-[#1b1b18] dark:text-white">Rp {{ number_format($nominal, 0, ',', '.') }}</h3>
                        @if($cal)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">TERKALIBRASI</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400">BELUM ADA</span>
                        @endif
                    </div>

                    @if($cal)
                        <div class="space-y-1.5 text-xs text-[#706f6c] dark:text-zinc-400 flex-1">
                            <div class="flex justify-between"><span>Rasio R</span><span class="font-mono font-semibold text-[#1b1b18] dark:text-zinc-200">{{ number_format($cal->ratio_r, 4) }}</span></div>
                            <div class="flex justify-between"><span>Rasio G</span><span class="font-mono font-semibold text-[#1b1b18] dark:text-zinc-200">{{ number_format($cal->ratio_g, 4) }}</span></div>
                            <div class="flex justify-between"><span>Rasio B</span><span class="font-mono font-semibold text-[#1b1b18] dark:text-zinc-200">{{ number_format($cal->ratio_b, 4) }}</span></div>
                            <div class="flex justify-between"><span>Toleransi</span><span class="font-mono font-semibold text-[#1b1b18] dark:text-zinc-200">{{ number_format($cal->tolerance, 4) }}</span></div>
                            <div class="flex justify-between"><span>Sampel</span><span class="font-semibold text-[#1b1b18] dark:text-zinc-200">{{ $cal->sample_count }}</span></div>
                            <div class="flex justify-between"><span>Diperbarui</span><span class="font-semibold text-[#1b1b18] dark:text-zinc-200">{{ $cal->updated_at?->format('d M Y H:i') }}</span></div>
                        </div>
                    @else
                        <p class="text-xs text-[#706f6c] dark:text-zinc-400 flex-1">
                            Belum ada data kalibrasi untuk nominal ini. Klik tombol di bawah untuk memulai.
                        </p>
                    @endif

                    <button type="button"
                            data-nominal="{{ $nominal }}"
                            class="cal-start-btn mt-4 w-full px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#f53003] text-white hover:bg-[#d92a03] disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                            {{ (!$deviceOnline || $activeSession) ? 'disabled' : '' }}>
                        {{ $cal ? 'Kalibrasi Ulang' : 'Kalibrasi' }}
                    </button>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Panduan singkat --}}
    <div class="mb-8 bg-blue-50/60 dark:bg-blue-950/20 border border-blue-100 dark:border-blue-900/40 rounded-xl p-5 text-sm text-blue-900 dark:text-blue-200">
        <h3 class="font-bold mb-2"><i class="fa-solid fa-circle-info mr-1"></i> Cara kalibrasi</h3>
        <ol class="list-decimal list-inside space-y-1 text-xs leading-relaxed">
            <li>Klik tombol <b>Kalibrasi</b> pada nominal yang diinginkan.</li>
            <li>Letakkan uang kertas nominal tersebut di posisi sensor TCS230 (sama seperti saat mesin dipakai).</li>
            <li>ESP32 akan mengambil {{ $samplesRequested }} sampel warna; progres muncul langsung di panel atas.</li>
            <li>Tunggu sampai status <b>berhasil disimpan</b>; data kalibrasi otomatis dikirim balik ke ESP32.</li>
            <li>Ulangi untuk semua nominal (Rp 1.000, Rp 2.000, Rp 5.000, Rp 10.000) sampai mesin berstatus <b>Siap dipakai</b>.</li>
        </ol>
    </div>

    {{-- Riwayat sesi --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-[0_1px_3px_0_rgba(0,0,0,0.05)] border border-[#19140010] dark:border-zinc-800 overflow-hidden">
        <div class="px-6 py-5 border-b border-[#19140015] dark:border-zinc-800">
            <h3 class="font-bold text-lg text-[#1b1b18] dark:text-white">Riwayat Sesi Kalibrasi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-zinc-800/40 text-[#706f6c] dark:text-zinc-400 text-xs font-semibold uppercase border-b border-gray-100 dark:border-zinc-800">
                        <th class="px-6 py-4">Waktu</th>
                        <th class="px-6 py-4">Nominal</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Oleh</th>
                        <th class="px-6 py-4">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#19140010] dark:divide-zinc-800 text-sm">
                    @forelse($sessions as $session)
                        @php
                            $statusClass = match($session->status) {
                                'completed' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400',
                                'failed' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400',
                                'cancelled' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400',
                                default => 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-[#706f6c] dark:text-zinc-400">
                                {{ $session->started_at?->format('d M Y H:i:s') ?? $session->created_at?->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-semibold text-[#1b1b18] dark:text-white">
                                Rp {{ number_format($session->nominal, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $statusClass }}">{{ $session->status }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-[#706f6c] dark:text-zinc-400">
                                {{ $session->starter->name ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-[#706f6c] dark:text-zinc-400">
                                {{ $session->error ?? ($session->result ? 'Tersimpan' : '-') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-[#706f6c] dark:text-zinc-400">
                                Belum ada riwayat kalibrasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
