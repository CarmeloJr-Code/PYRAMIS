<?php

namespace App\Actions;

use App\Enums\ProductStockMovementType;
use App\Models\Outlet;
use App\Models\ProductionRun;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\Restock;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Writes one entry to a location's finished-goods ledger.
 *
 * The only thing in the application that changes finished stock — production
 * credits the main branch through here, and a restock delivery moves it on
 * through here too, so the invariants live in the action rather than in
 * whichever screen happens to be calling it.
 */
class RecordProductStockMovement
{
    /**
     * Record the movement, refusing anything that would corrupt the ledger.
     *
     * @param  int  $quantity  Signed whole units: positive adds stock, negative removes it.
     * @param  ProductionRun|null  $productionRun  The bake this came out of, when it came from one.
     * @param  Restock|null  $restock  The transfer this was one half of, when it was.
     * @param  Sale|null  $sale  The sale that rang it up, when one did.
     * @param  UploadedFile|null  $evidence  A photo of the spoilage or damage, which a removal by hand must carry.
     *
     * @throws RuntimeException when the movement is not a legal one
     */
    public function handle(
        ProductVariant $productVariant,
        Outlet $outlet,
        User $employee,
        ProductStockMovementType $type,
        int $quantity,
        ?string $note = null,
        ?ProductionRun $productionRun = null,
        ?Restock $restock = null,
        ?Sale $sale = null,
        ?UploadedFile $evidence = null,
    ): ProductStockMovement {
        $note = $note === null ? null : trim($note);

        if ($quantity === 0) {
            throw new RuntimeException('A movement has to change the quantity.');
        }

        if ($quantity < 0 && ! $type->allowsDecrease()) {
            throw new RuntimeException("A {$type->label()} movement cannot reduce stock.");
        }

        if ($quantity > 0 && ! $type->allowsIncrease()) {
            throw new RuntimeException("A {$type->label()} movement cannot add stock.");
        }

        if ($type->requiresNote() && blank($note)) {
            throw new RuntimeException("A {$type->label()} needs a reason.");
        }

        if ($quantity < 0 && $type->removalRequiresEvidence() && $evidence === null) {
            throw new RuntimeException('Removing stock needs a photo of the spoilage or damage.');
        }

        // Read before the shelf is locked, so a file that cannot be read stops
        // here rather than inside the transaction.
        $photo = $evidence?->get();

        if ($photo === false) {
            throw new RuntimeException('The photo could not be read. Please attach it again.');
        }

        return DB::transaction(function () use ($productVariant, $outlet, $employee, $type, $quantity, $note, $productionRun, $restock, $sale, $evidence, $photo): ProductStockMovement {
            // Lock the location rather than the ledger: two people drawing the
            // same shelf down at once would otherwise both read the old balance
            // and between them take more than is there.
            $outlet = Outlet::query()->lockForUpdate()->findOrFail($outlet->id);

            $onHand = $productVariant->stockAt($outlet);

            if ($onHand + $quantity < 0 && ! $type->mayGoNegative()) {
                // Named by product as well as size: a restock moves several
                // lines at once, and "Large (10x14)" belongs to more than one
                // cake.
                $name = "{$productVariant->product->name} · {$productVariant->name}";

                throw new RuntimeException("Only {$onHand} of {$name} at {$outlet->name}.");
            }

            return ProductStockMovement::create([
                'product_variant_id' => $productVariant->id,
                'outlet_id' => $outlet->id,
                'type' => $type,
                'quantity' => $quantity,
                'production_run_id' => $productionRun?->id,
                'restock_id' => $restock?->id,
                'sale_id' => $sale?->id,
                'recorded_by' => $employee->id,
                'note' => $note ?: null,
                'evidence' => $photo === null ? null : base64_encode($photo),
                'evidence_mime' => $evidence?->getMimeType(),
                'occurred_at' => now(),
            ]);
        });
    }
}
