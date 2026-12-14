<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruPegawaiController extends Controller
{
    public function index(): View
    {
        $items = DB::table('guru_tendik')
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap')
            ->paginate(15);

        return view('survei.dashboard.konten.guru', [
            'mode' => 'index',
            'items' => $items,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.guru', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['required', 'string', 'max:30', Rule::unique('guru_tendik', 'nip')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'jabatan' => ['required', 'string', 'max:50'],
            'bidang_studi' => ['nullable', 'string', 'max:50'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $payload = [
            'nip' => $data['nip'],
            'nama_lengkap' => $data['nama_lengkap'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'jabatan' => $data['jabatan'],
            'bidang_studi' => $data['bidang_studi'] ?? null,
            'no_telepon' => $data['no_telepon'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('guru_tendik', 'foto')) {
            $payload['foto'] = $this->simpanFoto($request, null);
        }
        if (Schema::hasColumn('guru_tendik', 'status')) {
            $payload['status'] = $data['status'];
        }

        DB::table('guru_tendik')->insert($payload);

        return redirect()->route('survei.dashboard.konten.guru.index')
            ->with('success', 'Data guru/pegawai berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('guru_tendik')
            ->where('tendik_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.guru', [
            'mode' => 'edit',
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('guru_tendik')
            ->where('tendik_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'nip' => ['required', 'string', 'max:30', Rule::unique('guru_tendik', 'nip')->ignore($id, 'tendik_id')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'jabatan' => ['required', 'string', 'max:50'],
            'bidang_studi' => ['nullable', 'string', 'max:50'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $payload = [
            'nip' => $data['nip'],
            'nama_lengkap' => $data['nama_lengkap'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'jabatan' => $data['jabatan'],
            'bidang_studi' => $data['bidang_studi'] ?? null,
            'no_telepon' => $data['no_telepon'] ?? null,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('guru_tendik', 'foto')) {
            $payload['foto'] = $this->simpanFoto($request, $item->foto ?? null);
        }
        if (Schema::hasColumn('guru_tendik', 'status')) {
            $payload['status'] = $data['status'];
        }

        DB::table('guru_tendik')
            ->where('tendik_id', $id)
            ->update($payload);

        return redirect()->route('survei.dashboard.konten.guru.index')
            ->with('success', 'Data guru/pegawai berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('guru_tendik')
            ->where('tendik_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.guru.index')
            ->with('success', 'Data guru/pegawai berhasil dihapus.');
    }

    private function simpanFoto(Request $request, ?string $fallback): ?string
    {
        if (! $request->hasFile('foto')) {
            return $fallback;
        }

        $dir = public_path('uploads/guru');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $request->file('foto');
        $nama = time().'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $nama);

        return 'uploads/guru/'.$nama;
    }
}
