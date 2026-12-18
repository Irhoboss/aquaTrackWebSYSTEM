<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Database cart operations para manatili ang laman ng cart kahit magpalit ng session.
class CustomerCart
{
    public function quantitiesFor(User $user): array
    {
        return CartItem::query()
            ->where('user_id', $user->id)
            ->pluck('quantity', 'product_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();
    }

    public function add(User $user, Product $product, int $quantity): int
    {
        return DB::transaction(function () use ($user, $product, $quantity): int {
            // Sabay nilolock ang stock at cart row para hindi lumampas sa available na stock ang dalawang request.
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            abort_unless($product->canBeOrdered(), 404);

            $item = CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();
            $newQuantity = ($item?->quantity ?? 0) + $quantity;

            if ($newQuantity > $product->stock) {
                throw ValidationException::withMessages([
                    'cart' => "Only {$product->stock} {$product->unit} currently available.",
                ]);
            }

            if ($item) {
                $item->update(['quantity' => $newQuantity]);
            } else {
                CartItem::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'quantity' => $newQuantity,
                ]);
            }

            return (int) CartItem::query()->where('user_id', $user->id)->sum('quantity');
        });
    }

    public function setQuantity(User $user, Product $product, int $quantity): void
    {
        DB::transaction(function () use ($user, $product, $quantity): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            abort_unless($product->canBeOrdered(), 404);

            if ($quantity > $product->stock) {
                throw ValidationException::withMessages([
                    'cart' => "Only {$product->stock} {$product->unit} currently available.",
                ]);
            }

            CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->update(['quantity' => $quantity]);
        });
    }

    public function remove(User $user, Product $product): void
    {
        CartItem::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->delete();
    }

    public function clear(User $user): void
    {
        CartItem::query()->where('user_id', $user->id)->delete();
    }

    public function removeMany(User $user, array $productIds): void
    {
        if (! $productIds) {
            return;
        }

        CartItem::query()
            ->where('user_id', $user->id)
            ->whereIn('product_id', array_map('intval', $productIds))
            ->delete();
    }

    public function mergeSession(User $user, array $sessionCart): void
    {
        if ($user->role !== 'customer') {
            return;
        }

        foreach ($sessionCart as $productId => $quantity) {
            if (! is_numeric($productId) || ! is_numeric($quantity) || (int) $quantity < 1) {
                continue;
            }

            DB::transaction(function () use ($user, $productId, $quantity): void {
                // Baka luma na ang guest cart, kaya nililimitahan sa kasalukuyang stock ang ililipat sa account.
                $product = Product::query()
                    ->where('is_active', true)
                    ->where('availability_status', 'available')
                    ->lockForUpdate()
                    ->find($productId);
                if (! $product || $product->stock < 1) {
                    return;
                }

                $item = CartItem::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();
                $mergedQuantity = min(($item?->quantity ?? 0) + (int) $quantity, (int) $product->stock);

                if ($item) {
                    $item->update(['quantity' => $mergedQuantity]);
                } else {
                    CartItem::create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'quantity' => $mergedQuantity,
                    ]);
                }
            });
        }
    }
}
