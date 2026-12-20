<nav class="admin-nav" aria-label="روابط الإدارة">
    <a @class(['active' => request()->routeIs('admin.dashboard*')]) href="{{ route('admin.dashboard') }}">لوحة التقارير</a>
    <a @class(['active' => request()->routeIs('admin.products')]) href="{{ route('admin.products') }}">المنتجات</a>
    <a @class(['active' => request()->routeIs('admin.categories')]) href="{{ route('admin.categories') }}">الفئات</a>
    <a @class(['active' => request()->routeIs('admin.brands')]) href="{{ route('admin.brands') }}">العلامات</a>
    <a @class(['active' => request()->routeIs('admin.orders*') || request()->routeIs('admin.order*')]) href="{{ route('admin.orders') }}">الطلبات</a>
    <a @class(['active' => request()->routeIs('admin.returns')]) href="{{ route('admin.returns') }}">المرتجعات</a>
    <a @class(['active' => request()->routeIs('admin.delivery')]) href="{{ route('admin.delivery') }}">التوصيل</a>
    <a @class(['active' => request()->routeIs('admin.offers')]) href="{{ route('admin.offers') }}">العروض</a>
    <a @class(['active' => request()->routeIs('admin.pages')]) href="{{ route('admin.pages') }}">السياسات</a>
    <a @class(['active' => request()->routeIs('admin.settings')]) href="{{ route('admin.settings') }}">الإعدادات</a>
    <a @class(['active' => request()->routeIs('admin.audit')]) href="{{ route('admin.audit') }}">سجل التدقيق</a>
</nav>
