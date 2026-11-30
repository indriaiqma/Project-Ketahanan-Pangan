{{--
    Peta interaktif 9 kecamatan Malang Selatan (landing page).
    Bentuk kecamatan: resources/data/peta-malang-selatan.json (SVG, tanpa library peta).
    Data: RingkasanBidang::peta(). Interaksi & tata letak label: resources/js/peta.js.

    Tampilan 3D memakai CSS 3D (perspective + rotateX): permukaan peta dan beberapa
    lapisan dinding ditumpuk di sumbu Z sehingga peta tampak seperti lempeng tebal.
    Kecamatan terpilih diangkat sebagai balok tersendiri. Label berupa HTML (tetap
    tegak & tajam) yang posisinya dihitung dari titik jangkar di dalam peta.
--}}
@if (! empty($peta['kecamatan']))
    @php
        $kec = collect($peta['kecamatan']);
        $totalPenduduk = $kec->sum(fn ($k) => $k['profil']['penduduk'] ?? 0);
        $totalDesa = $kec->sum(fn ($k) => $k['profil']['desa'] ?? 0);
        $totalLuas = $kec->sum(fn ($k) => $k['profil']['luas'] ?? 0);
        $viewBox = $peta['viewBox'];
        $lapisDinding = 12;   // jumlah lapisan dinding lempeng peta
        $lapisAngkat = 8;     // jumlah lapisan dinding kecamatan terangkat
    @endphp

    <div class="section-title" id="peta">
        <div>
            <span class="kicker">Peta Wilayah</span>
            <h2>Peta Malang Selatan</h2>
            <p>Pilih kecamatan pada peta untuk melihat data terbaru dari setiap bidang di wilayah tersebut.</p>
        </div>
        @if (count($peta['indikator']))
            <label class="peta-pilih">
                <span><i class="bi bi-palette2"></i> Warnai peta menurut</span>
                <select class="select" data-peta-indikator aria-label="Indikator pewarnaan peta">
                    @foreach ($peta['indikator'] as $i)
                        <option value="{{ $i['modul'] }}">{{ $i['label'] }} ({{ $i['nama'] }})</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    <section class="card peta-wrap" data-peta>
        <div class="peta-panggung" data-peta-panggung>
            <div class="peta-atas-info">
                <span class="peta-lokasi"><i class="bi bi-geo-alt-fill"></i> Kabupaten Malang · Jawa Timur</span>
                <span class="peta-kompas" aria-hidden="true"><i class="bi bi-caret-up-fill"></i><b>U</b></span>
            </div>

            <div class="peta-ruang">
                <div class="peta-3d" data-peta-3d>
                    <div class="peta-lantai" aria-hidden="true"></div>

                    {{-- Dinding lempeng: siluet yang sama ditumpuk makin dalam di sumbu Z --}}
                    @for ($i = $lapisDinding; $i >= 1; $i--)
                        <svg class="peta-lapis" viewBox="{{ $viewBox }}" style="--z: {{ -$i * 2 }}px; --gelap: {{ round($i / $lapisDinding, 2) }}" aria-hidden="true">
                            <use href="#peta-siluet"/>
                        </svg>
                    @endfor

                    {{-- Permukaan peta (interaktif) --}}
                    <svg class="peta-svg" viewBox="{{ $viewBox }}" role="group" aria-label="Peta {{ $kec->count() }} kecamatan Malang Selatan">
                        <defs>
                            <g id="peta-siluet">
                                @foreach ($kec as $k)
                                    <path d="{{ $k['path'] }}" fill-rule="evenodd"/>
                                @endforeach
                            </g>
                            <linearGradient id="peta-kilau" x1="0" y1="0" x2="0.35" y2="1">
                                <stop offset="0" stop-color="#ffffff" stop-opacity=".22"/>
                                <stop offset=".55" stop-color="#ffffff" stop-opacity="0"/>
                                <stop offset="1" stop-color="#000000" stop-opacity=".18"/>
                            </linearGradient>
                            <pattern id="peta-kosong" width="9" height="9" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                                <rect width="9" height="9" fill="#1d3a31"/>
                                <line x1="0" y1="0" x2="0" y2="9" stroke="#284b40" stroke-width="3.5"/>
                            </pattern>
                        </defs>
                        <g class="peta-area">
                            @foreach ($kec as $k)
                                <path d="{{ $k['path'] }}" class="peta-kec" data-id="{{ $k['id'] }}" fill-rule="evenodd"
                                      tabindex="0" role="button" aria-label="Kecamatan {{ $k['nama'] }}"></path>
                            @endforeach
                        </g>
                        <use href="#peta-siluet" class="peta-kilau" fill="url(#peta-kilau)" aria-hidden="true"/>
                        <use href="#peta-siluet" class="peta-batas" aria-hidden="true"/>
                        <g aria-hidden="true">
                            @foreach ($kec as $k)
                                <circle class="peta-jangkar" data-jangkar="{{ $k['id'] }}" cx="{{ $k['label'][0] }}" cy="{{ $k['label'][1] }}" r="2"/>
                            @endforeach
                        </g>
                    </svg>

                    {{-- Kecamatan terpilih: balok yang terangkat (bentuk diisi peta.js) --}}
                    @for ($i = 1; $i <= $lapisAngkat; $i++)
                        <svg class="peta-angkat peta-angkat-dinding" viewBox="{{ $viewBox }}" style="--z: {{ $i * 2 }}px" aria-hidden="true"><path d=""/></svg>
                    @endfor
                    <svg class="peta-angkat peta-angkat-atas" viewBox="{{ $viewBox }}" style="--z: {{ ($lapisAngkat + 1) * 2 }}px" aria-hidden="true">
                        <path d="" class="angkat-isi"/>
                        <path d="" class="angkat-kilau" fill="url(#peta-kilau)"/>
                        <path d="" class="angkat-garis"/>
                    </svg>
                </div>
            </div>

            {{-- Label kecamatan (HTML), diposisikan peta.js di atas titik jangkar --}}
            <div class="peta-label-lapis" aria-hidden="true">
                @foreach ($kec as $k)
                    <button type="button" class="peta-pil" data-pil="{{ $k['id'] }}" tabindex="-1">
                        <span class="pil-dot"></span>{{ $k['nama'] }}
                    </button>
                @endforeach
            </div>

            <div class="peta-tooltip" data-peta-tooltip hidden></div>
            <div class="peta-legenda" data-peta-legenda></div>
        </div>

        <aside class="peta-panel" data-peta-panel aria-live="polite">
            {{-- Tampilan awal (juga dirender ulang oleh peta.js saat panel ditutup) --}}
            <div class="pp-ringkas">
                <span class="kicker">Malang Selatan</span>
                <h3>{{ $kec->count() }} kecamatan</h3>
                <p>Klik salah satu kecamatan pada peta atau pilih dari daftar di bawah.</p>
                <div class="pp-profil">
                    <div><small>Penduduk</small><b>{{ $totalPenduduk ? angka($totalPenduduk, 0) : '–' }}</b><span>jiwa</span></div>
                    <div><small>Desa/Kelurahan</small><b>{{ $totalDesa ? angka($totalDesa, 0) : '–' }}</b><span>wilayah</span></div>
                    <div><small>Luas</small><b>{{ $totalLuas ? angka($totalLuas, 2) : '–' }}</b><span>km²</span></div>
                    <div><small>Kepadatan</small><b>{{ $totalPenduduk && $totalLuas ? angka($totalPenduduk / $totalLuas, 0) : '–' }}</b><span>jiwa/km²</span></div>
                </div>
                <ul class="pp-daftar-kec">
                    @foreach ($kec->sortBy('nama') as $k)
                        <li>
                            <button type="button" data-pilih="{{ $k['id'] }}">
                                <span><i class="bi bi-geo-alt"></i> {{ $k['nama'] }}</span>
                                <small>{{ $k['profil']['penduduk'] ? angka($k['profil']['penduduk'], 0).' jiwa' : count($k['rekap']).' indikator' }}</small>
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>

        <p class="peta-sumber"><i class="bi bi-info-circle"></i> Batas wilayah: {{ $peta['sumber'] }}. Data: hasil input Admin &amp; Petugas SIKP.</p>
    </section>

    @php
        // Data untuk peta.js; bentuk wilayah (path) sudah ada di SVG sehingga tidak dikirim ulang
        $petaJs = [
            'kecamatan' => $kec->map(fn ($k) => \Illuminate\Support\Arr::except($k, ['path', 'label']))->values(),
            'indikator' => $peta['indikator'],
        ];
    @endphp
    <script type="application/json" id="peta-data">@json($petaJs)</script>
@endif
