<?php

use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\StoreSetting;
use App\Services\OrderWorkflowService;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $number = '';
    public string $returnReason = '';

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
        return Order::query()->where('number', $this->number)->where('user_id', auth()->id())
            ->with(['items', 'statusHistory', 'returns'])->firstOrFail();
    }

    public function cancel(): void
    {
        $order = $this->order;
        abort_unless($order->status === 'pending', 422, 'لا يمكن إلغاء الطلب بعد تأكيده.');
        app(OrderWorkflowService::class)->transition($order, 'cancelled', 'إلغاء من العميل', auth()->id());
        $this->dispatch('order-updated');
    }

    public function requestReturn(): void
    {
        $data = $this->validate(['returnReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $order = $this->order;
        abort_unless($order->status === 'delivered', 422, 'طلب الإرجاع متاح للطلبات التي تم تسليمها فقط.');
        $deliveredAt = $order->statusHistory->firstWhere('to_status', 'delivered')?->created_at;
        $days = (int) StoreSetting::query()->where('key', 'return_window_days')->value('value') ?: 14;
        abort_unless($deliveredAt && $deliveredAt->greaterThanOrEqualTo(now()->subDays($days)), 422, 'انتهت مدة طلب الإرجاع.');
        abort_if($order->returns->contains(fn ($return) => in_array($return->status, ['requested', 'approved', 'received'], true)), 422, 'يوجد طلب إرجاع مفتوح لهذا الطلب.');

        DB::transaction(function () use ($order, $data): void {
            $order->returns()->create(['user_id' => auth()->id(), 'reason' => $data['returnReason'], 'status' => 'requested']);
            $order->update(['status' => 'return_requested']);
            $order->statusHistory()->create(['actor_id' => auth()->id(), 'from_status' => 'delivered', 'to_status' => 'return_requested', 'reason' => $data['returnReason']]);
            AdminAuditLog::create(['actor_id' => auth()->id(), 'entity_type' => 'order', 'entity_id' => $order->id, 'action' => 'return_requested', 'changed_fields' => ['status']]);
        });
        $this->returnReason = '';
        $this->dispatch('order-updated');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="store-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>حسابي</small></span></a><nav class="main-nav"><a wire:navigate href="{{ route('home') }}">التسوق</a><a wire:navigate href="{{ route('account.orders') }}">طلباتي</a></nav></header><main class="checkout-layout"><section class="admin-card"><span class="eyebrow">تفاصيل الطلب</span><h1>{{ $this->order->number }}</h1><p>الحالة: {{ $this->order->status }} · الدفع: {{ $this->order->payment_status }}</p><div class="order-snapshot-list">@foreach ($this->order->items as $item)<div class="summary-line"><div><strong>{{ $item->product_name }}</strong><small>{{ $item->variant_name }} × {{ $item->quantity }}</small></div><b>{{ number_format((float) $item->line_total, 2) }} ج.م</b></div>@endforeach</div><div class="summary-total"><span>التوصيل</span><strong>{{ number_format((float) $this->order->delivery_fee, 2) }} ج.م</strong></div><div class="summary-total final-total"><span>الإجمالي</span><strong>{{ number_format((float) $this->order->total, 2) }} ج.م</strong></div><h2>سجل الحالة</h2>@foreach ($this->order->statusHistory as $entry)<p class="timeline-entry">{{ $entry->created_at->format('Y-m-d H:i') }} — {{ $entry->to_status }} {{ $entry->reason ? ' · '.$entry->reason : '' }}</p>@endforeach
            @if ($this->order->status === 'pending')<button class="danger-button" wire:click="cancel" wire:confirm="هل تريد إلغاء هذا الطلب؟">إلغاء الطلب</button>@endif
            @if ($this->order->status === 'delivered')<form wire:submit="requestReturn" class="settings-form"><h2>طلب إرجاع</h2><label>سبب الإرجاع<textarea wire:model="returnReason" rows="3"></textarea>@error('returnReason')<small>{{ $message }}</small>@enderror</label><button class="status-toggle" type="submit">إرسال طلب الإرجاع</button></form>@endif
            @foreach ($this->order->returns as $return)<div class="configuration-notice">طلب الإرجاع: {{ $return->status }}<br>{{ $return->reason }}</div>@endforeach
        </section><aside class="checkout-summary"><h2>بيانات التوصيل</h2><p>{{ $this->order->customer_name }}</p><p>{{ $this->order->phone }}</p><p>{{ $this->order->delivery_area_name }}</p><p>{{ $this->order->address }}</p></aside></main></div>
