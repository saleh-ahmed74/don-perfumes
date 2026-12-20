<?php

use App\Models\Order;
use Livewire\Volt\Component;

new class extends Component {
    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function getOrdersProperty()
    {
        return Order::query()->where('user_id', auth()->id())->with('items')->latest()->paginate(15);
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="store-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>حسابي</small></span></a><nav class="main-nav"><a wire:navigate href="{{ route('home') }}">التسوق</a><a wire:navigate href="{{ route('account.orders') }}">طلباتي</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button">تسجيل الخروج</button></form></nav></header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">حساب العميل</span><h1>طلباتي</h1></div></div><section class="admin-card"><div class="admin-table-wrap"><table><thead><tr><th>رقم الطلب</th><th>التاريخ</th><th>المنتجات</th><th>الإجمالي</th><th>حالة الطلب</th><th></th></tr></thead><tbody>@forelse ($this->orders as $order)<tr><td>{{ $order->number }}</td><td>{{ $order->created_at->format('Y-m-d') }}</td><td>@foreach ($order->items as $item)<small>{{ $item->product_name }} — {{ $item->variant_name }} × {{ $item->quantity }}</small>@endforeach</td><td>{{ number_format((float) $order->total, 2) }} ج.م</td><td>{{ $order->status }}</td><td><a wire:navigate href="{{ route('account.order', $order->number) }}">التفاصيل</a></td></tr>@empty<tr><td colspan="6">لا توجد طلبات مرتبطة بهذا الحساب.</td></tr>@endforelse</tbody></table></div>{{ $this->orders->links() }}</section></main></div>
