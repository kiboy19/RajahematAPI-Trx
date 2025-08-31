<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class TransactionController extends Controller
{
    public function index(Request $req)
    {
        $q = Transaction::with('items')
            ->when($req->search, function ($qq) use ($req) {
                $s = $req->search;
                $qq->where(function ($w) use ($s) {
                    $w->where('invoice_no', 'like', "%$s%")
                      ->orWhere('customer', 'like', "%$s%")
                      ->orWhere('project', 'like', "%$s%");
                });
            })
            ->when($req->date_start, fn ($qq) => $qq->whereDate('created_at', '>=', $req->date_start))
            ->when($req->date_end, fn ($qq) => $qq->whereDate('created_at', '<=', $req->date_end))
            ->orderByDesc('id');

        return $q->paginate(10);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'project'                => ['nullable', 'string'],
                'customer'               => ['nullable', 'string'],
                'status'                 => ['required', 'in:Paid,Unpaid,Canceled'],
                'discount_percent'       => ['nullable', 'integer', 'min:0', 'max:100'],
                'items'                  => ['required', 'array', 'min:1'],
                'items.*.product_id'     => ['required', 'integer', 'exists:products,id'],
                'items.*.qty'            => ['required', 'integer', 'min:1'],
                'items.*.content_count'  => ['required', 'integer', 'min:1'], // label saja, tetap divalidasi
            ]);

            $discount = (int) ($data['discount_percent'] ?? 0);

            return DB::transaction(function () use ($data, $discount) {
                $trx = new Transaction();
                $trx->invoice_no       = $this->generateInvoiceNo();
                $trx->project          = $data['project'] ?? null;
                $trx->customer         = $data['customer'] ?? null;
                $trx->status           = $data['status'];
                $trx->discount_percent = $discount;
                $trx->total_amount     = 0.00;
                $trx->save();

                $totalBeforeDiscount = 0.00;

                foreach ($data['items'] as $row) {
                    $p       = Product::findOrFail($row['product_id']);
                    $qty     = (int) $row['qty'];
                    $content = (int) $row['content_count']; // label saja

                    $unitPrice    = (float) $p->sale_price;   // biarkan desimal (mis. 0.60, 3.50)
                    $unitCost     = (float) $p->cost_price;
                    // ***** REVISI: subtotal TIDAK mengalikan content_count *****
                    $subtotal     = $unitPrice * $qty;
                    $costSubtotal = $unitCost  * $qty;

                    $itemData = [
                        'product_id'    => $p->id,
                        'service_id'    => $p->service_id,
                        'service_name'  => $p->name,
                        'qty'           => $qty,
                        'content_count' => $content, // tetap disimpan sebagai penanda
                        'unit_price'    => $unitPrice,
                        'subtotal'      => round($subtotal, 2),
                    ];
                    if (Schema::hasColumn('transaction_items', 'unit_cost')) {
                        $itemData['unit_cost'] = $unitCost;
                    }
                    if (Schema::hasColumn('transaction_items', 'cost_subtotal')) {
                        $itemData['cost_subtotal'] = round($costSubtotal, 2);
                    }

                    $trx->items()->create($itemData);

                    $totalBeforeDiscount += $subtotal;
                }

                $discountAmount     = ($discount / 100) * $totalBeforeDiscount;
                $totalAfterDiscount = $totalBeforeDiscount - $discountAmount;

                $trx->total_amount = round($totalAfterDiscount, 2);
                $trx->save();

                return response()->json([
                    'message'     => 'Saved',
                    'transaction' => $trx->load('items'),
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Throwable $e) {
            \Log::error('Transaction store failed', ['ex' => $e]);
            return response()->json(['message' => 'Server error: '.$e->getMessage()], 500);
        }
    }

    public function update(Request $request, Transaction $transaction)
    {
    try {
        $data = $request->validate([
            'project'                => ['nullable', 'string'],
            'customer'               => ['nullable', 'string'],
            'status'                 => ['required', 'in:Paid,Unpaid,Canceled'],
            'discount_percent'       => ['nullable', 'integer', 'min:0', 'max:100'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.product_id'     => ['required', 'integer', 'exists:products,id'],
            'items.*.qty'            => ['required', 'integer', 'min:1'],
            'items.*.content_count'  => ['required', 'integer', 'min:1'],
        ]);

        $discount = (int) ($data['discount_percent'] ?? 0);

        return DB::transaction(function () use ($data, $transaction, $discount) {

            // update header
            $transaction->project          = $data['project'] ?? null;
            $transaction->customer         = $data['customer'] ?? null;
            $transaction->status           = $data['status'];
            $transaction->discount_percent = $discount;
            $transaction->save();

            // rebuild items
            $transaction->items()->delete();

            $totalBeforeDiscount = 0.00;

            foreach ($data['items'] as $row) {
                $p       = Product::findOrFail($row['product_id']);
                $qty     = (int) $row['qty'];
                $content = (int) $row['content_count'];

                $unitPrice    = (float) $p->sale_price;
                $unitCost     = (float) $p->cost_price;

                // subtotal tanpa content_count (label saja)
                $subtotal     = $unitPrice * $qty;
                $costSubtotal = $unitCost  * $qty;

                $itemData = [
                    'product_id'    => $p->id,
                    'service_id'    => $p->service_id,
                    'service_name'  => $p->name,
                    'qty'           => $qty,
                    'content_count' => $content,
                    'unit_price'    => $unitPrice,
                    'subtotal'      => round($subtotal, 2),
                ];
                if (\Schema::hasColumn('transaction_items', 'unit_cost')) {
                    $itemData['unit_cost'] = $unitCost;
                }
                if (\Schema::hasColumn('transaction_items', 'cost_subtotal')) {
                    $itemData['cost_subtotal'] = round($costSubtotal, 2);
                }

                $transaction->items()->create($itemData);

                $totalBeforeDiscount += $subtotal;
            }

            $discountAmount     = ($discount / 100) * $totalBeforeDiscount;
            $totalAfterDiscount = $totalBeforeDiscount - $discountAmount;

            $transaction->total_amount = round($totalAfterDiscount, 2);
            $transaction->save();

            return response()->json([
                'message'     => 'Updated',
                'transaction' => $transaction->load('items')
            ]);
        });
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json(['message' => 'Validation error', 'errors' => $e->errors()], 422);
    } catch (\Throwable $e) {
        \Log::error('Transaction update failed', ['ex'=>$e]);
        return response()->json(['message' => 'Server error: '.$e->getMessage()], 500);
    }
    }


    public function pdf(Request $request, $id)
    {
    // Muat transaksi & items secara eksplisit agar tidak pernah kosong
    $trx   = \App\Models\Transaction::findOrFail($id);
    $items = \App\Models\TransactionItem::where('transaction_id', $trx->id)
                ->orderBy('id')->get();
    // Set relasi manual supaya $trx->items bisa dipakai di Blade
    $trx->setRelation('items', $items);

    // Hitung total (ingat: subtotal item = unit_price * qty; content_count hanya label)
    $totalBeforeDiscount = (float) $items->sum('subtotal');
    $discountAmount      = (float) (($trx->discount_percent / 100) * $totalBeforeDiscount);
    $totalAfterDiscount  = (float) ($totalBeforeDiscount - $discountAmount);

    // Tanggal & Waktu WIB (terpisah)
    $issued     = \Carbon\Carbon::now('Asia/Jakarta');
    $issuedDate = $issued->locale('id')->translatedFormat('d F Y');
    $issuedTime = $issued->locale('id')->translatedFormat('H:i') . ' WIB';

    // Info perusahaan (bisa override di config/app.php)
    $company        = 'Official Rajahemat';
    $companyAddress = 'Kota Bandung';

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.transaction', [
        'trx'                   => $trx,
        'total_before_discount' => round($totalBeforeDiscount, 2),
        'discount_percent'      => (int) $trx->discount_percent,
        'discount_amount'       => round($discountAmount, 2),
        'total'                 => round($totalAfterDiscount, 2),
        'issued_date'           => $issuedDate,
        'issued_time'           => $issuedTime,
        'company'               => $company,
        'companyAddress'        => $companyAddress,
    ])->setPaper('a4', 'portrait');

    return $pdf->download(($trx->invoice_no ?: 'invoice').'.pdf');
    }

    private function generateInvoiceNo(): string
    {
        $prefix = 'INV-'.date('Y').'-';
        $last   = Transaction::where('invoice_no', 'like', $prefix.'%')->orderBy('id', 'desc')->first();
        $num    = 1;
        if ($last && preg_match('/'.$prefix.'(\d+)/', $last->invoice_no, $m)) {
            $num = ((int) $m[1]) + 1;
        }
        return $prefix.str_pad((string) $num, 5, '0', STR_PAD_LEFT);
    }
}
