<?php

namespace App\Console\Commands;

use App\Models\Objetive;
use App\Services\DetailPriceService;
use Illuminate\Console\Command;

class RecalculateObjetivePrices extends Command
{
    protected $signature = 'objetives:recalculate-prices {id : ID del objetivo a recalcular}';

    protected $description = 'Recalcula objetive_details.price = quantity_with_percentage × precio ponderado (de la puerta si tiene, si no de la marca). No toca las filas con facturación manual.';

    public function handle(DetailPriceService $prices): int
    {
        $objetive = Objetive::findOrFail($this->argument('id'));

        $updated = 0;
        $skipped = 0;
        $manual = 0;

        $objetive->objetiveDetails()->each(function ($detail) use ($prices, &$updated, &$skipped, &$manual) {
            if ($detail->price_manual) {
                $manual++;
                return;
            }

            if (!$prices->apply($detail)) {
                $skipped++;
                return;
            }

            $detail->save();
            $updated++;
        });

        $totalFacturacion = $objetive->objetiveDetails()->sum('price');

        $this->info("Objetivo ID: {$objetive->id}");
        $this->info("Periodo: {$objetive->period}");
        $this->info("Detalles actualizados: {$updated}");
        $this->info("Detalles con facturación manual (sin cambios): {$manual}");
        $this->info("Detalles omitidos (marca no encontrada): {$skipped}");
        $this->info('Total facturacion: $' . number_format($totalFacturacion, 0, ',', '.'));

        return self::SUCCESS;
    }
}
