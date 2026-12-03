<?php

namespace App\Console\Commands;

use App\Models\Listing;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('listings:expire')]
#[Description('Ubah iklan tayang yang sudah lewat masa tayang menjadi kedaluwarsa (bisa diperpanjang penjual)')]
class ExpireListings extends Command
{
    public function handle(): int
    {
        $n = Listing::where('status', 'live')->where('expires_at', '<', now())->update(['status' => 'expired']);
        $this->info("$n iklan kedaluwarsa.");

        return self::SUCCESS;
    }
}
