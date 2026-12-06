<?php

namespace App\Console\Commands;

use App\Services\MidtransQrisService;
use Illuminate\Console\Command;

class ExpireQrisPending extends Command
{
    protected $signature = 'qris:expire';

    protected $description = 'Tandai QRIS pending yang sudah melewati expires_at sebagai expired';

    public function handle(MidtransQrisService $service): int
    {
        $jumlah = $service->expirePending();

        $this->info("QRIS expired: {$jumlah} baris diperbarui.");

        return self::SUCCESS;
    }
}
