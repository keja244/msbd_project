<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keterangan Kelulusan - {{ $siswa->nama }}</title>
    <style>
        @page { margin: 20mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; line-height: 1.5; }
        .kop { border-bottom: 3px double #1d4ed8; padding-bottom: 10px; margin-bottom: 18px; text-align: center; }
        .kop-instansi { font-size: 12px; font-weight: bold; text-transform: uppercase; color: #374151; margin: 0; }
        .kop-sekolah { font-size: 17px; font-weight: bold; color: #1e3a8a; margin: 2px 0; }
        .kop-alamat { font-size: 9.5px; color: #6b7280; margin: 0; }
        .judul { text-align: center; margin: 16px 0 18px 0; }
        .judul h2 { font-size: 14px; text-decoration: underline; margin: 0 0 3px 0; color: #1e3a8a; }
        .judul p { font-size: 10px; margin: 0; color: #4b5563; }
        .tabel-data { width: 100%; border-collapse: collapse; margin: 14px 0 18px 0; }
        .tabel-data td { padding: 6px 8px; vertical-align: top; border-bottom: 1px solid #e5e7eb; }
        .tabel-data td.label { width: 170px; font-weight: bold; color: #374151; }
        .box-lulus { background-color: #eff6ff; border: 2px solid #2563eb; border-radius: 6px; padding: 12px; text-align: center; margin: 16px 0; }
        .box-lulus strong { font-size: 14px; color: #1d4ed8; letter-spacing: 0.5px; }
        .ttd { margin-top: 34px; width: 240px; margin-left: auto; text-align: left; }
        .ttd-space { height: 55px; }
    </style>
</head>
<body>
    <div class="kop">
        <p class="kop-instansi">Pemerintah Provinsi Sumatera Utara &bull; Dinas Pendidikan</p>
        <p class="kop-sekolah">SMA NEGERI 2 MEDAN</p>
        <p class="kop-alamat">Jl. Karangsari No. 435, Polonia, Kota Medan, Sumatera Utara</p>
    </div>

    <div class="judul">
        <h2>SURAT KETERANGAN KELULUSAN</h2>
        @if($siswa->nomor_surat)
            <p>Nomor: {{ $siswa->nomor_surat }}</p>
        @endif
    </div>

    <p>
        Kepala SMA Negeri 2 Medan menerangkan bahwa peserta didik berikut ini:
    </p>

    <table class="tabel-data">
        <tr>
            <td class="label">Nama Lengkap</td>
            <td>: <strong>{{ $siswa->nama }}</strong></td>
        </tr>
        <tr>
            <td class="label">NISN</td>
            <td>: {{ $siswa->nisn }}</td>
        </tr>
        @if($siswa->kelas_jurusan)
        <tr>
            <td class="label">Kelas / Jurusan</td>
            <td>: {{ $siswa->kelas_jurusan }}</td>
        </tr>
        @endif
        @if($siswa->keterangan)
        <tr>
            <td class="label">Keterangan</td>
            <td>: {{ $siswa->keterangan }}</td>
        </tr>
        @endif
    </table>

    <div class="box-lulus">
        <strong>DINYATAKAN: LULUS</strong>
    </div>

    <p>
        Demikian surat keterangan ini diterbitkan secara resmi melalui Portal SMA Negeri 2 Medan untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <div class="ttd">
        <div>Medan, {{ $tanggalCetak }}</div>
        <div>Kepala SMA Negeri 2 Medan,</div>
        <div class="ttd-space"></div>
        <div><strong>Drs. Marsito, M.Si</strong></div>
    </div>
</body>
</html>
