<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Temukan jas untuk momen spesial bersama JasKita Medan Johor. Lihat galeri Instagram, lokasi toko, dan hubungi kami melalui WhatsApp.">
    <meta name="theme-color" content="#f7f5f0">
    <title>JasKita Medan Johor | Sewa Jas untuk Momen Spesial</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/cari-jas.js'])
</head>
<body class="landing-page">
    @php
        $instagramUrl = 'https://www.instagram.com/sewajasmedanjohor/';
        $mapsUrl = 'https://www.google.com/maps/place/Sewa+Jas+Medan+Johor/@3.5312405,98.6722515,17z/data=!3m1!4b1!4m6!3m5!1s0x30313bdadcbbefc5:0x9c4f284daf5d5e61!8m2!3d3.5312405!4d98.6748318!16s%2Fg%2F11nv71r99k?entry=ttu';
        $mapsEmbedUrl = 'https://www.google.com/maps?q=3.5312405,98.6748318&output=embed';
        $whatsAppNumber = '628216692650';
        $whatsAppUrl = 'https://wa.me/628216692650?text=Halo%20JasKita%2C%20saya%20ingin%20bertanya%20tentang%20sewa%20jas.';
    @endphp

    <main>
        <header class="landing-header">
            <div class="landing-container header-inner">
                <a class="brand" href="/" aria-label="JasKita beranda">
                    <img src="{{ asset('jaskita-logo.jpg') }}" alt="Logo JasKita" width="42" height="42">
                    <span>JasKita</span>
                </a>
                <nav class="main-nav" aria-label="Navigasi utama">
                    <a href="#galeri">Galeri</a>
                    <a href="#lokasi">Lokasi</a>
                </nav>
                <a class="button button-navy button-small" href="{{ $whatsAppUrl }}" target="_blank" rel="noreferrer">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20l.9-4.7A8.5 8.5 0 1 1 20.5 11.7Z"/><path d="M8.1 7.8c.2-.4.4-.4.7-.4h.5c.2 0 .4.1.5.4l.7 1.7c.1.3.1.5-.1.7l-.5.6c-.2.2-.2.4 0 .6.6 1 1.4 1.8 2.5 2.3.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.7-.1l1.7.8c.3.1.4.3.4.5 0 .4-.2 1.3-.8 1.7-.6.4-1.3.6-2.1.4-1.1-.3-2.5-.9-3.9-2.2-1.2-1.1-2-2.5-2.2-3.5-.2-.9.1-1.8.6-2.6Z"/></svg>
                    <span class="button-label-desktop">Chat WhatsApp</span>
                    <span class="button-label-mobile">Chat kami</span>
                </a>
            </div>
        </header>

        <section class="hero" data-cari-jas>
            <div class="landing-container hero-inner">
                <div class="hero-copy" data-hero-intro>
                    <p class="eyebrow eyebrow-pill"><span></span> Sewa jas · Medan Johor</p>
                    <h1>Tampil percaya diri <span>di momen istimewa.</span></h1>
                    <p class="hero-description">Coba padukan jas dan celana yang tersedia langsung di model 3D, lalu tanyakan ketersediaannya lewat WhatsApp.</p>
                    <div class="hero-actions">
                        <button type="button" class="button button-navy" data-open-picker aria-controls="hero-picker" aria-expanded="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3 4 6v4l3-1v12h10V9l3 1V6l-4-3-4 3-4-3Z"/></svg>
                            Ayo cari jas kamu
                        </button>
                        <a class="button button-outline" href="{{ $whatsAppUrl }}" target="_blank" rel="noreferrer">Konsultasi via WhatsApp</a>
                    </div>
                    <div class="hero-meta">
                        <span class="location-meta"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></svg>Berlokasi di Medan Johor</span>
                    </div>
                </div>

                <div class="hero-picker" id="hero-picker" data-hero-picker hidden>
                    <button type="button" class="hero-picker-back" data-close-picker>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
                        Kembali
                    </button>

                    {{-- Langkah 1: ukuran badan --}}
                    <form class="size-step" data-size-step data-url="{{ route('cari-jas.rekomendasi') }}" novalidate>
                        <h2>Berapa ukuran kamu?</h2>
                        <p class="hero-picker-lead">Kami tampilkan jas dan bawahan yang pas dengan badan kamu saja.</p>

                        <fieldset class="size-gender">
                            <legend>Jas untuk</legend>
                            <label><input type="radio" name="jenis" value="pria" checked><span>Pria</span></label>
                            <label><input type="radio" name="jenis" value="wanita"><span>Wanita</span></label>
                        </fieldset>

                        <fieldset class="size-fields" data-size-mode="dada">
                            <legend class="sr-only">Ukuran jas</legend>
                            <label>Lebar dada kamu
                                <span class="size-input"><input type="number" name="lebar_dada" inputmode="decimal" min="60" max="160" step="0.5" placeholder="100" required><span>cm</span></span>
                                <small>Ukur melingkar di bagian dada paling lebar, lewat bawah ketiak.</small>
                            </label>
                            <label>Panjang badan kamu
                                <span class="size-input"><input type="number" name="panjang_badan" inputmode="decimal" min="40" max="110" step="0.5" placeholder="71" required><span>cm</span></span>
                                <small>Dari pangkal leher belakang sampai batas bawah jas yang diinginkan.</small>
                            </label>
                        </fieldset>

                        <fieldset class="size-fields" data-size-mode="badan" hidden disabled>
                            <legend class="sr-only">Ukuran badan</legend>
                            <label>Berat badan kamu
                                <span class="size-input"><input type="number" name="berat_badan" inputmode="decimal" min="30" max="200" step="1" placeholder="65" required><span>kg</span></span>
                            </label>
                            <label>Tinggi badan kamu
                                <span class="size-input"><input type="number" name="tinggi_badan" inputmode="decimal" min="130" max="220" step="1" placeholder="170" required><span>cm</span></span>
                            </label>
                        </fieldset>

                        <div class="size-switch is-loud" data-size-switch="dada">
                            <span>TIDAK TAHU UKURAN LEBAR DADA KAMU?</span>
                            <button type="button" data-use-mode="badan">IYA</button>
                        </div>
                        <div class="size-switch is-loud" data-size-switch="badan" hidden>
                            <span>UKURAN DARI BERAT DAN TINGGI BADAN HANYA PERKIRAAN.</span>
                            <button type="button" data-use-mode="dada">SAYA TAHU LEBAR DADA</button>
                        </div>

                        <p class="size-error" data-size-error role="alert" hidden></p>
                        <button type="submit" class="button button-navy size-submit">Tampilkan jas yang pas</button>
                    </form>

                    {{-- Langkah 2: pilihan sesuai ukuran --}}
                    <div class="result-step" data-result-step hidden>
                        <h2>Pilih jas &amp; bawahan kamu</h2>
                        <div class="size-badge">
                            <span data-size-label></span>
                            <button type="button" data-change-size>Ubah ukuran</button>
                        </div>
                        <p class="studio-demo" data-result-note role="note" hidden></p>
                        <div class="studio-tabs" role="tablist" aria-label="Kategori pakaian">
                            <button type="button" role="tab" id="tab-jas" aria-controls="panel-jas" data-tab="jas" class="is-active" aria-selected="true">Jas <span>0</span></button>
                            <button type="button" role="tab" id="tab-celana" aria-controls="panel-celana" data-tab="celana" aria-selected="false" tabindex="-1">Celana <span>0</span></button>
                        </div>
                        <div class="studio-options" role="tabpanel" id="panel-jas" aria-labelledby="tab-jas" data-panel="jas"></div>
                        <div class="studio-options" role="tabpanel" id="panel-celana" aria-labelledby="tab-celana" data-panel="celana" hidden></div>
                        <div class="studio-summary">
                            <h2>Padanan Anda</h2>
                            <div data-summary></div>
                            <a class="button button-navy studio-cta" data-whatsapp data-number="{{ $whatsAppNumber }}" href="https://wa.me/{{ $whatsAppNumber }}" target="_blank" rel="noreferrer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20l.9-4.7A8.5 8.5 0 1 1 20.5 11.7Z"/></svg>
                                Tanya ketersediaan via WhatsApp
                            </a>
                        </div>
                        <button type="button" class="button button-outline gallery-open" data-open-gallery>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="15.5" cy="9" r="1.5"/></svg>
                            Lihat foto &amp; video pilihanmu
                        </button>
                    </div>
                </div>

                <dialog class="media-gallery" data-gallery aria-labelledby="gallery-title">
                    <div class="gallery-head">
                        <div>
                            <h2 id="gallery-title">Foto &amp; video pilihanmu</h2>
                            <p class="gallery-caption" data-gallery-caption></p>
                        </div>
                        <button type="button" class="gallery-close" data-gallery-close aria-label="Tutup galeri">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                    <div class="gallery-filter" data-gallery-filter role="group" aria-label="Tampilkan media dari"></div>
                    <div class="gallery-stage">
                        <button type="button" class="gallery-nav is-prev" data-gallery-prev aria-label="Sebelumnya">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                        </button>
                        <div class="gallery-media" data-gallery-media aria-live="polite"></div>
                        <button type="button" class="gallery-nav is-next" data-gallery-next aria-label="Berikutnya">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                        </button>
                    </div>
                    <div class="gallery-thumbs" data-gallery-thumbs></div>
                </dialog>

                <div class="hero-stage" data-stage data-model="{{ asset('models/karakter-pria-m.glb') }}" aria-label="Model 3D JasKita">
                    <canvas aria-hidden="true"></canvas>
                    <p class="hero-stage-loading" aria-hidden="true">Menyiapkan model 3D…</p>
                    <noscript><style>.hero-stage .hero-stage-fallback{display:block}.hero-stage canvas,.hero-stage-loading,.model-tap-hint{display:none}</style></noscript>
                    <img class="hero-stage-fallback suit-illustration" src="{{ asset('images/jaskita-hero-character.png') }}" alt="Ilustrasi pria mengenakan jas dan memberi acungan jempol" width="618" height="650">
                    <button type="button" class="model-tap-hint" data-model-hint>
                        <span class="model-tap-rings" aria-hidden="true"><i></i><i></i></span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11V5.5a1.5 1.5 0 0 1 3 0V10m0-1.5a1.5 1.5 0 0 1 3 0V11m0-1a1.5 1.5 0 0 1 3 0v4.5a6.5 6.5 0 0 1-6.5 6.5h-.6a5 5 0 0 1-3.9-1.9L4.6 15a1.6 1.6 0 0 1 2.4-2.1L9 15"/></svg>
                        <span data-model-hint-text>Klik aku, cari jas kamu!</span>
                    </button>
                    <p class="studio-hint">Klik model untuk cari jas · seret untuk memutar</p>
                </div>
            </div>
        </section>

        <section class="gallery-section" id="galeri">
            <div class="landing-container">
                <div class="section-heading gallery-heading">
                    <div>
                        <p class="eyebrow">#MomenJasKita</p>
                        <h2>Cerita dari Instagram</h2>
                        <p>Intip momen dan inspirasi gaya dari pelanggan JasKita.</p>
                    </div>
                    <a class="instagram-link" href="{{ $instagramUrl }}" target="_blank" rel="noreferrer">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" class="icon-fill"/></svg>
                        @sewajasmedanjohor
                        <svg class="arrow-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>
                @if ($posts !== [])
                    <div class="instagram-posts">
                        @foreach ($posts as $post)
                            <a class="instagram-post" href="{{ $post['post_url'] }}" target="_blank" rel="noreferrer" aria-label="Lihat postingan Instagram JasKita{{ $post['caption'] !== '' ? ': '.\Illuminate\Support\Str::limit($post['caption'], 90) : '' }}">
                                <img src="{{ $post['image_url'] }}" alt="{{ $post['caption'] !== '' ? $post['caption'] : 'Foto pelanggan JasKita dari Instagram' }}" loading="lazy">
                                <span class="instagram-post-overlay" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" class="icon-fill"/></svg>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="instagram-empty">
                        <div class="instagram-badge">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" class="icon-fill"/></svg>
                        </div>
                        <h3>{{ $status === 'not_configured' ? 'Hubungkan Instagram JasKita' : ($status === 'empty' ? 'Belum ada postingan yang bisa ditampilkan' : 'Feed Instagram belum tersedia') }}</h3>
                        <p>{{ $status === 'not_configured' ? 'Foto postingan terbaru akan tampil di sini setelah koneksi resmi Instagram diaktifkan.' : ($status === 'empty' ? 'Akun Instagram sudah terhubung, tetapi belum ada postingan foto atau video yang dapat ditampilkan.' : 'Postingan Instagram tidak dapat dimuat sekarang. Kunjungi akun kami untuk melihat foto terbaru.') }}</p>
                        <a class="button button-outline" href="{{ $instagramUrl }}" target="_blank" rel="noreferrer">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" class="icon-fill"/></svg>
                            Buka @sewajasmedanjohor
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        <section class="location-section" id="lokasi">
            <div class="landing-container location-inner">
                <div class="location-copy">
                    <p class="eyebrow">Kami menunggu kunjunganmu</p>
                    <h2>Temukan JasKita</h2>
                    <p class="location-description">Kunjungi toko kami di Medan Johor untuk bertanya tentang pilihan jas dan penyewaan.</p>
                    <div class="address-card">
                        <span class="address-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></svg></span>
                        <div><strong>Sewa Jas Medan Johor</strong><span>Medan, Sumatera Utara</span></div>
                    </div>
                    <a class="button button-gold directions-button" href="{{ $mapsUrl }}" target="_blank" rel="noreferrer">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></svg>
                        Petunjuk arah
                        <svg class="arrow-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>
                <div class="map-frame">
                    <iframe title="Lokasi Sewa Jas Medan Johor di Google Maps" src="{{ $mapsEmbedUrl }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </section>

        <section class="contact-section" id="kontak">
            <div class="contact-card">
                <div class="contact-ring contact-ring-top"></div>
                <div class="contact-ring contact-ring-bottom"></div>
                <div class="contact-copy">
                    <p class="eyebrow">Siap untuk momen spesialmu?</p>
                    <h2>Yuk, temukan jas yang pas.</h2>
                    <p>Hubungi kami untuk bertanya tentang model, ukuran, dan ketersediaan.</p>
                    <a class="button button-champagne" href="{{ $whatsAppUrl }}" target="_blank" rel="noreferrer">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20l.9-4.7A8.5 8.5 0 1 1 20.5 11.7Z"/><path d="M8.1 7.8c.2-.4.4-.4.7-.4h.5c.2 0 .4.1.5.4l.7 1.7c.1.3.1.5-.1.7l-.5.6c-.2.2-.2.4 0 .6.6 1 1.4 1.8 2.5 2.3.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.7-.1l1.7.8c.3.1.4.3.4.5 0 .4-.2 1.3-.8 1.7-.6.4-1.3.6-2.1.4-1.1-.3-2.5-.9-3.9-2.2-1.2-1.1-2-2.5-2.2-3.5-.2-.9.1-1.8.6-2.6Z"/></svg>
                        Chat JasKita di WhatsApp
                        <svg class="arrow-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>
            </div>
        </section>

        <footer class="landing-footer">
            <div class="landing-container footer-inner">
                <p>© {{ now()->year }} JasKita Medan Johor</p>
                <nav aria-label="Tautan lainnya">
                    <a href="{{ $instagramUrl }}" target="_blank" rel="noreferrer">Instagram</a>
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noreferrer">Google Maps</a>
                    <a href="{{ route('login') }}">Masuk admin</a>
                </nav>
            </div>
        </footer>

        <a class="whatsapp-float" href="{{ $whatsAppUrl }}" target="_blank" rel="noreferrer" aria-label="Chat JasKita melalui WhatsApp">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.4L3 20l.9-4.7A8.5 8.5 0 1 1 20.5 11.7Z"/><path d="M8.1 7.8c.2-.4.4-.4.7-.4h.5c.2 0 .4.1.5.4l.7 1.7c.1.3.1.5-.1.7l-.5.6c-.2.2-.2.4 0 .6.6 1 1.4 1.8 2.5 2.3.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.7-.1l1.7.8c.3.1.4.3.4.5 0 .4-.2 1.3-.8 1.7-.6.4-1.3.6-2.1.4-1.1-.3-2.5-.9-3.9-2.2-1.2-1.1-2-2.5-2.2-3.5-.2-.9.1-1.8.6-2.6Z"/></svg>
        </a>
    </main>
</body>
</html>
