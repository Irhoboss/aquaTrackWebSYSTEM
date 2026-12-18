<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim((string) $request->query('q'));
                $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%"));
            })
            ->when($request->filled('availability'), fn ($query) => $query->where('availability_status', $request->query('availability')))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.form', ['product' => new Product(['unit' => '5-gallon jug', 'availability_status' => 'available', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['image_path'] = $request->hasFile('image') ? $this->saveImage($request) : null;

        $product = Product::create($data);
        Audit::log('product.created', $product, ['stock' => $product->stock, 'availability_status' => $product->availability_status]);

        return redirect()->route('products.index')->with('success', 'Product added to the shop catalog.');
    }

    public function edit(Product $product)
    {
        return view('products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image_path);
            $data['image_path'] = $this->saveImage($request);
        }

        $product->update($data);
        Audit::log('product.updated', $product, ['stock' => $product->stock, 'availability_status' => $product->availability_status]);

        return redirect()->route('products.index')->with('success', 'Product and shop availability updated.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit' => ['required', 'string', 'max:30'],
            'availability_status' => ['required', Rule::in(array_keys(Product::AVAILABILITY))],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
    }

    private function saveImage(Request $request): string
    {
        $directory = public_path('product-images');
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = Str::uuid().'.'.$request->file('image')->extension();
        $request->file('image')->move($directory, $filename);

        return 'product-images/'.$filename;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'product-images/')) {
            $absolutePath = public_path($path);
            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }
    }
}
