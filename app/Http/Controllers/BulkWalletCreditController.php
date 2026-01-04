<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBulkCreditChunk;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BulkWalletCreditController extends Controller
{
    
    public function store(Request $request)
    {

        $request->validate([
            'campaign_name' => 'required|string',
            'credits' => 'required|array|max:100000',
            'credits.*.username' => 'required|string',
            'credits.*.amount' => 'required|numeric|min:1',
        ]);

        $batchId = (string) Str::uuid();

        // Create batch record with PENDING status
        DB::table('bulk_credit_batch')->insert([
            'batch_id' => $batchId,
            'campaign_name' => $request->campaign_name,
            'status' => 'PENDING',
            'total_records' => count($request->credits),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Break into chunks and dispatch jobs
        collect($request->credits)
            ->chunk(1000)
            ->each(function ($chunk) use ($batchId) {
                ProcessBulkCreditChunk::dispatch(
                    $batchId,
                    $chunk->toArray()
                );
            });

        return response()->json([
            'batch_id' => $batchId,
            'status' => 'PENDING',
            'total_records' => count($request->credits),
            'message' => 'Bulk wallet credit request accepted and queued for processing'
        ], 202);
    }
}
