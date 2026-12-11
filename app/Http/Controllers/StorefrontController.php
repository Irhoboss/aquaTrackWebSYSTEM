<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\OrderNotificationService;
use App\Support\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorefrontController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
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

    public function cart()
    {
        [$lines, $subtotal] = $this->cartLines();
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        $total = $subtotal + $deliveryFee;

        return view('storefront.cart', compact('lines', 'subtotal', 'deliveryFee', 'total'));
    }

    public function addToCart(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        abort_unless($product->is_active, 404);
        $cart = $request->session()->get('aq_cart', []);
        $quantity = ($cart[$product->id] ?? 0) + (int) $data['quantity'];
        if ($quantity > $product->stock) {
            return back()->withErrors(['cart' => "Only {$product->stock} {$product->unit} currently available."]);
        }
        $cart[$product->id] = $quantity;
        $request->session()->put('aq_cart', $cart);

        return back()->with('success', "{$product->name} added to your cart.");
    }

    public function updateCart(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        abort_unless($product->is_active, 404);
        if ((int) $data['quantity'] > $product->stock) {
            return back()->withErrors(['cart' => "Only {$product->stock} {$product->unit} currently available."]);
        }
        $cart = $request->session()->get('aq_cart', []);
        if (array_key_exists($product->id, $cart)) {
            $cart[$product->id] = (int) $data['quantity'];
            $request->session()->put('aq_cart', $cart);
        }

        return back()->with('success', 'Cart quantity updated.');
    }

    public function removeFromCart(Request $request, Product $product)
    {
        $cart = $request->session()->get('aq_cart', []);
        unset($cart[$product->id]);
        $request->session()->put('aq_cart', $cart);

        return back()->with('success', 'Item removed from your cart.');
    }

    public function checkout(Request $request)
    {
        [$lines, $subtotal] = $this->cartLines();
        if (! $lines) {
            return redirect()->route('cart.index')->with('warning', 'Add an item to your cart before checkout.');
        }
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        $total = $subtotal + $deliveryFee;
        $user = $request->user();

        return view('storefront.checkout', compact('lines', 'subtotal', 'deliveryFee', 'total', 'user'));
    }

    public function placeOrder(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery_fee_quote' => ['required', 'numeric', 'min:0', 'max:999999'],
            'pricing_acknowledged' => 'accepted',
        ]);
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        if (round((float) $data['delivery_fee_quote'], 2) !== round($deliveryFee, 2)) {
            throw ValidationException::withMessages([
                'pricing_acknowledged' => 'The delivery fee changed. Review the current total and place the order again.',
            ]);
        }
        unset($data['delivery_fee_quote'], $data['pricing_acknowledged']);
        $cart = $request->session()->get('aq_cart', []);
        if (! $cart) {
            return redirect()->route('cart.index')->with('warning', 'Add an item to your cart before checkout.');
        }

        $order = DB::transaction(function () use ($cart, $data, $request, $deliveryFee) {
            $products = Product::whereIn('id', array_keys($cart))->lockForUpdate()->get()->keyBy('id');
            $total = 0;
            foreach ($cart as $id => $quantity) {
                $product = $products->get($id);
                if (! $product || ! $product->is_active || $quantity > $product->stock) {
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

    private function cartLines(): array
    {
        $cart = session('aq_cart', []);
        $products = Product::whereIn('id', array_keys($cart))->where('is_active', true)->get()->keyBy('id');
        $lines = [];
        $total = 0;
        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);
            if (! $product) {
                continue;
            }
            $quantity = min((int) $quantity, (int) $product->stock);
            if ($quantity < 1) {
                continue;
            }
            $subtotal = (float) $product->price * $quantity;
            $total += $subtotal;
            $lines[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal];
        }

        return [$lines, $total];
    }
}
