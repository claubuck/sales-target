<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Brand;
use Illuminate\Http\Request;

class WeightedPriceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $brands = Brand::all();
        return Inertia::render('WeightedPrice/Index', [
            'brands' => $brands,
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
}
