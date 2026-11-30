{{--
    Peta interaktif 3D 9 kecamatan Malang Selatan, ditampilkan di hero landing page.
    Bentuk kecamatan: resources/data/peta-malang-selatan.json (SVG, tanpa library peta).
    Data: RingkasanBidang::peta(). Interaksi & tata letak label: resources/js/peta.js.

    3D memakai CSS (perspective + rotateX) dengan sedikit lapisan dinding agar tetap
    ringan. Label berupa HTML (tetap tegak & tajam) yang mengikuti titik jangkar.
--}}
@if (! empty($peta['kecamatan']))
    @php
        $kec = collect($peta['kecamatan']);
        $totalPenduduk = $kec->sum(fn ($k) => $k['profil']['penduduk'] ?? 0);
        $totalDesa = $kec->sum(fn ($k) => $k['profil']['desa'] ?? 0);
        $totalLuas = $kec->sum(fn ($k) => $k['profil']['luas'] ?? 0);
        $viewBox = $peta['viewBox'];
        $lapisDinding = 6;   // lapisan dinding lempeng (sedikit = ringan)
        $lapisAngkat = 4;    // lapisan dinding kecamatan terangkat
    @endphp

    <div class="peta-hero" id="peta" data-peta>
      <div class="peta-kanan">
        <div class="peta-panggung" data-peta-panggung>
            <div class="peta-ruang">
                <div class="peta-3d" data-peta-3d>
                    <div class="peta-lantai" aria-hidden="true"></div>

                    {{-- Dinding lempeng: siluet yang sama ditumpuk makin dalam di sumbu Z --}}
                    @for ($i = $lapisDinding; $i >= 1; $i--)
                        <svg class="peta-lapis" viewBox="{{ $viewBox }}" style="--z: {{ -$i * 4 }}px; --gelap: {{ round($i / $lapisDinding, 2) }}" aria-hidden="true">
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
                                <stop offset="1" stop-color="#000000" stop-opacity=".14"/>
                            </linearGradient>
                            <pattern id="peta-kosong" width="9" height="9" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                                <rect width="9" height="9" fill="#2a5a47"/>
                                <line x1="0" y1="0" x2="0" y2="9" stroke="#356b55" stroke-width="3.5"/>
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
                        {{-- Deteksi kursor: bentuk sederhana & transparan (jauh lebih ringan dari batas detail) --}}
                        @php
                            [$sx, $sy, $sw, $sh] = array_map('floatval', explode(' ', $viewBox));
                        @endphp
                        <g aria-hidden="true">
                            <circle class="peta-sudut" cx="{{ $sx }}" cy="{{ $sy }}" r="1"/>
                            <circle class="peta-sudut" cx="{{ $sx + $sw }}" cy="{{ $sy }}" r="1"/>
                            <circle class="peta-sudut" cx="{{ $sx + $sw }}" cy="{{ $sy + $sh }}" r="1"/>
                            <circle class="peta-sudut" cx="{{ $sx }}" cy="{{ $sy + $sh }}" r="1"/>
                        </g>
                        <g class="peta-hit" aria-hidden="true">
                            @foreach ($kec as $k)
                                <path d="{{ $k['hit'] }}" data-hit="{{ $k['id'] }}" fill-rule="evenodd"/>
                            @endforeach
                        </g>
                        <g aria-hidden="true">
                            @foreach ($kec as $k)
                                <circle class="peta-jangkar" data-jangkar="{{ $k['id'] }}" cx="{{ $k['label'][0] }}" cy="{{ $k['label'][1] }}" r="2"/>
                            @endforeach
                        </g>
                    </svg>

                    {{-- Lapisan redup (saat ada pilihan) & sorot (saat kursor lewat): terpisah agar
                         peta tidak digambar ulang; hanya opacity/bentuk kecil yang berubah --}}
                    <svg class="peta-redup" viewBox="{{ $viewBox }}" aria-hidden="true"><use href="#peta-siluet"/></svg>
                    <svg class="peta-hover" viewBox="{{ $viewBox }}" aria-hidden="true"><path d=""/></svg>

                    {{-- Kecamatan terpilih: balok yang terangkat (bentuk diisi peta.js) --}}
                    @for ($i = 1; $i <= $lapisAngkat; $i++)
                        <svg class="peta-angkat peta-angkat-dinding" viewBox="{{ $viewBox }}" style="--z: {{ $i * 4 }}px" aria-hidden="true"><path d=""/></svg>
                    @endfor
                    <svg class="peta-angkat peta-angkat-atas" viewBox="{{ $viewBox }}" style="--z: {{ ($lapisAngkat + 1) * 4 }}px" aria-hidden="true">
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
            <span class="peta-kompas" aria-hidden="true"><i class="bi bi-caret-up-fill"></i><b>U</b></span>
        </div>
      </div>

      {{-- Kolom kiri: legenda + kartu data --}}
      <div class="peta-kiri">
        <div class="peta-kepala">
            <span class="peta-judul"><i class="bi bi-map"></i> Peta Malang Selatan</span>
            @if (count($peta['indikator']))
                <label class="peta-pilih">
                    <span class="visually-hidden">Warnai peta menurut</span>
                    <i class="bi bi-palette2" aria-hidden="true"></i>
                    <select data-peta-indikator aria-label="Warnai peta menurut indikator">
                        @foreach ($peta['indikator'] as $i)
                            <option value="{{ $i['modul'] }}">{{ $i['label'] }} · {{ $i['nama'] }}</option>
                        @endforeach
                    </select>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </label>
            @endif
        </div>

        <div class="peta-legenda" data-peta-legenda></div>

        {{-- Kartu data: ringkasan wilayah, atau data kecamatan terpilih --}}
        <div class="peta-panel" data-peta-panel aria-live="polite">
            <div class="pp-kepala">
                <div>
                    <span class="pp-kicker">Malang Selatan</span>
                    <h3>{{ $kec->count() }} kecamatan</h3>
                </div>
                <span class="pp-petunjuk"><i class="bi bi-hand-index"></i> Klik kecamatan pada peta</span>
            </div>
            <div class="pp-profil">
                <div><small>Penduduk</small><b>{{ $totalPenduduk ? angka($totalPenduduk, 0) : '–' }}</b><span>jiwa</span></div>
                <div><small>Desa/Kel.</small><b>{{ $totalDesa ? angka($totalDesa, 0) : '–' }}</b><span>wilayah</span></div>
                <div><small>Luas</small><b>{{ $totalLuas ? angka($totalLuas, 0) : '–' }}</b><span>km²</span></div>
                <div><small>Kepadatan</small><b>{{ $totalPenduduk && $totalLuas ? angka($totalPenduduk / $totalLuas, 0) : '–' }}</b><span>jiwa/km²</span></div>
            </div>
            <div class="pp-daftar-kec">
                @foreach ($kec->sortBy('nama') as $k)
                    <button type="button" data-pilih="{{ $k['id'] }}">{{ $k['nama'] }}</button>
                @endforeach
            </div>
        </div>
        <p class="peta-sumber">Batas wilayah: Kemendagri via batas-admin.geoit.dev · Data: hasil input Admin &amp; Petugas SIKP</p>
      </div>
    </div>

    @php
        // Data untuk peta.js; bentuk wilayah (path) sudah ada di SVG sehingga tidak dikirim ulang
        $petaJs = [
            'kecamatan' => $kec->map(fn ($k) => \Illuminate\Support\Arr::except($k, ['path', 'hit', 'label']))->values(),
            'indikator' => $peta['indikator'],
        ];
    @endphp
    <script type="application/json" id="peta-data">@json($petaJs)</script>
@endif
