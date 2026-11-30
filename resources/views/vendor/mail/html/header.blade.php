@props(['url'])
{{-- Kepala email: logo Bakorwil III Malang (URL publik agar tampil di semua klien email) --}}
<tr>
<td class="header">
{{-- Logo tidak ditautkan: tautan ke domain *.vercel.app memperbesar peluang email masuk Spam --}}
<img src="{{ config('mail.logo_url') }}" class="logo" width="240" alt="Bakorwil III Malang · Provinsi Jawa Timur" style="width:240px;max-width:100%;height:auto;border:0;">
</td>
</tr>
