<?php

use App\Models\Order;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $statusFilter = '';
    public string $paymentFilter = '';
    public string $methodFilter = '';
    public string $search = '';
    public array $selectedOrderIds = [];

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(): void
    {
        $this->statusFilter = (string) request()->query('status', '');
        $this->paymentFilter = (string) request()->query('payment', '');
        $this->methodFilter = (string) request()->query('method', '');
        $this->search = (string) request()->query('search', '');
    }

    public function updatedStatusFilter(): void { $this->resetPage(); }
    public function updatedPaymentFilter(): void { $this->resetPage(); }
    public function updatedMethodFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function toggleSelection(int $orderId): void
    {
        if (in_array($orderId, $this->selectedOrderIds, true)) {
            $this->selectedOrderIds = array_values(array_diff($this->selectedOrderIds, [$orderId]));
            return;
        }
        abort_if(count($this->selectedOrderIds) >= 20, 422, 'يمكن طباعة 20 طلباً كحد أقصى في المرة الواحدة.');
        if (Order::whereKey($orderId)->exists()) {
            $this->selectedOrderIds[] = $orderId;
        }
    }

    public function clearSelection(): void
    {
        $this->selectedOrderIds = [];
    }

    public function getOrdersProperty()
    {
        return Order::with(['items', 'proofs'])
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->paymentFilter, fn ($query) => $query->where('payment_status', $this->paymentFilter))
            ->when($this->methodFilter, fn ($query) => $query->where('payment_method', $this->methodFilter))
            ->when(trim($this->search) !== '', fn ($query) => $query->where(function ($nested): void {
                $term = '%'.trim($this->search).'%';
                $nested->where('number', 'like', $term)->orWhere('customer_name', 'like', $term)->orWhere('phone', 'like', $term);
            }))->latest()->paginate(20);
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('admin.dashboard') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">إدارة الطلبات</span><h1>الطلبات</h1></div><span>{{ $this->orders->total() }} طلب</span></div>
    <h2 class="filter-label">حالة الطلب</h2><div class="status-chips"><button wire:click="$set('statusFilter', '')" @class(['active' => ! $statusFilter])>الكل <small>{{ Order::count() }}</small></button>@foreach (['pending' => 'قيد الانتظار', 'confirmed' => 'مؤكد', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'cancelled' => 'ملغي', 'rejected' => 'مرفوض', 'return_requested' => 'طلب إرجاع', 'returned' => 'مرتجع'] as $key => $label)<button wire:click="$set('statusFilter', '{{ $key }}')" @class(['active' => $statusFilter === $key])>{{ $label }} <small>{{ Order::where('status', $key)->count() }}</small></button>@endforeach</div>
    <h2 class="filter-label">حالة الدفع</h2><div class="status-chips"><button wire:click="$set('paymentFilter', '')" @class(['active' => ! $paymentFilter])>كل حالات الدفع</button>@foreach (['unpaid' => 'غير مدفوع', 'awaiting_review' => 'بانتظار المراجعة', 'paid' => 'مدفوع', 'rejected' => 'مرفوض'] as $key => $label)<button wire:click="$set('paymentFilter', '{{ $key }}')" @class(['active' => $paymentFilter === $key])>{{ $label }} <small>{{ Order::where('payment_status', $key)->count() }}</small></button>@endforeach</div>
    <section class="admin-card"><div class="order-filters"><label>طريقة الدفع<select wire:model.live="methodFilter"><option value="">كل الوسائل</option><option value="cod">الدفع عند الاستلام</option><option value="instapay">InstaPay</option><option value="vodafone_cash">Vodafone Cash</option></select></label><label>بحث برقم الطلب أو الاسم أو الهاتف<input wire:model.live.debounce.300ms="search" placeholder="ابحث عن طلب"></label><span>التحديد للطباعة: {{ count($selectedOrderIds) }} / 20</span>@if ($selectedOrderIds)<button class="status-toggle" wire:click="clearSelection">مسح التحديد</button><a class="print-button" href="{{ route('admin.orders.print', ['ids' => $selectedOrderIds]) }}" target="_blank" rel="noopener">طباعة المحدد</a>@endif</div><div class="admin-table-wrap"><table><thead><tr><th><span class="sr-only">تحديد للطباعة</span></th><th>الطلب والتاريخ</th><th>العميل</th><th>الإجمالي</th><th>الدفع</th><th>حالة الطلب</th><th>الإجراءات</th></tr></thead><tbody>@forelse ($this->orders as $order)<tr><td><input type="checkbox" aria-label="تحديد {{ $order->number }} للطباعة" wire:click="toggleSelection({{ $order->id }})" @checked(in_array($order->id, $selectedOrderIds, true))></td><td><a wire:navigate href="{{ route('admin.order', $order->number) }}"><strong>{{ $order->number }}</strong></a><small>{{ $order->created_at->format('Y-m-d H:i') }}</small></td><td><strong>{{ $order->customer_name }}</strong><a class="customer-phone" href="{{ app(\App\Services\WhatsAppOrderMessageService::class)->url($order) }}" target="_blank" rel="noopener">{{ $order->phone }} · واتساب</a></td><td>{{ number_format((float) $order->total, 2) }} ج.م</td><td>{{ $order->payment_method }}<small>{{ $order->payment_status }}</small>@if ($order->payment_status === 'awaiting_review')<a wire:navigate href="{{ route('admin.order', $order->number) }}">مراجعة الإثبات</a>@endif</td><td><span class="status-pill {{ $order->status }}">{{ $order->status }}</span></td><td><a wire:navigate class="status-toggle" href="{{ route('admin.order', $order->number) }}">التفاصيل</a><a class="print-button" href="{{ route('admin.order.print', $order->number) }}" target="_blank" rel="noopener">طباعة</a></td></tr>@empty<tr><td colspan="7">لا توجد طلبات مطابقة.</td></tr>@endforelse</tbody></table></div>{{ $this->orders->links() }}</section></main></div>
