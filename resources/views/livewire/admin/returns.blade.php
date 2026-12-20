<?php

use App\Models\AdminAuditLog;
use App\Models\ReturnRequest;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public array $decisionReason = [];
    public array $refundAmount = [];
    public array $refundReference = [];

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function decide(int $id, string $decision): void
    {
        $return = ReturnRequest::with('order')->findOrFail($id);
        abort_unless($return->status === 'requested' && in_array($decision, ['approved', 'rejected'], true), 422);
        $rules = ['decisionReason.'.$id => [$decision === 'rejected' ? 'required' : 'nullable', 'string', 'max:500']];
        $data = $this->validate($rules);
        DB::transaction(function () use ($return, $decision, $id, $data): void {
            $return->update(['status' => $decision, 'decision_reason' => $data['decisionReason'][$id] ?? null, 'decided_by' => auth()->id(), 'decided_at' => now()]);
            if ($decision === 'rejected') {
                $order = $return->order;
                $order->update(['status' => 'delivered']);
                $order->statusHistory()->create(['actor_id' => auth()->id(), 'from_status' => 'return_requested', 'to_status' => 'delivered', 'reason' => $data['decisionReason'][$id]]);
            }
            AdminAuditLog::create(['actor_id' => auth()->id(), 'entity_type' => 'return', 'entity_id' => $return->id, 'action' => 'return_'.$decision, 'changed_fields' => ['status']]);
        });
        $this->dispatch('admin-notice', message: $decision === 'approved' ? 'تمت الموافقة على طلب الإرجاع.' : 'تم رفض طلب الإرجاع.');
    }

    public function markReceived(int $id): void
    {
        $return = ReturnRequest::findOrFail($id);
        abort_unless($return->status === 'approved', 422);
        $return->update(['status' => 'received', 'received_by' => auth()->id(), 'received_at' => now()]);
        AdminAuditLog::create(['actor_id' => auth()->id(), 'entity_type' => 'return', 'entity_id' => $return->id, 'action' => 'return_received', 'changed_fields' => ['status']]);
        $this->dispatch('admin-notice', message: 'تم تسجيل استلام المرتجع.');
    }

    public function refund(int $id): void
    {
        $return = ReturnRequest::with('order')->findOrFail($id);
        abort_unless($return->status === 'received', 422);
        $data = $this->validate([
            'refundAmount.'.$id => ['required', 'numeric', 'min:0', 'max:'.$return->order->total],
            'refundReference.'.$id => ['nullable', 'string', 'max:120'],
        ]);
        DB::transaction(function () use ($return, $id, $data): void {
            $return->update(['status' => 'refunded', 'refund_amount' => $data['refundAmount'][$id], 'refund_reference' => $data['refundReference'][$id] ?? null, 'refunded_by' => auth()->id(), 'refunded_at' => now()]);
            $order = $return->order;
            $order->update(['status' => 'returned']);
            $order->statusHistory()->create(['actor_id' => auth()->id(), 'from_status' => 'return_requested', 'to_status' => 'returned', 'reason' => 'تم استلام المرتجع وإتمام الاسترداد']);
            AdminAuditLog::create(['actor_id' => auth()->id(), 'entity_type' => 'return', 'entity_id' => $return->id, 'action' => 'refund_recorded', 'changed_fields' => ['refund_amount', 'refund_reference', 'status']]);
        });
        $this->dispatch('admin-notice', message: 'تم تسجيل مبلغ الاسترداد وتحديث حالة الطلب.');
    }

    public function getReturnsProperty()
    {
        return ReturnRequest::with(['order.items', 'user'])->latest()->paginate(20);
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">خدمة العملاء</span><h1>طلبات الإرجاع والاسترداد</h1></div></div><section class="admin-card"><div class="admin-table-wrap"><table><thead><tr><th>طلب الإرجاع</th><th>العميل والطلب</th><th>السبب</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody>@forelse ($this->returns as $return)<tr><td>#{{ $return->id }}<small>{{ $return->created_at->format('Y-m-d H:i') }}</small></td><td><a wire:navigate href="{{ route('admin.order', $return->order->number) }}">{{ $return->order->number }}</a><small>{{ $return->order->customer_name }} · {{ $return->order->phone }}</small></td><td>{{ $return->reason }}</td><td>{{ $return->status }}@if ($return->refund_amount)<small>استرداد {{ number_format((float) $return->refund_amount, 2) }} ج.م · {{ $return->refund_reference }}</small>@endif</td><td>@if ($return->status === 'requested')<input class="reason-input" wire:model="decisionReason.{{ $return->id }}" placeholder="سبب الرفض (مطلوب عند الرفض)"><button class="status-toggle" wire:click="decide({{ $return->id }}, 'approved')">قبول</button><button class="danger-button" wire:click="decide({{ $return->id }}, 'rejected')">رفض</button>@elseif ($return->status === 'approved')<button class="status-toggle" wire:click="markReceived({{ $return->id }})">تم استلام المرتجع</button>@elseif ($return->status === 'received')<input class="reason-input" type="number" step="0.01" min="0" max="{{ $return->order->total }}" wire:model="refundAmount.{{ $return->id }}" placeholder="قيمة الاسترداد"><input class="reason-input" wire:model="refundReference.{{ $return->id }}" placeholder="مرجع الاسترداد"><button class="status-toggle" wire:click="refund({{ $return->id }})">تسجيل الاسترداد</button>@endif</td></tr>@empty<tr><td colspan="5">لا توجد طلبات إرجاع.</td></tr>@endforelse</tbody></table></div>{{ $this->returns->links() }}</section></main></div>
