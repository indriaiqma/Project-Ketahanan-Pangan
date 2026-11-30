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

            <svg viewBox="{{ $peta['viewBox'] }}" class="peta-svg" role="group" aria-label="Peta {{ $kec->count() }} kecamatan Malang Selatan">
                <defs>
                    <pattern id="peta-kosong" width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                        <rect width="10" height="10" fill="#eef2ef"/>
                        <line x1="0" y1="0" x2="0" y2="10" stroke="#d6ded9" stroke-width="4"/>
                    </pattern>
                    <filter id="peta-bayang" x="-5%" y="-5%" width="110%" height="115%">
                        <feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#0b3a26" flood-opacity=".18"/>
                    </filter>
                </defs>
                <text x="190" y="612" class="peta-laut" aria-hidden="true">Samudra Hindia</text>
                <g class="peta-area" filter="url(#peta-bayang)">
                    @foreach ($kec as $k)
                        <path d="{{ $k['path'] }}" class="peta-kec" data-id="{{ $k['id'] }}" fill-rule="evenodd"
                              tabindex="0" role="button" aria-label="Kecamatan {{ $k['nama'] }}"></path>
                    @endforeach
                </g>
                <g class="peta-label" aria-hidden="true">
                    @foreach ($kec as $k)
                        <text x="{{ $k['label'][0] }}" y="{{ $k['label'][1] }}" data-label="{{ $k['id'] }}">{{ $k['nama'] }}</text>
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
