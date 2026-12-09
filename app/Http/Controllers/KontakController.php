<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class KontakController extends Controller
{
    public function index(): View
    {
        $infoSekolah = [
            'nama' => 'SMA Negeri Unggulan',
            'alamat' => 'Jl. Pendidikan No. 123, Medan, Sumatera Utara 20155',
            'telepon' => '(061) 1234567',
            'email' => 'info@sekolah.sch.id',
            'jam_operasional' => 'Senin – Jumat: 07.30 – 16.00 WIB | Sabtu: 08.00 – 13.00 WIB',
        ];

        $contactPersons = [
            [
                'bagian' => 'Tata Usaha & Administrasi Umum',
                'nama' => 'Budi Santoso, S.Pd.',
                'jabatan' => 'Kepala Tata Usaha',
                'telepon' => '0812-3456-7890',
                'whatsapp' => '6281234567890',
                'email' => 'tu@sekolah.sch.id',
                'jam_layanan' => '07.30 – 15.30 WIB',
                'warna' => 'blue',
            ],
            [
                'bagian' => 'Bidang Kurikulum & Akademik',
                'nama' => 'Dra. Siti Aminah, M.Pd.',
                'jabatan' => 'Wakil Kepala Sekolah Bidang Kurikulum',
                'telepon' => '0813-4567-8901',
                'whatsapp' => '6281345678901',
                'email' => 'kurikulum@sekolah.sch.id',
                'jam_layanan' => '08.00 – 15.00 WIB',
                'warna' => 'green',
            ],
            [
                'bagian' => 'Bidang Kesiswaan, Ekskul & OSIS',
                'nama' => 'Ahmad Fauzi, S.Pd.',
                'jabatan' => 'Wakil Kepala Sekolah Bidang Kesiswaan',
                'telepon' => '0821-5678-9012',
                'whatsapp' => '6282156789012',
                'email' => 'kesiswaan@sekolah.sch.id',
                'jam_layanan' => '08.00 – 16.00 WIB',
                'warna' => 'yellow',
            ],
            [
                'bagian' => 'Bidang Humas & Kerja Sama',
                'nama' => 'Rina Marlina, S.I.Kom.',
                'jabatan' => 'Wakil Kepala Sekolah Bidang Humas',
                'telepon' => '0822-6789-0123',
                'whatsapp' => '6282267890123',
                'email' => 'humas@sekolah.sch.id',
                'jam_layanan' => '08.00 – 15.30 WIB',
                'warna' => 'red',
            ],
            [
                'bagian' => 'Sarana & Prasarana (Sarpras)',
                'nama' => 'Dedi Kurniawan, S.T.',
                'jabatan' => 'Wakil Kepala Sekolah Bidang Sarpras',
                'telepon' => '0852-7890-1234',
                'whatsapp' => '6285278901234',
                'email' => 'sarpras@sekolah.sch.id',
                'jam_layanan' => '08.00 – 15.00 WIB',
                'warna' => 'blue',
            ],
            [
                'bagian' => 'Bimbingan Konseling (BK)',
                'nama' => 'Nadia Putri, S.Psi.',
                'jabatan' => 'Koordinator Bimbingan Konseling',
                'telepon' => '0853-8901-2345',
                'whatsapp' => '6285389012345',
                'email' => 'bk@sekolah.sch.id',
                'jam_layanan' => '08.00 – 15.00 WIB',
                'warna' => 'green',
            ],
            [
                'bagian' => 'PPDB & Informasi Kelulusan',
                'nama' => 'Hendra Wijaya, S.Kom.',
                'jabatan' => 'Koordinator Operator & PPDB',
                'telepon' => '0811-9012-3456',
                'whatsapp' => '6281190123456',
                'email' => 'ppdb@sekolah.sch.id',
                'jam_layanan' => '08.00 – 16.00 WIB',
                'warna' => 'yellow',
            ],
        ];

        return view('kontak.index', compact('infoSekolah', 'contactPersons'));
    }
}