<?php

namespace Database\Seeders;

use App\Models\RequestTimeline;
use App\Models\VendorRequest;
use Illuminate\Database\Seeder;

class VendorMigrationTimelineSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'ticket_code' => 'REQ-003',
                'title' => 'Penyusunan Master Barang',
                'type' => 'feature',
                'priority' => 'high',
                'module' => 'Master Barang / Migrasi Data Awal',
                'field_issue' => "Migrasi data awal master barang di PT Kirana Semesta Pangan:\n- Export data existing untuk acuan data (Tim: EXCEED | Nov 2025 Mgg III)\n- Proses sortir data (Tim: KSP | Nov 2025 Mgg III–IV)\n- Import data final (Tim: EXCEED | Nov 2025 Mgg IV)",
                'expected_result' => 'Data master barang valid, tersortir rapi oleh KSP, dan ter-import final ke sistem oleh EXCEED.',
                'status' => 'done',
                'requested_at' => '2025-11-15',
                'target_date' => '2025-11-30',
                'completed_at' => '2025-11-28 17:00:00',
                'initial_note' => 'Selesai dikerjakan (2025): export & import final oleh tim EXCEED serta sortir data oleh Administrator IT KSP telah tuntas sebelum target.',
            ],
            [
                'ticket_code' => 'REQ-004',
                'title' => 'Penyusunan Harga Jual MOU',
                'type' => 'feature',
                'priority' => 'high',
                'module' => 'Harga Jual MOU / Migrasi Data Awal',
                'field_issue' => "Migrasi data harga jual MOU:\n- Penyusunan Daftar Harga MOU di excel (Tim: KSP | Nov 2025 Mgg IV)\n- Mapping data ke versi sistem (Tim: EXCEED | Nov 2025 Mgg IV – Des 2025 Mgg I)\n- Verifikasi hasil mapping (Tim: KSP | Des 2025 Mgg I)\n- Import data final (Tim: EXCEED | Des 2025 Mgg I)",
                'expected_result' => 'Daftar harga MOU ter-mapping sesuai versi sistem, terverifikasi tim KSP, dan ter-import final.',
                'status' => 'done',
                'requested_at' => '2025-11-22',
                'target_date' => '2025-12-07',
                'completed_at' => '2025-12-05 17:00:00',
                'initial_note' => 'Selesai dikerjakan (2025): penyusunan & verifikasi mapping oleh Administrator IT KSP serta mapping & import final oleh tim EXCEED telah tuntas.',
            ],
            [
                'ticket_code' => 'REQ-005',
                'title' => 'Penyusunan Data Piutang',
                'type' => 'feature',
                'priority' => 'critical',
                'module' => 'Piutang & Faktur / Migrasi Data Awal',
                'field_issue' => "Migrasi data piutang dan faktur belum dibayar:\n- Penyusunan Daftar Nilai Piutang (Tim: KSP | Nov 2025 Mgg IV – Des 2025 Mgg I)\n- Penyusunan Daftar Faktur Belum Dibayar (Tim: KSP | Des 2025 Mgg I)\n- Mapping data nilai piutang ke versi sistem (Tim: EXCEED | Des 2025 Mgg I)\n- Mapping data faktur belum dibayar ke versi sistem (Tim: EXCEED | Des 2025 Mgg I)\n- Verifikasi hasil mapping (Tim: KSP | Des 2025 Mgg I)\n- Import data final (Tim: EXCEED | Des 2025 Mgg I)",
                'expected_result' => 'Saldo piutang dan daftar faktur belum dibayar akurat di sistem setelah diverifikasi KSP dan di-import EXCEED.',
                'status' => 'done',
                'requested_at' => '2025-11-22',
                'target_date' => '2025-12-07',
                'completed_at' => '2025-12-06 17:00:00',
                'initial_note' => 'Selesai dikerjakan (2025): penyusunan & verifikasi data piutang/faktur oleh Administrator IT KSP serta mapping & import final oleh tim EXCEED telah tuntas.',
            ],
            [
                'ticket_code' => 'REQ-006',
                'title' => 'Retur Penjualan',
                'type' => 'feature',
                'priority' => 'high',
                'module' => 'Sales, Surat Jalan & Faktur / Retur Penjualan',
                'field_issue' => "Penyesuaian alur & form retur penjualan (Tim: EXCEED):\n- Pembuatan form retur penjualan untuk akses (sales) (Nov 2025 Mgg IV – Des 2025 Mgg I)\n- Update form pemesanan (sales) (Des 2025 Mgg I)\n- Update surat jalan (admin) (Des 2025 Mgg I)\n- Update faktur penjualan (admin) (Des 2025 Mgg I)\n- Update form retur penjualan (admin) (Des 2025 Mgg I)",
                'expected_result' => 'Form retur sales & admin serta update form pemesanan, surat jalan, dan faktur penjualan tersedia dan saling terhubung di sistem.',
                'status' => 'done',
                'requested_at' => '2025-11-22',
                'target_date' => '2025-12-07',
                'completed_at' => '2025-12-07 17:00:00',
                'initial_note' => 'Selesai dikerjakan (2025): seluruh form & update alur retur penjualan oleh tim EXCEED serta pengecekan/validasi oleh Administrator IT KSP telah tuntas.',
            ],
        ];

        foreach ($items as $item) {
            $note = $item['initial_note'];
            unset($item['initial_note']);

            $ticket = VendorRequest::updateOrCreate(
                ['ticket_code' => $item['ticket_code']],
                $item
            );

            RequestTimeline::updateOrCreate(
                [
                    'vendor_request_id' => $ticket->id,
                    'status_from' => null,
                ],
                [
                    'actor' => 'internal',
                    'status_to' => 'done',
                    'note' => $note,
                ]
            );
        }
    }
}