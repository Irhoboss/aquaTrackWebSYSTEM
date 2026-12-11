@extends('layouts.app')
@section('title', $supplier->name)
@section('content')
<div class="row g-3">
  <div class="col-lg-4"><div class="at-card card-body-pad">
    <span class="pill pill-{{ $supplier->status === 'active' ? 'ok' : 'muted' }}">{{ ucfirst($supplier->status) }}</span>
    <dl class="small mt-3 mb-0"><dt>Contact person</dt><dd>{{ $supplier->contact_person ?: '—' }}</dd><dt>Phone</dt><dd>{{ $supplier->phone ?: '—' }}</dd><dt>Email</dt><dd>{{ $supplier->email ?: '—' }}</dd><dt>Address</dt><dd>{{ $supplier->address ?: '—' }}</dd><dt>Supplied items</dt><dd>{{ $supplier->supplied_items ?: '—' }}</dd><dt>Notes</dt><dd class="mb-0">{{ $supplier->notes ?: '—' }}</dd></dl>
    <div class="d-flex gap-2 mt-3"><a class="btn btn-soft btn-sm" href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
      <form method="post" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="Delete this supplier?">@csrf @method('DELETE')<button class="btn btn-sm text-danger">Delete</button></form></div>
  </div></div>
  <div class="col-lg-8"><div class="at-card card-body-pad"><p class="text-muted mb-0">Supplier contact and account details are maintained here.</p></div></div>
</div>
@endsection
