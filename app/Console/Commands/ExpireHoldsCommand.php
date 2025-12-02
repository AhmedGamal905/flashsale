<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\HoldStatus;
use App\Models\Hold;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'holds:expire', description: 'Expire old pending holds and return stock')]
final class ExpireHoldsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'holds:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire old pending holds and return stock.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredHolds = Hold::where('status', HoldStatus::PENDING)
            ->where('expires_at', '<', now())
            ->get();

        if ($expiredHolds->isEmpty()) {
            return self::SUCCESS;
        }

        $processed = 0;
        $failed = 0;

        $expiredHolds->chunk(100)->each(function ($chunk) use (&$processed, &$failed) {
            foreach ($chunk as $hold) {
                try {
                    DB::transaction(function () use ($hold, &$processed) {
                        $lockedHold = Hold::where('id', $hold->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $lockedHold || $lockedHold->status !== HoldStatus::PENDING) {
                            return;
                        }

                        $lockedHold->update(['status' => HoldStatus::EXPIRED]);

                        $product = Product::where('id', $lockedHold->product_id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $product->increment('stock', $lockedHold->quantity);

                        Cache::forget("product:{$lockedHold->product_id}");

                        Log::info("Hold expired: {$lockedHold->id}, returned {$lockedHold->quantity} units");

                        $processed++;
                    });
                } catch (\Exception $error) {
                    $failed++;
                    Log::error("Failed to expire hold: {$hold->id}", [
                        'error' => $error->getMessage(),
                    ]);
                }
            }
        });

        if ($processed > 0) {
            $this->info("Expired {$processed} hold(s).");
        }

        if ($failed > 0) {
            $this->warn("Failed to expire {$failed} hold(s).");
        }

        return self::SUCCESS;
    }
}
