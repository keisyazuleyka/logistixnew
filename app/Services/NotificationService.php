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
     * Dispatch stock-level transition alerts without duplicating alerts while in the same state.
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
            $title = 'Out of Stock Alert';
            $message = "Product {$item->nama_barang} is currently out of stock.";
            $type = AppNotification::TYPE_OUT_OF_STOCK;
        } else {
            $title = 'Low Stock Alert';
            $message = "Product {$item->nama_barang} has only {$qty} units remaining. Minimum stock is {$min} units.";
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
                'title' => 'Inbound Completed',
                'message' => "Inbound transaction {$transaction->transaction_code} has been successfully recorded.",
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
                'title' => 'Outbound Completed',
                'message' => "Outbound transaction {$transaction->transaction_code} has been successfully recorded.",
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

        // Notify all active Admins
        $admins = User::where('role', User::ROLE_ADMIN)->where('is_approved', true)->get();
        foreach ($admins as $admin) {
            AppNotification::create([
                'recipient_id' => $admin->id,
                'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REQUEST,
                'title' => 'Stock Adjustment Request',
                'message' => "{$staff->full_name} requested adjustment for {$item->nama_barang} (Current: {$adjustment->stok_sistem}, Requested: {$adjustment->stok_fisik}) at {$submittedAt}.",
                'category' => 'adjustment',
                'related_type' => StockAdjustment::class,
                'related_id' => $adjustment->id,
                'action_url' => route('admin.adjustments.index'),
                'is_read' => false,
            ]);
        }

        // Confirmation notification to requesting Staff Logistic
        AppNotification::create([
            'recipient_id' => $staff->id,
            'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REQUEST,
            'title' => 'Stock Adjustment Submitted',
            'message' => "Your adjustment request for {$item->nama_barang} (Requested stock: {$adjustment->stok_fisik}) has been submitted for Admin approval.",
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
                'title' => 'Stock Adjustment Approved',
                'message' => "Your stock adjustment for {$item->nama_barang} to {$adjustment->stok_fisik} units was approved by {$admin->full_name}.",
                'category' => 'adjustment',
                'related_type' => StockAdjustment::class,
                'related_id' => $adjustment->id,
                'action_url' => route('staff.stock-checks'),
                'is_read' => false,
            ]);
        }

        // Record for Admin awareness
        AppNotification::create([
            'recipient_id' => $admin->id,
            'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_APPROVED,
            'title' => 'Stock Adjustment Approved',
            'message' => "Approved adjustment for {$item->nama_barang}: {$adjustment->stok_sistem} -> {$adjustment->stok_fisik} units.",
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
        $reasonSuffix = $adjustment->admin_notes ? " Reason: {$adjustment->admin_notes}" : '';

        if ($adjustment->requester) {
            AppNotification::create([
                'recipient_id' => $adjustment->requested_by,
                'type' => AppNotification::TYPE_STOCK_ADJUSTMENT_REJECTED,
                'title' => 'Stock Adjustment Rejected',
                'message' => "Your stock adjustment for {$item->nama_barang} was rejected by {$admin->full_name}.{$reasonSuffix}",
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
            'title' => 'Stock Adjustment Rejected',
            'message' => "Rejected adjustment for {$item->nama_barang}.{$reasonSuffix}",
            'category' => 'adjustment',
            'related_type' => StockAdjustment::class,
            'related_id' => $adjustment->id,
            'action_url' => route('admin.adjustments.index'),
            'is_read' => false,
        ]);
    }
}

