@extends('layouts.app')

@section('title', 'Survei Kepuasan - SMAN 2 Medan')

@section('content')

<div class="bg-[#f8f9fa] dark:bg-gray-900 min-h-screen text-[#2d3748] dark:text-gray-100 font-sans pt-[120px] sm:pt-[140px] pb-[80px] transition-colors duration-300">
  <main class="max-w-[1200px] mx-auto px-[16px] sm:px-[24px]">
    
    <!-- HERO SECTION: info survei (kiri) + kartu masuk (kanan) -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-14 items-start max-w-5xl mx-auto">

      <!-- KIRI: Info Survei -->
      <div class="text-center lg:text-left flex flex-col items-center lg:items-start pt-6 lg:pt-8">

        @if(isset($periode) && $periode)
          <span class="inline-flex items-center gap-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3.5 py-1.5 text-xs font-semibold mb-6 shadow-sm text-gray-700 dark:text-gray-200">
            <span class="w-2 h-2 rounded-full bg-smanda-green-dark dark:bg-smanda-green shrink-0" aria-hidden="true"></span>
            Survei dibuka: Semester {{ $periode->semester }} · {{ $periode->tahun_ajaran }}
            (s.d. {{ \Carbon\Carbon::parse($periode->selesai)->translatedFormat('d F Y') }})
          </span>
        @else
          <span class="inline-flex items-center gap-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3.5 py-1.5 text-xs font-semibold mb-6 shadow-sm text-gray-600 dark:text-gray-300">
            <span class="w-2 h-2 rounded-full bg-gray-400 shrink-0" aria-hidden="true"></span>
            Belum ada survei yang dibuka saat ini
          </span>
        @endif

        <!-- Aksen Biru (10%) untuk Label Atas -->
        <div class="text-blue-700 dark:text-blue-400 text-xs font-bold uppercase tracking-[0.15em] mb-2">Suara Warga Sekolah</div>

        <h1 class="text-[2rem] sm:text-[3rem] font-extrabold leading-[1.15] mb-4 text-gray-900 dark:text-white">
          Survei Kepuasan<br><span class="text-smanda-green-dark dark:text-smanda-yellow">SMA Negeri 2 Medan</span>
        </h1>

        <p class="text-gray-500 dark:text-gray-400 text-base sm:text-lg leading-relaxed max-w-xl mb-6">
          Penilaianmu membantu sekolah memperbaiki sarana, layanan, dan kebijakan secara berkelanjutan. Survei dilakukan setiap semester dan jawabanmu dijamin bersifat anonim.
        </p>

        <ul class="text-sm text-gray-600 dark:text-gray-300 space-y-2 mb-6 text-left">
          <li class="flex items-center gap-2"><span class="text-smanda-green font-extrabold">✓</span> Jawaban anonim, tidak dikaitkan dengan identitasmu</li>
          <li class="flex items-center gap-2"><span class="text-smanda-green font-extrabold">✓</span> Penilaian ditujukan ke layanan, bukan individu</li>
          <li class="flex items-center gap-2"><span class="text-smanda-green font-extrabold">✓</span> Cukup satu kali per semester</li>
        </ul>

        <div class="flex flex-wrap items-center gap-4">
          <a href="{{ url('/') }}" class="text-sm font-semibold text-gray-600 dark:text-gray-400 hover:text-smanda-green-dark dark:hover:text-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green rounded transition-colors">
            ← Kembali ke Beranda
          </a>
          <a href="{{ route('survei.qr') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-smanda-green-dark dark:text-smanda-green hover:underline">
            QR Code Survei
          </a>
        </div>
      </div>

      <!-- KANAN: Kartu Masuk -->
      <div class="w-full max-w-md mx-auto lg:max-w-none lg:mt-6">

          <!-- KARTU MASUK (Login & Tamu) -->
          <div id="masuk"
              class="w-full bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 sm:p-8 shadow-sm text-left">
          
          @if($errors->any())
            <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-lg px-4 py-3 text-sm mb-5" role="alert">
              {{ $errors->first() }}
            </div>
          @endif

          <!-- Tab -->
          <div class="flex gap-1.5 bg-gray-100 dark:bg-gray-900 p-1 rounded-lg mb-6">
            <button type="button" data-pane="akun"
              class="sv-tab flex-1 py-2 px-3 rounded-md text-sm font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green {{ old('mode') === 'tamu' ? 'text-gray-600 dark:text-gray-400' : 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm' }}">
              Masuk
            </button>
            <button type="button" data-pane="tamu"
              class="sv-tab flex-1 py-2 px-3 rounded-md text-sm font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green {{ old('mode') === 'tamu' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-600 dark:text-gray-400' }}">
              Masuk sebagai Tamu
            </button>
          </div>

          <!-- Wrapper Form -->
          <div class="relative">
            <!-- Form Masuk -->
            <form id="pane-akun" method="POST" action="{{ route('survei.masuk.proses') }}"
              class="sv-pane {{ old('mode') === 'tamu' ? 'hidden' : '' }}">
              @csrf
              <div class="mb-4">
                <label for="username" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                      NIS / NIP / Username
                </label>
                <input id="username" name="username"
                    value="{{ old('username') }}"
                    placeholder="Masukkan NIS, NIP, atau username"
                    autocomplete="username"
                    required
                    class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has('username') ? 'border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-600' }} bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
              </div>

              <div class="mb-5">
                <label for="password" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">Kata Sandi</label>
                <div class="relative">
                  <input id="password" type="password" name="password" autocomplete="current-password" required
                    class="w-full pl-3.5 pr-11 py-2.5 rounded-lg border {{ $errors->has('password') ? 'border-red-400 dark:border-red-500' : 'border-gray-300 dark:border-gray-600' }} bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                  <button type="button" data-password-toggle="password" aria-pressed="false" aria-label="Tampilkan kata sandi"
                          class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-smanda-green focus:outline-none">
                    <svg data-eye-open class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg data-eye-closed class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                  </button>
                </div>
              </div>
              <button type="submit" class="w-full px-6 py-3 rounded-lg font-bold text-white bg-smanda-green-dark hover:bg-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800 shadow-sm transition-colors">
                Masuk →
              </button>
              <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed mt-3">
                Siswa dapat masuk dengan NIS/NISN, guru dan tendik dengan NIP, serta pengelola dengan username. Bagi siswa/guru/tendik yang belum pernah masuk, gunakan NIS/NIP sebagai kata sandi awal.
              </p>
            </form>

            <!-- Form Tamu -->
            <form id="pane-tamu" method="POST" action="{{ route('survei.tamu.proses') }}"
              class="sv-pane {{ old('mode') === 'tamu' ? '' : 'hidden' }}">
              @csrf
              <input type="hidden" name="mode" value="tamu">
              <div class="mb-4">
                <label for="kategori" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">Saya adalah</label>
                  <select id="kategori" name="kategori" required
                      class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
                      <option value="orang_tua" @selected(old('kategori') === 'orang_tua')>Orang Tua/Wali</option>
                      <option value="masyarakat" @selected(old('kategori') === 'masyarakat')>Masyarakat</option>
                  </select>
              </div>
              <div class="mb-4">
                <label for="nama" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">Nama</label>
                <input id="nama" name="nama" value="{{ old('nama') }}" required
                  class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
              </div>
              <div class="mb-5">
                <label for="kontak" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">No. HP</label>
                <input id="kontak" name="kontak" value="{{ old('kontak') }}" inputmode="tel" required
                  class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-smanda-green focus:border-smanda-green">
              </div>
              <button type="submit" class="w-full px-6 py-3 rounded-lg font-bold text-white bg-smanda-green-dark hover:bg-smanda-green focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-smanda-green focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800 shadow-sm transition-colors">
                Mulai sebagai Tamu →
              </button>
              <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed mt-3">
                Tanpa akun. Identitas hanya untuk mencegah pengisian ganda dan tidak dikaitkan dengan jawabanmu.
              </p>
            </form>
          </div>

        </div>
      </div>
    </section>

    <!-- SECTION KATEGORI RESPONDEN -->
    <section class="mt-20">
      <div class="text-center sm:text-left mb-6">
        <div class="text-red-600 dark:text-red-400 font-semibold text-xs uppercase tracking-[0.15em] mb-1">Siapa yang mengisi</div>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Kategori Responden</h2>
      </div>
      
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        @if(isset($kategori))
          @foreach($kategori as $index => $k)
            @php
              $borderColors = ['hover:border-smanda-green', 'hover:border-amber-400', 'hover:border-red-400', 'hover:border-blue-400'];
              $activeBorder = $borderColors[$index % count($borderColors)];
            @endphp
            <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 sm:p-6 shadow-sm {{ $activeBorder }} transition-colors flex flex-col justify-between">
              <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-md {{ $k->wajib ? 'bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green border border-emerald-200/70 dark:border-emerald-800/60' : 'bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 border border-amber-200/70 dark:border-amber-800/60' }}">
                  {{ $k->wajib ? 'Wajib' : 'Opsional' }}
                </span>
                <h3 class="text-base sm:text-lg font-bold mt-3 mb-1.5 text-gray-900 dark:text-white">{{ $k->nama }}</h3>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed">
                  {{ $k->wajib ? 'Masuk dengan NIS/NIP dan isi survei sesuai kategorimu.' : 'Masuk sebagai tamu, cukup isi identitas singkat.' }}
                </p>
              </div>
            </div>
          @endforeach
        @endif
      </div>
    </section>

    <!-- SECTION ALUR / CARA MENGISI -->
    <section class="mt-20">
      <div class="text-center sm:text-left mb-6">
        <div class="text-amber-700 dark:text-amber-300 font-semibold text-xs uppercase tracking-[0.15em] mb-1">Alur</div>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Cara Mengisi</h2>
      </div>
      
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
          <div class="w-9 h-9 rounded-lg bg-smanda-green-dark text-white flex items-center justify-center font-extrabold mb-4 text-sm">1</div>
          <h3 class="text-lg font-bold mb-2 text-gray-900 dark:text-white">Masuk</h3>
          <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">Gunakan akun yang sudah dibuat dari data sekolah, atau masuk sebagai tamu untuk orang tua dan masyarakat.</p>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
          <div class="w-9 h-9 rounded-lg bg-smanda-yellow text-gray-950 flex items-center justify-center font-extrabold mb-4 text-sm">2</div>
          <h3 class="text-lg font-bold mb-2 text-gray-900 dark:text-white">Isi Penilaian</h3>
          <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">Beri skor 1 sampai 5 untuk tiap pertanyaan, dan tambahkan isian singkat bila diperlukan.</p>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
          <div class="w-9 h-9 rounded-lg bg-red-600 text-white flex items-center justify-center font-extrabold mb-4 text-sm">3</div>
          <h3 class="text-lg font-bold mb-2 text-gray-900 dark:text-white">Kirim</h3>
          <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">Satu kali per semester. Pihak sekolah hanya melihat hasil gabungan, bukan jawaban perorangan.</p>
        </div>
      </div>
    </section>

  </main>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
      const tabs = document.querySelectorAll('.sv-tab');
      const panes = document.querySelectorAll('.sv-pane');

      function tampilkanPane(target) {
          tabs.forEach(function (tab) {
              const aktif = tab.dataset.pane === target;

              tab.classList.toggle('bg-white', aktif);
              tab.classList.toggle('dark:bg-gray-700', aktif);
              tab.classList.toggle('text-gray-900', aktif);
              tab.classList.toggle('dark:text-white', aktif);
              tab.classList.toggle('shadow-sm', aktif);

              tab.classList.toggle('text-gray-500', !aktif);
              tab.classList.toggle('dark:text-gray-400', !aktif);
          });

          panes.forEach(function (pane) {
              pane.classList.toggle('hidden', pane.id !== 'pane-' + target);
          });
      }

      tabs.forEach(function (tab) {
          tab.addEventListener('click', function () {
              tampilkanPane(tab.dataset.pane);
          });
      });

      tampilkanPane(@json(old('mode') === 'tamu' ? 'tamu' : 'akun'));
  });
</script>

@include('components.password-toggle-script')
@endsection