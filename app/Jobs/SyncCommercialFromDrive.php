<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class SyncCommercialFromDrive implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const RUNNING_KEY = 'commercial-sync:running';

    public const FAILED_AT_KEY = 'commercial-sync:failed-at';

    // Si el worker muere sin avisar, el boton vuelve a quedar disponible al vencer este tiempo
    public const RUNNING_TTL = 900;

    // queue:work corta a los 60 segundos por defecto y la sincronizacion tarda unos 100
    public int $timeout = 600;

    // Si falla, se vuelve a lanzar desde el boton: no se reintenta sola
    public int $tries = 1;

    public function handle(): void
    {
        if (Artisan::call('commercial:sync-from-drive') !== 0) {
            throw new RuntimeException(trim(Artisan::output()));
        }

        Cache::forget(self::RUNNING_KEY);
    }

    public function failed(?Throwable $exception): void
    {
        Cache::forget(self::RUNNING_KEY);
        Cache::forever(self::FAILED_AT_KEY, now()->toDateTimeString());
    }
}
