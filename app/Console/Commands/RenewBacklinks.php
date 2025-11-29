<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RenewBacklinks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backlink:renew-backlinks';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Renew expired backlinks with auto-renewal enabled';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $expiredBacklinks = \App\Models\Backlink::where('status', 'active')
            ->where('auto_renew', true)
            ->where('expires_at', '<=', now())
            ->with('user', 'site')
            ->get();

        $renewed = 0;
        $failed = 0;

        foreach ($expiredBacklinks as $backlink) {
            if ($backlink->user->balance < $backlink->price) {
                $backlink->update(['status' => 'passive']);
                $failed++;
                continue;
            }

            \DB::beginTransaction();
            try {
                $backlink->user->decrement('balance', $backlink->price);

                \App\Models\Transaction::createDebit(
                    $backlink->user_id,
                    $backlink->price,
                    "Auto-renewal for backlink on {$backlink->site->domain}",
                    $backlink->id
                );

                $backlink->update([
                    'started_at' => now(),
                    'expires_at' => now()->addMonth(),
                ]);

                \DB::commit();
                $renewed++;

            } catch (\Exception $e) {
                \DB::rollBack();
                $backlink->update(['status' => 'passive']);
                $failed++;
            }
        }

        $this->info("Renewed {$renewed} backlinks, {$failed} failed (insufficient balance or error)");

        return Command::SUCCESS;
    }
}
