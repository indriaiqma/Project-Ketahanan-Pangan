/* =========================================================================
   Peta interaktif 3D kecamatan Malang Selatan (landing page)
   - Pewarnaan (choropleth) menurut indikator yang dipilih
   - Label HTML yang mengikuti titik jangkar di peta 3D
   - Tooltip saat kursor di atas kecamatan
   - Klik / Enter -> kecamatan terangkat + panel data kecamatan
   Data dari <script id="peta-data"> (lihat partials/peta-wilayah.blade.php).
   ========================================================================= */

// Gradasi hijau zamrud -> mint: makin terang = nilai makin tinggi (tampil di panggung gelap)
const WARNA = ['#1f6e52', '#24875f', '#2fa572', '#52c78f', '#a7f3c9'];
const KOSONG = 'url(#peta-kosong)';
const nf = (n, dec = 0) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(n);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

export function initPeta() {
    const akar = document.querySelector('[data-peta]');
    const sumber = document.getElementById('peta-data');
    if (!akar || !sumber) return;

    const data = JSON.parse(sumber.textContent);
    const kec = new Map(data.kecamatan.map((k) => [String(k.id), k]));
    const panggung = akar.querySelector('[data-peta-panggung]');
    const panel = akar.querySelector('[data-peta-panel]');
    const awalPanel = panel.innerHTML;
    const tooltip = akar.querySelector('[data-peta-tooltip]');
    const legenda = akar.querySelector('[data-peta-legenda]');
    const pilihIndikator = document.querySelector('[data-peta-indikator]');
    const paths = [...akar.querySelectorAll('.peta-kec')];
    const pil = new Map([...akar.querySelectorAll('[data-pil]')].map((el) => [el.dataset.pil, el]));
    const jangkar = new Map([...akar.querySelectorAll('[data-jangkar]')].map((el) => [el.dataset.jangkar, el]));
    const angkatPaths = [...akar.querySelectorAll('.peta-angkat path')];
    const angkatIsi = akar.querySelector('.angkat-isi');
    const pathDari = (id) => paths.find((p) => p.dataset.id === String(id));

    let indikator = pilihIndikator?.value ?? null;
    let aktif = null;

    const nilaiIndikator = (k) => k.rekap.find((r) => r.modul === indikator) ?? null;

    // ---- Pewarnaan: 5 kelas kuantil dari nilai yang tersedia ----
    function warnai() {
        const nilai = data.kecamatan.map((k) => nilaiIndikator(k)?.nilai).filter((v) => v !== undefined && v !== null).sort((a, b) => a - b);
        // Batas atas tiap kelas = kuantil ke-(i+1)/5 dari nilai yang terurut
        const batas = nilai.length ? WARNA.map((_, i) => nilai[Math.ceil(((i + 1) / WARNA.length) * nilai.length) - 1]) : [];
        const kelas = (v) => {
            const i = batas.findIndex((b) => v <= b);
            return i === -1 ? WARNA.length - 1 : i;
        };

        paths.forEach((p) => {
            const r = nilaiIndikator(kec.get(p.dataset.id));
            p.style.fill = r ? WARNA[kelas(r.nilai)] : KOSONG;
        });
        if (aktif) angkatIsi.style.fill = pathDari(aktif).style.fill;

        // Legenda: rentang tiap kelas tanpa tumpang tindih
        const info = data.indikator.find((x) => x.modul === indikator);
        if (!info || !nilai.length) { legenda.innerHTML = ''; return; }
        const desimal = nilai.some((v) => v % 1 !== 0) ? 1 : 0;
        const rentang = [];
        let atasSebelum = -Infinity;
        batas.forEach((b, i) => {
            if (b <= atasSebelum) return;
            const bawah = nilai.find((v) => v > atasSebelum);
            rentang.push({ warna: WARNA[i], teks: bawah === b ? nf(b, desimal) : `${nf(bawah, desimal)} – ${nf(b, desimal)}` });
            atasSebelum = b;
        });
        legenda.innerHTML = `
            <div class="lg-judul"><b>${esc(info.label)}</b><small>${esc(info.nama)}${info.satuan ? ` · ${esc(info.satuan)}` : ''}</small></div>
            <ul>${rentang.map((r) => `<li><i style="background:${r.warna}"></i>${r.teks}</li>`).join('')}
                <li><i class="kosong"></i>Belum ada data</li></ul>`;
    }

    // ---- Label HTML mengikuti titik jangkar pada peta yang dimiringkan ----
    function posisikanLabel() {
        const dasar = panggung.getBoundingClientRect();
        const kotak = [];
        jangkar.forEach((titik, id) => {
            const r = titik.getBoundingClientRect();
            const el = pil.get(id);
            if (!el) return;
            const x = r.left + r.width / 2 - dasar.left;
            const y = r.top + r.height / 2 - dasar.top;
            el.style.left = `${x}px`;
            el.style.top = `${y}px`;
            const w = el.offsetWidth, h = el.offsetHeight;
            kotak.push({ el, x, y, w, h, naik: 0 });
        });

        // Hindari label bertumpuk: label yang lebih tinggi dinaikkan, garis penunjuk memanjang
        const JARAK = 6;
        kotak.sort((a, b) => b.y - a.y);   // dari bawah ke atas
        const atas = (k) => k.y - 16 - k.naik - k.h;
        kotak.forEach((k, i) => {
            for (let ulang = 0; ulang < 6; ulang++) {
                const tabrak = kotak.slice(0, i).find((o) =>
                    Math.abs(o.x - k.x) < (o.w + k.w) / 2 + JARAK
                    && atas(k) < atas(o) + o.h + JARAK && atas(o) < atas(k) + k.h + JARAK);
                if (!tabrak) break;
                k.naik = Math.max(k.naik, k.y - 16 - (atas(tabrak) - JARAK));
            }
            k.el.style.setProperty('--naik', `${Math.round(k.naik)}px`);
        });
    }

    // ---- Tooltip & sorotan (ringan) ----
    // Isi tooltip dibangun ulang hanya saat kecamatan berganti; saat kursor bergerak
    // hanya posisi yang diperbarui (transform, sekali per frame) tanpa membaca tata letak.
    const sorotPath = akar.querySelector('.peta-hover path');
    let hoverId = null, ukuranTip = { w: 0, h: 0 }, kotakPanggung = null, posisiTertunda = null;

    function isiTooltip(id) {
        const k = kec.get(String(id));
        const r = nilaiIndikator(k);
        tooltip.innerHTML = `<b>${esc(k.nama)}</b>${r ? `<span>${esc(r.label)}: <strong>${esc(r.tampil)}</strong> ${esc(r.satuan)}</span><small>${esc(r.periode)}</small>` : '<span>Belum ada data indikator ini</span>'}`;
        tooltip.hidden = false;
        ukuranTip = { w: tooltip.offsetWidth, h: tooltip.offsetHeight };
    }

    function geserTooltip(x, y) {
        posisiTertunda = [x, y];
        if (geserTooltip.antre) return;
        geserTooltip.antre = requestAnimationFrame(() => {
            geserTooltip.antre = 0;
            if (!posisiTertunda || !kotakPanggung) return;
            const [px, py] = posisiTertunda;
            const kiri = Math.min(Math.max(8, px - ukuranTip.w / 2), kotakPanggung.width - ukuranTip.w - 8);
            const atas = Math.max(8, py - ukuranTip.h - 18);
            tooltip.style.transform = `translate3d(${Math.round(kiri)}px, ${Math.round(atas)}px, 0)`;
        });
    }

    function hover(id, e) {
        if (!kotakPanggung) kotakPanggung = panggung.getBoundingClientRect();
        if (id !== hoverId) {
            if (hoverId) pil.get(hoverId)?.classList.remove('sorot');
            hoverId = id;
            if (!id) { tooltip.hidden = true; sorotPath.setAttribute('d', ''); return; }
            sorotPath.setAttribute('d', id === aktif ? '' : pathDari(id).getAttribute('d'));
            pil.get(id)?.classList.add('sorot');
            isiTooltip(id);
        }
        if (!id) return;
        if (e && 'clientX' in e) geserTooltip(e.clientX - kotakPanggung.left, e.clientY - kotakPanggung.top);
        else {
            const b = jangkar.get(id).getBoundingClientRect();
            geserTooltip(b.left - kotakPanggung.left, b.top - kotakPanggung.top - 30);
        }
    }
    const lepas = () => hover(null);

    // ---- Panel data kecamatan ----
    function renderPanel(k) {
        const pr = k.profil;
        const tile = (judul, nilai, satuan, dec = 0) => `<div><small>${judul}</small><b>${nilai === null || nilai === undefined ? '–' : nf(nilai, nilai % 1 ? dec : 0)}</b><span>${satuan}</span></div>`;

        const perBidang = new Map();
        k.rekap.forEach((r) => {
            if (!perBidang.has(r.bidang_nama)) perBidang.set(r.bidang_nama, []);
            perBidang.get(r.bidang_nama).push(r);
        });

        const daftarIndikator = [...perBidang].map(([bidang, isi]) => `
            <div class="pp-grup">
                <h4>${esc(bidang)}</h4>
                <ul>${isi.map((r) => `
                    <li><a href="${esc(r.href)}" class="${r.modul === indikator ? 'sorot' : ''}">
                        <span class="pp-ico"><i class="bi bi-${esc(r.icon)}"></i></span>
                        <span class="pp-teks"><b>${esc(r.nama)}</b><small>${esc(r.label)} · ${esc(r.periode)}</small></span>
                        <span class="pp-nilai">${esc(r.tampil)}<small>${esc(r.satuan)}</small></span>
                    </a></li>`).join('')}
                </ul>
            </div>`).join('');

        const daftarRincian = k.daftar.length ? `
            <div class="pp-grup">
                <h4>Data rincian di kecamatan ini</h4>
                <div class="pp-chip">${k.daftar.map((d) => `<a href="${esc(d.href)}"><i class="bi bi-${esc(d.icon)}"></i> ${esc(d.nama)} <b>${nf(d.jumlah)}</b></a>`).join('')}</div>
            </div>` : '';

        panel.innerHTML = `
            <div class="pp-kepala">
                <div>
                    <span class="pp-kicker">Kecamatan · ${esc(k.kode)}</span>
                    <h3>${esc(k.nama)}</h3>
                </div>
                <button type="button" class="pp-tutup" data-tutup aria-label="Tutup data kecamatan"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="pp-profil">
                ${tile('Penduduk', pr.penduduk, 'jiwa')}
                ${tile('Desa/Kel.', pr.desa, 'wilayah')}
                ${tile('Luas', pr.luas, 'km²', 1)}
                ${tile('Kepadatan', pr.kepadatan, 'jiwa/km²')}
            </div>
            ${k.rekap.length || k.daftar.length
                ? `<div class="pp-isi">${daftarIndikator}${daftarRincian}</div>`
                : '<div class="pp-kosong"><i class="bi bi-clipboard-data"></i><p>Belum ada data yang diinput untuk kecamatan ini.</p></div>'}
        `;
    }

    function pilih(id, { gulir = false } = {}) {
        const k = kec.get(String(id));
        if (!k) return;
        aktif = String(id);
        const p = pathDari(aktif);
        sorotPath.setAttribute('d', '');
        pil.forEach((el, kunci) => el.classList.toggle('aktif', kunci === aktif));
        // Bentuk kecamatan terpilih disalin ke lapisan "terangkat"
        angkatPaths.forEach((a) => a.setAttribute('d', p.getAttribute('d')));
        angkatIsi.style.fill = p.style.fill;
        akar.classList.add('ada-pilihan');
        renderPanel(k);
        if (gulir && window.matchMedia('(max-width: 900px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function tutup() {
        aktif = null;
        akar.classList.remove('ada-pilihan');
        pil.forEach((el) => el.classList.remove('aktif'));
        angkatPaths.forEach((a) => a.setAttribute('d', ''));
        panel.innerHTML = awalPanel;
    }

    // ---- Event ----
    const svgPeta = akar.querySelector('.peta-svg');
    const idDari = (t) => { const el = t?.closest?.('[data-hit], .peta-kec'); return el ? (el.dataset.hit ?? el.dataset.id) : null; };

    // Deteksi kursor manual: peta 3D tidak menerima event kursor (hit-test 3D di
    // browser mahal). Posisi kursor di panggung datar dipetakan ke koordinat peta
    // dengan homografi dari 4 sudut peta, lalu dicek dengan isPointInPath.
    const sudut = [...akar.querySelectorAll('.peta-sudut')];
    const [vbX, vbY, vbW, vbH] = svgPeta.getAttribute('viewBox').split(/\s+/).map(Number);
    const bentukHit = [...akar.querySelectorAll('[data-hit]')].map((el) => ({ id: el.dataset.hit, p: new Path2D(el.getAttribute('d')) }));
    const ctxHit = document.createElement('canvas').getContext('2d');
    let H = null;   // matriks layar(panggung) -> peta

    function hitungHomografi() {
        const dasar = panggung.getBoundingClientRect();
        const src = sudut.map((c) => { const r = c.getBoundingClientRect(); return [r.left + r.width / 2 - dasar.left, r.top + r.height / 2 - dasar.top]; });
        const dst = [[vbX, vbY], [vbX + vbW, vbY], [vbX + vbW, vbY + vbH], [vbX, vbY + vbH]];
        // Selesaikan 8 persamaan linear untuk h0..h7 (h8 = 1)
        const A = [], bb = [];
        src.forEach(([x, y], i) => {
            const [u, v] = dst[i];
            A.push([x, y, 1, 0, 0, 0, -u * x, -u * y]); bb.push(u);
            A.push([0, 0, 0, x, y, 1, -v * x, -v * y]); bb.push(v);
        });
        for (let c = 0; c < 8; c++) {
            let m = c;
            for (let r2 = c + 1; r2 < 8; r2++) if (Math.abs(A[r2][c]) > Math.abs(A[m][c])) m = r2;
            [A[c], A[m]] = [A[m], A[c]]; [bb[c], bb[m]] = [bb[m], bb[c]];
            if (Math.abs(A[c][c]) < 1e-9) { H = null; return; }
            for (let r2 = 0; r2 < 8; r2++) {
                if (r2 === c) continue;
                const f = A[r2][c] / A[c][c];
                for (let k = c; k < 8; k++) A[r2][k] -= f * A[c][k];
                bb[r2] -= f * bb[c];
            }
        }
        H = bb.map((v, i) => v / A[i][i]);
    }

    function idDiTitik(x, y) {
        if (!H) return null;
        const w = H[6] * x + H[7] * y + 1;
        const u = (H[0] * x + H[1] * y + H[2]) / w;
        const v = (H[3] * x + H[4] * y + H[5]) / w;
        if (u < vbX || v < vbY || u > vbX + vbW || v > vbY + vbH) return null;
        return bentukHit.find((b) => ctxHit.isPointInPath(b.p, u, v, 'evenodd'))?.id ?? null;
    }

    let antreGerak = 0, gerakTerakhir = null;
    // Hitung ulang matriks setiap kursor masuk: posisi peta bisa berubah (animasi miring, ukuran layar)
    panggung.addEventListener('pointerenter', () => { hitungHomografi(); kotakPanggung = null; }, { passive: true });
    panggung.addEventListener('pointermove', (e) => {
        if (e.target.closest('[data-pil]')) return;   // label menangani dirinya sendiri
        gerakTerakhir = e;
        if (antreGerak) return;
        antreGerak = requestAnimationFrame(() => {
            antreGerak = 0;
            const ev = gerakTerakhir;
            if (!kotakPanggung) kotakPanggung = panggung.getBoundingClientRect();
            const id = idDiTitik(ev.clientX - kotakPanggung.left, ev.clientY - kotakPanggung.top);
            panggung.style.cursor = id ? 'pointer' : '';
            hover(id, ev);
        });
    }, { passive: true });
    panggung.addEventListener('pointerleave', () => { kotakPanggung = null; panggung.style.cursor = ''; lepas(); }, { passive: true });
    panggung.addEventListener('click', (e) => {
        if (e.target.closest('[data-pil]')) return;
        hitungHomografi();
        const d = panggung.getBoundingClientRect();
        const id = idDiTitik(e.clientX - d.left, e.clientY - d.top);
        if (id) pilih(id, { gulir: true });
    });
    svgPeta.addEventListener('focusin', (e) => hover(idDari(e.target)));
    svgPeta.addEventListener('focusout', lepas);
    svgPeta.addEventListener('keydown', (e) => {
        const id = idDari(e.target);
        if (id && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pilih(id, { gulir: true }); }
        if (e.key === 'Escape') tutup();
    });
    // Saat halaman digulir, tooltip disembunyikan (posisi peta berubah)
    window.addEventListener('scroll', () => { kotakPanggung = null; if (hoverId) lepas(); }, { passive: true });

    pil.forEach((el, id) => {
        el.addEventListener('click', () => pilih(id, { gulir: true }));
        el.addEventListener('pointerenter', (e) => hover(id, e), { passive: true });
        el.addEventListener('pointerleave', lepas, { passive: true });
    });

    panel.addEventListener('click', (e) => {
        const tombol = e.target.closest('[data-pilih]');
        if (tombol) pilih(tombol.dataset.pilih);
        if (e.target.closest('[data-tutup]')) tutup();
    });

    pilihIndikator?.addEventListener('change', () => {
        indikator = pilihIndikator.value;
        warnai();
        if (aktif) renderPanel(kec.get(aktif));
    });

    // Label diposisikan ulang saat ukuran berubah atau animasi kemiringan selesai
    const tataUlang = () => { posisikanLabel(); hitungHomografi(); kotakPanggung = null; };
    new ResizeObserver(tataUlang).observe(panggung);
    akar.querySelector('[data-peta-3d]').addEventListener('transitionend', tataUlang);
    document.fonts?.ready.then(tataUlang);
    window.addEventListener('load', tataUlang);

    warnai();
    tataUlang();
    panggung.classList.add('siap');
}
