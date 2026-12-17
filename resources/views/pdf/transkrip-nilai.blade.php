<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transkrip Nilai Rapor - {{ $siswa->nama }}</title>
    <style>
        @page {
            margin: 12mm 14mm 12mm 14mm;
            size: A4 portrait;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #111111;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }

        /* Kop Surat */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo-cell {
            width: 82px;
            vertical-align: middle;
            text-align: center;
            padding-right: 8px;
        }
        .kop-logo {
            max-width: 74px;
            max-height: 78px;
        }
        .kop-text-cell {
            text-align: center;
            vertical-align: middle;
            font-family: "Times New Roman", Times, serif;
        }
        .kop-baris-reg {
            font-size: 11.5pt;
            font-weight: normal;
            letter-spacing: 0.2px;
            line-height: 1.2;
        }
        .kop-baris-bold {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.2px;
            line-height: 1.22;
        }
        .kop-alamat {
            font-size: 8.5pt;
            margin-top: 2px;
        }
        .kop-kontak {
            width: 96%;
            margin: 2px auto 0 auto;
            border-collapse: collapse;
            font-size: 8pt;
        }
        .kop-kontak td {
            padding: 0 4px;
            text-align: left;
            vertical-align: top;
        }
        .kop-garis-ganda {
            margin-top: 6px;
            margin-bottom: 10px;
            border-top: 3px solid #000000;
            border-bottom: 1px solid #000000;
            height: 3px;
        }

        /* Judul */
        .judul-blok {
            text-align: center;
            margin-bottom: 8px;
        }
        .judul-utama {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            margin: 0;
        }
        .judul-sub {
            font-size: 10.5pt;
            font-weight: bold;
            margin: 2px 0 0 0;
        }
        .garis-tipis {
            border-top: 1px solid #222222;
            margin: 6px 0;
        }

        /* Identitas Siswa */
        .identitas-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
            margin: 4px 0;
        }
        .identitas-table td {
            padding: 1.5px 2px;
            vertical-align: top;
        }
        .id-lbl-kiri {
            width: 15%;
        }
        .id-sep {
            width: 2%;
            text-align: center;
        }
        .id-val-kiri {
            width: 45%;
        }
        .id-lbl-kanan {
            width: 14%;
            padding-left: 10px;
        }
        .id-val-kanan {
            width: 22%;
        }

        /* Tabel Nilai */
        .nilai-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8.5pt;
        }
        .nilai-table th,
        .nilai-table td {
            border: 1px solid #000000;
            padding: 3.5px 5px;
        }
        .nilai-table thead th {
            background-color: #DCDCDC;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }
        .nilai-table .kelompok-row td {
            font-weight: bold;
            background-color: #FFFFFF;
            padding: 4px 6px;
        }
        .nilai-table .col-no {
            width: 28px;
            text-align: center;
        }
        .nilai-table .col-sem {
            width: 44px;
            text-align: center;
        }
        .nilai-table .col-rata {
            width: 46px;
            text-align: center;
            font-weight: bold;
        }

        /* Pengesahan / TTD */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .foto-cell {
            width: 55%;
            vertical-align: top;
            text-align: right;
            padding-right: 45px;
        }
        .foto-box {
            display: inline-block;
            width: 76px;
            height: 100px;
            border: 1px solid #999999;
            text-align: center;
            color: #888888;
            font-size: 7.5pt;
            padding-top: 42px;
        }
        .ttd-cell {
            width: 45%;
            vertical-align: top;
            font-size: 8.8pt;
            padding-left: 10px;
        }
        .ttd-ruang {
            height: 60px;
            margin: 2px 0;
            vertical-align: middle;
        }
        .ttd-img {
            max-height: 58px;
            max-width: 180px;
        }
        .kepsek-nama {
            font-weight: bold;
            text-decoration: underline;
            font-size: 9.2pt;
        }
        .kepsek-nip {
            font-weight: bold;
            font-size: 8.8pt;
        }
    </style>
</head>
<body>
    {{-- KOP SURAT --}}
    <table class="kop-table">
        <tr>
            @if ($kopLogoBase64)
                <td class="kop-logo-cell">
                    <img src="{{ $kopLogoBase64 }}" alt="Logo" class="kop-logo">
                </td>
            @endif
            <td class="kop-text-cell">
                @if ($pengaturan->kop_baris1)
                    <div class="kop-baris-reg">{{ $pengaturan->kop_baris1 }}</div>
                @endif
                @if ($pengaturan->kop_baris2)
                    <div class="kop-baris-reg">{{ $pengaturan->kop_baris2 }}</div>
                @endif
                <div class="kop-baris-bold">{{ $pengaturan->kop_baris3 ?: strtoupper($pengaturan->nama_sekolah) }}</div>
                @if ($pengaturan->kop_baris4)
                    <div class="kop-baris-bold">{{ $pengaturan->kop_baris4 }}</div>
                @endif
                @if ($pengaturan->kop_alamat || $pengaturan->alamat)
                    <div class="kop-alamat">{{ $pengaturan->kop_alamat ?: $pengaturan->alamat }}</div>
                @endif
                @if ($pengaturan->kop_telp || $pengaturan->kop_email || $pengaturan->kop_web || $pengaturan->kop_sosmed)
                    <table class="kop-kontak">
                        <tr>
                            <td style="width: 48%;">
                                @if ($pengaturan->kop_telp)
                                    Telp/ Fax &nbsp;&nbsp;: {{ $pengaturan->kop_telp }}
                                @endif
                            </td>
                            <td style="width: 52%;">
                                @if ($pengaturan->kop_email)
                                    Email &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $pengaturan->kop_email }}
                                @endif
                            </td>
                        </tr>
                        @if ($pengaturan->kop_web || $pengaturan->kop_sosmed)
                            <tr>
                                <td>
                                    @if ($pengaturan->kop_web)
                                        Web &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <span style="text-decoration: underline;">{{ $pengaturan->kop_web }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($pengaturan->kop_sosmed)
                                        Facebook : <span style="text-decoration: underline;">{{ $pengaturan->kop_sosmed }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                @endif
            </td>
        </tr>
    </table>
    <div class="kop-garis-ganda"></div>

    {{-- JUDUL --}}
    <div class="judul-blok">
        <p class="judul-utama">TRANSKRIP NILAI RAPOR {{ strtoupper($pengaturan->nama_sekolah) }}</p>
        <p class="judul-sub">Tahun Ajaran {{ $tahunAjaranLabel }}</p>
    </div>
    <div class="garis-tipis"></div>

    {{-- IDENTITAS SISWA --}}
    <table class="identitas-table">
        <tr>
            <td class="id-lbl-kiri">Nama</td>
            <td class="id-sep">:</td>
            <td class="id-val-kiri">{{ strtoupper($siswa->nama) }}</td>
            <td class="id-lbl-kanan">Kelas</td>
            <td class="id-sep">:</td>
            <td class="id-val-kanan">{{ $kelasTerakhir?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="id-lbl-kiri">NIS/NISN</td>
            <td class="id-sep">:</td>
            <td class="id-val-kiri">{{ $siswa->nis }}{{ $siswa->nisn ? ' / '.$siswa->nisn : '' }}</td>
            <td class="id-lbl-kanan">Tahun Ajaran</td>
            <td class="id-sep">:</td>
            <td class="id-val-kanan">{{ $tahunAjaranLabel }}</td>
        </tr>
        <tr>
            <td class="id-lbl-kiri">Nama Sekolah</td>
            <td class="id-sep">:</td>
            <td class="id-val-kiri" colspan="4">{{ strtoupper($pengaturan->nama_sekolah) }}</td>
        </tr>
        <tr>
            <td class="id-lbl-kiri">Alamat</td>
            <td class="id-sep">:</td>
            <td class="id-val-kiri" colspan="4">{{ strtoupper($pengaturan->alamat ?: $pengaturan->kop_alamat ?: '-') }}</td>
        </tr>
    </table>
    <div class="garis-tipis"></div>

    {{-- TABEL NILAI SEMESTER 1–6 --}}
    <table class="nilai-table">
        <thead>
            <tr>
                <th rowspan="2" class="col-no">NO</th>
                <th rowspan="2">MATA PELAJARAN</th>
                <th colspan="2">{{ $taKolom[1] }}</th>
                <th colspan="2">{{ $taKolom[2] }}</th>
                <th colspan="2">{{ $taKolom[3] }}</th>
                <th rowspan="2" class="col-rata">Rata<br>Rata</th>
            </tr>
            <tr>
                <th class="col-sem">Smt. 1</th>
                <th class="col-sem">Smt. 2</th>
                <th class="col-sem">Smt. 1</th>
                <th class="col-sem">Smt. 2</th>
                <th class="col-sem">Smt. 1</th>
                <th class="col-sem">Smt. 2</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse ($kelompokMapel as $namaKelompok => $items)
                <tr class="kelompok-row">
                    <td colspan="9">{{ $namaKelompok }}</td>
                </tr>
                @foreach ($items as $item)
                    <tr>
                        <td class="col-no">{{ $no++ }}</td>
                        <td>{{ $item['mapel'] }}</td>
                        @for ($s = 1; $s <= 6; $s++)
                            @php $v = $item['sem'][$s]; @endphp
                            <td class="col-sem">
                                @if ($v !== null)
                                    {{ rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') }}
                                @else
                                    -
                                @endif
                            </td>
                        @endfor
                        <td class="col-rata">
                            @if ($item['rata'] !== null)
                                {{ (int) round($item['rata']) }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 14px; color: #666666;">
                        Belum ada data nilai untuk ditampilkan pada transkrip ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- PENGESAHAN & TANDA TANGAN --}}
    <table class="footer-table">
        <tr>
            <td class="foto-cell">
                <div class="foto-box">Foto 3 &times; 4</div>
            </td>
            <td class="ttd-cell">
                <div>{{ $pengaturan->kota_ttd ? $pengaturan->kota_ttd.', ' : '' }}{{ $tanggalCetak }}</div>
                <div>Kepala Sekolah</div>
                <div class="ttd-ruang">
                    @if ($kepsekTtdBase64)
                        <img src="{{ $kepsekTtdBase64 }}" alt="Tanda tangan Kepala Sekolah" class="ttd-img">
                    @endif
                </div>
                <div class="kepsek-nama">{{ $pengaturan->kepsek_nama ?: '....................................................' }}</div>
                @if ($pengaturan->kepsek_nip)
                    <div class="kepsek-nip">NIP. {{ $pengaturan->kepsek_nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
