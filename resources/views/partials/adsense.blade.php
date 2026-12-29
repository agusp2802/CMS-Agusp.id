{{-- Butuh $slot. $inArticle = format mengalir di tengah tulisan. --}}
<div class="iklan" role="complementary" aria-label="Iklan">
    <span class="iklan-label">Iklan</span>
    @if($inArticle ?? false)
        <ins class="adsbygoogle" style="display:block;text-align:center" data-ad-layout="in-article" data-ad-format="fluid" data-ad-client="{{ $site->adsense_client }}" data-ad-slot="{{ $slot }}"></ins>
    @else
        <ins class="adsbygoogle" style="display:block" data-ad-client="{{ $site->adsense_client }}" data-ad-slot="{{ $slot }}" data-ad-format="auto" data-full-width-responsive="true"></ins>
    @endif
    <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
</div>
