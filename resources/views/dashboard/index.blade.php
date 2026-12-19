@extends('layouts.app')
@section('title','Dashboard · CPLE')
@section('content')
<div id="cpDash">
    <header class="cp-line">
        <div><small>CHINA PAKISTAN LOGISTICS EXPERTS</small><h1>Operations overview</h1></div>
        <div class="cp-line">
            <button class="cp-icon" id="cpCustomize" title="Customize dashboard" aria-label="Customize dashboard"><i class="bi bi-sliders"></i></button>
            <a class="cp-action" href="{{ route('orders.create') }}"><i class="bi bi-plus-lg"></i> New air order</a>
            <a class="cp-action secondary" href="{{ route('sea.create') }}">New sea order</a>
        </div>
    </header>
    <div id="cpOptions" hidden>
        <label><input type="checkbox" checked data-panel="cpModes"> Freight breakdown</label>
        <label><input type="checkbox" checked data-panel="cpRecent"> Recent orders</label>
    </div>
    <form class="cp-line cp-period" action="{{ route('dashboard') }}" method="GET">
        <div id="cpPresets">
            <button type="button" data-start="{{ today()->toDateString() }}">Today</button>
            <button type="button" data-start="{{ today()->startOfWeek()->toDateString() }}">This week</button>
            <button type="button" data-start="{{ today()->startOfMonth()->toDateString() }}">This month</button>
            <button name="range" value="all" formnovalidate>All time</button>
        </div>
        <div class="cp-line">
            <input aria-label="From booking date" type="date" name="date_from" required value="{{ $dateFrom }}">
            <span>–</span>
            <input aria-label="To booking date" type="date" name="date_to" required value="{{ $dateTo }}">
            <button class="secondary">Apply</button>
        </div>
    </form>
    <div id="cpMetrics" data-air="{{ json_encode($airMode) }}" data-sea="{{ json_encode($seaMode) }}"></div>
    <div id="cpModes"></div>
    <section class="cp-box" id="cpRecent">
        <div class="cp-line">
            <h2>Recent orders</h2>
            <input type="search" aria-label="Filter recent orders" placeholder="Filter recent orders…">
        </div>
        <div class="cp-scroll">
            <table>
                <thead><tr><th>Order number</th><th>Customer</th><th>Mode</th><th>Destination</th><th>Status</th><th>Booked</th></tr></thead>
                <tbody>
                @foreach($recentOrders as $order)
                    <tr>
                        <td><a href="{{ route($order->shipment_type === 'sea' ? 'sea.show' : 'orders.show', $order) }}">{{ $order->order_number }}</a></td>
                        <td>{{ $order->customer?->name ?? '—' }}</td>
                        <td>{{ ucfirst($order->shipment_type ?? '') }}</td>
                        <td>{{ $order->destination_city ?: '—' }}</td>
                        <td><span class="cp-status">{{ str_replace('_',' ', $order->shipment_type === 'sea' ? ($order->sea_status ?: $order->status) : $order->status) }}</span></td>
                        <td>{{ $order->created_at?->format('d M Y') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p id="cpEmpty" hidden>No matching orders in this period.</p>
        </div>
    </section>
</div>
<script src="{{ asset('js/cple-dashboard.js') }}"></script>
@endsection
