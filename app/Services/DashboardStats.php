<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class DashboardStats
{
    public function overview(): array
    {
        $columns = ['TotalAmount' => '1=1', 'TotalOrderedAmount' => "status IN ('ordered','pending','confirmed','processing','shipping')",
            'TotalDeliveredAmount' => "status = 'delivered'", 'TotalCanceledAmount' => "status IN ('canceled','returned')"];
        $amounts = $counts = [];
        foreach ($columns as $name => $condition) {
            $amounts[] = "COALESCE(SUM(CASE WHEN $condition THEN total ELSE 0 END), 0) AS $name";
            $counts[] = "COUNT(CASE WHEN $condition THEN 1 END) AS ".str_replace('Amount', '', $name);
        }

        $start = now()->startOfYear();
        $month = DB::getDriverName() === 'sqlite' ? "CAST(strftime('%m', created_at) AS INTEGER)" : 'MONTH(created_at)';
        $monthly = DB::table('orders')->where('created_at', '>=', $start)->where('created_at', '<', $start->copy()->addYear())
            ->selectRaw("$month AS month_no, ".implode(', ', $amounts))->groupByRaw($month)->get()->keyBy('month_no');

        $data = [
            'orders' => Order::withCount('orderItems')->latest()->limit(10)->get(),
            'dashboarDatas' => DB::table('orders')->selectRaw(implode(', ', array_merge($counts, $amounts)))->get(),
        ];
        foreach (array_keys($columns) as $name) {
            $series = collect(range(1, 12))->map(fn ($number) => $monthly->get($number)?->{$name} ?? 0);
            $data[$name] = $series->sum();
            $data[str_replace('Total', '', $name).'M'] = $series->implode(',');
        }

        return $data + $this->operations($data['dashboarDatas'][0]);
    }

    private function operations(object $summary): array
    {
        $latest = DB::table('transactions')->selectRaw('MAX(id)')->groupBy('order_id');
        $paid = DB::table('transactions as t')->join('orders as o', 'o.id', '=', 't.order_id')
            ->whereIn('t.id', $latest)->where('t.status', 'approved')->whereNull('t.refund_status')
            ->whereNotIn('o.status', ['canceled', 'returned'])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('transactions as hold')->whereColumn('hold.order_id', 'o.id')->whereNotNull('hold.review_reason'));
        $date = 'COALESCE(t.checked_at,t.updated_at,t.created_at)';
        $now = now();
        $income = (clone $paid)->selectRaw("COUNT(*) AS n, SUM(o.total) AS total,
            SUM(CASE WHEN $date >= ? THEN o.total ELSE 0 END) AS day_total,
            SUM(CASE WHEN $date >= ? THEN o.total ELSE 0 END) AS month_total,
            SUM(CASE WHEN $date >= ? THEN o.total ELSE 0 END) AS year_total,
            SUM(CASE WHEN t.mode='cod' THEN o.total ELSE 0 END) AS cod,
            SUM(CASE WHEN t.mode='vnpay' THEN o.total ELSE 0 END) AS vnpay",
            [$now->copy()->startOfDay(), $now->copy()->startOfMonth(), $now->copy()->startOfYear()])->first();
        $best = $paid->join('order_items as i', 'i.order_id', '=', 'o.id')->join('products as p', 'p.id', '=', 'i.product_id')
            ->selectRaw('p.name, SUM(i.quantity) AS sold')->groupBy('p.id', 'p.name')->orderByDesc('sold')->limit(5)->get();
        $low = \App\Models\Product::inDate()->where('quantity', '<=', 5)->orderBy('quantity')->limit(5)->get();
        $expiry = \App\Models\Product::where('quantity', '>', 0)->where('expires_on', '<=', today('Asia/Ho_Chi_Minh')->addDays(30)->toDateString())->orderBy('expires_on')->limit(10)->get();
        $review = DB::table('transactions')->whereNotNull('review_reason')->orWhere('refund_status', 'pending')
            ->orWhere(fn ($q) => $q->where('status', 'pending')->where('vnp_expires_at', '<=', now()))
            ->distinct()->limit(10)->pluck('order_id');
        $cancelRate = $summary->Total ? $summary->TotalCanceled * 100 / $summary->Total : 0;

        return compact('income', 'best', 'low', 'expiry', 'review', 'cancelRate');
    }
}
