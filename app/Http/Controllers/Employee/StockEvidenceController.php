<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\ProductStockMovement;
use Symfony\Component\HttpFoundation\Response;

/**
 * The photo of the spoilage or damage behind a removal from the shelf.
 */
class StockEvidenceController extends Controller
{
    /**
     * Serve the stored photo inline.
     *
     * Behind access-inventory, like the shelf history it is shown in.
     */
    public function __invoke(ProductStockMovement $productStockMovement): Response
    {
        abort_unless($productStockMovement->hasEvidence(), 404);

        $bytes = base64_decode((string) $productStockMovement->evidence, strict: true);

        abort_if($bytes === false, 404);

        return response($bytes, 200, [
            'Content-Type' => $productStockMovement->evidence_mime,
            'Content-Disposition' => 'inline; filename="stock-movement-'.$productStockMovement->id.'-evidence"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
