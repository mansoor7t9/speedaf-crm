<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Carton scans · CPLE</title>
<style>body{font:16px system-ui;overflow-wrap:anywhere;margin:20px}h1{color:#a44100;font-size:20px}</style>
</head>
<body>
<h1>Carton scans · {{ $order->order_number }}</h1>
<div id="scans">
@forelse($boxes as $box)
<p>{{ $box->speedaf_tracking_number }} · {{ $box->status ? ucwords(str_replace('_',' ',$box->status)) : 'Awaiting scan' }}</p>
@empty
<p>No scans available.</p>
@endforelse
</div>
</body>
</html>
