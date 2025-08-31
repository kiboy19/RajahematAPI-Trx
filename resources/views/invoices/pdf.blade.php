{{-- resources/views/invoices/pdf.blade.php --}}
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>{{ $trx->invoice_no }}</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
    .title { font-size: 18px; font-weight: bold; }
    .mb-2 { margin-bottom: 8px; }
    .mb-4 { margin-bottom: 16px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 6px; }
    th { background: #eee; }
    .right { text-align: right; }
  </style>
</head>
<body>
  <div class="title mb-4">INVOICE</div>

  <div class="mb-2"><strong>No. Invoice:</strong> {{ $trx->invoice_no }}</div>
  <div class="mb-2"><strong>Project:</strong> {{ $trx->project ?? '-' }}</div>
  <div class="mb-2"><strong>Customer:</strong> {{ $trx->customer ?? '-' }}</div>
  <div class="mb-4"><strong>Tanggal:</strong> {{ $trx->created_at->format('d/m/Y H:i') }}</div>

  <table class="mb-4">
    <thead>
      <tr>
        <th>#</th>
        <th>Id Layanan</th>
        <th>Nama Layanan</th>
        <th>Qty</th>
        <th class="right">Harga Jual</th>
        <th class="right">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      @foreach($trx->items as $i => $it)
      <tr>
        <td>{{ $i+1 }}</td>
        <td>{{ $it->service_id }}</td>
        <td>{{ $it->service_name }}</td>
        <td>{{ $it->qty }}</td>
        <td class="right">{{ number_format($it->unit_price, 2) }}</td>
        <td class="right">{{ number_format($it->subtotal, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <th colspan="5" class="right">Total</th>
        <th class="right">{{ number_format($trx->total_amount, 2) }}</th>
      </tr>
      <tr>
        <th colspan="5" class="right">Status</th>
        <th class="right">{{ $trx->status }}</th>
      </tr>
    </tfoot>
  </table>

  <p>Terima kasih telah bertransaksi di Official Rajahemat.</p>
</body>
</html>
