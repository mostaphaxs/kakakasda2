<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    /**
     * List all clients.
     */
    public function index(): JsonResponse
    {
        $clients = Client::with(['biens.annexUnits', 'payments'])->latest()->get();
        // one balance rule for every screen (see App\Support\PaymentMath)
        $clients->each(fn ($c) => $c->setAttribute('balance', \App\Support\PaymentMath::balance($c)));
        return response()->json($clients);
    }

    /**
     * Store a new client.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bien_id'          => 'nullable|integer|exists:biens,id',
            'nom'              => 'required|string|max:100',
            'prenom'           => 'required|string|max:100',
            'cin'              => 'nullable|string|max:20',
            'tel'              => 'nullable|string|max:20',
            'tel_2'            => 'nullable|string|max:20',
            'email'            => 'nullable|email|max:100',
            'adresse'          => 'nullable|string|max:255',
            'date_reservation' => 'nullable|date',
            'avec_finition'    => 'nullable|boolean',
            'avec_contrat'     => 'nullable|boolean',
            'statut_choix'     => 'nullable|string|in:SANS_CHOIX,CHOIX_FAIT,CONTRAT_SIGNE',
            'scan_contrat'     => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:5120',
            'observation'      => 'nullable|string',
            'sous_statut'      => 'nullable|string|max:50',
            'numero_decision'  => 'nullable|string|max:100',
            'type_client'      => 'nullable|string|in:Nouveau,Ancien',
            'date_adhesion'    => 'nullable|date',
        ]);


        if ($request->hasFile('scan_contrat')) {
            $validated['scan_contrat'] = $request->file('scan_contrat')->store('clients/contracts', 'public');
        } else {
            unset($validated['scan_contrat']);
        }

        return DB::transaction(function () use ($validated) {
            $client = Client::create($validated);

            if (!empty($validated['bien_id'])) {
                $client->biens()->sync([$validated['bien_id']]);
                Bien::where('id', $validated['bien_id'])->update(['statut' => 'Reserve']);
            }

            return response()->json([
                'message' => 'Client ajouté avec succès.',
                'client'  => $client->fresh('biens'),
            ], 201);
        });
    }

    /**
     * Show a client.
     */
    public function show(Client $client): JsonResponse
    {
        return response()->json($client->load('biens'));
    }

    /**
     * Update a client.
     */
    public function update(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'bien_id'          => 'nullable|integer|exists:biens,id',
            'nom'              => 'required|string|max:100',
            'prenom'           => 'required|string|max:100',
            'cin'              => 'nullable|string|max:20',
            'tel'              => 'nullable|string|max:20',
            'tel_2'            => 'nullable|string|max:20',
            'email'            => 'nullable|email|max:100',
            'adresse'          => 'nullable|string|max:255',
            'date_reservation' => 'nullable|date',
            'avec_finition'    => 'nullable|boolean',
            'avec_contrat'     => 'nullable|boolean',
            'statut_choix'     => 'nullable|string|in:SANS_CHOIX,CHOIX_FAIT,CONTRAT_SIGNE',
            'scan_contrat'     => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:5120',
            'observation'      => 'nullable|string',
            'statut'           => 'nullable|string|in:Actif,Annulé,Inactif,Juridique',
            'sous_statut'      => 'nullable|string|max:50',
            'numero_decision'  => 'nullable|string|max:100',
            'type_client'      => 'nullable|string|in:Nouveau,Ancien',
            'date_adhesion'    => 'nullable|date',
        ]);

        if ($request->hasFile('scan_contrat')) {
            $validated['scan_contrat'] = $request->file('scan_contrat')->store('clients/contracts', 'public');
        } else {
            unset($validated['scan_contrat']);
        }

        return DB::transaction(function () use ($validated, $client) {
            $oldBienIds = $client->biens()->pluck('biens.id')->toArray();
            $newBienId = $validated['bien_id'] ?? null;
            $oldStatus = $client->statut;
            $newStatus = $validated['statut'] ?? $client->statut;

            $client->update($validated);
            
            // Only Annulé and Inactif free the bien — Juridique keeps it (the case is about that bien)
            if (in_array($newStatus, ['Annulé', 'Inactif']) && !in_array($oldStatus, ['Annulé', 'Inactif'])) {
                $client->biens()->detach();
                if (!empty($oldBienIds)) {
                    Bien::whereIn('id', $oldBienIds)->update(['statut' => 'Libre']);
                }
            } else {
                $client->biens()->sync($newBienId ? [$newBienId] : []);

                // Free removed biens
                $removed = array_diff($oldBienIds, $newBienId ? [$newBienId] : []);
                if (!empty($removed)) {
                    Bien::whereIn('id', $removed)->update(['statut' => 'Libre']);
                }

                // Reserve bien for Actif and Juridique clients
                if ($newBienId && in_array($newStatus, ['Actif', 'Juridique'])) {
                    Bien::where('id', $newBienId)->update(['statut' => 'Reserve']);

                    // Retroactively associate any unassociated payments
                    $client->payments()
                        ->whereNull('bien_id')
                        ->update(['bien_id' => $newBienId]);
                }
            }

            return response()->json([
                'message' => 'Client mis à jour avec succès.',
                'client'  => $client->fresh('biens'),
            ]);
        });
    }

    /**
     * Delete a client.
     */
    public function destroy(Client $client): JsonResponse
    {
        return DB::transaction(function () use ($client) {
            $bienIds = $client->biens()->pluck('biens.id')->toArray();
            
            // Free the biens
            if (!empty($bienIds)) {
                Bien::whereIn('id', $bienIds)->update(['statut' => 'Libre']);
            }

            $client->biens()->detach();

            // Remove client document directory
            Storage::disk('public')->deleteDirectory("clients/{$client->id}");

            $client->delete();
            return response()->json(['message' => 'Client supprimé.']);
        });
    }

    /**
     * Cancel a client deal.
     */
    public function cancel(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'refund_amount'    => 'nullable|numeric|min:0',
            'penalty_amount'   => 'nullable|numeric|min:0',
            'other_deductions' => 'nullable|numeric|min:0',
            'reste'            => 'nullable|numeric',
            'notes'            => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated, $client) {
            $totalPaid = (float)$client->payments()->sum('amount');
            $refund = (float)($validated['refund_amount'] ?? 0);
            $penalty = (float)($validated['penalty_amount'] ?? 0);
            $other = (float)($validated['other_deductions'] ?? 0);
            $reste = isset($validated['reste']) ? (float)$validated['reste'] : max(0, $totalPaid - $refund);
            $notesUser = trim($validated['notes'] ?? '');

            // Build clear cancellation audit summary
            $summaryLines = ["=== ANNULATION CONTRAT ==="];
            $summaryLines[] = "• Total versé : " . number_format($totalPaid, 2, ',', ' ') . " DH";
            if ($penalty > 0) {
                $pct = $totalPaid > 0 ? round(($penalty / $totalPaid) * 100, 1) : 0;
                $summaryLines[] = "• Pénalité ({$pct}%) : " . number_format($penalty, 2, ',', ' ') . " DH";
            }
            if ($other > 0) {
                $summaryLines[] = "• Autres déductions : " . number_format($other, 2, ',', ' ') . " DH";
            }
            $summaryLines[] = "• Montant remboursé : " . number_format($refund, 2, ',', ' ') . " DH";
            $summaryLines[] = "• Reste retenu : " . number_format($reste, 2, ',', ' ') . " DH";
            if ($notesUser !== '') {
                $summaryLines[] = "• Motif / Notes : " . $notesUser;
            }
            $summaryLines[] = "Date : " . now()->format('d/m/Y H:i');
            $cancelSummary = implode("\n", $summaryLines);

            // 1. Update status and save motif to observation (clean older cancellation logs to avoid clutter)
            $cleanObservation = trim(preg_replace('/=== ANNULATION CONTRAT ===[\s\S]*?(?=(=== ANNULATION CONTRAT ===|$))/', '', $client->observation ?? ''));
            $newObservation = $cleanObservation !== ''
                ? ($cleanObservation . "\n\n" . $cancelSummary)
                : $cancelSummary;

            $client->update([
                'statut' => 'Annulé',
                'observation' => $newObservation,
            ]);

            // 2. Free and detach associated biens
            $bienIds = $client->biens()->pluck('biens.id')->toArray();
            if (!empty($bienIds)) {
                Bien::whereIn('id', $bienIds)->update(['statut' => 'Libre']);
                $client->biens()->detach();
            }

            // 3. Handle refund if provided
            if ($refund > 0) {
                $lastPayment = $client->payments()->latest()->first();
                if ($lastPayment) {
                    $lastPayment->update([
                        'refund_amount' => $refund,
                        'notes' => trim(($lastPayment->notes ? $lastPayment->notes . "\n" : "") . "REMBOURSEMENT SUR ANNULATION : " . number_format($refund, 2, ',', ' ') . " DH" . ($notesUser ? " ({$notesUser})" : ""))
                    ]);
                }
            }

            return response()->json([
                'message' => 'Contrat annulé avec succès.',
                'client'  => $client->fresh(['biens', 'payments']),
            ]);
        });
    }

    /**
     * Upload a document for the client.
     */
    public function uploadDocument(Request $request, Client $client): JsonResponse
    {
        $request->validate([
            'document' => 'required|file|max:10240', // 10MB max
            'title'    => 'nullable|string|max:255',
        ]);

        $file = $request->file('document');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs("clients/{$client->id}", $fileName, 'public');

        $docData = [
            'name'       => $request->input('title', $file->getClientOriginalName()),
            'file_name'  => $fileName,
            'path'       => $path,
            'size'       => $file->getSize(),
            'mime_type'  => $file->getMimeType(),
            'created_at' => now()->toIso8601String(),
        ];

        $docs = $client->scanned_docs ?? [];
        $docs[] = $docData;
        $client->update(['scanned_docs' => $docs]);

        return response()->json([
            'message'  => 'Document ajouté avec succès.',
            'document' => $docData,
            'client'   => $client->fresh('biens'),
        ], 201);
    }

    /**
     * Delete a document for the client.
     */
    public function deleteDocument(Request $request, Client $client, int $documentIndex): JsonResponse
    {
        $docs = $client->scanned_docs ?? [];
        
        if (!isset($docs[$documentIndex])) {
            return response()->json(['message' => 'Document introuvable.'], 404);
        }

        $docToDelete = $docs[$documentIndex];
        
        // Delete from physical storage
        if (Storage::disk('public')->exists($docToDelete['path'])) {
            Storage::disk('public')->delete($docToDelete['path']);
        }

        // Remove from array and update DB
        array_splice($docs, $documentIndex, 1);
        $client->update(['scanned_docs' => $docs]);

        return response()->json([
            'message' => 'Document supprimé.',
            'client'  => $client->fresh('biens'),
        ]);
    }
    /**
     * Search for a client by CIN.
     */
    public function searchByCin(string $cin): JsonResponse
    {
        $cleanInput = trim(strtoupper($cin));
        
        // 1. Try exact match (but normalized)
        $client = Client::whereRaw('UPPER(TRIM(cin)) = ?', [$cleanInput])
            ->with(['biens.terrain', 'payments'])
            ->first();
            
        // 2. Try match without any spaces if not found
        if (!$client) {
            $client = Client::where('cin', 'like', "%{$cleanInput}%")
                ->with(['biens.terrain', 'payments'])
                ->first();
        }

        if (!$client) {
            // Very safe suggestion logic
            $suggestions = \DB::table('clients')->limit(5)->pluck('cin')->toArray();
            
            return response()->json([
                'message' => "CIN \"{$cin}\" introuvable.",
                'suggestions' => $suggestions
            ], 404);
        }
        $client->loadMissing('biens.annexUnits');
        $client->setAttribute('balance', \App\Support\PaymentMath::balance($client));
        return response()->json($client);
    }
}
