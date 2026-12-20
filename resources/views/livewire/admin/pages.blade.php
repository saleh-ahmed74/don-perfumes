<?php

use App\Models\ContentPage;
use Illuminate\Support\Str;
use Livewire\Volt\Component;

new class extends Component {
    public ?int $pageId = null;
    public string $slug = '';
    public string $title_ar = '';
    public string $title_en = '';
    public string $body_ar = '';
    public string $body_en = '';
    public bool $is_published = false;

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(): void
    {
        foreach ([['terms', 'الشروط والأحكام'], ['returns', 'الاستبدال والإرجاع'], ['shipping', 'التوصيل'], ['privacy', 'الخصوصية'], ['about', 'عن المتجر']] as [$slug, $title]) {
            ContentPage::firstOrCreate(['slug' => $slug], ['title_ar' => $title, 'is_published' => false]);
        }
        $this->loadPage(ContentPage::query()->orderBy('id')->firstOrFail()->id);
    }

    public function loadPage(int $id): void
    {
        $page = ContentPage::findOrFail($id);
        $this->pageId = $page->id;
        $this->slug = $page->slug;
        $this->title_ar = $page->title_ar;
        $this->title_en = $page->title_en ?? '';
        $this->body_ar = $page->body_ar ?? '';
        $this->body_en = $page->body_en ?? '';
        $this->is_published = $page->is_published;
    }

    public function createPage(): void
    {
        $this->reset(['pageId', 'slug', 'title_ar', 'title_en', 'body_ar', 'body_en', 'is_published']);
    }

    public function savePage(): void
    {
        $data = $this->validate([
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', 'unique:content_pages,slug,'.$this->pageId],
            'title_ar' => ['required', 'string', 'max:180'], 'title_en' => ['nullable', 'string', 'max:180'],
            'body_ar' => ['nullable', 'string', 'max:50000'], 'body_en' => ['nullable', 'string', 'max:50000'],
            'is_published' => ['boolean'],
        ]);
        ContentPage::updateOrCreate(['id' => $this->pageId], $data);
        $this->dispatch('settings-saved');
        $this->dispatch('admin-notice', message: 'تم حفظ الصفحة بنجاح.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header>
    <main class="admin-content"><div class="admin-title"><div><span class="eyebrow">المحتوى والسياسات</span><h1>صفحات المتجر</h1></div></div><div class="page-editor-layout"><aside class="admin-card page-list"><button class="status-toggle" wire:click="createPage">＋ صفحة جديدة</button>@foreach (ContentPage::orderBy('id')->get() as $page)<button wire:click="loadPage({{ $page->id }})" @class(['selected' => $pageId === $page->id])>{{ $page->title_ar }} <small>{{ $page->is_published ? 'منشورة' : 'مسودة' }}</small></button>@endforeach</aside><section class="admin-card"><form wire:submit="savePage" class="settings-form"><label>المسار (بالإنجليزية)<input wire:model="slug">@error('slug')<small>{{ $message }}</small>@enderror</label><label>العنوان بالعربية<input wire:model="title_ar">@error('title_ar')<small>{{ $message }}</small>@enderror</label><label>العنوان بالإنجليزية<input wire:model="title_en"></label><label>المحتوى بالعربية<textarea wire:model="body_ar" rows="12"></textarea></label><label>المحتوى بالإنجليزية<textarea wire:model="body_en" rows="8"></textarea></label><label class="switch-label"><input type="checkbox" wire:model="is_published"> نشر الصفحة</label><button class="gold-button" type="submit">حفظ الصفحة</button></form></section></div></main>
</div>
