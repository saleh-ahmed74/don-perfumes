<?php

use App\Models\AdminAuditLog;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function getLogsProperty()
    {
        return AdminAuditLog::query()->with('actor:id,name,email')
            ->when(trim($this->search) !== '', function ($query): void {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($this->search)).'%';
                $query->where(function ($nested) use ($term): void {
                    $nested->where('action', 'like', $term)->orWhere('entity_type', 'like', $term)
                        ->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })->latest()->paginate(30);
    }
}; ?>

<div dir="rtl" class="admin-page">
    <header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('admin.dashboard') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header>
    <main class="admin-content"><div class="admin-title"><div><span class="eyebrow">متابعة التغييرات</span><h1>سجل التدقيق</h1></div></div>
        <section class="admin-card"><label class="search-field">بحث عن الإجراء أو الموظف<input wire:model.live.debounce.300ms="search" placeholder="اسم الموظف، نوع السجل، أو الإجراء"></label>
            <div class="admin-table-wrap"><table><thead><tr><th>التاريخ</th><th>الموظف</th><th>الإجراء</th><th>السجل</th><th>الحقول المتأثرة</th></tr></thead><tbody>
                @forelse ($this->logs as $log)<tr><td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $log->actor?->name ?? 'موظف محذوف' }}<small>{{ $log->actor?->email }}</small></td><td>{{ $log->action }}</td><td>{{ $log->entity_type }} #{{ $log->entity_id }}</td><td>{{ implode('، ', $log->changed_fields ?? []) ?: '—' }}</td></tr>@empty<tr><td colspan="5">لا توجد تغييرات مسجلة.</td></tr>@endforelse
            </tbody></table></div>{{ $this->logs->links() }}</section>
    </main>
</div>
