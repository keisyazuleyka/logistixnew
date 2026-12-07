<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TransactionCodeGenerator
{
    /**
     * Generate an immutable, unique, concurrency-safe transaction code:
     * - Inbound  ('masuk'):  IN-YYYYMMDD-XXX
     * - Outbound ('keluar'): OUT-YYYYMMDD-XXX
     */
    public function generate(string $jenis, ?Carbon $date = null): string
    {
        $prefix = $jenis === 'masuk' ? 'IN' : 'OUT';
        $tz = config('app.timezone', 'UTC');
        $dateKey = ($date ? $date->copy()->setTimezone($tz) : Carbon::now($tz))->format('Ymd');

        $attempts = 0;
        $maxAttempts = 5;

        while (true) {
            $attempts++;
            try {
                return DB::transaction(function () use ($prefix, $dateKey) {
                    $seq = DB::table('transaction_sequences')
                        ->where('type', $prefix)
                        ->where('date_key', $dateKey)
                        ->lockForUpdate()
                        ->first();

                    if (!$seq) {
                        // Also check existing transactions matching prefix-dateKey in case of pre-existing rows
                        $likePattern = "{$prefix}-{$dateKey}-%";
                        $existingMax = Transaction::where('transaction_code', 'like', $likePattern)
                            ->pluck('transaction_code')
                            ->map(fn ($code) => (int) substr((string) $code, -3))
                            ->max() ?? 0;

                        $nextNum = $existingMax + 1;

                        DB::table('transaction_sequences')->insert([
                            'type' => $prefix,
                            'date_key' => $dateKey,
                            'last_number' => $nextNum,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $nextNum = ((int) $seq->last_number) + 1;
                        DB::table('transaction_sequences')
                            ->where('id', $seq->id)
                            ->update([
                                'last_number' => $nextNum,
                                'updated_at' => now(),
                            ]);
                    }

                    $code = sprintf('%s-%s-%03d', $prefix, $dateKey, $nextNum);

                    // Guard against manual/pre-existing collision
                    while (Transaction::where('transaction_code', $code)->exists()) {
                        $nextNum++;
                        DB::table('transaction_sequences')
                            ->where('type', $prefix)
                            ->where('date_key', $dateKey)
                            ->update(['last_number' => $nextNum, 'updated_at' => now()]);
                        $code = sprintf('%s-%s-%03d', $prefix, $dateKey, $nextNum);
                    }

                    return $code;
                });
            } catch (QueryException $e) {
                if ($attempts >= $maxAttempts) {
                    throw $e;
                }
                usleep(20000);
            }
        }
    }

    /**
     * Preview the next daily transaction code without incrementing the database sequence.
     */
    public function previewNext(string $jenis, ?Carbon $date = null): string
    {
        $prefix = $jenis === 'masuk' ? 'IN' : 'OUT';
        $tz = config('app.timezone', 'UTC');
        $dateKey = ($date ? $date->copy()->setTimezone($tz) : Carbon::now($tz))->format('Ymd');

        $seq = DB::table('transaction_sequences')
            ->where('type', $prefix)
            ->where('date_key', $dateKey)
            ->value('last_number');

        $likePattern = "{$prefix}-{$dateKey}-%";
        $existingMax = Transaction::where('transaction_code', 'like', $likePattern)
            ->pluck('transaction_code')
            ->map(fn ($code) => (int) substr((string) $code, -3))
            ->max() ?? 0;

        $nextNum = max((int) $seq, (int) $existingMax) + 1;

        return sprintf('%s-%s-%03d', $prefix, $dateKey, $nextNum);
    }
}

