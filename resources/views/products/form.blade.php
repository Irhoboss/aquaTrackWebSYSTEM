@extends('layouts.app')
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('subtitle', 'Manage the product shown in the buyer shop')
@section('content')
<section class="at-card card-body-pad" style="width:100%">
  <form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="row g-3">
    @csrf @if($product->exists) @method('PUT') @endif
    <div class="col-md-8"><label class="form-label" for="product-name">Product name</label><input id="product-name" name="name" class="form-control" maxlength="140" value="{{ old('name', $product->name) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="product-unit">Unit / size</label><input id="product-unit" name="unit" class="form-control" maxlength="30" value="{{ old('unit', $product->unit ?: '5-gallon jug') }}" placeholder="5-gallon jug" required></div>
    <div class="col-12"><label class="form-label" for="product-description">Description</label><textarea id="product-description" name="description" class="form-control" rows="3" maxlength="2000">{{ old('description', $product->description) }}</textarea></div>
    <div class="col-md-4"><label class="form-label" for="product-price">Price (₱)</label><input id="product-price" type="number" name="price" class="form-control" min="0" max="999999" step="0.01" value="{{ old('price', $product->price) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="product-stock">Stock quantity</label><input id="product-stock" type="number" name="stock" class="form-control" min="0" max="1000000" step="1" value="{{ old('stock', $product->stock ?? 0) }}" required><div class="form-text">Set to zero when there is no stock.</div></div>
    <div class="col-md-4"><label class="form-label" for="product-status">Availability shown to buyer</label><select id="product-status" name="availability_status" class="form-select" required>@foreach(\App\Models\Product::AVAILABILITY as $key => $label)<option value="{{ $key }}" @selected(old('availability_status', $product->availability_status ?: 'available') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label" for="product-image">Product photo <span class="text-muted fw-normal">(JPG, PNG or WebP, max 3 MB)</span></label><input id="product-image" type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">@if($product->image_path)<div class="mt-2"><img src="{{ asset($product->image_path) }}" alt="Current {{ $product->name }} photo" style="max-width:160px;max-height:120px;object-fit:cover;border-radius:14px"></div>@endif</div>
    <div class="col-12"><div class="form-check form-switch"><input type="checkbox" class="form-check-input" role="switch" id="product-active" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))><label class="form-check-label" for="product-active">Show this product in the buyer shop</label></div></div>
    <div class="col-12"><div class="notice"><strong>Checkout rule:</strong> buyers can order only when the listing is visible, status is Available, and stock is greater than zero. Refilling and Not available products stay visible with ordering disabled.</div></div>
    <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $product->exists ? 'Save product' : 'Add product' }}</button><a class="btn btn-soft" href="{{ route('products.index') }}">Cancel</a></div>
  </form>
</section>
@endsection
