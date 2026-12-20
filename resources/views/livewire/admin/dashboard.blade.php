<?php

use App\Models\Order;
use App\Models\ReturnRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $range = '30d';
    public string $from = '';
    public string $to = '';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(): void
    {
        $this->applyPreset('30d');
    }

    public function applyPreset(string $preset): void
    {
        abort_unless(in_array($preset, ['today', '7d', '30d', 'custom'], true), 422);
        $this->range = $preset;
        $end = now()->toDateString();
        $this->to = $end;
        $this->from = match ($preset) {
            'today' => $end,
            '7d' => now()->subDays(6)->toDateString(),
            '30d' => now()->subDays(29)->toDateString(),
            default => $this->from ?: now()->subDays(29)->toDateString(),
        };
    }

    public function updatedFrom(): void
    {
        $this->range = 'custom';
        $this->validateRange();
    }

    public function updatedTo(): void
    {
        $this->range = 'custom';
        $this->validateRange();
    }

    private function validateRange(): void
    {
        $this->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        abort_if(Carbon::parse($this->from)->diffInDays(Carbon::parse($this->to)) > 365, 422, 'الفترة القصوى 365 يوماً.');
    }

    private function ordersQuery()
    {
        return Order::query()->whereBetween('created_at', [Carbon::parse($this->from)->startOfDay(), Carbon::parse($this->to)->endOfDay()]);
    }

    public function getMetricsProperty(): array
    {
        $orders = $this->ordersQuery();
        return [
            'orders' => (clone $orders)->count(),
            'paid_revenue' => (clone $orders)->where('payment_status', 'paid')->sum('total'),
            'discounts' => (clone $orders)->sum('discount'),
            'pending_reviews' => Order::query()->where('payment_status', 'awaiting_review')->count(),
            'states' => (clone $orders)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'payments' => (clone $orders)->select('payment_status', DB::raw('count(*) as total'))->groupBy('payment_status')->pluck('total', 'payment_status'),
            'recent' => (clone $orders)->with('items')->latest()->limit(8)->get(),
            'top_products' => DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereBetween('orders.created_at', [Carbon::parse($this->from)->startOfDay(), Carbon::parse($this->to)->endOfDay()])
                ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as quantity'), DB::raw('SUM(order_items.line_total) as sales'))
                ->groupBy('order_items.product_name')->orderByDesc('quantity')->limit(5)->get(),
            'returns' => ReturnRequest::query()->whereBetween('created_at', [Carbon::parse($this->from)->startOfDay(), Carbon::parse($this->to)->endOfDay()])->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
        ];
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">ملخص المتجر</span><h1>لوحة التحكم</h1></div><strong>{{ $from }} — {{ $to }}</strong></div><div class="date-presets">@foreach (['today' => 'اليوم', '7d' => '7 أيام', '30d' => '30 يوماً', 'custom' => 'فترة مخصصة'] as $value => $label)<button wire:click="applyPreset('{{ $value }}')" @class(['active' => $range === $value])>{{ $label }}</button>@endforeach @if ($range === 'custom')<input type="date" wire:model.live="from"><input type="date" wire:model.live="to">@endif</div>
    <section class="metrics-grid"><article class="metric-card"><span>الطلبات</span><strong>{{ $this->metrics['orders'] }}</strong></article><article class="metric-card"><span>المبالغ المحصلة</span><strong>{{ number_format((float) $this->metrics['paid_revenue'], 2) }} ج.م</strong></article><article class="metric-card"><span>الخصومات</span><strong>{{ number_format((float) $this->metrics['discounts'], 2) }} ج.م</strong></article><article class="metric-card alert"><span>مراجعات الدفع المعلقة</span><strong>{{ $this->metrics['pending_reviews'] }}</strong><a wire:navigate href="{{ route('admin.orders', ['payment' => 'awaiting_review']) }}">مراجعة</a></article></section>
    <div class="dashboard-grid"><section class="admin-card"><h2>حالات الطلبات</h2><div class="dashboard-counts">@foreach (['pending' => 'قيد الانتظار', 'confirmed' => 'مؤكد', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'cancelled' => 'ملغي', 'rejected' => 'مرفوض', 'return_requested' => 'إرجاع مطلوب', 'returned' => 'مرتجع'] as $status => $label)<a wire:navigate href="{{ route('admin.orders', ['status' => $status]) }}"><span>{{ $label }}</span><b>{{ $this->metrics['states'][$status] ?? 0 }}</b></a>@endforeach</div></section><section class="admin-card"><h2>حالات الدفع</h2><div class="dashboard-counts">@foreach (['unpaid' => 'غير مدفوع', 'awaiting_review' => 'بانتظار المراجعة', 'paid' => 'مدفوع', 'rejected' => 'مرفوض'] as $status => $label)<a wire:navigate href="{{ route('admin.orders', ['payment' => $status]) }}"><span>{{ $label }}</span><b>{{ $this->metrics['payments'][$status] ?? 0 }}</b></a>@endforeach</div><h2 class="section-spaced">المرتجعات</h2><div class="dashboard-counts">@foreach ($this->metrics['returns'] as $status => $count)<a wire:navigate href="{{ route('admin.returns') }}"><span>{{ $status }}</span><b>{{ $count }}</b></a>@endforeach</div></section><section class="admin-card"><h2>الأكثر طلباً</h2>@forelse ($this->metrics['top_products'] as $product)<div class="summary-line"><strong>{{ $product->product_name }}</strong><span>{{ $product->quantity }} قطعة · {{ number_format((float) $product->sales, 2) }} ج.م</span></div>@empty<p class="settings-help">لا توجد مبيعات في الفترة المحددة.</p>@endforelse</section></div>
    <section class="admin-card"><h2>أحدث الطلبات</h2><div class="admin-table-wrap"><table><thead><tr><th>الطلب</th><th>العميل</th><th>الإجمالي</th><th>الدفع</th><th>الحالة</th><th></th></tr></thead><tbody>@forelse ($this->metrics['recent'] as $order)<tr><td>{{ $order->number }}<small>{{ $order->created_at->format('Y-m-d H:i') }}</small></td><td>{{ $order->customer_name }}<small>{{ $order->phone }}</small></td><td>{{ number_format((float) $order->total, 2) }} ج.م</td><td>{{ $order->payment_method }} · {{ $order->payment_status }}</td><td>{{ $order->status }}</td><td><a wire:navigate href="{{ route('admin.orders', ['search' => $order->number]) }}">فتح</a></td></tr>@empty<tr><td colspan="6">لا توجد طلبات.</td></tr>@endforelse</tbody></table></div></section></main></div>
