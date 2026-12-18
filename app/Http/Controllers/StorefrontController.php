<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\CustomerCart;
use App\Services\OrderNotificationService;
use App\Support\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Customer shop flow: products, cart, checkout, order history, at receipts.
class StorefrontController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->where('is_active', true)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim((string) $request->query('q'));
                $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('storefront.index', compact('products'));
    }

    public function cart(Request $request, CustomerCart $customerCart)
    {
        [$lines, $subtotal] = $this->cartLines($this->cartQuantities($request, $customerCart));
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        $total = $subtotal + $deliveryFee;

        return view('storefront.cart', compact('lines', 'subtotal', 'deliveryFee', 'total'));
    }

    public function addToCart(Request $request, Product $product, CustomerCart $customerCart)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $this->cartQuantities($request, $customerCart);
        abort_unless($request->user()->role === 'customer', 403);
        $cartCount = $customerCart->add($request->user(), $product, (int) $data['quantity']);

        return back()->with('cart_added', [
            'name' => $product->name,
            'quantity' => (int) $data['quantity'],
            'cart_count' => $cartCount,
        ]);
    }

    public function updateCart(Request $request, Product $product, CustomerCart $customerCart)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $cart = $this->cartQuantities($request, $customerCart);
        if (array_key_exists($product->id, $cart)) {
            abort_unless($request->user()->role === 'customer', 403);
            $customerCart->setQuantity($request->user(), $product, (int) $data['quantity']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'quantity' => (int) $data['quantity'],
                'stock' => (int) $product->fresh()->stock,
            ]);
        }

        return back()->with('success', 'Cart quantity updated.');
    }

    public function removeFromCart(Request $request, Product $product, CustomerCart $customerCart)
    {
        $this->cartQuantities($request, $customerCart);
        abort_unless($request->user()->role === 'customer', 403);
        $customerCart->remove($request->user(), $product);

        return back()->with('success', 'Item removed from your cart.');
    }

    public function checkout(Request $request, CustomerCart $customerCart)
    {
        $cart = $this->cartQuantities($request, $customerCart);
        $cart = $this->selectCartItems($cart, $request->query('items'), $request->query('selection') === '1');
        $orderableIds = Product::query()->whereIn('id', array_keys($cart))
            ->where('is_active', true)->where('availability_status', 'available')->where('stock', '>', 0)
            ->pluck('id')->all();
        $cart = array_intersect_key($cart, array_flip($orderableIds));
        $selectedProducts = Product::query()->whereIn('id', array_keys($cart))->get()->keyBy('id');
        foreach ($cart as $id => $quantity) {
            $product = $selectedProducts->get($id);
            if (! $product || (int) $quantity > (int) $product->stock) {
                return redirect()->route('cart.index')->with('warning', 'The selected quantity is higher than current stock. Update your cart and try again.');
            }
        }
        [$lines, $subtotal] = $this->cartLines($cart);
        if (! $lines) {
            return redirect()->route('cart.index')->with('warning', 'Select at least one cart item to continue to checkout.');
        }
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        $total = $subtotal + $deliveryFee;
        $user = $request->user();
        $selectedItems = array_keys($cart);

        return view('storefront.checkout', compact('lines', 'subtotal', 'deliveryFee', 'total', 'user', 'selectedItems'));
    }

    public function placeOrder(Request $request, CustomerCart $customerCart)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery_fee_quote' => ['required', 'numeric', 'min:0', 'max:999999'],
            'pricing_acknowledged' => 'accepted',
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'integer', 'distinct'],
        ]);
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        // Baka bukas na ang checkout bago binago ng admin ang delivery fee, kaya iche-check ulit ito.
        if (round((float) $data['delivery_fee_quote'], 2) !== round($deliveryFee, 2)) {
            throw ValidationException::withMessages([
                'pricing_acknowledged' => 'The delivery fee changed. Review the current total and place the order again.',
            ]);
        }
        unset($data['delivery_fee_quote'], $data['pricing_acknowledged']);
        $requestedItems = $data['items'];
        unset($data['items']);
        $cart = $this->selectCartItems(
            $this->cartQuantities($request, $customerCart),
            $requestedItems,
            true
        );
        if (! $cart) {
            return redirect()->route('cart.index')->with('warning', 'Add an item to your cart before checkout.');
        }

        $order = DB::transaction(function () use ($cart, $data, $request, $deliveryFee) {
            // Iche-check ulit ang stock habang naka-lock ang rows para maiwasan ang sobrang benta.
            $products = Product::whereIn('id', array_keys($cart))->lockForUpdate()->get()->keyBy('id');
            $total = 0;
            foreach ($cart as $id => $quantity) {
                $product = $products->get($id);
                if (! $product || ! $product->canBeOrdered() || $quantity > $product->stock) {
                    throw ValidationException::withMessages(['cart' => 'Stock changed while you were checking out. Review your cart and try again.']);
                }
                $total += (float) $product->price * (int) $quantity;
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'order_number' => 'AT-'.now()->format('ymd').'-'.Str::upper(Str::random(7)),
                'delivery_token' => Str::random(48),
                'status' => 'pending',
                'delivery_fee' => $deliveryFee,
                'total' => $total + $deliveryFee,
                ...$data,
            ]);

            foreach ($cart as $id => $quantity) {
                $product = $products->get($id);
                $product->decrement('stock', $quantity);
                // Kinokopya ang detalye ng produkto para hindi magbago ang resibo kapag na-edit ang catalog.
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'subtotal' => (float) $product->price * $quantity,
                ]);
            }

            OrderNotificationService::orderPlaced($order);

            return $order;
        });

        $customerCart->removeMany($request->user(), array_keys($cart));
        $request->session()->forget('aq_cart');

        return redirect()->route('orders.show', $order)
            ->with('success', "Order {$order->order_number} placed successfully.")
            ->with('order_placed', ['id' => $order->id, 'number' => $order->order_number]);
    }

    public function orders(Request $request)
    {
        $query = Order::with('items')->where('user_id', $request->user()->id);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where('order_number', 'like', '%'.$search.'%');
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('storefront.orders', compact('orders'));
    }

    public function showOrder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items', 'rider', 'assignedRider');
        $monthStart = now()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();
        $orderHistory = [
            'pastOrders' => Order::where('user_id', $request->user()->id)
                ->where('id', '!=', $order->id)
                ->count(),
            'refillsThisMonth' => DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.user_id', $request->user()->id)
                ->where('orders.status', 'delivered')
                ->whereNotNull('orders.delivered_at')
                ->where('orders.delivered_at', '>=', $monthStart)
                ->where('orders.delivered_at', '<', $nextMonthStart)
                ->sum('order_items.quantity'),
        ];

        $trackingRider = $order->assignedRider
            ?? ($order->rider?->role === 'driver' ? $order->rider : null);

        return view('storefront.order', compact('order', 'orderHistory', 'trackingRider'));
    }

    public function receipt(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items');

        return view('storefront.receipt', [
            'order' => $order,
            'customerReceipt' => true,
            'receiptBackUrl' => route('orders.show', $order),
        ]);
    }

    public function staffReceipt(Order $order)
    {
        $order->load('items');

        return view('storefront.receipt', [
            'order' => $order,
            'customerReceipt' => false,
            'receiptBackUrl' => route('operations.orders.index'),
        ]);
    }

    private function cartQuantities(Request $request, CustomerCart $customerCart): array
    {
        $user = $request->user();
        if ($user?->role === 'customer') {
            $customerCart->mergeSession($user, (array) $request->session()->pull('aq_cart', []));

            return $customerCart->quantitiesFor($user);
        }

        return (array) $request->session()->get('aq_cart', []);
    }

    private function selectCartItems(array $cart, mixed $requestedItems, bool $selectionProvided): array
    {
        if (! $selectionProvided) {
            return $cart;
        }

        if (! is_array($requestedItems) || $requestedItems === []) {
            return [];
        }

        $selectedIds = [];
        // Tinatanggap lang ang mga piniling produkto na nasa cart pa rin ng customer.
        foreach ($requestedItems as $id) {
            if (! is_numeric($id) || (int) $id < 1 || ! array_key_exists((int) $id, $cart)) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected products are no longer in your cart. Review your cart and try again.',
                ]);
            }

            $selectedIds[] = (int) $id;
        }

        return array_intersect_key($cart, array_flip($selectedIds));
    }

    private function cartLines(array $cart): array
    {
        $products = Product::whereIn('id', array_keys($cart))->where('is_active', true)->get()->keyBy('id');
        $lines = [];
        $total = 0;
        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);
            if (! $product) {
                continue;
            }
            $canOrder = $product->canBeOrdered();
            $quantity = $canOrder ? min((int) $quantity, (int) $product->stock) : (int) $quantity;
            $subtotal = $canOrder ? (float) $product->price * $quantity : 0;
            $total += $subtotal;
            $lines[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal, 'can_order' => $canOrder];
        }

        return [$lines, $total];
    }
}
