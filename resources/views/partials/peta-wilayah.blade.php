{{--
    Peta interaktif 9 kecamatan Malang Selatan (landing page).
    Bentuk kecamatan: resources/data/peta-malang-selatan.json (SVG, tanpa library peta).
    Data: RingkasanBidang::peta(). Interaksi: resources/js/peta.js.
--}}
@if (! empty($peta['kecamatan']))
    @php
        $kec = collect($peta['kecamatan']);
        $totalPenduduk = $kec->sum(fn ($k) => $k['profil']['penduduk'] ?? 0);
        $totalDesa = $kec->sum(fn ($k) => $k['profil']['desa'] ?? 0);
        $totalLuas = $kec->sum(fn ($k) => $k['profil']['luas'] ?? 0);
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
        <div class="peta-kanvas">
            <div class="peta-info-atas">
                <span><i class="bi bi-geo-alt-fill"></i> Kabupaten Malang, Jawa Timur</span>
                <span class="peta-kompas" aria-hidden="true"><i class="bi bi-arrow-up"></i>U</span>
            </div>

            @php
                // Ruang tambahan untuk dinding 3D & bayangan di bawah peta, serta label di atas
                [$vx, $vy, $vw, $vh] = array_map('floatval', explode(' ', $peta['viewBox']));
                $tebal = 22;   // tebal dinding 3D (satuan viewBox)
            @endphp
            <svg viewBox="{{ $vx }} {{ $vy - 40 }} {{ $vw }} {{ $vh + 40 + $tebal + 30 }}" class="peta-svg" role="group" aria-label="Peta {{ $kec->count() }} kecamatan Malang Selatan">
                <defs>
                    {{-- Bentuk dasar seluruh kecamatan, dipakai ulang untuk dinding, tekstur, dan garis --}}
                    <g id="peta-siluet">
                        @foreach ($kec as $k)
                            <path d="{{ $k['path'] }}" fill-rule="evenodd"/>
                        @endforeach
                    </g>
                    <mask id="peta-topeng" maskUnits="userSpaceOnUse"><use href="#peta-siluet" fill="#fff"/></mask>
                    <linearGradient id="peta-dinding" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#1f4d3c"/>
                        <stop offset="1" stop-color="#0a2219"/>
                    </linearGradient>
                    <pattern id="peta-kosong" width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                        <rect width="10" height="10" fill="#43574d"/>
                        <line x1="0" y1="0" x2="0" y2="10" stroke="#53695e" stroke-width="4"/>
                    </pattern>
                    {{-- Tekstur relief (kesan citra satelit) dari derau + pencahayaan --}}
                    <filter id="peta-relief" x="0" y="0" width="100%" height="100%">
                        <feTurbulence type="fractalNoise" baseFrequency=".011" numOctaves="5" seed="7" result="derau"/>
                        <feDiffuseLighting in="derau" surfaceScale="4.5" lighting-color="#ffffff" result="cahaya">
                            <feDistantLight azimuth="225" elevation="38"/>
                        </feDiffuseLighting>
                    </filter>
                    <filter id="peta-pendar" x="-10%" y="-10%" width="120%" height="120%">
                        <feGaussianBlur stdDeviation="2.6" result="kabur"/>
                        <feMerge><feMergeNode in="kabur"/><feMergeNode in="SourceGraphic"/></feMerge>
                    </filter>
                    <filter id="peta-bayang-lantai" x="-20%" y="-50%" width="140%" height="200%">
                        <feGaussianBlur stdDeviation="16"/>
                    </filter>
                </defs>

                {{-- Bayangan di "lantai" --}}
                <use href="#peta-siluet" class="peta-lantai" transform="translate(10 {{ $tebal + 18 }})" filter="url(#peta-bayang-lantai)"/>
                <text x="190" y="{{ $vh + 8 }}" class="peta-laut" aria-hidden="true">Samudra Hindia</text>

                {{-- Dinding 3D: siluet ditumpuk bergeser ke bawah --}}
                <g class="peta-ekstrusi" aria-hidden="true">
                    @for ($i = $tebal; $i >= 2; $i -= 2)
                        <use href="#peta-siluet" y="{{ $i }}" fill="url(#peta-dinding)"/>
                    @endfor
                    <use href="#peta-siluet" y="{{ $tebal }}" fill="none" class="peta-tepi-bawah"/>
                </g>

                {{-- Permukaan: warna indikator per kecamatan (diatur peta.js) --}}
                <g class="peta-area">
                    @foreach ($kec as $k)
                        <path d="{{ $k['path'] }}" class="peta-kec" data-id="{{ $k['id'] }}" fill-rule="evenodd"
                              tabindex="0" role="button" aria-label="Kecamatan {{ $k['nama'] }}"></path>
                    @endforeach
                </g>

                {{-- Tekstur relief di atas warna, lalu garis batas yang menyala --}}
                <g mask="url(#peta-topeng)" class="peta-tekstur" aria-hidden="true">
                    <rect x="{{ $vx }}" y="{{ $vy }}" width="{{ $vw }}" height="{{ $vh }}" filter="url(#peta-relief)"/>
                </g>
                <use href="#peta-siluet" class="peta-batas" filter="url(#peta-pendar)" aria-hidden="true"/>
                <path class="peta-sorot" d="" filter="url(#peta-pendar)" aria-hidden="true"/>

                {{-- Penanda & label kapsul --}}
                <g class="peta-pin-grup" aria-hidden="true">
                    @foreach ($kec as $k)
                        <g class="peta-pin" data-label="{{ $k['id'] }}" transform="translate({{ $k['label'][0] }} {{ $k['label'][1] }})">
                            <line class="pin-garis" x1="0" y1="-6" x2="0" y2="-24"/>
                            <circle class="pin-denyut" r="7"/>
                            <circle class="pin-titik" r="5"/>
                            <g class="pin-pil" transform="translate(0 -44)">
                                <rect class="pil-bg" y="-17" height="34" rx="17"/>
                                <circle class="pil-dot" r="4.5"/>
                                <text class="pil-teks" y="1">{{ \Illuminate\Support\Str::upper($k['nama']) }}</text>
                            </g>
                        </g>
                    @endforeach
                </g>
            </svg>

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
