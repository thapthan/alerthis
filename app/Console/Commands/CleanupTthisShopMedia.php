<?php

namespace App\Console\Commands;

use App\Services\TthisShop\ProductMediaStore;
use Illuminate\Console\Command;

class CleanupTthisShopMedia extends Command
{
    protected $signature = 'tthisshop:media-cleanup';
    protected $description = 'Delete expired uncommitted TTHIS Shop product images';

    public function handle(ProductMediaStore $media): int
    {
        $this->info('Deleted '.$media->cleanupExpired().' expired staged image(s).');
        return self::SUCCESS;
    }
}
