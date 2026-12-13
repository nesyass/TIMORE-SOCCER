<!-- =========================================================
     FOOTER
========================================================== -->
<footer class="border-t border-dark-border/80 bg-dark-bg pt-14 pb-10 {{ $footerSpacing ?? '' }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 lg:gap-10">
            <!-- Sekretariat & Lapangan -->
            <div>
                <h4 class="font-display font-extrabold text-base tracking-wide text-white uppercase">SEKRETARIAT &amp; LAPANGAN</h4>
                <ul class="mt-3 space-y-2.5 text-xs text-gray-400">
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-gold shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span class="leading-relaxed">Kompleks Olahraga Gelora Timore, Jl. Garuda Mas No. 12, Sektor Rumput Sintetis Standar FIFA</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span>+62 (021) 7890-2025</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <span>sekretariat@timoresoccer.id</span>
                    </li>
                </ul>
            </div>

            <!-- Kanal Resmi -->
            <div>
                <h4 class="font-display font-extrabold text-base tracking-wide text-white uppercase">KANAL RESMI</h4>
                <p class="text-xs text-gray-400 leading-relaxed mt-3">
                    Ikuti liputan laga, jadwal turnamen regional, dan sorotan pemain muda kami.
                </p>
                <div class="flex items-center gap-2.5 mt-4">
                    <a href="{{ route('home') }}" aria-label="Website Resmi" class="site-button site-button--icon">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    </a>
                    <a href="#" aria-label="YouTube Resmi" class="site-button site-button--icon">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                    </a>
                    <a href="#" aria-label="Instagram Resmi" class="site-button site-button--icon">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.8" fill="currentColor"/></svg>
                    </a>
                    <a href="#" aria-label="Bagikan Halaman" class="site-button site-button--icon">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>
