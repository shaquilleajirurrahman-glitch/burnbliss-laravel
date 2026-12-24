<footer class="bb-footer">
    <div class="bb-wrap">
        <div class="bb-footer-top">
            <div>
                <div class="bb-footer-brand"><span class="bb-brand-mark">B&amp;B</span> Burn &amp; Bliss</div>
                <p class="bb-tagline">Bawa yang manis.</p>
                <p class="mb-0" style="max-width: 30ch">Artisan bakery rumahan, dipanggang hangat setiap pagi dari bahan terbaik. Dibuat dalam batch kecil dan diantar langsung dari dapur kami ke mejamu.</p>
            </div>
            <div>
                <h5>Tentang Kami</h5>
                <ul>
                    <li><a href="{{ route('about') }}#bahan">Bahan Pilihan</a></li>
                    <li><a href="{{ route('about') }}#cara-kerja">Cara Kami Bekerja</a></li>
                    <li><a href="{{ route('location') }}">Lokasi Dapur</a></li>
                </ul>
            </div>
            <div>
                <h5>Jelajahi</h5>
                <ul>
                    <li><a href="{{ route('catalog.index') }}">Menu</a></li>
                    <li><a href="{{ route('location') }}">Outlet</a></li>
                    <li><a href="{{ route('promo') }}">Promo</a></li>
                </ul>
            </div>
            <div>
                <h5>Bantuan</h5>
                <ul>
                    <li><a href="{{ route('info.show', 'faq') }}">FAQ</a></li>
                    <li><a href="{{ route('info.show', 'hubungi-kami') }}">Hubungi Kami</a></li>
                    <li><a href="{{ route('info.show', 'info-pengiriman') }}">Info Pengiriman</a></li>
                    <li><a href="{{ route('info.show', 'cara-pemesanan') }}">Cara Pemesanan</a></li>
                </ul>
            </div>
        </div>

        <div class="bb-footer-bottom">
            <div class="bb-footer-legal">
                <a href="{{ route('info.show', 'syarat-dan-ketentuan') }}">Syarat &amp; Ketentuan</a>
                <a href="{{ route('info.show', 'kebijakan-privasi') }}">Kebijakan Privasi</a>
                <a href="{{ route('info.show', 'kebijakan-cookie') }}">Pengaturan Cookie</a>
            </div>
            <div style="max-width: 360px">
                Dapur Burn &amp; Bliss · Jl. Halimun Raya No. 2, Guntur, Setiabudi, Jakarta Selatan 12980<br>
                Senin–Jumat 09.00–18.00 · Sabtu 10.00–16.00 · Minggu tutup<br>
                WhatsApp +62 812-8890-2026<br>
                © {{ now()->year }} Burn &amp; Bliss. Made warm, served with love.
                <div class="bb-footer-social" aria-label="Media sosial">
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="#" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
        </div>
    </div>
</footer>
