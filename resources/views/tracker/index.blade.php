<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $readOnly ? 'Executive Vendor Monitoring' : 'Admin Vendor Tracker' }} — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        #vendorTimelineChart .apexcharts-series path,
        #vendorTimelineChart .apexcharts-bar-area {
            cursor: pointer;
            transition: filter 140ms ease, opacity 140ms ease;
        }

        #vendorTimelineChart .apexcharts-series path:hover,
        #vendorTimelineChart .apexcharts-bar-area:hover {
            filter: brightness(1.14);
        }

        @keyframes opsPulseRing {
            0% { transform: scale(0.9); opacity: 0.75; }
            70% { transform: scale(2.1); opacity: 0; }
            100% { transform: scale(2.1); opacity: 0; }
        }

        @keyframes opsFlowBeam {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(350%); }
        }

        .ops-live-dot::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background: rgba(52, 211, 153, 0.65);
            animation: opsPulseRing 2.6s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        }

        .ops-flow-track {
            position: relative;
            overflow: hidden;
        }

        .ops-flow-track::after {
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 32%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(52, 211, 153, 0.28),
                rgba(129, 140, 248, 0.22),
                transparent
            );
            animation: opsFlowBeam 4.5s ease-in-out infinite;
            pointer-events: none;
        }

        @media (prefers-reduced-motion: reduce) {
            .ops-live-dot::after,
            .ops-flow-track::after {
                animation: none;
                display: none;
            }
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 antialiased selection:bg-indigo-500 selection:text-white"
      x-data="{
          selectedRequest: null,
          createModalOpen: false,
          opsModalOpen: false,
          lightboxImage: null
      }">

    <!-- Top Navbar -->
    <header class="sticky top-0 z-30 border-b border-slate-800/80 bg-slate-950/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                    <h1 class="text-lg font-bold tracking-tight text-white sm:text-xl">
                        Vendor Progress &amp; Timeline Monitor
                    </h1>
                    <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $readOnly ? 'border-sky-500/30 bg-sky-500/10 text-sky-300' : 'border-amber-500/30 bg-amber-500/10 text-amber-300' }}">
                        {{ $readOnly ? 'Executive View (Read-Only)' : 'Admin Workspace' }}
                    </span>
                </div>
                <p class="mt-0.5 text-xs text-slate-400">
                    Tracking perbaikan bug, fitur baru, SLA aging, dan kronologi penyesuaian kondisi lapangan.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                @if($readOnly)
                    @if(session('vendor_tracker_admin_id'))
                        <a href="{{ route('tracker.admin') }}"
                           class="rounded-lg border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs font-medium text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Ke Mode Admin
                        </a>
                    @else
                        <a href="{{ route('tracker.login') }}"
                           class="rounded-lg border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs font-medium text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                            Login Admin
                        </a>
                    @endif
                @else
                    <a href="{{ route('tracker.executive') }}"
                       class="rounded-lg border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs font-medium text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">
                        Lihat Versi Atasan
                    </a>
                    <button type="button"
                            @click="createModalOpen = true"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-500">
                        <span>+ Request Vendor</span>
                    </button>
                    <form method="POST" action="{{ route('tracker.logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-rose-500/30 bg-rose-500/15 px-3.5 py-2 text-xs font-medium text-rose-200 transition hover:bg-rose-500/25">
                            Logout
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">

        @if(session('success'))
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                <ul class="list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- KPI Summary Cards -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                <p class="text-xs font-medium text-slate-400">Total Request</p>
                <p class="mt-2 text-2xl font-bold text-white">{{ $stats['total'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Bug fix &amp; fitur baru</p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                <p class="text-xs font-medium text-slate-400">Sedang Berjalan</p>
                <p class="mt-2 text-2xl font-bold text-sky-400">{{ $stats['active'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Belum berstatus Live</p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                <p class="text-xs font-medium text-slate-400">Selesai (Live)</p>
                <p class="mt-2 text-2xl font-bold text-emerald-400">{{ $stats['done'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Sudah rilis di lapangan</p>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                <p class="text-xs font-medium text-slate-400">Lewat Target</p>
                <p class="mt-2 text-2xl font-bold text-rose-400">{{ $stats['delayed'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">Melewati target date</p>
            </div>

            <div class="col-span-2 rounded-2xl border border-slate-800 bg-slate-900/70 p-4 lg:col-span-1">
                <p class="text-xs font-medium text-slate-400">Rata-rata Penyelesaian</p>
                <p class="mt-2 text-2xl font-bold text-indigo-400">{{ $stats['avg_days'] }} <span class="text-sm font-normal text-slate-400">hari</span></p>
                <p class="mt-1 text-[11px] text-slate-500">Dari tiket selesai</p>
            </div>
        </section>

        <!-- Filter Bar -->
        <form method="GET" action="{{ $readOnly ? route('tracker.executive') : route('tracker.admin') }}"
              class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-800 bg-slate-900/50 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Cari kode, judul, atau modul..."
                   class="rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none">

            <select name="type" class="rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none">
                <option value="">Semua Tipe</option>
                <option value="bug" @selected(($filters['type'] ?? '') === 'bug')>Bug Fix</option>
                <option value="feature" @selected(($filters['type'] ?? '') === 'feature')>Fitur Baru</option>
            </select>

            <select name="priority" class="rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none">
                <option value="">Semua Prioritas</option>
                <option value="critical" @selected(($filters['priority'] ?? '') === 'critical')>Critical</option>
                <option value="high" @selected(($filters['priority'] ?? '') === 'high')>High</option>
                <option value="medium" @selected(($filters['priority'] ?? '') === 'medium')>Medium</option>
                <option value="low" @selected(($filters['priority'] ?? '') === 'low')>Low</option>
            </select>

            <select name="status" class="rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft / Diajukan</option>
                <option value="waiting_vendor" @selected(($filters['status'] ?? '') === 'waiting_vendor')>Menunggu Respon Vendor</option>
                <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>Dikerjakan Vendor</option>
                <option value="uat_testing" @selected(($filters['status'] ?? '') === 'uat_testing')>UAT / Testing Lapangan</option>
                <option value="revision_needed" @selected(($filters['status'] ?? '') === 'revision_needed')>Perlu Revisi</option>
                <option value="done" @selected(($filters['status'] ?? '') === 'done')>Selesai / Live</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="w-full rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700">
                    Filter
                </button>
                <a href="{{ $readOnly ? route('tracker.executive') : route('tracker.admin') }}"
                   class="rounded-xl border border-slate-800 px-3 py-2 text-sm text-slate-400 transition hover:text-white">
                    Reset
                </a>
            </div>
        </form>

        <!-- Interactive Timeline Chart (Gantt / RangeBar) -->
        <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                        Grafik Timeline Pengerjaan Vendor
                    </h2>
                    <p class="text-xs text-slate-400">
                        Klik bar untuk ubah status cepat atau atur jadwal manual. Di HP, geser kiri/kanan untuk melihat periode.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-300">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span> On Track</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Mendekati Deadline</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Lewat Target</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Selesai (Live)</span>
                </div>
            </div>

            @php
                $stageLabels = [
                    'order_input' => 'Input Order',
                    'po_approved' => 'PO Approved',
                    'surat_jalan' => 'Surat Jalan',
                    'correction_bs' => 'Koreksi / BS',
                    'invoice_printed' => 'Faktur Tercetak',
                ];
                $opsSteps = [
                    'order_input' => 'Order',
                    'po_approved' => 'PO/Approval',
                    'surat_jalan' => 'Surat Jalan',
                    'correction_bs' => 'Koreksi/BS',
                    'invoice_printed' => 'Faktur',
                ];
                $latestOps = $latestOperationalLog ?? null;
                $recentOps = $recentOperationalLogs ?? collect();
                $currentStage = $latestOps?->stage;
                $latestStage = $currentStage
                    ? ($stageLabels[$currentStage] ?? $currentStage)
                    : null;
            @endphp

            <button type="button"
                    @click="opsModalOpen = true"
                    class="ops-flow-track group mb-4 flex w-full flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-800/90 bg-slate-950/75 px-3.5 py-2.5 text-left transition hover:border-slate-700 hover:bg-slate-900/90">
                <div class="relative z-10 flex flex-wrap items-center gap-2 text-xs">
                    <span class="ops-live-dot relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                    <span class="font-semibold text-slate-100">Alur Operasional Aktif</span>

                    <div class="hidden flex-wrap items-center gap-1 sm:flex">
                        @foreach($opsSteps as $key => $label)
                            @php $isActive = $currentStage === $key; @endphp
                            <span class="rounded-md px-1.5 py-0.5 text-[11px] transition {{ $isActive ? 'border border-emerald-500/40 bg-emerald-500/15 font-semibold text-emerald-300' : 'text-slate-400' }}">
                                {{ $label }}
                            </span>
                            @unless($loop->last)
                                <span class="text-[10px] text-slate-600">&rarr;</span>
                            @endunless
                        @endforeach
                    </div>
                </div>

                <div class="relative z-10 flex items-center gap-2 text-[11px] text-slate-400">
                    @if($latestOps)
                        <span class="rounded-md border border-slate-700/80 bg-slate-900 px-2 py-0.5 text-slate-200">
                            {{ $latestStage }} &bull; {{ $latestOps->occurred_at?->format('d M Y') }}
                        </span>
                    @else
                        <span class="rounded-md bg-slate-800/70 px-2 py-0.5 text-slate-500">Belum ada log</span>
                    @endif
                    <span class="font-medium text-indigo-400 transition group-hover:translate-x-0.5 group-hover:text-indigo-300">
                        Detail &rarr;
                    </span>
                </div>
            </button>

            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                <span id="vendorTimelineRangeLabel">Semua rentang</span>
                <div class="hidden items-center gap-1.5 sm:flex">
                    <button type="button" onclick="shiftVendorTimeline(-1)"
                            class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs font-semibold text-slate-200 transition hover:border-indigo-500 hover:text-white"
                            title="Geser ke kiri (periode lebih lama)">
                        &larr;
                    </button>
                    <button type="button" onclick="shiftVendorTimeline(1)"
                            class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs font-semibold text-slate-200 transition hover:border-indigo-500 hover:text-white"
                            title="Geser ke kanan (periode lebih baru)">
                        &rarr;
                    </button>
                    <button type="button" onclick="resetVendorTimelineZoom()"
                            class="rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1 text-[11px] text-slate-400 transition hover:text-white">
                        Full
                    </button>
                </div>
            </div>

            <div x-data="{
                    menu: { open: false, openedAt: 0, x: 0, y: 0, id: null, code: '', title: '', url: '', note: '' },
                    loading: false,
                    openMenu(detail) {
                        this.menu = {
                            open: true,
                            openedAt: Date.now(),
                            x: Math.min(detail.clientX, window.innerWidth - 312),
                            y: Math.min(detail.clientY + 10, window.innerHeight - 285),
                            id: detail.id,
                            code: detail.code,
                            title: detail.title,
                            url: detail.url,
                            note: ''
                        };
                    },
                    closeOutside() {
                        if (Date.now() - this.menu.openedAt < 250) return;
                        this.menu.open = false;
                    },
                    async applyQuick(action) {
                        if (!this.menu.url || this.loading) return;
                        this.loading = true;
                        const token = document.querySelector('meta[name=csrf-token]')?.content;
                        const res = await fetch(this.menu.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ action, note: this.menu.note }),
                        });
                        this.loading = false;
                        if (res.ok) {
                            window.location.reload();
                        }
                    }
                 }"
                 @open-chart-menu.window="openMenu($event.detail); $dispatch('select-timeline-item', $event.detail.id)"
                 @click.outside="closeOutside()"
                 id="vendorTimelineSwipeWrap"
                 class="relative touch-pan-y select-none">

                <div id="vendorTimelineChart" class="w-full"></div>

                @unless($readOnly)
                    <div x-show="menu.open" x-cloak @click.stop
                         :style="`left:${menu.x}px; top:${menu.y}px; position:fixed; z-index:60;`"
                         class="w-76 max-w-[calc(100vw-24px)] rounded-xl border border-slate-700 bg-slate-900 p-3.5 shadow-2xl">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-[11px] font-bold text-indigo-300" x-text="menu.code"></span>
                                <p class="line-clamp-1 text-xs font-semibold text-white" x-text="menu.title"></p>
                            </div>
                            <button type="button" @click="menu.open = false" class="text-xs text-slate-400 hover:text-white">&#10005;</button>
                        </div>

                        <input type="text" x-model="menu.note" placeholder="Catatan singkat (opsional)..."
                               class="mt-2.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white placeholder-slate-500">

                        <div class="mt-2.5 grid grid-cols-2 gap-2">
                            <button type="button" @click="applyQuick('on_track')" :disabled="loading"
                                    class="flex items-center gap-1.5 rounded-lg border border-indigo-500/40 bg-indigo-500/15 px-2.5 py-1.5 text-left text-xs font-semibold text-indigo-200 hover:bg-indigo-500/25 disabled:opacity-50">
                                <span class="h-2 w-2 rounded-full bg-indigo-400"></span>
                                <span>On Track</span>
                            </button>
                            <button type="button" @click="applyQuick('near_deadline')" :disabled="loading"
                                    class="flex items-center gap-1.5 rounded-lg border border-amber-500/40 bg-amber-500/15 px-2.5 py-1.5 text-left text-xs font-semibold text-amber-200 hover:bg-amber-500/25 disabled:opacity-50">
                                <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                                <span>Mendekati Deadline</span>
                            </button>
                            <button type="button" @click="applyQuick('overdue')" :disabled="loading"
                                    class="flex items-center gap-1.5 rounded-lg border border-rose-500/40 bg-rose-500/15 px-2.5 py-1.5 text-left text-xs font-semibold text-rose-200 hover:bg-rose-500/25 disabled:opacity-50">
                                <span class="h-2 w-2 rounded-full bg-rose-400"></span>
                                <span>Lewat Target</span>
                            </button>
                            <button type="button" @click="applyQuick('done')" :disabled="loading"
                                    class="flex items-center gap-1.5 rounded-lg border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-1.5 text-left text-xs font-semibold text-emerald-200 hover:bg-emerald-500/25 disabled:opacity-50">
                                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                <span>Selesai (Live)</span>
                            </button>
                        </div>
                    </div>
                @endunless
            </div>

            @unless($readOnly)
                @php
                    $scheduleItems = $requests->map(function ($req) {
                        return [
                            'id' => $req->id,
                            'ticket_code' => $req->ticket_code,
                            'title' => $req->title,
                            'status' => $req->status,
                            'status_label' => $req->status_label,
                            'requested_at' => $req->requested_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                            'target_date' => $req->target_date?->format('Y-m-d') ?? '',
                            'completed_at' => $req->completed_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                            'schedule_url' => route('tracker.requests.schedule', $req->id),
                            'done_url' => route('tracker.requests.done', $req->id),
                        ];
                    })->values();
                @endphp

                <div x-data="{
                        items: @js($scheduleItems),
                        activeId: {{ $scheduleItems->first()['id'] ?? 'null' }},
                        get current() {
                            return this.items.find(i => i.id === Number(this.activeId)) || null;
                        }
                     }"
                     @select-timeline-item.window="activeId = $event.detail"
                     class="mt-5 rounded-xl border border-slate-800 bg-slate-950/80 p-4">

                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                                Kontrol Manual Grafik &amp; Set Done
                            </span>
                            <select x-model="activeId"
                                    class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
                                <template x-for="item in items" :key="item.id">
                                    <option :value="item.id" x-text="item.ticket_code + ' — ' + item.title + ' (' + item.status_label + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <template x-if="current && current.status !== 'done'">
                            <form :action="current.done_url" method="POST" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="date" name="completed_at" :value="current.completed_at"
                                       class="rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white"
                                       title="Tanggal selesai aktual">
                                <input type="text" name="note" placeholder="Catatan selesai sebelum deadline..."
                                       class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white placeholder-slate-500">
                                <button type="submit"
                                        class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">
                                    Set Done
                                </button>
                            </form>
                        </template>
                    </div>

                    <template x-if="current">
                        <form :action="current.schedule_url" method="POST" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-5">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="mb-1 block text-[11px] text-slate-400">Tanggal Mulai</label>
                                <input type="date" name="requested_at" x-model="current.requested_at" required
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                            </div>

                            <div>
                                <label class="mb-1 block text-[11px] text-slate-400">Target Selesai</label>
                                <input type="date" name="target_date" x-model="current.target_date"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                            </div>

                            <div>
                                <label class="mb-1 block text-[11px] text-slate-400">Tanggal Selesai (Done)</label>
                                <input type="date" name="completed_at" x-model="current.completed_at"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                            </div>

                            <div>
                                <label class="mb-1 block text-[11px] text-slate-400">Status</label>
                                <select name="status" x-model="current.status"
                                        class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    <option value="draft">Draft / Diajukan</option>
                                    <option value="waiting_vendor">Menunggu Respon Vendor</option>
                                    <option value="in_progress">Dikerjakan Vendor</option>
                                    <option value="uat_testing">UAT / Testing Lapangan</option>
                                    <option value="revision_needed">Perlu Revisi</option>
                                    <option value="done">Selesai / Live</option>
                                </select>
                            </div>

                            <div class="flex items-end">
                                <button type="submit"
                                        class="w-full rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                                    Simpan Tanggal
                                </button>
                            </div>
                        </form>
                    </template>
                </div>
            @endunless
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const rawData = @js($timelineSeries ?? []);
                const chartEl = document.querySelector('#vendorTimelineChart');
                const rangeLabelEl = document.querySelector('#vendorTimelineRangeLabel');

                if (!chartEl || !rawData.length) {
                    if (chartEl) {
                        chartEl.innerHTML = '<p class="py-8 text-center text-xs text-slate-400">Tidak ada tiket perubahan di rentang ini; alur operasional harian (Order &rarr; Faktur) tetap berjalan.</p>';
                    }
                    return;
                }

                const DAY_MS = 24 * 60 * 60 * 1000;
                const WINDOW_MS = 120 * DAY_MS;
                const STEP_MS = 30 * DAY_MS;

                const starts = rawData.map(d => Number(d.y?.[0])).filter(Number.isFinite);
                const ends = rawData.map(d => Number(d.y?.[1])).filter(Number.isFinite);
                const minBound = Math.min(...starts);
                const maxBound = Math.max(...ends);

                let viewMin = minBound;
                let viewMax = maxBound;
                let isWindowed = false;

                const fmtDate = (ts) => new Date(ts).toLocaleDateString('id-ID', {
                    day: '2-digit', month: 'short', year: 'numeric'
                });

                const updateRangeLabel = () => {
                    if (!rangeLabelEl) return;
                    rangeLabelEl.textContent = isWindowed
                        ? `${fmtDate(viewMin)} – ${fmtDate(viewMax)}`
                        : `${fmtDate(minBound)} – ${fmtDate(maxBound)}`;
                };

                const options = {
                    series: [{
                        name: 'Rentang Waktu',
                        data: rawData
                    }],
                    chart: {
                        type: 'rangeBar',
                        height: Math.max(210, rawData.length * 64 + 70),
                        background: 'transparent',
                        toolbar: { show: false },
                        events: {
                            mounted: function (chartContext) {
                                chartContext.el.querySelectorAll('.apexcharts-series path').forEach((el) => {
                                    el.style.cursor = 'pointer';
                                });
                            },
                            updated: function (chartContext) {
                                chartContext.el.querySelectorAll('.apexcharts-series path').forEach((el) => {
                                    el.style.cursor = 'pointer';
                                });
                            },
                            dataPointSelection: function (event, _chartContext, config) {
                                const item = rawData[config.dataPointIndex];
                                if (!item || !item.id) return;
                                const clientX = event?.clientX ?? 240;
                                const clientY = event?.clientY ?? 240;
                                setTimeout(() => {
                                    window.dispatchEvent(new CustomEvent('open-chart-menu', {
                                        detail: {
                                            id: item.id,
                                            code: item.ticket_code,
                                            title: item.title,
                                            url: item.quick_url,
                                            clientX,
                                            clientY,
                                        }
                                    }));
                                }, 0);
                            }
                        }
                    },
                    theme: { mode: 'dark' },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            barHeight: '48%',
                            borderRadius: 6
                        }
                    },
                    xaxis: {
                        type: 'datetime',
                        min: minBound,
                        max: maxBound,
                        labels: {
                            datetimeUTC: false,
                            format: 'dd MMM yyyy',
                            style: { colors: '#94a3b8', fontSize: '11px' }
                        }
                    },
                    yaxis: {
                        labels: {
                            style: { colors: '#e2e8f0', fontSize: '12px', fontWeight: 500 }
                        }
                    },
                    grid: {
                        borderColor: '#1e293b',
                        strokeDashArray: 4
                    },
                    tooltip: {
                        theme: 'dark',
                        custom: function({ dataPointIndex, w }) {
                            const item = w.globals.initialSeries[0].data[dataPointIndex];
                            const startStr = fmtDate(item.y[0]);
                            const endStr = fmtDate(item.y[1]);
                            return `
                                <div class="rounded-lg border border-slate-700 bg-slate-900 p-3 text-xs text-slate-200 shadow-xl">
                                    <div class="font-bold text-white">${item.x}</div>
                                    <div class="mt-1 text-indigo-300">Status: <strong>${item.statusLabel}</strong></div>
                                    <div class="mt-0.5 text-slate-400">Rentang: ${startStr} &rarr; ${endStr}</div>
                                    <div class="mt-0.5 text-slate-400">Health: <span class="text-white">${item.healthLabel}</span> (${item.agingDays} hari)</div>
                                </div>
                            `;
                        }
                    }
                };

                const chart = new ApexCharts(chartEl, options);
                chart.render();
                updateRangeLabel();

                window.shiftVendorTimeline = function (direction) {
                    if ((maxBound - minBound) <= WINDOW_MS) return;
                    if (!isWindowed) {
                        viewMax = maxBound;
                        viewMin = Math.max(minBound, viewMax - WINDOW_MS);
                        isWindowed = true;
                    } else {
                        const delta = direction * STEP_MS;
                        let nextMin = viewMin + delta;
                        let nextMax = viewMax + delta;
                        if (nextMin < minBound) {
                            nextMin = minBound;
                            nextMax = Math.min(maxBound, minBound + WINDOW_MS);
                        }
                        if (nextMax > maxBound) {
                            nextMax = maxBound;
                            nextMin = Math.max(minBound, maxBound - WINDOW_MS);
                        }
                        viewMin = nextMin;
                        viewMax = nextMax;
                    }
                    chart.updateOptions({ xaxis: { min: viewMin, max: viewMax } }, false, true);
                    updateRangeLabel();
                };

                window.resetVendorTimelineZoom = function () {
                    isWindowed = false;
                    viewMin = minBound;
                    viewMax = maxBound;
                    chart.updateOptions({ xaxis: { min: minBound, max: maxBound } }, false, true);
                    updateRangeLabel();
                };

                const swipeWrap = document.querySelector('#vendorTimelineSwipeWrap');
                if (swipeWrap) {
                    let touchStartX = 0;
                    let touchStartY = 0;
                    let trackingSwipe = false;
                    const SWIPE_THRESHOLD = 48;

                    swipeWrap.addEventListener('touchstart', (e) => {
                        if (e.touches.length !== 1) return;
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                        trackingSwipe = true;
                    }, { passive: true });

                    swipeWrap.addEventListener('touchmove', (e) => {
                        if (!trackingSwipe || e.touches.length !== 1) return;
                        const dx = e.touches[0].clientX - touchStartX;
                        const dy = e.touches[0].clientY - touchStartY;
                        if (Math.abs(dy) > Math.abs(dx) * 1.2) {
                            trackingSwipe = false;
                        }
                    }, { passive: true });

                    swipeWrap.addEventListener('touchend', (e) => {
                        if (!trackingSwipe) return;
                        trackingSwipe = false;
                        const endX = e.changedTouches?.[0]?.clientX ?? touchStartX;
                        const dx = endX - touchStartX;
                        if (Math.abs(dx) < SWIPE_THRESHOLD) return;
                        window.shiftVendorTimeline(dx < 0 ? 1 : -1);
                    }, { passive: true });
                }
            });
        </script>

        <!-- Main Split Layout: Left Requests List (8 cols) + Right Recent Activity Feed (4 cols) -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">

            <!-- Left: Request Cards -->
            <section class="space-y-4 lg:col-span-8">
                @forelse($requests as $req)
                    @php
                        $health = $req->health_status;
                        $payload = [
                            'id' => $req->id,
                            'ticket_code' => $req->ticket_code,
                            'title' => $req->title,
                            'type_label' => $req->type === 'bug' ? 'Bug Fix' : 'Fitur Baru',
                            'priority_label' => $req->priority_label,
                            'module' => $req->module ?: 'Umum',
                            'field_issue' => $req->field_issue,
                            'expected_result' => $req->expected_result ?: '-',
                            'status' => $req->status,
                            'status_label' => $req->status_label,
                            'health_label' => $health['label'],
                            'aging_days' => $req->aging_days,
                            'requested_at' => $req->requested_at?->format('d M Y'),
                            'target_date' => $req->target_date?->format('d M Y') ?: '-',
                            'timeline_url' => route('tracker.timelines.store', $req->id),
                            'timelines' => $req->timelines->map(fn($t) => [
                                'actor_label' => $t->actor_label,
                                'status_from' => $t->status_from,
                                'status_to' => $t->status_to,
                                'note' => $t->note,
                                'attachment_url' => $t->attachment ? asset('storage/' . $t->attachment) : null,
                                'created_at' => $t->created_at->format('d M Y H:i'),
                            ])->values(),
                        ];
                    @endphp

                    <article @click="selectedRequest = @js($payload)"
                             class="group cursor-pointer rounded-2xl border border-slate-800 bg-slate-900/70 p-5 transition hover:border-indigo-500/50 hover:bg-slate-900">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-md bg-slate-800 px-2 py-0.5 font-mono font-semibold text-indigo-300">
                                        {{ $req->ticket_code }}
                                    </span>
                                    <span class="rounded-md px-2 py-0.5 font-medium {{ $req->type === 'bug' ? 'bg-rose-500/15 text-rose-300' : 'bg-violet-500/15 text-violet-300' }}">
                                        {{ $req->type === 'bug' ? 'Bug Fix' : 'Fitur Baru' }}
                                    </span>
                                    <span class="rounded-md bg-slate-800/90 px-2 py-0.5 text-slate-300">
                                        Modul: {{ $req->module ?: 'Umum' }}
                                    </span>
                                    <span class="rounded-md border border-slate-700 px-2 py-0.5 text-slate-300">
                                        Prioritas: <strong>{{ $req->priority_label }}</strong>
                                    </span>
                                </div>

                                <h2 class="text-base font-semibold text-white group-hover:text-indigo-300">
                                    {{ $req->title }}
                                </h2>
                            </div>

                            <div class="flex flex-col items-end gap-1.5">
                                <span class="rounded-full bg-indigo-500/15 px-3 py-1 text-xs font-semibold text-indigo-300">
                                    {{ $req->status_label }}
                                </span>
                                <span class="text-xs font-medium text-slate-400">
                                    {{ $health['label'] }} &bull; <strong class="text-slate-200">{{ $req->aging_days }} hr</strong>
                                </span>
                            </div>
                        </div>

                        <p class="mt-3 line-clamp-2 text-sm text-slate-400">
                            <strong class="text-slate-300">Kondisi Lapangan:</strong> {{ $req->field_issue }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800/80 pt-3 text-xs text-slate-400">
                            <div class="flex items-center gap-4">
                                <span>Diajukan: <strong class="text-slate-300">{{ $req->requested_at?->format('d M Y') }}</strong></span>
                                <span>Target: <strong class="text-slate-300">{{ $req->target_date?->format('d M Y') ?: '-' }}</strong></span>
                            </div>
                            <span class="font-medium text-indigo-400 group-hover:underline">
                                Lihat {{ $req->timelines->count() }} log timeline &rarr;
                            </span>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-800 bg-slate-900/40 p-10 text-center">
                        <p class="text-sm font-medium text-slate-300">Belum ada data request vendor yang cocok dengan filter.</p>
                        <p class="mt-1 text-xs text-slate-500">Operasional penjualan &amp; administrasi tetap berjalan di luar tiket vendor.</p>
                        @unless($readOnly)
                            <button @click="createModalOpen = true"
                                    class="mt-3 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                                + Tambah Request Pertama
                            </button>
                        @endunless
                    </div>
                @endforelse
            </section>

            <!-- Right: Latest Activity Feed -->
            <aside class="lg:col-span-4">
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-300">
                        Aktivitas Timeline Terbaru
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Update kronologi terakhir dari seluruh tiket.
                    </p>

                    <div class="mt-4 space-y-4">
                        @forelse($recentTimelines as $log)
                            <div class="border-l-2 border-indigo-500/50 pl-3.5">
                                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-400">
                                    <span class="font-semibold text-indigo-300">
                                        {{ $log->vendorRequest?->ticket_code }}
                                    </span>
                                    <span>{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="mt-0.5 text-xs font-medium text-slate-200">
                                    {{ $log->actor_label }} &rarr; <span class="text-emerald-300">{{ $log->status_to }}</span>
                                </p>
                                <p class="mt-1 line-clamp-2 text-xs text-slate-400">
                                    {{ $log->note }}
                                </p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada aktivitas timeline.</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <!-- Detail & Interactive Timeline Drawer -->
    <div x-show="selectedRequest" x-cloak
         class="fixed inset-0 z-40 flex justify-end bg-black/70 backdrop-blur-xs"
         @click.self="selectedRequest = null">
        <div class="relative flex h-full w-full max-w-2xl flex-col overflow-y-auto border-l border-slate-800 bg-slate-950 p-6 shadow-2xl"
             x-if="selectedRequest">

            <div class="flex items-start justify-between gap-4 border-b border-slate-800 pb-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded bg-indigo-500/20 px-2 py-0.5 font-mono font-bold text-indigo-300"
                              x-text="selectedRequest.ticket_code"></span>
                        <span class="rounded bg-slate-800 px-2 py-0.5 text-slate-300"
                              x-text="selectedRequest.type_label"></span>
                        <span class="rounded bg-slate-800 px-2 py-0.5 text-slate-300"
                              x-text="'Modul: ' + selectedRequest.module"></span>
                    </div>
                    <h3 class="mt-2 text-lg font-bold text-white" x-text="selectedRequest.title"></h3>
                </div>
                <button @click="selectedRequest = null"
                        class="rounded-lg border border-slate-800 px-2.5 py-1 text-sm text-slate-400 hover:bg-slate-900 hover:text-white">
                    &#10005;
                </button>
            </div>

            <!-- Context Info -->
            <div class="mt-4 grid grid-cols-1 gap-3 rounded-xl border border-slate-800 bg-slate-900/60 p-4 text-sm">
                <div>
                    <span class="text-xs font-semibold uppercase text-slate-400">Kondisi Real di Lapangan</span>
                    <p class="mt-1 text-slate-200" x-text="selectedRequest.field_issue"></p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase text-slate-400">Hasil yang Diharapkan</span>
                    <p class="mt-1 text-slate-200" x-text="selectedRequest.expected_result"></p>
                </div>
                <div class="flex flex-wrap gap-4 border-t border-slate-800 pt-2.5 text-xs text-slate-400">
                    <span>Status: <strong class="text-indigo-300" x-text="selectedRequest.status_label"></strong></span>
                    <span>Aging: <strong class="text-white" x-text="selectedRequest.aging_days + ' hari'"></strong></span>
                    <span>Target: <strong class="text-white" x-text="selectedRequest.target_date"></strong></span>
                </div>
            </div>

            @unless($readOnly)
                <!-- Add Timeline Form (Admin Only) -->
                <form :action="selectedRequest.timeline_url" method="POST" enctype="multipart/form-data"
                      class="mt-5 space-y-3 rounded-xl border border-indigo-500/30 bg-indigo-950/20 p-4">
                    @csrf
                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                        Tambah Update Kronologi / Progress
                    </h4>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Sumber Update</label>
                            <select name="actor" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white">
                                <option value="internal">Internal IT</option>
                                <option value="vendor">Vendor</option>
                                <option value="atasan">Atasan / Manajemen</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Update Status Tiket</label>
                            <select name="status_to" x-model="selectedRequest.status"
                                    class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white">
                                <option value="draft">Draft / Diajukan</option>
                                <option value="waiting_vendor">Menunggu Respon Vendor</option>
                                <option value="in_progress">Dikerjakan Vendor</option>
                                <option value="uat_testing">UAT / Testing Lapangan</option>
                                <option value="revision_needed">Perlu Revisi</option>
                                <option value="done">Selesai / Live</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Catatan Kronologi / Hasil Pengecekan</label>
                        <textarea name="note" rows="3" required
                                  placeholder="Contoh: Vendor kirim patch staging, sudah dites di lapangan tapi kolom stok masih belum ter-update otomatis..."
                                  class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white placeholder-slate-500"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <input type="file" name="attachment" accept="image/*"
                               class="text-xs text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-200 hover:file:bg-slate-700">

                        <button type="submit"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                            Simpan ke Timeline
                        </button>
                    </div>
                </form>
            @endunless

            <!-- Vertical Timeline List -->
            <div class="mt-6">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                    Riwayat Kronologi Timeline
                </h4>

                <div class="mt-4 space-y-5 border-l-2 border-slate-800 pl-5">
                    <template x-for="(item, idx) in selectedRequest.timelines" :key="idx">
                        <div class="relative rounded-xl border border-slate-800/90 bg-slate-900/50 p-3.5">
                            <span class="absolute -left-[27px] top-4 h-3 w-3 rounded-full border-2 border-slate-950 bg-indigo-400"></span>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-white" x-text="item.actor_label"></span>
                                <span class="text-slate-500" x-text="item.created_at"></span>
                            </div>

                            <p class="mt-1 text-xs text-indigo-300">
                                Status: <strong x-text="item.status_to"></strong>
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm text-slate-300" x-text="item.note"></p>

                            <template x-if="item.attachment_url">
                                <div class="mt-3">
                                    <button type="button" @click="lightboxImage = item.attachment_url"
                                            class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800 px-3 py-1.5 text-xs font-medium text-slate-200 hover:bg-slate-700">
                                        Lihat Foto Bukti
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Create New Request Modal (Admin Only) -->
    @unless($readOnly)
        <div x-show="createModalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-xs"
             @click.self="createModalOpen = false">
            <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-800 bg-slate-950 p-6 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-white">Tambah Request ke Vendor</h3>
                        <p class="text-[11px] text-slate-400">Nomor tiket akan digenerate otomatis (contoh: REQ-001, REQ-002).</p>
                    </div>
                    <button @click="createModalOpen = false" class="text-slate-400 hover:text-white">&#10005;</button>
                </div>

                <form action="{{ route('tracker.requests.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Modul / Menu Aplikasi</label>
                        <input type="text" name="module" placeholder="Contoh: Menu sales penjualan Retur dan Kasir pembayaran"
                               class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Judul Request / Perbaikan</label>
                        <input type="text" name="title" required placeholder="Contoh: Sinkronisasi status kirim dengan kondisi lapangan"
                               class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Tipe</label>
                            <select name="type" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                <option value="bug">Bug Fix</option>
                                <option value="feature">Fitur Baru</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Prioritas</label>
                            <select name="priority" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Status Awal</label>
                            <select name="status" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                <option value="draft">Draft / Diajukan</option>
                                <option value="waiting_vendor">Menunggu Respon Vendor</option>
                                <option value="in_progress">Dikerjakan Vendor</option>
                                <option value="uat_testing">UAT / Testing Lapangan</option>
                                <option value="revision_needed">Perlu Revisi</option>
                                <option value="done">Selesai / Live</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Tanggal Diajukan</label>
                            <input type="date" name="requested_at" value="{{ now()->toDateString() }}" required
                                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-300">Target Selesai (Opsional)</label>
                            <input type="date" name="target_date"
                                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Kondisi Real di Lapangan</label>
                        <textarea name="field_issue" rows="3" required
                                  placeholder="Jelaskan kendala aktual di lapangan atau celah alur yang terjadi sekarang..."
                                  class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Hasil / Fitur yang Diharapkan</label>
                        <textarea name="expected_result" rows="2"
                                  placeholder="Jelaskan output atau perilaku aplikasi yang seharusnya..."
                                  class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Catatan Awal Timeline (Opsional)</label>
                        <input type="text" name="initial_note" placeholder="Contoh: Sudah dikirim ke PIC vendor via WA/meeting"
                               class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-slate-300">Foto / Screenshot Bukti Lapangan (Opsional)</label>
                        <input type="file" name="attachment" accept="image/*"
                               class="text-xs text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-200 hover:file:bg-slate-700">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createModalOpen = false"
                                class="rounded-lg border border-slate-700 px-4 py-2 text-xs font-medium text-slate-300 hover:bg-slate-900">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                            Simpan Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endunless

    <!-- Operational History Modal -->
    <div x-show="opsModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-xs"
         @click.self="opsModalOpen = false">
        <div class="max-h-[85vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-800 bg-slate-950 p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-bold text-white">Ringkasan Alur Operasional Harian</h3>
                    <p class="text-xs text-slate-400">Order &rarr; PO/Approval &rarr; Surat Jalan &rarr; Koreksi/BS &rarr; Faktur</p>
                </div>
                <button type="button" @click="opsModalOpen = false" class="text-slate-400 hover:text-white">&#10005;</button>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($recentOps as $op)
                    <div class="rounded-xl border border-slate-800/90 bg-slate-900/60 p-3.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-slate-800 px-2 py-0.5 font-semibold text-slate-200">
                                    {{ $stageLabels[$op->stage] ?? $op->stage }}
                                </span>
                                @if($op->reference_code)
                                    <span class="font-mono text-indigo-300">{{ $op->reference_code }}</span>
                                @endif
                            </div>
                            <span class="text-slate-500">{{ $op->occurred_at?->format('d M Y') }}</span>
                        </div>
                        <p class="mt-2 text-slate-200">{{ $op->summary }}</p>
                        <p class="mt-1 text-[11px] text-slate-500">
                            Role: {{ strtoupper($op->actor_role) }}{{ $op->actor_name ? ' • ' . $op->actor_name : '' }}
                        </p>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-800 p-4 text-center text-xs text-slate-500">
                        Belum ada catatan operasional tersimpan.
                    </p>
                @endforelse
            </div>

            @unless($readOnly)
                @if(\Illuminate\Support\Facades\Route::has('tracker.ops.store'))
                    <form method="POST" action="{{ route('tracker.ops.store') }}" class="mt-5 space-y-3 rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                        @csrf
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-300">Catat Update Operasional</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <input type="date" name="occurred_at" value="{{ now()->toDateString() }}" required
                                   class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                            <select name="stage" class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                                <option value="order_input">Input Order</option>
                                <option value="po_approved">PO Approved</option>
                                <option value="surat_jalan">Surat Jalan</option>
                                <option value="correction_bs">Koreksi / BS</option>
                                <option value="invoice_printed">Faktur Tercetak</option>
                            </select>
                            <input type="text" name="reference_code" placeholder="No. SO/PO/SJ/INV"
                                   class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <select name="actor_role" class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                                <option value="admin">Admin</option>
                                <option value="sales">Sales</option>
                            </select>
                            <input type="text" name="actor_name" placeholder="Nama PIC (opsional)"
                                   class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                        </div>
                        <input type="text" name="summary" required placeholder="Ringkasan (mis. penyesuaian harga / koreksi kurang PO)..."
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white">
                        <div class="flex justify-end">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                                Simpan Log Ops
                            </button>
                        </div>
                    </form>
                @endif
            @endunless
        </div>
    </div>

    <!-- Lightbox Image Modal -->
    <div x-show="lightboxImage" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
         @click="lightboxImage = null">
        <img :src="lightboxImage" alt="Bukti Timeline" class="max-h-[90vh] max-w-5xl rounded-xl border border-slate-700 shadow-2xl">
    </div>

</body>
</html>