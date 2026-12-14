<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GaleriController extends Controller
{
    private const PREVIEW_FOTO = 3;
    private const PREVIEW_VIDEO = 3;

    public function index(string $tab = 'semua')
    {
        $foto = $this->foto();
        $video = $this->video();

        return view('profil-sekolah.fotovidio', [
            'tab' => in_array($tab, ['semua', 'foto', 'video'], true) ? $tab : 'semua',
            'fotos' => array_slice($foto, 0, self::PREVIEW_FOTO),
            'videos' => array_slice($video, 0, self::PREVIEW_VIDEO),
            'totalFoto' => count($foto),
            'totalVideo' => count($video),
        ]);
    }

    public function semuaFoto()
    {
        return view('profil-sekolah.foto-semua', ['fotos' => $this->foto()]);
    }

    public function semuaVideo()
    {
        return view('profil-sekolah.vidio-semua', ['videos' => $this->video()]);
    }

    private function foto(): array
    {
        if (Schema::hasTable('galeri_media')) {
            $rows = DB::table('galeri_media')
                ->where('tipe', 'foto')
                ->where('status', 'Published')
                ->whereNull('deleted_at')
                ->orderByDesc('galeri_media_id')
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(fn ($r) => [
                    'judul' => $r->judul,
                    'kategori' => $r->kategori,
                    'src' => $r->path_file,
                ])->all();
            }
        }

        return [
            [
                'judul' => 'Upacara Hardiknas SMAN 2 Medan',
                'kategori' => 'Kegiatan',
                'src' => 'https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg',
            ],
            [
                'judul' => 'Lingkungan Sekolah Asri',
                'kategori' => 'Lingkungan',
                'src' => 'images/slide1.jpeg',
            ],
        ];
    }

    private function video(): array
    {
        if (Schema::hasTable('galeri_media')) {
            $rows = DB::table('galeri_media')
                ->where('tipe', 'video')
                ->where('status', 'Published')
                ->whereNull('deleted_at')
                ->orderByDesc('galeri_media_id')
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(fn ($r) => [
                    'judul' => $r->judul,
                    'deskripsi' => $r->deskripsi ?? '',
                    'src' => $r->path_file,
                    'poster' => $r->poster ?? 'images/slide1.jpeg',
                ])->all();
            }
        }

        return [
            [
                'judul' => 'Profil Resmi SMAN 2 Medan',
                'deskripsi' => 'Kenali lebih dekat fasilitas, lingkungan, dan program unggulan yang ada di SMAN 2 Medan.',
                'src' => 'videos/contoh_video.mp4',
                'poster' => 'images/slide1.jpeg',
            ],
        ];
    }
}
