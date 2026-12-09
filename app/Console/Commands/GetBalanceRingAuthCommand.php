<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Auth\GetBalanceAuthRingService;

class GetBalanceRingAuthCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auth:ring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'auth ring';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        app(GetBalanceAuthRingService::class)->run();
    }
}