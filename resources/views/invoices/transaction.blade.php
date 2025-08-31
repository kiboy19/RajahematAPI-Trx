<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Invoice {{ $trx->invoice_no }}</title>
  <style>
    /* Margin halaman supaya simetris */
    @page { margin: 18px; }

    body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color:#1f2a37; font-size:12px; margin:0; }
    table { border-collapse: collapse; width:100%; }
    th, td { border:1px solid #e5e7eb; padding:10px 12px; }
    .no-border { border:none !important; }
    .right { text-align:right; }
    .center { text-align:center; }
    .b { font-weight:700; }
    .muted { color:#6b7280; }

    /* Kartu utama – lebar tetap dan tidak pakai margin auto (DomPDF kadang abaikan) */
    .card { width:760px; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden; background:#fff; }

    /* Header merah */
    .hdr { background:#ff5a54; color:#fff; padding:20px 24px; }
    .logo-box { width:46px; height:46px; background:#fff; color:#ff5a54; text-align:center; font-weight:800; font-size:18px; border-radius:10px; }
    .brand-name { font-size:18px; font-weight:800; line-height:1.2; }
    .brand-addr { font-size:11px; opacity:.95; }

    .inv-title { font-size:22px; font-weight:800; letter-spacing:.5px; }
    .inv-no { font-size:11px; margin-top:4px; opacity:.95; }
    .status { display:inline-block; margin-top:8px; padding:5px 10px; border-radius:999px; font-size:11px; font-weight:700; background:#f3f4f6; color:#111827; border:1px solid #e5e7eb; }

    /* Konten */
    .section { padding:16px 24px; }
    .sect-title { font-size:12px; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.6px; margin-bottom:6px; }

    /* Tabel items */
    .items thead th { background:#fff4f3; color:#6b7280; font-weight:700; }
    .items tbody tr:nth-child(even) td { background:#fafafa; }

    /* Ringkasan */
    .summary { width:340px; margin-left:auto; }
    .sum-lab { background:#fafafa; color:#6b7280; }
    .sum-val { text-align:right; }
    .sum-total .sum-val { color:#ff5a54; font-weight:800; }

    /* Footer */
    .hr { height:1px; background:#e5e7eb; border:0; margin:14px 0; }
  </style>
</head>
<body>
  <!-- Wrapper halaman full-width agar bisa center pakai align="center" -->
  <table class="no-border" style="width:100%; border:0;">
    <tr>
      <td class="no-border" align="center" style="border:0; padding:0;">
        <table class="card">
          <!-- HEADER -->
          <tr>
            <td class="no-border hdr">
              <table class="no-border" style="width:100%;">
                <tr>
                  <!-- kiri: brand -->
                  <td class="no-border" style="width:60%; border:0;">
                    <table class="no-border" style="width:100%; border:0;">
                      <tr>
                        <td class="no-border" style="width:56px; border:0;">
                          <table class="no-border" style="border:0;">
                            <tr>
                                <td class="no-border" style="border:0;">
                                    <div class="logo-box">
                                        <img src="rajahemat.png" alt="Logo Rajahemat" style="width:40px; height:40px;">
                                    </div>
                                </td>
                            </tr>
                          </table>
                        </td>
                        <td class="no-border" style="border:0; color:#fff;">
                          <div class="brand-name">{{ $company }}</div>
                          <div class="brand-addr">{{ $companyAddress }}</div>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <!-- kanan: judul + nomor + status -->
                  <td class="no-border right" style="width:40%; border:0;">
                    <div class="inv-title">INVOICE</div>
                    <div class="inv-no">#{{ $trx->invoice_no }}</div>
                    @php
                      $st = strtolower($trx->status ?? 'Unpaid');
                      $stText = $st==='paid' ? 'Status: Lunas (Paid)' : ($st==='canceled' ? 'Status: Dibatalkan' : 'Status: Belum Lunas (Unpaid)');
                    @endphp
                    <div class="status">{{ $stText }}</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- BLOK INFO -->
          <tr>
            <td class="no-border section">
              <table class="no-border" style="width:100%; border:0;">
                <tr>
                  <td class="no-border" style="width:60%; border:0; vertical-align:top;">
                    <div class="sect-title">Ditagihkan Kepada</div>
                    <div style="font-size:13px; font-weight:700;">{{ $trx->customer ?? '-' }}</div>
                    <div style="font-size:12px;">Proyek: {{ $trx->project ?? '-' }}</div>
                  </td>
                  <td class="no-border right" style="width:40%; border:0; vertical-align:top;">
                    <div class="sect-title">Detail Invoice</div>
                    <div style="font-size:12px;">Tanggal Terbit: <span class="b">{{ $issued_date }}</span></div>
                    <div style="font-size:12px;">Waktu: <span class="b">{{ $issued_time }}</span></div>
                  </td>
                </tr>
              </table>

              <!-- TABEL ITEM -->
              <table class="items" style="margin-top:10px;">
                <thead>
                  <tr>
                    <th style="width:42%;">LAYANAN</th>
                    <th class="center" style="width:12%;">JUMLAH</th>
                    <th class="center" style="width:12%;">JUMLAH KONTEN</th>
                    <th class="right"  style="width:17%;">RATE</th>
                    <th class="right"  style="width:17%;">BIAYA</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($trx->items as $it)
                    <tr>
                      <td>{{ $it->service_name }}</td>
                      <td class="center">{{ number_format((int)$it->qty, 0, ',', '.') }}</td>
                      <td class="center">{{ number_format((int)($it->content_count ?? 1), 0, ',', '.') }}</td>
                      <td class="right">Rp {{ number_format((float)$it->unit_price, 2, ',', '.') }}</td>
                      <td class="right">Rp {{ number_format((float)$it->subtotal,   2, ',', '.') }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="5" class="center muted">Tidak ada item.</td></tr>
                  @endforelse
                </tbody>
              </table>

              <!-- RINGKASAN DI KANAN -->
              <table class="summary" style="margin-top:10px;">
                <tr>
                  <td class="sum-lab right" style="width:170px;">Subtotal</td>
                  <td class="sum-val">Rp {{ number_format((float)$total_before_discount, 2, ',', '.') }}</td>
                </tr>
                <tr>
                  <td class="sum-lab right">Diskon ({{ $discount_percent }}%)</td>
                  <td class="sum-val">Rp {{ number_format((float)$discount_amount, 2, ',', '.') }}</td>
                </tr>
                <tr class="sum-total">
                  <td class="sum-lab right b">Total</td>
                  <td class="sum-val b" style="color:#ff5a54;">Rp {{ number_format((float)$total, 2, ',', '.') }}</td>
                </tr>
              </table>

              <div class="hr"></div>
              <div style="font-size:12px; font-weight:700;">Terima Kasih!</div>
              <div style="font-size:11px; color:#6b7280;">Jika Anda memiliki pertanyaan mengenai invoice ini, silakan hubungi kami di email: arielseptiadi3@gmail.com atau whatsapp: 082112488834.</div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
