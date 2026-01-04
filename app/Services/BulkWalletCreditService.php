<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulkWalletCreditService
{
    // Business rules configuration
    private const MIN_CREDIT_AMOUNT = 1;
    private const MAX_CREDIT_AMOUNT = 1000000;
    private const MAX_USERNAME_LENGTH = 255;

    /**
     * Validate and process a single credit
     * 
     * Returns validation result:
     * [
     *   'valid' => bool,
     *   'error' => string|null,
     *   'user_id' => string|null
     * ]
     */
    public function validateCredit(string $batchId, string $username, float|int $amount): array
    {
        // Validate username format
        if (empty($username)) {
            return [
                'valid' => false,
                'error' => 'Username cannot be empty',
                'user_id' => null,
            ];
        }

        if (strlen($username) > self::MAX_USERNAME_LENGTH) {
            return [
                'valid' => false,
                'error' => 'Username exceeds maximum length',
                'user_id' => null,
            ];
        }

        // Validate amount range
        if ($amount < self::MIN_CREDIT_AMOUNT || $amount > self::MAX_CREDIT_AMOUNT) {
            return [
                'valid' => false,
                'error' => sprintf(
                    'Amount must be between %.2f and %.2f',
                    self::MIN_CREDIT_AMOUNT,
                    self::MAX_CREDIT_AMOUNT
                ),
                'user_id' => null,
            ];
        }

        // Validate amount format (max 2 decimal places)
        if (!preg_match('/^\d+(\.\d{1,2})?$/', (string) $amount)) {
            return [
                'valid' => false,
                'error' => 'Amount must have at most 2 decimal places',
                'user_id' => null,
            ];
        }

        // Check if user exists in database
        $user = DB::table('users')->where('username', $username)->first(['user_id']);
        if (!$user) {
            return [
                'valid' => false,
                'error' => sprintf('User "%s" does not exist', $username),
                'user_id' => null,
            ];
        }

        // Check for duplicate processing using idempotency key
        $idempotencyKey = sha1($batchId . $username);
        $existingCredit = DB::table('bulk_credit_item')
            ->where('batch_id', $batchId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingCredit) {
            return [
                'valid' => false,
                'error' => 'Duplicate credit request for this user in this batch',
                'user_id' => null,
            ];
        }

        return [
            'valid' => true,
            'error' => null,
            'user_id' => $user->user_id,
        ];
    }
}
