<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\DoorWeightedPrice;
use App\Models\ObjetiveDetail;

/**
 * Calcula la facturación (price) de cada fila del objetivo.
 *
 * price = quantity_with_percentage × precio ponderado, donde el precio ponderado
 * es el de la puerta para esa marca (door_weighted_prices) o, si no hay,
 * el general de la marca (brands.weighted_price).
 *
 * Las filas con price_manual = true no se tocan.
 */
class DetailPriceService
{
    private ?array $brandPrices = null;

    private ?array $doorPrices = null;

    public function weightedPriceFor(string $brand, string $pointOfSale): ?float
    {
        $this->load();

        $doorKey = $this->doorKey($brand, $pointOfSale);
        if (array_key_exists($doorKey, $this->doorPrices)) {
            return $this->doorPrices[$doorKey];
        }

        return $this->brandPrices[mb_strtoupper(trim($brand))] ?? null;
    }

    /**
     * Recalcula el precio de la fila (sin guardar). Devuelve false si la fila
     * es manual o si la marca no existe, y en ese caso no la modifica.
     */
    public function apply(ObjetiveDetail $detail): bool
    {
        if ($detail->price_manual) {
            return false;
        }

        $weightedPrice = $this->weightedPriceFor((string) $detail->brand, (string) $detail->point_of_sale);
        if ($weightedPrice === null) {
            return false;
        }

        $detail->price = (float) ($detail->quantity_with_percentage ?? 0) * $weightedPrice;

        return true;
    }

    /**
     * Olvida los precios cargados (por si cambian durante el mismo request).
     */
    public function refresh(): void
    {
        $this->brandPrices = null;
        $this->doorPrices = null;
    }

    private function load(): void
    {
        if ($this->brandPrices !== null) {
            return;
        }

        $this->brandPrices = [];
        foreach (Brand::all(['name', 'weighted_price']) as $brand) {
            $this->brandPrices[mb_strtoupper(trim($brand->name))] = (float) ($brand->weighted_price ?? 0);
        }

        $this->doorPrices = [];
        if (!config('features.door_prices')) {
            return;
        }
        foreach (DoorWeightedPrice::all() as $row) {
            $this->doorPrices[$this->doorKey($row->brand, $row->point_of_sale)] = (float) $row->weighted_price;
        }
    }

    private function doorKey(string $brand, string $pointOfSale): string
    {
        return mb_strtoupper(trim($brand)) . '|' . mb_strtoupper(trim($pointOfSale));
    }
}
