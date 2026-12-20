<?php

use App\Models\Order;
use App\Models\PaymentProof;
use App\Services\OrderWorkflowService;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $number = '';
    public string $nextStatus = '';
    public string $statusReason = '';
    public string $nextPaymentStatus = '';
    public string $paymentReason = '';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(string $number): void
    {
        $this->number = $number;
        $this->order;
    }

    public function getOrderProperty(): Order
    {
        return Order::query()->where('number', $this->number)->with(['items', 'statusHistory.actor', 'paymentHistory.actor', 'proofs', 'returns'])->firstOrFail();
    }

    public function updateStatus(): void
    {
        $data = $this->validate(['nextStatus' => ['required', 'string'], 'statusReason' => ['nullable', 'string', 'max:500']]);
        app(OrderWorkflowService::class)->transition($this->order, $data['nextStatus'], $data['statusReason'] ?: null, auth()->id());
        $this->reset('nextStatus', 'statusReason');
        unset($this->order);
        $this->dispatch('admin-notice', message: 'تم تحديث حالة الطلب بنجاح.');
    }

    public function updatePayment(): void
    {
        $data = $this->validate(['nextPaymentStatus' => ['required', 'in:unpaid,awaiting_review,paid,rejected'], 'paymentReason' => ['nullable', 'string', 'max:500']]);
        $order = $this->order;
        if ($order->payment_method === 'cod' && $data['nextPaymentStatus'] === 'paid' && $order->status !== 'delivered') {
            $this->addError('nextPaymentStatus', 'يتم تسجيل دفع الطلب النقدي بعد التسليم فقط.');
            return;
        }
        if ($order->payment_method !== 'cod' && $data['nextPaymentStatus'] === 'paid' && ! $order->proofs->contains(fn ($proof) => $proof->status === 'awaiting_review')) {
            $this->addError('nextPaymentStatus', 'لا يوجد إثبات دفع قيد المراجعة.');
            return;
        }
        DB::transaction(function () use ($order, $data): void {
            app(OrderWorkflowService::class)->updatePayment($order, $data['nextPaymentStatus'], $data['paymentReason'] ?: null, auth()->id());
            if (in_array($data['nextPaymentStatus'], ['paid', 'rejected'], true)) {
                PaymentProof::where('order_id', $order->id)->where('status', 'awaiting_review')->latest('id')->first()?->update([
                    'status' => $data['nextPaymentStatus'], 'reviewed_by' => auth()->id(), 'reviewed_at' => now(),
                    'review_reason' => $data['paymentReason'] ?: null,
                ]);
            }
        });
        $this->reset('nextPaymentStatus', 'paymentReason');
        unset($this->order);
        $this->dispatch('admin-notice', message: 'تم تحديث حالة الدفع بنجاح.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('admin.dashboard') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">تفاصيل الطلب</span><h1>{{ $this->order->number }}</h1></div><a class="print-button" href="{{ route('admin.order.print', $this->order->number) }}" target="_blank" rel="noopener">طباعة الطلب</a></div><div class="order-admin-grid"><section class="admin-card"><h2>العميل والتوصيل</h2><p><strong>{{ $this->order->customer_name }}</strong></p><p><a class="customer-phone" href="{{ app(\App\Services\WhatsAppOrderMessageService::class)->url($this->order) }}" target="_blank" rel="noopener">{{ $this->order->phone }} · واتساب برسالة {{ $this->order->status }}</a></p><p>{{ $this->order->delivery_area_name }}</p><p>{{ $this->order->address }}</p><p>{{ $this->order->customer_note }}</p></section><section class="admin-card"><h2>ملخص الدفع</h2><p>الوسيلة: {{ $this->order->payment_method }}</p><p>الحالة: {{ $this->order->payment_status }}</p><p>وجهة الدفع: {{ $this->order->payment_destination ?: '—' }}</p>@if ($this->order->proofs->isNotEmpty())<h3>إثباتات التحويل</h3>@foreach ($this->order->proofs as $proof)<p>{{ $proof->status }} · <a wire:navigate href="{{ route('admin.payment-proof', $proof->id) }}" target="_blank" rel="noopener">عرض الملف بشكل آمن</a></p>@endforeach@endif<form wire:submit="updatePayment" class="settings-form"><label>تحديث حالة الدفع<select wire:model="nextPaymentStatus"><option value="">اختر الحالة</option><option value="paid">تأكيد الدفع</option><option value="rejected">رفض إثبات الدفع</option><option value="unpaid">غير مدفوع (COD فقط)</option></select></label><label>ملاحظة المراجعة<input wire:model="paymentReason"></label>@error('nextPaymentStatus')<small>{{ $message }}</small>@enderror<button class="status-toggle">حفظ حالة الدفع</button></form></section><section class="admin-card order-full"><h2>عناصر الطلب</h2><div class="admin-table-wrap"><table><thead><tr><th>المنتج (لقطة الطلب)</th><th>سعر الوحدة</th><th>الكمية</th><th>الخصم</th><th>الإجمالي</th></tr></thead><tbody>@foreach ($this->order->items as $item)<tr><td>{{ $item->product_name }}<small>{{ $item->variant_name }}</small></td><td>{{ number_format((float) $item->unit_price, 2) }} ج.م</td><td>{{ $item->quantity }}</td><td>{{ number_format((float) $item->discount, 2) }} ج.م</td><td>{{ number_format((float) $item->line_total - (float) $item->discount, 2) }} ج.م</td></tr>@endforeach</tbody></table></div><div class="summary-total"><span>المجموع الفرعي</span><strong>{{ number_format((float) $this->order->subtotal, 2) }} ج.م</strong></div><div class="summary-total"><span>الخصم</span><strong>− {{ number_format((float) $this->order->discount, 2) }} ج.م</strong></div><div class="summary-total"><span>التوصيل</span><strong>{{ number_format((float) $this->order->delivery_fee, 2) }} ج.م</strong></div><div class="summary-total final-total"><span>الإجمالي</span><strong>{{ number_format((float) $this->order->total, 2) }} ج.م</strong></div></section><section class="admin-card"><h2>تغيير حالة الطلب: {{ $this->order->status }}</h2><form wire:submit="updateStatus" class="settings-form"><label>الحالة الجديدة<select wire:model="nextStatus"><option value="">اختر انتقالاً مسموحاً</option>@foreach (['confirmed' => 'تأكيد', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'cancelled' => 'إلغاء', 'rejected' => 'رفض', 'returned' => 'تم الإرجاع'] as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label><label>سبب أو ملاحظة (اختياري)<input wire:model="statusReason"></label>@error('nextStatus')<small>{{ $message }}</small>@enderror<button class="gold-button">تحديث الحالة</button></form><h3>سجل الطلب</h3>@foreach ($this->order->statusHistory as $entry)<p class="timeline-entry">{{ $entry->created_at->format('Y-m-d H:i') }} — {{ $entry->from_status ?: '—' }} ← {{ $entry->to_status }} · {{ $entry->actor?->name ?: 'النظام' }} {{ $entry->reason ?: '' }}</p>@endforeach<h3>سجل الدفع</h3>@foreach ($this->order->paymentHistory as $entry)<p class="timeline-entry">{{ $entry->created_at->format('Y-m-d H:i') }} — {{ $entry->from_status ?: '—' }} ← {{ $entry->to_status }} {{ $entry->reason ?: '' }}</p>@endforeach</section></div></main></div>
