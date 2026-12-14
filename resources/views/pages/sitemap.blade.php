{!! '<' . '?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach (['home', 'about', 'services', 'katalog.index', 'gallery', 'contact'] as $halaman)
        <url>
            <loc>{{ \App\Support\Seo::rute($halaman) }}</loc>
        </url>
    @endforeach
    @foreach ($kategoris as $kategori)
        <url>
            <loc>{{ \App\Support\Seo::rute('katalog.kategori', ['kategori' => $kategori->slug]) }}</loc>
        </url>
    @endforeach
    @foreach ($produks as $produk)
        <url>
            <loc>{{ \App\Support\Seo::rute('katalog.produk', ['barangJasa' => $produk->idbarangjasa]) }}</loc>
            @if ($produk->updated_at)
                <lastmod>{{ \Illuminate\Support\Carbon::parse($produk->updated_at)->toAtomString() }}</lastmod>
            @endif
        </url>
    @endforeach
</urlset>