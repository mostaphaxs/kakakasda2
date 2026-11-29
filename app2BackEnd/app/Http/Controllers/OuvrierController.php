<?php

namespace App\Http\Controllers;

use App\Models\Ouvrier;
use App\Models\OuvrierMission;
use App\Rules\UniqueReference;
use Illuminate\Http\Request;

class OuvrierController extends Controller
{
    public function index()
    {
        return Ouvrier::with(['missions.partner', 'missions.terrain', 'payments'])->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'cin' => 'nullable|string',
            'speciality' => 'required|string',
            'phone' => 'nullable|string',
            'phone_whatsapp' => 'nullable|string',
            'scan_cin' => 'sometimes|nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'rib' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($request->hasFile('scan_cin')) {
            $validated['scan_cin'] = $request->file('scan_cin')->store('ouvriers/scans', 'public');
        }

        return Ouvrier::create($validated);
    }

    public function show($id)
    {
        return Ouvrier::with(['missions.terrain', 'missions.partner', 'payments'])->findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $ouvrier = Ouvrier::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string',
            'cin' => 'nullable|string',
            'speciality' => 'required|string',
            'phone' => 'nullable|string',
            'phone_whatsapp' => 'nullable|string',
            'scan_cin' => 'sometimes|nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'rib' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        if ($request->hasFile('scan_cin')) {
            $validated['scan_cin'] = $request->file('scan_cin')->store('ouvriers/scans', 'public');
        }

        $ouvrier->update($validated);
        return $ouvrier;
    }

    public function storeMission(Request $request, $id)
    {
        $ouvrier = Ouvrier::findOrFail($id);
        $validated = $request->validate([
            'terrain_id' => 'nullable|exists:terrains,id',
            'bien_id' => 'nullable|exists:biens,id',
            'type' => 'required|in:journalier,periode,m2,ml,forfait,lgabs_m2,lgabs_ml,sbagha_m2',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'payment_due_date' => 'nullable|date',
            'quantity' => 'required|numeric|min:0',
            'days_absent' => 'nullable|numeric|min:0',
            'daily_rate' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'partner_name' => 'nullable|string',
            'partner_id' => 'nullable|exists:ouvriers,id',
            'partner_share' => 'nullable|numeric|min:0',
            'is_recurring_15j' => 'nullable|boolean',
            'cycle_number' => 'nullable|integer|min:1',
            'status' => 'nullable|in:pending,completed',
        ]);

        return $ouvrier->missions()->create($validated);
    }

    public function updateMission(Request $request, $id)
    {
        $mission = OuvrierMission::findOrFail($id);
        $validated = $request->validate([
            'terrain_id' => 'nullable|exists:terrains,id',
            'bien_id' => 'nullable|exists:biens,id',
            'type' => 'required|in:journalier,periode,m2,ml,forfait,lgabs_m2,lgabs_ml,sbagha_m2',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'payment_due_date' => 'nullable|date',
            'quantity' => 'required|numeric|min:0',
            'days_absent' => 'nullable|numeric|min:0',
            'daily_rate' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'partner_name' => 'nullable|string',
            'partner_id' => 'nullable|exists:ouvriers,id',
            'partner_share' => 'nullable|numeric|min:0',
            'is_recurring_15j' => 'nullable|boolean',
            'cycle_number' => 'nullable|integer|min:1',
            'status' => 'required|in:pending,completed',
        ]);

        $mission->update($validated);
        return $mission;
    }

    /**
     * Generate the next 15-day cycle mission automatically for a worker.
     */
    public function nextQuinzaine(Request $request, $id)
    {
        $ouvrier = Ouvrier::findOrFail($id);
        $missionId = $request->input('mission_id');

        $lastMission = $missionId
            ? $ouvrier->missions()->find($missionId)
            : $ouvrier->missions()->where('is_recurring_15j', true)->latest('end_date')->first();

        if (!$lastMission) {
            $lastMission = $ouvrier->missions()->latest('end_date')->first();
        }

        $startDate = ($lastMission && $lastMission->end_date)
            ? \Carbon\Carbon::parse($lastMission->end_date)->addDay()->format('Y-m-d')
            : now()->format('Y-m-d');

        $endDate = \Carbon\Carbon::parse($startDate)->addDays(14)->format('Y-m-d');
        $cycleNum = ($lastMission ? ($lastMission->cycle_number ?? 1) : 0) + 1;
        $dailyRate = $lastMission ? ($lastMission->daily_rate ?: $lastMission->unit_price) : 100;

        $newMission = $ouvrier->missions()->create([
            'terrain_id' => $lastMission?->terrain_id,
            'bien_id' => $lastMission?->bien_id,
            'type' => 'periode',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'payment_due_date' => $endDate,
            'quantity' => 15,
            'days_absent' => 0,
            'daily_rate' => $dailyRate,
            'unit_price' => $dailyRate,
            'is_recurring_15j' => true,
            'cycle_number' => $cycleNum,
            'description' => "Quinzaine #{$cycleNum} (" . \Carbon\Carbon::parse($startDate)->format('d/m/Y') . " au " . \Carbon\Carbon::parse($endDate)->format('d/m/Y') . ")",
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => "Quinzaine #{$cycleNum} créée avec succès.",
            'mission' => $newMission->load(['terrain', 'partner'])
        ]);
    }

    /**
     * Mark a worker's mission cycle as finished.
     */
    public function finishMission(Request $request, $id)
    {
        $mission = OuvrierMission::findOrFail($id);
        $mission->update([
            'status' => 'completed',
            'is_recurring_15j' => false,
        ]);

        return response()->json([
            'message' => 'Travail clôturé avec succès.',
            'mission' => $mission
        ]);
    }

    public function storePayment(Request $request, $id)
    {
        $ouvrier = Ouvrier::findOrFail($id);
        $validated = $request->validate([
            'amount' => 'required|numeric',
            'payment_date' => 'required|date',
            'method' => 'required|string',
            'reference_no' => ['nullable', 'string', new UniqueReference()],
            'bank_name' => 'nullable|string',
            'bank_commission' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        if ($request->hasFile('scan_path')) {
            $validated['scan_path'] = $request->file('scan_path')->store('payments', 'public');
        }

        return $ouvrier->payments()->create($validated);
    }

    public function destroy($id)
    {
        Ouvrier::findOrFail($id)->delete();
        return response()->json(['message' => 'Ouvrier supprimé']);
    }

    public function destroyMission($id)
    {
        OuvrierMission::findOrFail($id)->delete();
        return response()->json(['message' => 'Mission supprimée']);
    }

    public function destroyPayment($id)
    {
        \App\Models\ContractorPayment::findOrFail($id)->delete();
        return response()->json(['message' => 'Paiement supprimé']);
    }
}
