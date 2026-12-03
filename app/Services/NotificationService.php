<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Transaction;
use App\Models\User;

class NotificationService
{
    /**
     * Kirim notifikasi perubahan status stok tanpa duplikasi selama masih berada di status yang sama.
     */
    public function checkAndDispatchStockAlert(Item $item): void
    {
        $min = $item->effectiveMinStock();
        $qty = (int) $item->stok;

        $newState = $qty <= 0 ? 'out' : ($qty <= $min ? 'low' : 'normal');
        $oldState = $item->stock_alert_state ?? 'normal';

        if ($newState === $oldState) {
            return;
        }

        $item->update(['stock_alert_state' => $newState]);

        if ($newState === 'normal') {
            return;
        }

        $recipients = User::where('is_approved', true)
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF_LOGISTIC])
            ->get();

        if ($newState === 'out') {
            $title = 'Peringatan Stok Habis';
            $message = "Stok barang {$item->nama_barang} saat ini habis.";
            $type = AppNotification::TYPE_OUT_OF_STOCK;
        } else {
            $title = 'Peringatan Stok Menipis';
            $message = "Stok barang {$item->nama_barang} tersisa {$qty} unit. Batas minimum adalah {$min} unit.";
            $type = AppNotification::TYPE_LOW_STOCK;
        }

        foreach ($recipients as $user) {
            $url = $user->isAdmin()
                ? route('barang.index', ['stock_level' => $newState === 'out' ? Item::LEVEL_OUT_OF_STOCK : Item::LEVEL_LOW_STOCK])
                : route('staff.dashboard', ['stock_level' => $newState === 'out' ? Item::LEVEL_OUT_OF_STOCK : Item::LEVEL_LOW_STOCK]);

            AppNotification::create([
                'recipient_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'category' => 'stock',
                'related_type' => Item::class,
                'related_id' => $item->id,
                'action_url' => $url,
                'is_read' => false,
            ]);
        }
    }

    public function notifyInboundCompleted(Transaction $transaction, User $actor): void
    {
        $admins = User::where('role', User::ROLE_ADMIN)->where('is_approved', true)->get();
        $recipients = $admins->push($actor)->unique('id');

        foreach ($recipients as $user) {
            $url = $user->isAdmin()
                ? route('admin.transactions.show', $transaction)
                : route('staff.transactions.show', $transaction);

            AppNotification::create([
                'recipient_id' => $user->id,
                'type' => AppNotification::TYPE_INBOUND_COMPLETED,
                'title' => 'Barang Masuk Tercatat',
                'message' => "Transaksi barang masuk {$transaction->transaction_code} berhasil dicatat.",
                'category' => 'inbound',
                'related_type' => Transaction::class,
                'related_id' => $transaction->id,
                'action_url' => $url,
                'is_read' => false,
            ]);
        }
    }

    public function notifyOutboundCompleted(Transaction $transaction, User $actor): void
    {
        $admins = User::where('role', User::ROLE_ADMIN)->where('is_approved', true)->get();
        $recipients = $admins->push($actor)->unique('id');

        foreach ($recipients as $user) {
            $url = $user->isAdmin()
                ? route('admin.transactions.show', $transaction)
                : route('staff.transactions.show', $transaction);

            AppNotification::create([
                'recipient_id' => $user->id,
                'type' => AppNotification::TYPE_OUTBOUND_COMPLETED,
                'title' => 'Barang Keluar Tercatat',
                'message' => "Transaksi barang keluar {$transaction->transaction_code} berhasil dicatat.",
                'category' => 'outbound',
                'related_type' => Transaction::class,
                'related_id' => $transaction->id,
                'action_url' => $url,
                'is_read' => false,
            ]);
        }
    }

    public function notifyStockAdjustmentRequested(StockAdjustment $adjustment, User $staff): void
    {
        $item = $adjustment->item;
        $submittedAt = $adjustment->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i');

        $admins = User::where('role', User::ROLE_ADMIN)->where('is_approved', true)->get();
        foreach ($admins as $admin) {
            AppNotification::create([
                'recipient_id' => $admin->id,
                'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REQUEST,
                'title' => 'Pengajuan Penyesuaian Stok',
                'message' => "{$staff->full_name} mengajukan penyesuaian stok untuk {$item->nama_barang} (Sistem: {$adjustment->stok_sistem}, Fisik: {$adjustment->stok_fisik}) pada {$submittedAt}.",
                'category' => 'adjustment',
                'related_type' => StockAdjustment::class,
                'related_id' => $adjustment->id,
                'action_url' => route('admin.adjustments.index'),
                'is_read' => false,
            ]);
        }

        AppNotification::create([
            'recipient_id' => $staff->id,
            'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REQUEST,
            'title' => 'Pengajuan Stok Terkirim',
            'message' => "Pengajuan penyesuaian stok untuk {$item->nama_barang} (Stok fisik: {$adjustment->stok_fisik}) telah dikirim untuk persetujuan Admin.",
            'category' => 'adjustment',
            'related_type' => StockAdjustment::class,
            'related_id' => $adjustment->id,
            'action_url' => route('staff.stock-checks'),
            'is_read' => false,
        ]);
    }

    public function notifyStockAdjustmentApproved(StockAdjustment $adjustment, User $admin): void
    {
        $item = $adjustment->item;

        if ($adjustment->requester) {
            AppNotification::create([
                'recipient_id' => $adjustment->requested_by,
                'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_APPROVED,
                'title' => 'Penyesuaian Stok Disetujui',
                'message' => "Pengajuan stok untuk {$item->nama_barang} menjadi {$adjustment->stok_fisik} unit telah disetujui oleh {$admin->full_name}.",
                'category' => 'adjustment',
                'related_type' => StockAdjustment::class,
                'related_id' => $adjustment->id,
                'action_url' => route('staff.stock-checks'),
                'is_read' => false,
            ]);
        }

        AppNotification::create([
            'recipient_id' => $admin->id,
            'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_APPROVED,
            'title' => 'Penyesuaian Stok Disetujui',
            'message' => "Menyetujui penyesuaian stok {$item->nama_barang}: {$adjustment->stok_sistem} -> {$adjustment->stok_fisik} unit.",
            'category' => 'adjustment',
            'related_type' => StockAdjustment::class,
            'related_id' => $adjustment->id,
            'action_url' => route('admin.adjustments.index'),
            'is_read' => false,
        ]);
    }

    public function notifyStockAdjustmentRejected(StockAdjustment $adjustment, User $admin): void
    {
        $item = $adjustment->item;
        $reasonSuffix = $adjustment->admin_notes ? " Alasan: {$adjustment->admin_notes}" : '';

        if ($adjustment->requester) {
            AppNotification::create([
                'recipient_id' => $adjustment->requested_by,
                'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REJECTED,
                'title' => 'Penyesuaian Stok Ditolak',
                'message' => "Pengajuan stok untuk {$item->nama_barang} ditolak oleh {$admin->full_name}.{$reasonSuffix}",
                'category' => 'adjustment',
                'related_type' => StockAdjustment::class,
                'related_id' => $adjustment->id,
                'action_url' => route('staff.stock-checks'),
                'is_read' => false,
            ]);
        }

        AppNotification::create([
            'recipient_id' => $admin->id,
            'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REJECTED,
            'title' => 'Penyesuaian Stok Ditolak',
            'message' => "Menolak penyesuaian stok {$item->nama_barang}.{$reasonSuffix}",
            'category' => 'adjustment',
            'related_type' => StockAdjustment::class,
            'related_id' => $adjustment->id,
            'action_url' => route('admin.adjustments.index'),
            'is_read' => false,
        ]);
    }
}
