
@extends('survei.layout.utama')

@section('isi')
<div class="max-w-3xl mx-auto bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200/80 dark:border-gray-700">

    <div class="p-6 border-b border-gray-200/80 dark:border-gray-700">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">
            Edit Akun
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Perbarui informasi akun pengguna.
        </p>
    </div>

    <form action="{{ route('survei.dashboard.akun.update', $akun->user_id) }}" method="POST" class="p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Role</label>
            <input type="text" value="{{ $akun->role_id == 7 ? 'Guru dan Tendik' : ($akun->role_id == 8 ? 'Siswa' : ($akun->role_id == 9 ? 'Kepala Sekolah' : 'Akun Pengelola')) }}"
                disabled
                class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-100 dark:bg-gray-700 text-sm text-gray-600 dark:text-gray-300 cursor-not-allowed">
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Role tidak dapat diubah.</p>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $akun->nama_lengkap) }}" required
                class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            @error('nama_lengkap') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Username</label>
            <input type="text" name="username" value="{{ old('username', $akun->username) }}" required
                class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            @error('username') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Email</label>
            <input type="email" name="email" value="{{ old('email', $akun->email) }}" required
                class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            @error('email') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Password Baru</label>
            <input type="password" name="password"
                placeholder="Kosongkan jika tidak ingin mengganti password"
                class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
            @error('password') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Status Akun</label>

            <label class="inline-flex items-center gap-3 cursor-pointer">
                <input type="hidden" name="status" value="Nonaktif">
                <input
                    type="checkbox"
                    name="status"
                    value="Aktif"
                    {{ old('status', $akun->status) === 'Aktif' ? 'checked' : '' }}
                    class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 text-smanda-green-dark focus:ring-smanda-green"
                    onchange="this.nextElementSibling.textContent = this.checked ? 'Aktif' : 'Nonaktif'"
                >

                <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ old('status', $akun->status) === 'Aktif' ? 'Aktif' : 'Nonaktif' }}
                </span>
            </label>

            @error('status')
                <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
            @enderror
        </div>

        @if ($siswa)
            <div class="border-t border-gray-200 dark:border-gray-700 pt-5 space-y-5">
                <h2 class="font-bold text-gray-900 dark:text-white">Data Siswa</h2>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">NISN</label>
                    <input type="text" name="nisn" value="{{ old('nisn', $siswa->nisn) }}" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                    @error('nisn') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Kelas</label>
                    <input type="text" name="kelas" value="{{ old('kelas', $siswa->kelas) }}" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Jenis Kelamin</label>
                    <select name="jenis_kelamin" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                        <option value="L" {{ old('jenis_kelamin', $siswa->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin', $siswa->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Tahun Masuk</label>
                    <input type="number" name="tahun_masuk" value="{{ old('tahun_masuk', $siswa->tahun_masuk) }}" required
                        min="2000" max="{{ date('Y') }}"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                </div>
            </div>
        @endif

        @if ($guruTendik)
            <div class="border-t border-gray-200 dark:border-gray-700 pt-5 space-y-5">
                <h2 class="font-bold text-gray-900 dark:text-white">Data Guru dan Tendik</h2>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">NIP</label>
                    <input type="text" name="nip" value="{{ old('nip', $guruTendik->nip) }}" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                    @error('nip') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Jenis Kelamin</label>
                    <select name="jenis_kelamin_guru" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                        <option value="L" {{ old('jenis_kelamin_guru', $guruTendik->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin_guru', $guruTendik->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Jabatan</label>
                    <input type="text" name="jabatan" value="{{ old('jabatan', $guruTendik->jabatan) }}" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Bidang Studi</label>
                    <input type="text" name="bidang_studi" value="{{ old('bidang_studi', $guruTendik->bidang_studi) }}"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-2">Nomor Telepon</label>
                    <input type="text" name="no_telepon" value="{{ old('no_telepon', $guruTendik->no_telepon) }}"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                </div>
            </div>
        @endif

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('survei.dashboard.akun.index') }}"
                class="px-5 py-2.5 rounded-lg text-sm font-bold text-center border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                Batal
            </a>

            <button type="submit"
                class="px-5 py-2.5 rounded-lg text-sm font-bold text-white bg-smanda-green-dark hover:bg-smanda-green shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green transition-colors">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
