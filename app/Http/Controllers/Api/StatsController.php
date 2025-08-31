<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function overview(Request $req)
    {
        $range = $req->query('range','daily'); // daily|weekly|monthly
        $tz = 'Asia/Jakarta';

        // ambil hanya Paid
        $base = Transaction::where('status','Paid');

        // revenue = sum(items.subtotal) - diskon
        // cost = sum(product.cost_price * qty * content_count)
        // agar efisien, hitung dengan join sederhana per transaksi
        $items = DB::table('transaction_items as ti')
            ->join('transactions as t','t.id','=','ti.transaction_id')
            ->join('products as p','p.id','=','ti.product_id')
            ->where('t.status','Paid')
            ->select([
                't.id','t.created_at','t.discount_percent',
                DB::raw('(ti.subtotal) as revenue_item'),
                DB::raw('(p.cost_price * ti.qty * ti.content_count) as cost_item')
            ]);

        $rows = $items->get();

        // grup sesuai bucket
        $buckets = [];
        $totalRevenueBeforeDiscount = 0;
        $totalDiscount = 0;
        $totalCost = 0;

        foreach ($rows as $r) {
            $dt = Carbon::parse($r->created_at)->timezone($tz);
            $key = match($range){
                'weekly'  => $dt->isoWeekYear().'W'.$dt->isoWeek,
                'monthly' => $dt->format('Y-m'),
                default   => $dt->format('Y-m-d'),
            };
            if (!isset($buckets[$key])) $buckets[$key] = ['revenue'=>0,'cost'=>0,'discount'=>0];

            $buckets[$key]['revenue']  += (float)$r->revenue_item;
            $buckets[$key]['cost']     += (float)$r->cost_item;
            $buckets[$key]['discount']  = max($buckets[$key]['discount'], 0); // placeholder

            $totalRevenueBeforeDiscount += (float)$r->revenue_item;
            $totalCost += (float)$r->cost_item;
        }

        // Diskon di level transaksi → hitung per transaksi, terapkan ke bucket & total
        $paidTrx = $base->get(['id','created_at','discount_percent']);
        foreach ($paidTrx as $t) {
            $sumRevenue = $rows->where('id',$t->id)->sum('revenue_item');
            $discAmount = ($t->discount_percent/100) * $sumRevenue;

            $dt = Carbon::parse($t->created_at)->timezone($tz);
            $key = match($range){
                'weekly'  => $dt->isoWeekYear().'W'.$dt->isoWeek,
                'monthly' => $dt->format('Y-m'),
                default   => $dt->format('Y-m-d'),
            };
            if (!isset($buckets[$key])) $buckets[$key] = ['revenue'=>0,'cost'=>0,'discount'=>0];
            $buckets[$key]['discount'] += $discAmount;
            $totalDiscount += $discAmount;
        }

        ksort($buckets);

        $sales = [];
        $profit= [];
        foreach ($buckets as $k=>$v) {
            $netRevenue = $v['revenue'] - $v['discount'];
            $sales[] = ['bucket'=>$k, 'total'=> round($netRevenue,2)];
            $profit[] = ['bucket'=>$k, 'total'=> round($netRevenue - $v['cost'], 2)];
        }

        $totalSales = $totalRevenueBeforeDiscount - $totalDiscount;
        $totalProfit= $totalSales - $totalCost;

        return response()->json([
            'range' => $range,
            'sales' => $sales,
            'profit'=> $profit,
            'total_sales_amount'  => round($totalSales,2),
            'total_profit_amount' => round($totalProfit,2),
        ]);
    }
}
