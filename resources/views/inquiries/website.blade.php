@extends('layouts.app')
@section('title','Website quotes')
@section('content')
<div class="page-header"><h1 class="page-title">Website quotes</h1>
<form class="d-flex gap-2"><input name="ref" class="form-control" placeholder="CP- reference" value="{{ request('ref') }}"><button class="btn btn-crm">Search</button><a class="btn" href="{{ route('webquotes.index') }}">All</a></form></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@forelse($quotes as $q)
@php $price = json_decode($q->offer ?? '{}',true); @endphp
<details class="card p-3 mb-2">
<summary><b style="color:#b74600">{{ $q->reference }}</b> · {{ $q->name }} · {{ $q->origin }} → {{ $q->destination }} · {{ $q->service }} · {{ $q->created_at }} · <b>{{ $q->offer ? 'Published · PKR '.number_format($price['total'],2) : 'Awaiting quote' }}</b></summary>
<p class="mt-3"><strong>{{ $q->phone }}</strong></p>
<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $q->message }}</p>
<form method="post" action="{{ route('webquotes.publish',$q->id) }}" class="row g-3">
@csrf
<label class="col-sm-2">Mode<select name="mode" class="form-select" required><option value="">Choose</option>@foreach(['Air','Sea','Road','Other'] as $m)<option @selected(($price['mode']??'')===$m)>{{ $m }}</option>@endforeach</select></label>
@foreach(['freight','customs','delivery','other'] as $field)
<label class="col-sm-2">{{ ucfirst($field) }} (PKR)<input class="form-control" type="number" min="0" step=".01" max="999999999" required name="{{ $field }}" value="{{ $price[$field]??'' }}"></label>
@endforeach
<label class="col-sm-2">Valid through<input type="date" class="form-control" name="valid" min="{{ now()->toDateString() }}" required value="{{ $price['valid']??'' }}"></label>
<label class="col-12">Customer-facing terms · specify the goods, units, included charges and exclusions<textarea name="terms" class="form-control" required maxlength="400">{{ $price['terms']??'' }}</textarea></label>
<div><button class="btn btn-crm">{{ $q->offer ? 'Update' : 'Publish' }} customer quote</button> Visible to the private code holder. No message is sent.</div>
</form></details>
@empty<p>No matching website requests.</p>@endforelse
{{ $quotes->links() }}
@endsection
