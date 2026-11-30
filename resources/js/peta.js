/* =========================================================================
   Peta interaktif 3D kecamatan Malang Selatan (landing page)
   - Pewarnaan (choropleth) menurut indikator yang dipilih
   - Label HTML yang mengikuti titik jangkar di peta 3D
   - Tooltip saat kursor di atas kecamatan
   - Klik / Enter -> kecamatan terangkat + panel data kecamatan
   Data dari <script id="peta-data"> (lihat partials/peta-wilayah.blade.php).
   ========================================================================= */

// Gradasi hijau zamrud -> mint: makin terang = nilai makin tinggi (tampil di panggung gelap)
const WARNA = ['#1b5e4a', '#1f7a5c', '#24986f', '#3fbf8a', '#86efc0'];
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

    // ---- Tooltip ----
    function tampilTooltip(id, e) {
        const k = kec.get(String(id));
        const r = nilaiIndikator(k);
        tooltip.innerHTML = `<b>${esc(k.nama)}</b>${r ? `<span>${esc(r.label)}: <strong>${esc(r.tampil)}</strong> ${esc(r.satuan)}</span><small>${esc(r.periode)}</small>` : '<span>Belum ada data indikator ini</span>'}`;
        tooltip.hidden = false;
        const kotak = panggung.getBoundingClientRect();
        let x, y;
        if (e && 'clientX' in e) { x = e.clientX - kotak.left; y = e.clientY - kotak.top; }
        else { const b = jangkar.get(String(id)).getBoundingClientRect(); x = b.left - kotak.left; y = b.top - kotak.top - 30; }
        const lebar = tooltip.offsetWidth;
        tooltip.style.left = `${Math.min(Math.max(8, x - lebar / 2), kotak.width - lebar - 8)}px`;
        tooltip.style.top = `${Math.max(8, y - tooltip.offsetHeight - 18)}px`;
    }
    const sembunyikanTooltip = () => { tooltip.hidden = true; };

    function sorot(id, nyala) {
        pathDari(id)?.classList.toggle('sorot', nyala);
        pil.get(String(id))?.classList.toggle('sorot', nyala);
    }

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
                    <span class="kicker">Kecamatan</span>
                    <h3>${esc(k.nama)}</h3>
                    <small>Kode wilayah ${esc(k.kode)} · Kabupaten Malang</small>
                </div>
                <button type="button" class="pp-tutup" data-tutup aria-label="Tutup data kecamatan"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="pp-profil">
                ${tile('Penduduk', pr.penduduk, 'jiwa')}
                ${tile('Desa/Kelurahan', pr.desa, 'wilayah')}
                ${tile('Luas', pr.luas, 'km²', 2)}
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
        paths.forEach((x) => x.classList.toggle('aktif', x === p));
        pil.forEach((el, kunci) => el.classList.toggle('aktif', kunci === aktif));
        // Bentuk kecamatan terpilih disalin ke lapisan "terangkat"
        angkatPaths.forEach((a) => a.setAttribute('d', p.getAttribute('d')));
        angkatIsi.style.fill = p.style.fill;
        akar.classList.add('ada-pilihan');
        renderPanel(k);
        if (gulir && window.matchMedia('(max-width: 900px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function tutup() {
        aktif = null;
        akar.classList.remove('ada-pilihan');
        paths.forEach((p) => p.classList.remove('aktif'));
        pil.forEach((el) => el.classList.remove('aktif'));
        angkatPaths.forEach((a) => a.setAttribute('d', ''));
        panel.innerHTML = awalPanel;
    }

    // ---- Event ----
    paths.forEach((p) => {
        const id = p.dataset.id;
        p.addEventListener('pointermove', (e) => tampilTooltip(id, e));
        p.addEventListener('pointerenter', () => sorot(id, true));
        p.addEventListener('pointerleave', () => { sembunyikanTooltip(); sorot(id, false); });
        p.addEventListener('focus', () => { tampilTooltip(id); sorot(id, true); });
        p.addEventListener('blur', () => { sembunyikanTooltip(); sorot(id, false); });
        p.addEventListener('click', () => pilih(id, { gulir: true }));
        p.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pilih(id, { gulir: true }); }
            if (e.key === 'Escape') tutup();
        });
    });

    pil.forEach((el, id) => {
        el.addEventListener('click', () => pilih(id, { gulir: true }));
        el.addEventListener('pointerenter', (e) => { sorot(id, true); tampilTooltip(id, e); });
        el.addEventListener('pointerleave', () => { sorot(id, false); sembunyikanTooltip(); });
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
    new ResizeObserver(posisikanLabel).observe(panggung);
    akar.querySelector('[data-peta-3d]').addEventListener('transitionend', posisikanLabel);
    document.fonts?.ready.then(posisikanLabel);
    window.addEventListener('load', posisikanLabel);

    warnai();
    posisikanLabel();
    panggung.classList.add('siap');
}
