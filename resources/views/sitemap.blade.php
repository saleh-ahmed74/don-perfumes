<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
    <url><loc>{{ route('shop') }}</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
    @foreach ($categories as $category)
        <url><loc>{{ route('category.show', $category->slug) }}</loc><lastmod>{{ optional($category->updated_at)->toAtomString() }}</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>
    @endforeach
    @foreach ($pages as $page)
        <url><loc>{{ route('page.show', $page->slug) }}</loc><lastmod>{{ optional($page->updated_at)->toAtomString() }}</lastmod><changefreq>monthly</changefreq><priority>0.5</priority></url>
    @endforeach
</urlset>
