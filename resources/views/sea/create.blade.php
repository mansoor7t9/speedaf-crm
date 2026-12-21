@extends('layouts.app')
@section('title','New Sea Order')
@section('content')
<link rel="stylesheet" href="{{ asset('css/air-orders.css') }}?v=freight4">
@include('sea._new',['standalone'=>true])
@endsection
