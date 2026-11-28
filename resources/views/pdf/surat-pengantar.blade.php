<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pengantar KP {{ $surat->nomor_surat }}</title>
    <style>
        @page { margin: 1.5cm 2cm; }
        body { font-family: 'DejaVu Serif', serif; font-size: 11pt; line-height: 1.35; color: #111; }
        .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 6px; margin-bottom: 12px; }
        .kop h1 { font-size: 14pt; margin: 0; letter-spacing: .5px; }
        .kop h2 { font-size: 12pt; margin: 2px 0 0; font-weight: normal; }
        .kop p { font-size: 9pt; margin: 4px 0 0; }
        table.meta td { padding: 1px 6px 1px 0; vertical-align: top; }
        table.data { margin: 8px 0 8px 24px; }
        table.data td { padding: 2px 8px 2px 0; vertical-align: top; }
        .ttd { margin-top: 8px; width: 100%; page-break-inside: avoid; }
        .ttd td { width: 33%; vertical-align: top; font-size: 10pt; padding-right: 8px; }
        .tte { border: 1px solid #555; padding: 6px; font-size: 8.5pt; margin: 6px 0; }
        .belum { color: #888; font-style: italic; }
        p { margin: 6px 0; }
        .draft { position: fixed; top: 38%; left: 8%; font-size: 90pt; color: rgba(200, 0, 0, .12); transform: rotate(-30deg); font-weight: bold; }
    </style>
</head>
<body>
@php
    $p = $surat->pengajuan;
    $m = $p->mahasiswa;
    $tte = fn ($waktu) => $waktu ? 'Ditandatangani secara elektronik<br>'.$waktu->translatedFormat('d F Y H:i') : null;
@endphp

@if (! $resmi)
    <div class="draft">DRAFT</div>
@endif

<div class="kop">
    <h1>FAKULTAS TEKNIK</h1>
    <h2>Program Studi {{ $m->prodi }}</h2>
    <p>Sistem Pengajuan Kerja Praktik Terpadu</p>
</div>

<table class="meta">
    <tr><td>Nomor</td><td>: {{ $surat->nomor_surat ?: '(diberikan saat terbit)' }}</td></tr>
    <tr><td>Lampiran</td><td>: -</td></tr>
    <tr><td>Perihal</td><td>: <b>Permohonan Kerja Praktik</b></td></tr>
</table>

<p style="margin-top: 10px">
    Kepada Yth.<br>
    Pimpinan <b>{{ $surat->instansi->nama }}</b><br>
    @if ($surat->instansi->alamat){{ $surat->instansi->alamat }}<br>@endif
    {{ $surat->instansi->kota }}
</p>

<p>Dengan hormat,</p>
<p>Sehubungan dengan pelaksanaan mata kuliah Kerja Praktik (KP), kami mengajukan permohonan agar mahasiswa berikut dapat melaksanakan Kerja Praktik di instansi yang Bapak/Ibu pimpin:</p>

<table class="data">
    <tr><td>Nama</td><td>: <b>{{ $m->user->name }}</b></td></tr>
    <tr><td>NIM</td><td>: {{ $m->nim }}</td></tr>
    <tr><td>Program studi</td><td>: {{ $m->prodi }}</td></tr>
    <tr><td>Posisi / topik</td><td>: {{ $p->kuota->judul }}</td></tr>
    <tr><td>Waktu pelaksanaan</td><td>: {{ $p->tanggal_mulai->translatedFormat('d F Y') }} s.d. {{ $p->tanggal_selesai->translatedFormat('d F Y') }}</td></tr>
</table>

<p>Besar harapan kami Bapak/Ibu berkenan menerima mahasiswa tersebut. Balasan atas surat ini mohon disampaikan melalui mahasiswa yang bersangkutan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>

<p style="text-align: right; margin-top: 10px">{{ ($surat->terbit_at ?? now())->translatedFormat('d F Y') }}</p>

<table class="ttd">
    <tr>
        <td>
            Dosen Wali,<br>
            <div class="tte">{!! $tte($surat->ttd_dosen_wali_at) ?? '<span class="belum">Belum ditandatangani</span>' !!}</div>
            <b>{{ $m->dosenWali?->user?->name ?? '-' }}</b>
        </td>
        <td>
            Koordinator Program Studi,<br>
            <div class="tte">{!! $tte($surat->ttd_korprodi_at) ?? '<span class="belum">Belum ditandatangani</span>' !!}</div>
            <b>{{ $korprodi ?? '-' }}</b>
        </td>
        <td>
            a.n. Dekan,<br>
            <div class="tte">{!! $tte($surat->terbit_at) ?? '<span class="belum">Belum ditandatangani</span>' !!}</div>
            <b>{{ $dekanat ?? '-' }}</b>
        </td>
    </tr>
</table>
</body>
</html>
