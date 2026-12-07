<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\DeliveryHistory;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransactionService
{
    public function __construct(
        private TransactionCodeGenerator $codeGenerator,
        private NotificationService $notificationService
    ) {
    }

    public function recordInbound(array $data, User $actor): Transaction
    {
        $transaction = DB::transaction(function () use ($data, $actor) {
            $item = Item::where('id', $data['item_id'])->lockForUpdate()->firstOrFail();
            $supplier = !empty($data['supplier_id']) ? Supplier::find($data['supplier_id']) : null;

            $qty = (int) $data['jumlah'];
            $previousStock = (int) $item->stok;
            $newStock = $previousStock + $qty;

            $code = $this->codeGenerator->generate('masuk');

            $transaction = Transaction::create([
                'transaction_code' => $code,
                'user_id' => $actor->id,
                'item_id' => $item->id,
                'supplier_id' => $supplier?->id,
                'jenis' => 'masuk',
                'jumlah' => $qty,
                'kondisi_barang' => $data['kondisi_barang'] ?? 'Baik',
                'keterangan' => $data['keterangan'] ?? null,
                'status_transaksi' => 'selesai',
                'delivery_personnel_name' => $data['delivery_personnel_name'] ?? null,
                'delivery_company' => $data['delivery_company'] ?? null,
                'delivery_contact' => $data['delivery_contact'] ?? null,
                'shipment_reference' => $data['shipment_reference'] ?? null,
                'delivery_notes' => $data['delivery_notes'] ?? null,
            ]);

            $item->update(['stok' => $newStock]);

            TransactionHistory::create([
                'transaction_id' => $transaction->id,
                'transaction_code' => $code,
                'transaction_type' => 'inbound',
                'item_id' => $item->id,
                'product_name' => $item->nama_barang,
                'product_code' => $item->kode_barang,
                'quantity' => $qty,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'user_id' => $actor->id,
                'user_name' => $actor->full_name,
                'user_role' => $actor->role,
                'supplier_id' => $supplier?->id,
                'supplier_name' => $supplier?->nama_supplier,
                'delivery_personnel_name' => $transaction->delivery_personnel_name,
                'delivery_company' => $transaction->delivery_company,
                'delivery_contact' => $transaction->delivery_contact,
                'delivery_reference' => $transaction->shipment_reference,
                'status' => 'selesai',
                'notes' => $transaction->keterangan ?: $transaction->delivery_notes,
            ]);

            ActivityLog::record(
                'inbound',
                'transactions',
                "{$code}: Barang masuk {$item->nama_barang} sebanyak {$qty} unit (Stok: {$previousStock} -> {$newStock})",
                $transaction
            );

            return $transaction->load(['item', 'supplier', 'user']);
        });

        $this->notificationService->notifyInboundCompleted($transaction, $actor);
        $this->notificationService->checkAndDispatchStockAlert($transaction->item->fresh());

        return $transaction;
    }

    public function recordOutbound(array $data, User $actor): Transaction
    {
        $transaction = DB::transaction(function () use ($data, $actor) {
            $item = Item::where('id', $data['item_id'])->lockForUpdate()->firstOrFail();

            $qty = (int) $data['jumlah'];
            $previousStock = (int) $item->stok;

            if ($previousStock < $qty) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$item->nama_barang} tidak mencukupi (tersedia: {$previousStock}).",
                ]);
            }

            $newStock = $previousStock - $qty;
            $code = $this->codeGenerator->generate('keluar');

            $deliveryStatus = $data['delivery_status'] ?? 'Menunggu Picking';
            $txStatus = $deliveryStatus === 'Terkirim' ? 'selesai' : 'diproses';
            $shipmentRef = !empty($data['shipment_reference']) ? $data['shipment_reference'] : $code;

            $transaction = Transaction::create([
                'transaction_code' => $code,
                'user_id' => $actor->id,
                'item_id' => $item->id,
                'jenis' => 'keluar',
                'jumlah' => $qty,
                'keterangan' => $data['delivery_notes'] ?? ($data['keterangan'] ?? null),
                'status_transaksi' => $txStatus,
                'delivery_personnel_name' => $data['delivery_personnel_name'] ?? null,
                'delivery_company' => $data['delivery_company'] ?? null,
                'delivery_contact' => $data['delivery_contact'] ?? null,
                'staff_logistic_id' => $data['staff_logistic_id'] ?? $actor->id,
                'delivery_date' => $data['delivery_date'] ?? now()->toDateString(),
                'shipment_reference' => $shipmentRef,
                'destination' => $data['destination'] ?? null,
                'delivery_status' => $deliveryStatus,
                'delivery_notes' => $data['delivery_notes'] ?? null,
            ]);

            $item->update(['stok' => $newStock]);

            DeliveryHistory::create([
                'transaction_id' => $transaction->id,
                'updated_by' => $actor->id,
                'status' => $deliveryStatus,
                'delivery_personnel_name' => $transaction->delivery_personnel_name,
                'notes' => $transaction->delivery_notes ?: "Transaksi keluar {$code} dibuat",
            ]);

            TransactionHistory::create([
                'transaction_id' => $transaction->id,
                'transaction_code' => $code,
                'transaction_type' => 'outbound',
                'item_id' => $item->id,
                'product_name' => $item->nama_barang,
                'product_code' => $item->kode_barang,
                'quantity' => $qty,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'user_id' => $actor->id,
                'user_name' => $actor->full_name,
                'user_role' => $actor->role,
                'delivery_personnel_name' => $transaction->delivery_personnel_name,
                'delivery_company' => $transaction->delivery_company,
                'delivery_contact' => $transaction->delivery_contact,
                'delivery_reference' => $shipmentRef,
                'status' => $txStatus,
                'notes' => $transaction->delivery_notes ?: $transaction->destination,
            ]);

            ActivityLog::record(
                'outbound',
                'transactions',
                "{$code}: Barang keluar {$item->nama_barang} sebanyak {$qty} unit (Stok: {$previousStock} -> {$newStock})",
                $transaction
            );

            return $transaction->load(['item', 'user', 'staffLogistic']);
        });

        $this->notificationService->notifyOutboundCompleted($transaction, $actor);
        $this->notificationService->checkAndDispatchStockAlert($transaction->item->fresh());

        return $transaction;
    }

    public function approveAdjustment(StockAdjustment $adjustment, User $approver, ?string $adminNotes = null): StockAdjustment
    {
        $updated = DB::transaction(function () use ($adjustment, $approver, $adminNotes) {
            $adj = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();
            if ($adj->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Permintaan penyesuaian stok ini sudah diproses.',
                ]);
            }

            $item = Item::where('id', $adj->item_id)->lockForUpdate()->firstOrFail();
            $previousStock = (int) $item->stok;
            $newStock = (int) $adj->stok_fisik;
            $diff = $newStock - $previousStock;

            $item->update(['stok' => $newStock]);

            $adj->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'admin_notes' => $adminNotes,
                'reviewed_at' => now(),
                'stok_sistem' => $previousStock,
                'selisih' => $diff,
            ]);

            // Record an immutable transaction + history entry using IN/OUT format according to delta direction
            if ($diff !== 0) {
                $jenis = $diff > 0 ? 'masuk' : 'keluar';
                $code = $this->codeGenerator->generate($jenis);

                $tx = Transaction::create([
                    'transaction_code' => $code,
                    'user_id' => $adj->requested_by,
                    'item_id' => $item->id,
                    'jenis' => $jenis,
                    'jumlah' => abs($diff),
                    'keterangan' => "Penyesuaian Stok Disetujui: {$adj->alasan}",
                    'status_transaksi' => 'selesai',
                ]);

                TransactionHistory::create([
                    'transaction_id' => $tx->id,
                    'transaction_code' => $code,
                    'transaction_type' => 'adjustment',
                    'item_id' => $item->id,
                    'product_name' => $item->nama_barang,
                    'product_code' => $item->kode_barang,
                    'quantity' => abs($diff),
                    'previous_stock' => $previousStock,
                    'new_stock' => $newStock,
                    'user_id' => $adj->requested_by,
                    'user_name' => $adj->requester?->full_name ?? 'Staff Logistic',
                    'user_role' => $adj->requester?->role ?? User::ROLE_STAFF_LOGISTIC,
                    'status' => 'selesai',
                    'notes' => "Disetujui oleh {$approver->full_name}: {$adj->alasan}",
                ]);
            }

            ActivityLog::record(
                'stock_adjustment_approve',
                'adjustments',
                "Menyetujui penyesuaian stok {$item->nama_barang} ({$previousStock} -> {$newStock})",
                $adj
            );

            return $adj->fresh(['item', 'requester', 'approver']);
        });

        $this->notificationService->notifyStockAdjustmentApproved($updated, $approver);
        $this->notificationService->checkAndDispatchStockAlert($updated->item->fresh());

        return $updated;
    }
}

