@extends('layouts.app')
@section('title', 'Shop products')
@section('subtitle', 'Manage products, prices, stock, and buyer availability')
@section('content')
<div class="page-head">
  <div><h2 class="h5 mb-1">Products shown to buyers</h2><p>Add or edit the catalog used by the customer shop and checkout.</p></div>
  <a class="btn btn-primary" href="{{ route('products.create') }}"><i class="bi bi-plus-lg me-1"></i>Add product</a>
</div>

<form method="get" class="at-card card-body-pad d-flex flex-wrap gap-2 align-items-center mt-3">
  <input class="form-control flex-grow-1" style="min-width:220px;max-width:420px" name="q" value="{{ request('q') }}" placeholder="Search product name or description" aria-label="Search products">
  <select class="form-select" style="width:auto;min-width:170px" name="availability" aria-label="Filter by availability">
    <option value="">All availability</option>
    @foreach(\App\Models\Product::AVAILABILITY as $key => $label)<option value="{{ $key }}" @selected(request('availability') === $key)>{{ $label }}</option>@endforeach
  </select>
  <button class="btn btn-primary">Filter</button><a class="btn btn-soft" href="{{ route('products.index') }}">Reset</a>
</form>

<div class="at-card mt-3">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Buyer status</th><th>Shop listing</th><th class="text-end">Action</th></tr></thead>
    <tbody>
      @forelse($products as $product)
        <tr>
          <td><div class="d-flex align-items-center gap-2">
            @if($product->image_path)<img src="{{ asset($product->image_path) }}" alt="" style="width:52px;height:52px;object-fit:cover;border-radius:12px">@else<span class="at-avatar"><i class="bi bi-droplet-half"></i></span>@endif
            <div><strong>{{ $product->name }}</strong><div class="small text-muted">{{ $product->unit }} · {{ \Illuminate\Support\Str::limit($product->description, 70) }}</div></div>
          </div></td>
          <td>₱{{ number_format((float) $product->price, 2) }}</td>
          <td>{{ number_format($product->stock) }}</td>
          <td><span class="pill pill-{{ $product->shop_availability === 'available' ? 'ok' : ($product->shop_availability === 'refilling' ? 'warn' : 'muted') }}">{{ $product->shop_availability_label }}</span></td>
          <td>{{ $product->is_active ? 'Visible' : 'Hidden' }}</td>
          <td class="text-end"><a class="btn btn-soft btn-sm" href="{{ route('products.edit', $product) }}"><i class="bi bi-pencil me-1"></i>Edit</a></td>
        </tr>
      @empty
        <tr><td colspan="6">@include('partials.empty', ['icon' => 'bi-shop', 'title' => 'No products yet', 'text' => 'Add a product to make it available in the buyer shop.'])</td></tr>
      @endforelse
    </tbody>
  </table></div>
  <div class="card-body-pad border-top" style="border-color:var(--at-line)!important">{{ $products->links() }}</div>
</div>
<div class="notice mt-3"><i class="bi bi-info-circle me-1"></i>Buyer checkout only accepts products marked Available with stock above zero. Refilling and Not available products remain visible but cannot be ordered.</div>
@endsection
