<?php

namespace App\Jobs;

use App\DataObjects\BulkCreditDataObject;
use App\Services\BulkWalletCreditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessBulkCreditChunk implements ShouldQueue
{
    use Queueable;

    /**
     * Job configuration
     */
    public int $tries = 3;
    public int $backoff = 60; // seconds between retries
    public int $timeout = 300; // 5 minutes

    public function __construct(
        public string $batchId,
        public array $credits
    ) {
        $this->onQueue('default');
    }

    /**
     * Execute the job
     */
    public function handle(BulkWalletCreditService $creditService): void
    {
        Log::info('Started processing chunk', [
            'batch_id' => $this->batchId,
            'chunk_size' => count($this->credits),
            'timestamp' => now(),
        ]);

        try {
            DB::transaction(function () use ($creditService) {
                // Step 1: Validate all credits
                $validCredits = [];
                $validationErrors = [];

                foreach ($this->credits as $index => $credit) {
                    $username = $credit['username'];
                    $amount = $credit['amount'];

                    // Call service for validation
                    $validation = $creditService->validateCredit(
                        $this->batchId,
                        $username,
                        $amount
                    );

                    if (!$validation['valid']) {
                        $validationErrors[$index] = [
                            'username' => $username,
                            'error' => $validation['error'],
                        ];
                        Log::warning('Credit validation failed', [
                            'batch_id' => $this->batchId,
                            'username' => $username,
                            'error' => $validation['error'],
                        ]);
        
                            // Mark batch as PROCESSING if not already
                            DB::table('bulk_credit_batch')
                                ->where('batch_id', $this->batchId)
                                ->whereIn('status', ['PENDING', 'FAILED'])
                                ->update(['status' => 'PROCESSING']);
                        continue;
                    }

                    $validCredits[] = [
                        'username' => $username,
                        'amount' => $amount,
                        'user_id' => $validation['user_id'],
                    ];
                }

                if (!empty($validationErrors)) {
                    Log::warning('Some credits failed validation', [
                        'batch_id' => $this->batchId,
                        'error_count' => count($validationErrors),
                    ]);
                }

                // Step 2: Create pending credit items in database
                if (!empty($validCredits)) {
                    BulkCreditDataObject::createPendingCredits($this->batchId, $validCredits);
                }

                // Step 3: Update wallet balances
                if (!empty($validCredits)) {
                    BulkCreditDataObject::updateWalletBalances($validCredits);
                }

                // Step 4: Mark all credits as SUCCESS
                BulkCreditDataObject::markBatchCreditsSuccess($this->batchId);

                Log::info('Chunk processed successfully', [
                    'batch_id' => $this->batchId,
                    'valid_credits' => count($validCredits),
                    'failed_validations' => count($validationErrors),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Error processing chunk', [
                'batch_id' => $this->batchId,
                'chunk_size' => count($this->credits),
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // Rethrow to trigger retry
            throw $e;
        }
    }

    /**
     * Handle job failure after all retries
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Chunk processing failed after all retries', [
            'batch_id' => $this->batchId,
            'chunk_size' => count($this->credits),
            'exception' => $exception->getMessage(),
        ]);

        // Mark batch as FAILED
        DB::table('bulk_credit_batch')
            ->where('batch_id', $this->batchId)
            ->update([
                'status' => 'FAILED',
                'completed_at' => now(),
            
                                // After transaction: if no pending credits remain for batch, mark COMPLETED
                                $pending = BulkCreditDataObject::countPendingCredits($this->batchId);
                                if ($pending === 0) {
                                    DB::table('bulk_credit_batch')
                                        ->where('batch_id', $this->batchId)
                                        ->update([
                                            'status' => 'COMPLETED',
                                            'completed_at' => now(),
                                        ]);
                                    Log::info('Batch marked COMPLETED', ['batch_id' => $this->batchId]);
                                } else {
                                    Log::info('Batch still has pending credits', ['batch_id' => $this->batchId, 'pending' => $pending]);
                                }
            ]);
    }
}
