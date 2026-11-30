/* =========================================================================
   Peta interaktif kecamatan Malang Selatan (landing page)
   - Pewarnaan (choropleth) menurut indikator yang dipilih
   - Tooltip saat kursor di atas kecamatan
   - Klik / Enter pada kecamatan -> panel data kecamatan tersebut
   Data dari <script id="peta-data"> (lihat partials/peta-wilayah.blade.php).
   ========================================================================= */

const WARNA = ['#b7d3a8', '#86bf8c', '#56a576', '#33885f', '#1a6447'];
const KOSONG = 'url(#peta-kosong)';
const nf = (n, dec = 0) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(n);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

export function initPeta() {
    const akar = document.querySelector('[data-peta]');
    const sumber = document.getElementById('peta-data');
    if (!akar || !sumber) return;

    const data = JSON.parse(sumber.textContent);
    const kec = new Map(data.kecamatan.map((k) => [String(k.id), k]));
    const panel = akar.querySelector('[data-peta-panel]');
    const awalPanel = panel.innerHTML;
    const tooltip = akar.querySelector('[data-peta-tooltip]');
    const legenda = akar.querySelector('[data-peta-legenda]');
    const pilihIndikator = document.querySelector('[data-peta-indikator]');
    const paths = [...akar.querySelectorAll('.peta-kec')];
    const pin = (id) => akar.querySelector(`.peta-pin[data-label="${id}"]`);
    const sorot = akar.querySelector('.peta-sorot');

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
            const k = kec.get(p.dataset.id);
            const r = nilaiIndikator(k);
            const i = r ? kelas(r.nilai) : null;
            p.style.fill = i === null ? KOSONG : WARNA[i];
        });

        // Legenda
        const info = data.indikator.find((x) => x.modul === indikator);
        if (!info || !nilai.length) { legenda.innerHTML = ''; return; }
        const desimal = nilai.some((v) => v % 1 !== 0) ? 1 : 0;
        // Rentang tiap kelas tanpa tumpang tindih: batas bawah = nilai pertama di atas kelas sebelumnya
        const rentang = [];
        let atasSebelum = -Infinity;
        batas.forEach((b, i) => {
            if (b <= atasSebelum) return;
            const bawah = nilai.find((v) => v > atasSebelum);
            rentang.push({ warna: WARNA[i], teks: bawah === b ? nf(b, desimal) : `${nf(bawah, desimal)} – ${nf(b, desimal)}` });
            atasSebelum = b;
        });
        legenda.innerHTML = `
            <b>${esc(info.label)}</b><small>${esc(info.nama)}${info.satuan ? ` · ${esc(info.satuan)}` : ''}</small>
            <ul>${rentang.map((r) => `<li><i style="background:${r.warna}"></i>${r.teks}</li>`).join('')}
                <li><i class="kosong"></i>Belum ada data</li></ul>`;
    }

    // ---- Tooltip ----
    function tampilTooltip(p, e) {
        const k = kec.get(p.dataset.id);
        const r = nilaiIndikator(k);
        tooltip.innerHTML = `<b>${esc(k.nama)}</b>${r ? `<span>${esc(r.label)}: <strong>${esc(r.tampil)}</strong> ${esc(r.satuan)}</span><small>${esc(r.periode)}</small>` : '<span>Belum ada data indikator ini</span>'}`;
        tooltip.hidden = false;
        const kotak = akar.querySelector('.peta-kanvas').getBoundingClientRect();
        let x, y;
        if (e && 'clientX' in e) { x = e.clientX - kotak.left; y = e.clientY - kotak.top; }
        else { const b = p.getBoundingClientRect(); x = b.left + b.width / 2 - kotak.left; y = b.top + b.height / 2 - kotak.top; }
        const lebar = tooltip.offsetWidth;
        tooltip.style.left = `${Math.min(Math.max(8, x - lebar / 2), kotak.width - lebar - 8)}px`;
        tooltip.style.top = `${Math.max(8, y - tooltip.offsetHeight - 16)}px`;
    }

    // ---- Panel data kecamatan ----
    function renderPanel(k) {
        const pr = k.profil;
        const tile = (judul, nilai, satuan, dec = 0) => `<div><small>${judul}</small><b>${nilai === null || nilai === undefined ? '–' : nf(nilai, nilai % 1 ? dec : 0)}</b><span>${satuan}</span></div>`;

        // Kelompokkan indikator per bidang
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

    function aturPil() {
        akar.querySelectorAll('.pin-pil').forEach((g) => {
            const teks = g.querySelector('.pil-teks');
            const lebarTeks = teks.getComputedTextLength();
            const total = 14 + 9 + 8 + lebarTeks + 16;
            const kiri = -total / 2;
            g.querySelector('.pil-bg').setAttribute('x', kiri);
            g.querySelector('.pil-bg').setAttribute('width', total);
            g.querySelector('.pil-dot').setAttribute('cx', kiri + 14 + 4.5);
            teks.setAttribute('x', kiri + 14 + 9 + 8);
        });
    }

    function pilih(id, { gulir = false } = {}) {
        const k = kec.get(String(id));
        if (!k) return;
        aktif = String(id);
        akar.querySelectorAll('.peta-pin').forEach((g) => g.classList.toggle('aktif', g.dataset.label === aktif));
        sorot.setAttribute('d', paths.find((x) => x.dataset.id === aktif)?.getAttribute('d') ?? '');
        pin(aktif)?.parentNode.appendChild(pin(aktif));   // label terpilih di atas label lain
        paths.forEach((p) => p.classList.toggle('aktif', p.dataset.id === aktif));
        akar.classList.add('ada-pilihan');
        // Kecamatan terpilih digambar paling atas agar garis tepinya tidak tertutup
        const p = paths.find((x) => x.dataset.id === aktif);
        p?.parentNode.appendChild(p);
        renderPanel(k);
        if (gulir && window.matchMedia('(max-width: 900px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function tutup() {
        aktif = null;
        akar.classList.remove('ada-pilihan');
        paths.forEach((p) => p.classList.remove('aktif'));
        panel.innerHTML = awalPanel;
        akar.querySelectorAll('.peta-pin').forEach((g) => g.classList.remove('aktif'));
        sorot.setAttribute('d', '');
    }

    // ---- Event ----
    paths.forEach((p) => {
        p.addEventListener('pointermove', (e) => tampilTooltip(p, e));
        p.addEventListener('pointerleave', () => { tooltip.hidden = true; });
        p.addEventListener('focus', () => tampilTooltip(p));
        p.addEventListener('blur', () => { tooltip.hidden = true; });
        p.addEventListener('click', () => pilih(p.dataset.id, { gulir: true }));
        p.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pilih(p.dataset.id, { gulir: true }); }
            if (e.key === 'Escape') tutup();
        });
    });

    panel.addEventListener('click', (e) => {
        const tombol = e.target.closest('[data-pilih]');
        if (tombol) pilih(tombol.dataset.pilih, { gulir: false });
        if (e.target.closest('[data-tutup]')) tutup();
    });

    pilihIndikator?.addEventListener('change', () => {
        indikator = pilihIndikator.value;
        warnai();
        if (aktif) renderPanel(kec.get(aktif));
    });

    // Label kapsul juga bisa diklik untuk memilih kecamatan
    akar.querySelectorAll('.peta-pin').forEach((g) => {
        g.addEventListener('click', () => pilih(g.dataset.label, { gulir: true }));
    });

    aturPil();
    document.fonts?.ready.then(aturPil);
    warnai();
}
