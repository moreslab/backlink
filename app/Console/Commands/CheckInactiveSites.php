<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckInactiveSites extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backlink:check-inactive-sites';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for sites that haven\'t pinged in 2+ days and mark them as passive';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $twoDaysAgo = now()->subDays(2);

        $inactiveSites = \App\Models\Site::where('status', 'active')
            ->where(function($query) use ($twoDaysAgo) {
                $query->where('last_ping_at', '<', $twoDaysAgo)
                      ->orWhereNull('last_ping_at');
            })
            ->get();

        $count = 0;
        foreach ($inactiveSites as $site) {
            $site->update(['status' => 'passive']);

            $site->backlinks()->where('status', 'active')->update(['status' => 'passive']);

            $count++;
        }

        $this->info("Marked {$count} sites as passive");

        return Command::SUCCESS;
    }
}
