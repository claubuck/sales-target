<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Brand;
use App\Models\DoorWeightedPrice;
use App\Models\EquivalenceDoors;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WeightedPriceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $brands = Brand::all();

        if (!config('features.door_prices')) {
            return Inertia::render('WeightedPrice/Index', [
                'brands' => $brands,
                'doorPricesEnabled' => false,
            ]);
        }

        // Puertas disponibles (nombre de la puerta + cadena comercial)
        $doors = EquivalenceDoors::select('sucursal_objetivo_ba as point_of_sale', 'client')
            ->distinct()
            ->orderBy('client')
            ->orderBy('sucursal_objetivo_ba')
            ->get();

        $doorClients = $doors->pluck('client', 'point_of_sale');

        $doorPrices = DoorWeightedPrice::orderBy('brand')
            ->orderBy('point_of_sale')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'brand' => $row->brand,
                'point_of_sale' => $row->point_of_sale,
                'client' => $doorClients[$row->point_of_sale] ?? null,
                'weighted_price' => $row->weighted_price,
                'updated_at' => $row->updated_at,
            ]);

        return Inertia::render('WeightedPrice/Index', [
            'brands' => $brands,
            'doors' => $doors,
            'doorPrices' => $doorPrices,
            'doorPricesEnabled' => true,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'weighted_price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ], [
            'weighted_price.required' => 'Ingresá el precio ponderado.',
            'weighted_price.numeric' => 'El precio ponderado tiene que ser un número.',
            'weighted_price.min' => 'El precio ponderado no puede ser negativo.',
            'weighted_price.max' => 'El precio ponderado no puede superar 999.999,99.',
        ]);

        $brand = Brand::findOrFail($id);
        $brand->update($validated);

        return redirect()->back()->with('success', 'Precio ponderado actualizado correctamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Precio ponderado especial de una marca en una puerta.
     */
    public function storeDoor(Request $request)
    {
        abort_unless(config('features.door_prices'), 404);

        $validated = $this->validateDoor($request);

        DoorWeightedPrice::create($validated);

        return redirect()->back()->with('success', 'Precio por puerta agregado correctamente');
    }

    public function updateDoor(Request $request, DoorWeightedPrice $doorWeightedPrice)
    {
        abort_unless(config('features.door_prices'), 404);

        $validated = $this->validateDoor($request, $doorWeightedPrice);

        $doorWeightedPrice->update($validated);

        return redirect()->back()->with('success', 'Precio por puerta actualizado correctamente');
    }

    public function destroyDoor(DoorWeightedPrice $doorWeightedPrice)
    {
        abort_unless(config('features.door_prices'), 404);

        $doorWeightedPrice->delete();

        return redirect()->back()->with('success', 'Precio por puerta eliminado. Esa puerta vuelve a usar el precio de la marca');
    }

    private function validateDoor(Request $request, ?DoorWeightedPrice $current = null): array
    {
        return $request->validate([
            'brand' => ['required', 'string', Rule::exists('brands', 'name')],
            'point_of_sale' => [
                'required',
                'string',
                Rule::exists('equivalence_doors', 'sucursal_objetivo_ba'),
                Rule::unique('door_weighted_prices', 'point_of_sale')
                    ->where('brand', $request->input('brand'))
                    ->ignore($current?->id),
            ],
            'weighted_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'brand.required' => 'Elegí la marca.',
            'brand.exists' => 'La marca no existe.',
            'point_of_sale.required' => 'Elegí la puerta.',
            'point_of_sale.exists' => 'La puerta no existe.',
            'point_of_sale.unique' => 'Esa marca ya tiene un precio especial en esa puerta.',
            'weighted_price.required' => 'Ingresá el precio ponderado.',
            'weighted_price.numeric' => 'El precio ponderado tiene que ser un número.',
            'weighted_price.min' => 'El precio ponderado no puede ser negativo.',
            'weighted_price.max' => 'El precio ponderado es demasiado grande.',
        ]);
    }
}
