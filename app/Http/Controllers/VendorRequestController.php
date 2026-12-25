<?php

namespace App\Http\Controllers;

use App\Models\OperationalLog;
use App\Models\RequestTimeline;
use App\Models\VendorRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VendorRequestController extends Controller
{
    public function index(Request $request, bool $readOnly = false)
    {
        $query = VendorRequest::with('timelines');

        if ($request->filled('type') && in_array($request->type, ['bug', 'feature'])) {
            $query->where('type', $request->type);
        }

        if ($request->filled('priority') && in_array($request->priority, ['low', 'medium', 'high', 'critical'])) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%");
            });
        }

        $requests = $query->latest('requested_at')->latest('id')->get();
        $allRequests = VendorRequest::with('timelines')->get();

        $completedItems = $allRequests->where('status', 'done');
        $avgResolutionDays = $completedItems->count() > 0
            ? round($completedItems->avg(fn ($item) => $item->aging_days), 1)
            : 0;

        $stats = [
            'total' => $allRequests->count(),
            'active' => $allRequests->where('status', '!=', 'done')->count(),
            'done' => $completedItems->count(),
            'delayed' => $allRequests->filter(fn ($item) => $item->health_status['code'] === 'delayed')->count(),
            'avg_days' => $avgResolutionDays,
        ];

        $recentTimelines = RequestTimeline::with('vendorRequest')
            ->latest()
            ->take(8)
            ->get();

       $timelineSeries = $requests->map(function ($item) {
            $start = $item->requested_at
                ? $item->requested_at->copy()->startOfDay()->timestamp * 1000
                : $item->created_at->copy()->startOfDay()->timestamp * 1000;

            $endDate = $item->target_date
                ? $item->target_date->copy()->endOfDay()
                : ($item->completed_at ? $item->completed_at->copy() : now()->endOfDay());

            $end = max($start + 86400000, $endDate->timestamp * 1000);

            $color = match ($item->health_status['code']) {
                'done' => '#10b981',     // emerald
                'delayed' => '#f43f5e',  // rose
                'at_risk' => '#f59e0b',  // amber
                default => '#6366f1',    // indigo
            };

            return [
                'id' => $item->id,                                                // <-- TAMBAHKAN
                'ticket_code' => $item->ticket_code,                              // <-- TAMBAHKAN
                'title' => $item->title,                                          // <-- TAMBAHKAN
                'quick_url' => route('tracker.requests.quick-status', $item->id), // <-- TAMBAHKAN
                'x' => $item->ticket_code . ' • ' . Str::limit($item->title, 28),
                'y' => [$start, $end],
                'fillColor' => $color,
                'statusLabel' => $item->status_label,
                'healthLabel' => $item->health_status['label'],
                'agingDays' => $item->aging_days,
            ];
        })->values();

        $latestOperationalLog = OperationalLog::query()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();

        $recentOperationalLogs = OperationalLog::query()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('tracker.index', [
            'requests' => $requests,
            'stats' => $stats,
            'recentTimelines' => $recentTimelines,
            'timelineSeries' => $timelineSeries,
            'latestOperationalLog' => $latestOperationalLog,
            'recentOperationalLogs' => $recentOperationalLogs,
            'readOnly' => $readOnly,
            'filters' => $request->only(['type', 'priority', 'status', 'search']),
        ]);
    }

    public function adminIndex(Request $request)
    {
        return $this->index($request, false);
    }
    public function executiveIndex(Request $request)
    {
        return $this->index($request, true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:bug,feature',
            'priority' => 'required|in:low,medium,high,critical',
            'module' => 'nullable|string|max:120',
            'field_issue' => 'required|string',
            'expected_result' => 'nullable|string',
            'status' => 'required|in:draft,waiting_vendor,in_progress,uat_testing,revision_needed,done',
            'requested_at' => 'required|date',
            'target_date' => 'nullable|date|after_or_equal:requested_at',
            'initial_note' => 'nullable|string',
            'attachment' => 'nullable|image|max:4096',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('timelines', 'public');
        }

        DB::transaction(function () use ($validated, $attachmentPath) {
            $lastCode = VendorRequest::where('ticket_code', 'like', 'REQ-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('ticket_code');

            $nextNumber = 1;
            if ($lastCode && preg_match('/^REQ-(\d+)$/', $lastCode, $matches)) {
                $nextNumber = ((int) $matches[1]) + 1;
            }

            $ticketCode = 'REQ-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

            $vendorRequest = VendorRequest::create([
                'ticket_code' => $ticketCode,
                'title' => $validated['title'],
                'type' => $validated['type'],
                'priority' => $validated['priority'],
                'module' => $validated['module'] ?? null,
                'field_issue' => $validated['field_issue'],
                'expected_result' => $validated['expected_result'] ?? null,
                'status' => $validated['status'],
                'requested_at' => $validated['requested_at'],
                'target_date' => $validated['target_date'] ?? null,
                'completed_at' => $validated['status'] === 'done' ? now() : null,
            ]);

            RequestTimeline::create([
                'vendor_request_id' => $vendorRequest->id,
                'actor' => 'internal',
                'status_from' => null,
                'status_to' => $validated['status'],
                'note' => $validated['initial_note'] ?: 'Tiket request dibuat berdasarkan kondisi real di lapangan.',
                'attachment' => $attachmentPath,
            ]);
        });

        return redirect()->route('tracker.admin')->with('success', 'Request ke vendor berhasil ditambahkan.');
    }

    public function addTimeline(Request $request, VendorRequest $vendorRequest)
    {
        $validated = $request->validate([
            'actor' => 'required|in:internal,vendor,atasan',
            'status_to' => 'required|in:draft,waiting_vendor,in_progress,uat_testing,revision_needed,done',
            'note' => 'required|string',
            'attachment' => 'nullable|image|max:4096',
        ]);

        $statusFrom = $vendorRequest->status;

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('timelines', 'public');
        }

        RequestTimeline::create([
            'vendor_request_id' => $vendorRequest->id,
            'actor' => $validated['actor'],
            'status_from' => $statusFrom,
            'status_to' => $validated['status_to'],
            'note' => $validated['note'],
            'attachment' => $attachmentPath,
        ]);

        $updates = ['status' => $validated['status_to']];
        if ($validated['status_to'] === 'done' && !$vendorRequest->completed_at) {
            $updates['completed_at'] = now();
        } elseif ($validated['status_to'] !== 'done') {
            $updates['completed_at'] = null;
        }

        $vendorRequest->update($updates);

        return back()->with('success', 'Update timeline & status berhasil disimpan.');
    }
    public function updateSchedule(Request $request, VendorRequest $vendorRequest)
    {
        $validated = $request->validate([
            'requested_at' => 'required|date',
            'target_date' => 'nullable|date|after_or_equal:requested_at',
            'completed_at' => 'nullable|date',
            'status' => 'required|in:draft,waiting_vendor,in_progress,uat_testing,revision_needed,done',
            'note' => 'nullable|string',
        ]);

        $statusFrom = $vendorRequest->status;
        $completedAt = $validated['status'] === 'done'
            ? ($validated['completed_at'] ?? $vendorRequest->completed_at ?? now()->toDateString())
            : null;

        $vendorRequest->update([
            'requested_at' => $validated['requested_at'],
            'target_date' => $validated['target_date'] ?? null,
            'completed_at' => $completedAt,
            'status' => $validated['status'],
        ]);

        RequestTimeline::create([
            'vendor_request_id' => $vendorRequest->id,
            'actor' => 'internal',
            'status_from' => $statusFrom,
            'status_to' => $validated['status'],
            'note' => $validated['note'] ?: sprintf(
                'Jadwal timeline disesuaikan manual: Mulai %s, Target %s%s.',
                $validated['requested_at'],
                $validated['target_date'] ?? '-',
                $completedAt ? ', Selesai ' . substr((string) $completedAt, 0, 10) : ''
            ),
        ]);

        return back()->with('success', "Jadwal timeline {$vendorRequest->ticket_code} berhasil diperbarui.");
    }

    public function markDone(Request $request, VendorRequest $vendorRequest)
    {
        $validated = $request->validate([
            'completed_at' => 'nullable|date',
            'note' => 'nullable|string',
        ]);

        $statusFrom = $vendorRequest->status;
        $doneDate = $validated['completed_at'] ?? now()->toDateString();

        $vendorRequest->update([
            'status' => 'done',
            'completed_at' => $doneDate,
        ]);

        RequestTimeline::create([
            'vendor_request_id' => $vendorRequest->id,
            'actor' => 'internal',
            'status_from' => $statusFrom,
            'status_to' => 'done',
            'note' => $validated['note'] ?: "Ditandai selesai (Set Done) pada tanggal {$doneDate}.",
        ]);

        return back()->with('success', "{$vendorRequest->ticket_code} ditandai Selesai (Done).");
    }
   public function quickStatus(Request $request, VendorRequest $vendorRequest)
    {
        $validated = $request->validate([
            'action' => 'required|in:on_track,near_deadline,overdue,done',
            'note' => 'nullable|string|max:500',
        ]);

        $statusFrom = $vendorRequest->status;
        $action = $validated['action'];

        if ($action === 'done') {
            $doneDate = now()->toDateString();
            $vendorRequest->update([
                'status' => 'done',
                'completed_at' => $doneDate,
            ]);

            RequestTimeline::create([
                'vendor_request_id' => $vendorRequest->id,
                'actor' => 'internal',
                'status_from' => $statusFrom,
                'status_to' => 'done',
                'note' => $validated['note'] ?: "Set Selesai (Live) cepat via klik grafik ({$doneDate}).",
            ]);

            return response()->json(['ok' => true, 'message' => "{$vendorRequest->ticket_code} di-set Selesai (Live)."]);
        }

        if ($action === 'on_track') {
            $nextStatus = $statusFrom === 'done' ? 'in_progress' : $statusFrom;
            $safeTarget = (!$vendorRequest->target_date || $vendorRequest->target_date->lte(now()->addDays(5)))
                ? now()->addDays(14)->toDateString()
                : $vendorRequest->target_date->toDateString();

            $vendorRequest->update([
                'status' => $nextStatus,
                'completed_at' => null,
                'target_date' => $safeTarget,
            ]);

            RequestTimeline::create([
                'vendor_request_id' => $vendorRequest->id,
                'actor' => 'internal',
                'status_from' => $statusFrom,
                'status_to' => $nextStatus,
                'note' => $validated['note'] ?: "Set On Track cepat via klik grafik (target {$safeTarget}).",
            ]);

            return response()->json(['ok' => true, 'message' => "{$vendorRequest->ticket_code} ditandai On Track."]);
        }

        if ($action === 'near_deadline') {
            $nextStatus = $statusFrom === 'done' ? 'in_progress' : $statusFrom;
            $nearTarget = now()->addDays(2)->toDateString();

            $vendorRequest->update([
                'status' => $nextStatus,
                'completed_at' => null,
                'target_date' => $nearTarget,
            ]);

            RequestTimeline::create([
                'vendor_request_id' => $vendorRequest->id,
                'actor' => 'internal',
                'status_from' => $statusFrom,
                'status_to' => $nextStatus,
                'note' => $validated['note'] ?: "Set Mendekati Deadline cepat via klik grafik (target {$nearTarget}).",
            ]);

            return response()->json(['ok' => true, 'message' => "{$vendorRequest->ticket_code} ditandai Mendekati Deadline."]);
        }

        // Mode: Lewat Target (overdue)
        $pastTarget = now()->subDay()->toDateString();
        $nextStatus = $statusFrom === 'done' ? 'revision_needed' : $statusFrom;

        $vendorRequest->update([
            'status' => $nextStatus,
            'completed_at' => null,
            'target_date' => ($vendorRequest->target_date && $vendorRequest->target_date->isPast())
                ? $vendorRequest->target_date->toDateString()
                : $pastTarget,
        ]);

        RequestTimeline::create([
            'vendor_request_id' => $vendorRequest->id,
            'actor' => 'internal',
            'status_from' => $statusFrom,
            'status_to' => $nextStatus,
            'note' => $validated['note'] ?: "Set Lewat Target cepat via klik grafik (target {$pastTarget}).",
        ]);

        return response()->json(['ok' => true, 'message' => "{$vendorRequest->ticket_code} ditandai Lewat Target."]);
    }
}