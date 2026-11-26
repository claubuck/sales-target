<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Brand;
use App\Models\Percentage;
use Illuminate\Http\Request;
use App\Models\SellOutDetail;
use App\Models\ObjetiveDetail;
use App\Services\CalculateRealPercentageService;
use App\Services\DetailPriceService;
use App\Http\Requests\StoreObjetiveDetailRequest;
use App\Http\Requests\UpdateObjetiveDetailRequest;

class ObjetiveDetailController extends Controller
{
    protected $calculateRealPercentageService;

    protected $detailPriceService;

    public function __construct(
        CalculateRealPercentageService $calculateRealPercentageService,
        DetailPriceService $detailPriceService
    ) {
        $this->calculateRealPercentageService = $calculateRealPercentageService;
        $this->detailPriceService = $detailPriceService;
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function store(StoreObjetiveDetailRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(ObjetiveDetail $objetiveDetail)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ObjetiveDetail $objetiveDetail)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateObjetiveDetailRequest $request, ObjetiveDetail $objetiveDetail)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ObjetiveDetail $objetiveDetail)
    {
        //
    }

    public function editQuantity(Request $request)
    {
        $objetiveDetail = ObjetiveDetail::findOrFail($request->sellout_detail_id);
        $brand = Brand::where('name', $objetiveDetail->brand)->first();
        
        if (!$brand) {
            return redirect()->back()->with('error', 'La marca no existe en el sistema');
        }

        $objetive = $objetiveDetail->objetive;

        $objetiveDetail->quantity_with_percentage = $request->quantity;
        // Si la facturación de la fila es manual, se mantiene.
        $this->detailPriceService->apply($objetiveDetail);
        $objetiveDetail->save();

        $this->calculateRealPercentageService->calculate($objetive, $objetiveDetail, $brand);
        
        return redirect()->back()->with('success', 'Cantidad actualizada correctamente');
    }

    /**
     * Carga a mano la facturación de una fila (puerta + marca).
     * Con price vacío, la fila vuelve al cálculo automático.
     */
    public function editPrice(Request $request)
    {
        $validated = $request->validate([
            'sellout_detail_id' => ['required', 'integer', 'exists:objetive_details,id'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ], [
            'price.numeric' => 'La facturación tiene que ser un número.',
            'price.min' => 'La facturación no puede ser negativa.',
            'price.max' => 'La facturación es demasiado grande.',
        ]);

        $objetiveDetail = ObjetiveDetail::findOrFail($validated['sellout_detail_id']);

        if ($validated['price'] === null || $validated['price'] === '') {
            $objetiveDetail->price_manual = false;
            $this->detailPriceService->apply($objetiveDetail);
            $objetiveDetail->save();

            return redirect()->back()->with('success', 'La facturación volvió al cálculo automático');
        }

        $objetiveDetail->price = (float) $validated['price'];
        $objetiveDetail->price_manual = true;
        $objetiveDetail->save();

        return redirect()->back()->with('success', 'Facturación actualizada correctamente');
    }

}
