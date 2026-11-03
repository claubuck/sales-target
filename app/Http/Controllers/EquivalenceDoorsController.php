<?php

namespace App\Http\Controllers;

use App\Models\CommercialRaw;
use App\Models\EquivalenceDoors;
use App\Http\Requests\StoreEquivalenceDoorsRequest;
use App\Http\Requests\UpdateEquivalenceDoorsRequest;
use App\Jobs\SyncCommercialFromDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class EquivalenceDoorsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $equivalenceDoors = EquivalenceDoors::all();

        return inertia('EquivalenceDoors/Index', [
            'equivalenceDoors' => $equivalenceDoors,
            'syncStatus' => fn () => [
                'running' => Cache::has(SyncCommercialFromDrive::RUNNING_KEY),
                'failedAt' => $this->formatSyncDate(Cache::get(SyncCommercialFromDrive::FAILED_AT_KEY)),
                'lastImportedAt' => $this->formatSyncDate(CommercialRaw::max('imported_at')),
            ],
        ]);
    }

    /**
     * Update commercial_raw from the Drive file. Objectives already created are not affected.
     */
    public function sync(): RedirectResponse
    {
        if (! Cache::add(SyncCommercialFromDrive::RUNNING_KEY, true, SyncCommercialFromDrive::RUNNING_TTL)) {
            return redirect()->route('doors.index')->with('error', 'Ya hay una actualización en curso.');
        }

        Cache::forget(SyncCommercialFromDrive::FAILED_AT_KEY);
        SyncCommercialFromDrive::dispatch();

        return redirect()->route('doors.index')->with('success', 'Actualización iniciada. Tarda unos 2 minutos.');
    }

    private function formatSyncDate(?string $date): ?string
    {
        return $date ? Carbon::parse($date)->timezone('America/Argentina/Buenos_Aires')->format('d/m/Y H:i') : null;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $sucursales = CommercialRaw::select('sucursal')
            ->whereNotNull('sucursal')
            ->where('sucursal', '!=', '')
            ->distinct()
            ->orderBy('sucursal')
            ->pluck('sucursal');

        $clientes = CommercialRaw::select('cliente')
            ->whereNotNull('cliente')
            ->where('cliente', '!=', '')
            ->distinct()
            ->orderBy('cliente')
            ->pluck('cliente');

        return inertia('EquivalenceDoors/Create', [
            'sucursales' => $sucursales,
            'clientes' => $clientes,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEquivalenceDoorsRequest $request): RedirectResponse
    {
        EquivalenceDoors::create([
            'client' => $request->input('client'),
            'sucursal' => $request->input('sucursal'),
            'sucursal_objetivo_ba' => $request->input('sucursal_objetivo_ba'),
        ]);

        return redirect()->route('doors.index')->with('success', 'Puerta creada correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(EquivalenceDoors $equivalenceDoors)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(EquivalenceDoors $equivalenceDoors)
    {
        $sucursales = CommercialRaw::select('sucursal')
            ->whereNotNull('sucursal')
            ->where('sucursal', '!=', '')
            ->distinct()
            ->orderBy('sucursal')
            ->pluck('sucursal');

        $clientes = CommercialRaw::select('cliente')
            ->whereNotNull('cliente')
            ->where('cliente', '!=', '')
            ->distinct()
            ->orderBy('cliente')
            ->pluck('cliente');

        return inertia('EquivalenceDoors/Edit', [
            'equivalenceDoors' => $equivalenceDoors,
            'sucursales' => $sucursales,
            'clientes' => $clientes,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEquivalenceDoorsRequest $request, EquivalenceDoors $equivalenceDoors): RedirectResponse
    {
        $equivalenceDoors->update([
            'client' => $request->input('client'),
            'sucursal' => $request->input('sucursal'),
            'sucursal_objetivo_ba' => $request->input('sucursal_objetivo_ba'),
        ]);

        return redirect()->route('doors.index')->with('success', 'Puerta actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(EquivalenceDoors $equivalenceDoors): RedirectResponse
    {
        $equivalenceDoors->delete();

        return redirect()->route('doors.index')->with('success', 'Puerta eliminada correctamente.');
    }
}
