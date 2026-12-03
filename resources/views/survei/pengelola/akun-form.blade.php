
@extends('survei.layout.utama')

@section('isi')
<div class="max-w-3xl mx-auto bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">

    <div class="p-6 border-b border-gray-100 dark:border-gray-700">
        <h1 class="text-xl font-bold text-gray-800 dark:text-white">
            Tambah Akun
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Masukkan informasi akun pengguna sekolah.
        </p>
    </div>

    <form action="{{ route('survei.dashboard.akun.store') }}" method="POST" class="p-6 space-y-5">
        @csrf

        <div>
            <label class="block text-sm font-semibold mb-2">Role</label>
            <select name="role_id" id="role_id" required
                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                <option value="">Pilih Role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->role_id }}" {{ old('role_id') == $role->role_id ? 'selected' : '' }}>
                        {{ $role->nama_role }}
                    </option>
                @endforeach
            </select>
            @error('role_id')
                <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold mb-2">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('nama_lengkap')
                <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold mb-2">Username</label>
            <input type="text" name="username" value="{{ old('username') }}" required
                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('username')
                <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold mb-2">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required
                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('email')
                <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold mb-2">Password</label>
            <input type="password" name="password" required
                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            @error('password')
                <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div id="dataSiswa" class="hidden space-y-5 border-t border-gray-200 dark:border-gray-700 pt-5">
            <h2 class="font-bold text-gray-800 dark:text-white">Data Siswa</h2>

            <div>
                <label class="block text-sm font-semibold mb-2">NISN</label>
                <input type="text" name="nisn" value="{{ old('nisn') }}"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Kelas</label>
                <input type="text" name="kelas" value="{{ old('kelas') }}"
                    placeholder="Contoh: XII IPA 1"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Jenis Kelamin</label>
                <select name="jenis_kelamin"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">Pilih</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Tahun Masuk</label>
                <input type="number" name="tahun_masuk" value="{{ old('tahun_masuk') }}"
                    min="2000" max="{{ date('Y') }}"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>
        </div>

        <div id="dataGuru" class="hidden space-y-5 border-t border-gray-200 dark:border-gray-700 pt-5">
            <h2 class="font-bold text-gray-800 dark:text-white">Data Guru dan Tendik</h2>

            <div>
                <label class="block text-sm font-semibold mb-2">NIP</label>
                <input type="text" name="nip" value="{{ old('nip') }}"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Jenis Kelamin</label>
                <select name="jenis_kelamin_guru"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">Pilih</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Jabatan</label>
                <input type="text" name="jabatan" value="{{ old('jabatan') }}"
                    placeholder="Contoh: Guru Matematika / Tenaga Administrasi"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Bidang Studi</label>
                <input type="text" name="bidang_studi" value="{{ old('bidang_studi') }}"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Nomor Telepon</label>
                <input type="text" name="no_telepon" value="{{ old('no_telepon') }}"
                    class="w-full px-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('survei.dashboard.akun.index') }}"
                class="px-4 py-2 rounded-lg text-sm font-semibold border border-gray-200 dark:border-gray-600">
                Batal
            </a>

            <button type="submit"
                class="px-5 py-2 rounded-lg text-sm font-bold text-white bg-smanda-green hover:opacity-90">
                Simpan Akun
            </button>
        </div>
    </form>
</div>

<script>
    const roleSelect = document.getElementById('role_id');
    const dataSiswa = document.getElementById('dataSiswa');
    const dataGuru = document.getElementById('dataGuru');

    function tampilkanDataRole() {
        dataSiswa.classList.toggle('hidden', roleSelect.value !== '8');
        dataGuru.classList.toggle('hidden', roleSelect.value !== '7');
    }

    roleSelect.addEventListener('change', tampilkanDataRole);
    tampilkanDataRole();
</script>
@endsection
