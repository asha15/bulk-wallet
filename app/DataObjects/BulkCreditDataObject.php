<?php

namespace App\DataObjects;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulkCreditDataObject
{
    /**
     * Create bulk credit items and mark as PENDING
     * 
     * For each credit, creates an entry in bulk_credit_item table with PENDING status
     */
    public static function createPendingCredits(string $batchId, array $credits): array
    {
        $items = [];
        $createdAt = now();

        foreach ($credits as $credit) {
            $username = $credit['username'];
            $amount = (float) $credit['amount'];
            $userId = $credit['user_id'];
            $idempotencyKey = sha1($batchId . $username);

            $items[] = [
                'credit_id' => (string) Str::uuid(),
                'batch_id' => $batchId,
                'user_id' => $userId,
                'username' => $username,
                'amount' => $amount,
                'status' => 'PENDING',
                'error_message' => null,
                'idempotency_key' => $idempotencyKey,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        // Insert all items at once
        if (!empty($items)) {
            DB::table('bulk_credit_item')->insert($items);
            Log::info('Bulk credit items created as PENDING', [
                'count' => count($items),
                'batch_id' => $batchId,
            ]);
        }

        return $items;
    }

    /**
     * Update wallet balances for all credits
     * 
     * For each user, sum all amounts and update wallet balance
     */
    public static function updateWalletBalances(array $validCredits): void
    {
        // Group credits by user_id and sum amounts
        $userTotals = [];
        foreach ($validCredits as $credit) {
            $userId = $credit['user_id'];
            $amount = (float) $credit['amount'];

            if (!isset($userTotals[$userId])) {
                $userTotals[$userId] = 0;
            }
            $userTotals[$userId] += $amount;
        }

        // Update wallet for each user
        foreach ($userTotals as $userId => $totalAmount) {
            $updated = DB::table('wallets')
                ->where('user_id', $userId)
                ->increment('balance', $totalAmount);

            // If no rows were updated, wallet doesn't exist — create it
            if ($updated === 0) {
                DB::table('wallets')->insert([
                    'wallet_id' => (string) \Illuminate\Support\Str::uuid(),
                    'user_id' => $userId,
                    'balance' => $totalAmount,
                    'updated_at' => now(),
                ]);
            }

            Log::info('Wallet balance updated', [
                'user_id' => $userId,
                'amount_added' => $totalAmount,
                'timestamp' => now(),
            ]);
        }
    }

    /**
     * Update credit item status to SUCCESS
     */
    public static function markCreditSuccess(string $creditId): void
    {
        DB::table('bulk_credit_item')
            ->where('credit_id', $creditId)
            ->update([
                'status' => 'SUCCESS',
                'error_message' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Update credit item status to FAILED with error message
     */
    public static function markCreditFailed(string $creditId, string $errorMessage): void
    {
        DB::table('bulk_credit_item')
            ->where('credit_id', $creditId)
            ->update([
                'status' => 'FAILED',
                'error_message' => $errorMessage,
                'updated_at' => now(),
            ]);
    }

    /**
     * Mark all credits in a batch as SUCCESS
     */
    public static function markBatchCreditsSuccess(string $batchId): void
    {
        DB::table('bulk_credit_item')
            ->where('batch_id', $batchId)
            ->where('status', 'PENDING')
            ->update([
                'status' => 'SUCCESS',
                'error_message' => null,
                'updated_at' => now(),
            ]);

        Log::info('All credits in batch marked as SUCCESS', [
            'batch_id' => $batchId,
        ]);
    }

    /**
     * Mark specific credits success by credit_id list
     */
    public static function markCreditsSuccessByIds(array $creditIds): void
    {
        if (empty($creditIds)) {
            return;
        }

        DB::table('bulk_credit_item')
            ->whereIn('credit_id', $creditIds)
            ->update([
                'status' => 'SUCCESS',
                'error_message' => null,
                'updated_at' => now(),
            ]);

        Log::info('Marked credits SUCCESS', [
            'count' => count($creditIds),
        ]);
    }

    /**
     * Count pending credits in a batch
     */
    public static function countPendingCredits(string $batchId): int
    {
        return (int) DB::table('bulk_credit_item')
            ->where('batch_id', $batchId)
            ->where('status', 'PENDING')
            ->count();
    }

    /**
     * Get all PENDING credits for a batch
     */
    public static function getPendingCredits(string $batchId): array
    {
        return DB::table('bulk_credit_item')
            ->where('batch_id', $batchId)
            ->where('status', 'PENDING')
            ->get()
            ->toArray();
    }
}
