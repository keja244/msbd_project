@extends('layouts.app')

@section('content')

<!-- BACKGROUND WRAPPER DENGAN SUPPORT DARK MODE -->
<div class="bg-[#f8f9fa] dark:bg-gray-900 text-[#2d3748] dark:text-gray-100 font-sans pt-[90px] sm:pt-[100px] overflow-x-hidden transition-colors duration-300">

    <!-- 1. HERO SECTION SLIDER -->
    <section class="relative w-full h-[78vh] sm:h-[85vh] lg:h-[88vh] min-h-[460px] sm:min-h-[520px] overflow-hidden bg-[#1a1a1a]">
        
        <!-- Slide 1  -->
        <div class="slide opacity-0 absolute top-0 left-0 w-full h-full transition-opacity duration-800 ease-in-out bg-cover bg-center flex items-center before:content-[''] before:absolute before:top-0 before:left-0 before:w-full before:h-full before:bg-[linear-gradient(90deg,rgba(0,0,0,0.75)_0%,rgba(0,0,0,0.3)_100%)]" 
             style="background-image: url('{{ asset('images/slide1.jpeg') }}');">
            <div class="relative z-[5] max-w-[1280px] w-full mx-auto px-12 sm:px-16 lg:px-[24px]">
                <div class="max-w-[700px]">
                    <span class="text-[0.7rem] sm:text-[0.8rem] md:text-[0.85rem] font-semibold tracking-[1.5px] sm:tracking-[2px] uppercase text-[#e8f5f3] block mb-2 sm:mb-[10px]">Smandu Hebat</span>
                    <h1 class="text-[1.85rem] sm:text-[2.6rem] md:text-[3.1rem] lg:text-[3.6rem] font-extrabold text-white leading-[1.18] sm:leading-[1.15] mb-3 sm:mb-[16px]">
                        Selamat Datang di <br>
                        <span class="text-smanda-yellow">SMA Negeri 2 Medan</span>
                    </h1>
                    <p class="text-[0.875rem] sm:text-[0.95rem] md:text-[1.05rem] text-[#d1d5db] font-light leading-[1.65] sm:leading-[1.7] mb-5 sm:mb-[30px]">
                        Mewujudkan Lulusan Terdidik dan Kompeten, Berjiwa Besar, Berdaya Saing, Demi Kesejahteraan dan Memajukan Bangsa dan Negara.
                    </p>
                    <div class="flex items-center gap-3 sm:gap-[16px] flex-wrap">
                        <a href="{{ url('/profil/tentang') }}" class="bg-smanda-green text-white py-2.5 px-5 sm:py-[12px] sm:px-[28px] rounded-[8px] font-semibold text-[0.8rem] sm:text-[0.9rem] md:text-[0.95rem] transition-all duration-300 hover:bg-smanda-green-dark">
                            Kenali Kami &rarr;
                        </a>
                        <a href="https://www.youtube.com/watch?v=RJ8qDfJWiak" target="_blank" class="inline-flex items-center gap-2 sm:gap-[10px] bg-white/15 text-white py-2.5 px-4 sm:py-[11px] sm:px-[24px] rounded-[8px] font-semibold text-[0.8rem] sm:text-[0.9rem] md:text-[0.95rem] backdrop-blur-[5px] border border-white/30 transition-all duration-300 hover:bg-white/30 hover:text-smanda-yellow">
                            <svg class="w-[18px] h-[18px] sm:w-[22px] sm:h-[22px] fill-current" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"/>
                            </svg>
                            Watch Video
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Slide 2 -->
        <div class="slide active opacity-100 absolute top-0 left-0 w-full h-full transition-opacity duration-800 ease-in-out bg-cover bg-center flex items-center before:content-[''] before:absolute before:top-0 before:left-0 before:w-full before:h-full before:bg-[linear-gradient(90deg,rgba(0,0,0,0.75)_0%,rgba(0,0,0,0.3)_100%)]" 
             style="background-image: url('{{ asset('images/slide2.jpeg') }}');">
            <div class="relative z-[5] max-w-[1280px] w-full mx-auto px-12 sm:px-16 lg:px-[24px]">
                <div class="max-w-[700px]">
                    <span class="text-[0.7rem] sm:text-[0.8rem] md:text-[0.85rem] font-semibold tracking-[1.5px] sm:tracking-[2px] uppercase text-[#e8f5f3] block mb-2 sm:mb-[10px]">Smandu Hebat</span>
                    <h1 class="text-[1.85rem] sm:text-[2.6rem] md:text-[3.1rem] lg:text-[3.6rem] font-extrabold text-white leading-[1.18] sm:leading-[1.15] mb-3 sm:mb-[16px]">
                        Lingkungan Belajar <br>
                        <span class="text-smanda-yellow">Asri & Terintegrasi</span>
                    </h1>
                    <p class="text-[0.875rem] sm:text-[0.95rem] md:text-[1.05rem] text-[#d1d5db] font-light leading-[1.65] sm:leading-[1.7] mb-5 sm:mb-[30px]">
                        Fasilitas modern yang mendukung pengembangan akademik dan karakter siswa menuju potensi terbaiknya.
                    </p>
                    <div class="flex items-center gap-3 sm:gap-[16px] flex-wrap">
                        <a href="{{ url('/profil/tentang') }}" class="bg-smanda-green text-white py-2.5 px-5 sm:py-[12px] sm:px-[28px] rounded-[8px] font-semibold text-[0.8rem] sm:text-[0.9rem] md:text-[0.95rem] transition-all duration-300 hover:bg-smanda-green-dark">
                            Kenali Kami &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Slide 3  -->
        <div class="slide opacity-0 absolute top-0 left-0 w-full h-full transition-opacity duration-800 ease-in-out bg-cover bg-center flex items-center before:content-[''] before:absolute before:top-0 before:left-0 before:w-full before:h-full before:bg-[linear-gradient(90deg,rgba(0,0,0,0.75)_0%,rgba(0,0,0,0.3)_100%)]" 
             style="background-image: url('{{ asset('images/slide3.jpeg') }}');">
            <div class="relative z-[5] max-w-[1280px] w-full mx-auto px-12 sm:px-16 lg:px-[24px]">
                <div class="max-w-[700px]">
                    <span class="text-[0.7rem] sm:text-[0.8rem] md:text-[0.85rem] font-semibold tracking-[1.5px] sm:tracking-[2px] uppercase text-[#e8f5f3] block mb-2 sm:mb-[10px]">Smandu Hebat</span>
                    <h1 class="text-[1.85rem] sm:text-[2.6rem] md:text-[3.1rem] lg:text-[3.6rem] font-extrabold text-white leading-[1.18] sm:leading-[1.15] mb-3 sm:mb-[16px]">
                        Prestasi & Kegiatan <br>
                        <span class="text-smanda-yellow">Siswa Unggulan</span>
                    </h1>
                    <p class="text-[0.875rem] sm:text-[0.95rem] md:text-[1.05rem] text-[#d1d5db] font-light leading-[1.65] sm:leading-[1.7] mb-5 sm:mb-[30px]">
                        Berbagai pencapaian membanggakan diraih oleh siswa-siswi SMAN 2 Medan di tingkat regional maupun nasional.
                    </p>
                    <div class="flex items-center gap-3 sm:gap-[16px] flex-wrap">
                        <a href="{{ url('/akademik/prestasi') }}" class="bg-smanda-green text-white py-2.5 px-5 sm:py-[12px] sm:px-[28px] rounded-[8px] font-semibold text-[0.8rem] sm:text-[0.9rem] md:text-[0.95rem] transition-all duration-300 hover:bg-smanda-green-dark">
                            Lihat Prestasi &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Slide 4  -->
        <div class="slide opacity-0 absolute top-0 left-0 w-full h-full transition-opacity duration-800 ease-in-out bg-cover bg-center flex items-center before:content-[''] before:absolute before:top-0 before:left-0 before:w-full before:h-full before:bg-[linear-gradient(90deg,rgba(0,0,0,0.75)_0%,rgba(0,0,0,0.3)_100%)]" 
             style="background-image: url('{{ asset('images/slide4.jpeg') }}');">
            <div class="relative z-[5] max-w-[1280px] w-full mx-auto px-12 sm:px-16 lg:px-[24px]">
                <div class="max-w-[700px]">
                    <span class="text-[0.7rem] sm:text-[0.8rem] md:text-[0.85rem] font-semibold tracking-[1.5px] sm:tracking-[2px] uppercase text-[#e8f5f3] block mb-2 sm:mb-[10px]">Smandu Hebat</span>
                    <h1 class="text-[1.85rem] sm:text-[2.6rem] md:text-[3.1rem] lg:text-[3.6rem] font-extrabold text-white leading-[1.18] sm:leading-[1.15] mb-3 sm:mb-[16px]">
                        Prestasi & Kegiatan <br>
                        <span class="text-smanda-yellow">Siswa Unggulan</span>
                    </h1>
                    <p class="text-[0.875rem] sm:text-[0.95rem] md:text-[1.05rem] text-[#d1d5db] font-light leading-[1.65] sm:leading-[1.7] mb-5 sm:mb-[30px]">
                        Berbagai pencapaian membanggakan diraih oleh siswa-siswi SMAN 2 Medan di tingkat regional maupun nasional.
                    </p>
                    <div class="flex items-center gap-3 sm:gap-[16px] flex-wrap">
                        <a href="{{ url('/akademik/prestasi') }}" class="bg-smanda-green text-white py-2.5 px-5 sm:py-[12px] sm:px-[28px] rounded-[8px] font-semibold text-[0.8rem] sm:text-[0.9rem] md:text-[0.95rem] transition-all duration-300 hover:bg-smanda-green-dark">
                            Lihat Prestasi &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigasi Kiri & Kanan -->
        <button class="slider-btn prev absolute top-1/2 -translate-y-1/2 left-2.5 sm:left-[20px] z-[10] bg-white/20 text-white border-none w-9 h-9 sm:w-[45px] sm:h-[45px] rounded-full cursor-pointer text-[1rem] sm:text-[1.2rem] flex items-center justify-center backdrop-blur-[4px] transition-colors duration-300 hover:bg-smanda-yellow hover:text-smanda-dark" onclick="moveSlide(-1)" aria-label="Slide sebelumnya">&#10094;</button>
        <button class="slider-btn next absolute top-1/2 -translate-y-1/2 right-2.5 sm:right-[20px] z-[10] bg-white/20 text-white border-none w-9 h-9 sm:w-[45px] sm:h-[45px] rounded-full cursor-pointer text-[1rem] sm:text-[1.2rem] flex items-center justify-center backdrop-blur-[4px] transition-colors duration-300 hover:bg-smanda-yellow hover:text-smanda-dark" onclick="moveSlide(1)" aria-label="Slide berikutnya">&#10095;</button>

        <!-- Indikator Dots -->
        <div class="slider-dots absolute bottom-5 sm:bottom-[30px] left-1/2 -translate-x-1/2 z-[10] flex gap-[8px]">
            <span class="dot active w-[28px] h-[8px] rounded-[12px] bg-smanda-yellow cursor-pointer transition-all duration-300" onclick="currentSlide(0)"></span>
            <span class="dot w-[8px] h-[8px] rounded-full bg-white/40 cursor-pointer transition-all duration-300" onclick="currentSlide(1)"></span>
            <span class="dot w-[8px] h-[8px] rounded-full bg-white/40 cursor-pointer transition-all duration-300" onclick="currentSlide(2)"></span>
            <span class="dot w-[8px] h-[8px] rounded-full bg-white/40 cursor-pointer transition-all duration-300" onclick="currentSlide(3)"></span>
        </div>

    </section>

    <!-- Motto -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-[24px] py-8 sm:py-12 lg:py-[56px] border-b border-gray-200/60 dark:border-gray-800 relative overflow-hidden">
        <div class="relative z-10 grid grid-cols-2 md:grid-cols-5 gap-3 sm:gap-4 lg:gap-[20px] text-center">
            <div class="bg-white dark:bg-gray-800/70 rounded-[14px] lg:rounded-[18px] py-4 px-3 sm:py-5 md:py-7 lg:py-9 flex items-center justify-center border border-gray-100 dark:border-gray-700/80 shadow-sm hover:-translate-y-1 transition-all duration-300">
                <span class="text-sm sm:text-base md:text-lg lg:text-xl font-extrabold uppercase tracking-wider text-smanda-green">Harmonis</span>
            </div>
            <div class="bg-white dark:bg-gray-800/70 rounded-[14px] lg:rounded-[18px] py-4 px-3 sm:py-5 md:py-7 lg:py-9 flex items-center justify-center border border-gray-100 dark:border-gray-700/80 shadow-sm hover:-translate-y-1 transition-all duration-300">
                <span class="text-sm sm:text-base md:text-lg lg:text-xl font-extrabold uppercase tracking-wider text-smanda-yellow">Edukatif</span>
            </div>
            <div class="bg-white dark:bg-gray-800/70 rounded-[14px] lg:rounded-[18px] py-4 px-3 sm:py-5 md:py-7 lg:py-9 flex items-center justify-center border border-gray-100 dark:border-gray-700/80 shadow-sm hover:-translate-y-1 transition-all duration-300">
                <span class="text-sm sm:text-base md:text-lg lg:text-xl font-extrabold uppercase tracking-wider text-smanda-blue">Bersih</span>
            </div>
            <div class="bg-white dark:bg-gray-800/70 rounded-[14px] lg:rounded-[18px] py-4 px-3 sm:py-5 md:py-7 lg:py-9 flex items-center justify-center border border-gray-100 dark:border-gray-700/80 shadow-sm hover:-translate-y-1 transition-all duration-300">
                <span class="text-sm sm:text-base md:text-lg lg:text-xl font-extrabold uppercase tracking-wider text-smanda-red">Asri</span>
            </div>
            <div class="bg-white dark:bg-gray-800/70 rounded-[14px] lg:rounded-[18px] py-4 px-3 sm:py-5 md:py-7 lg:py-9 flex items-center justify-center border border-gray-100 dark:border-gray-700/80 shadow-sm hover:-translate-y-1 transition-all duration-300 col-span-2 md:col-span-1">
                <span class="text-sm sm:text-base md:text-lg lg:text-xl font-extrabold uppercase tracking-wider text-smanda-green">Tertib</span>
            </div>
        </div>
    </section>

    <!-- SECTION ABOUT / PROFIL VIDEO -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-[24px] py-12 sm:py-16 lg:py-[80px] relative overflow-hidden">
        <span class="absolute top-3 sm:top-4 md:top-5 lg:top-6 left-[20px] text-[3.2rem] sm:text-[5rem] md:text-[7rem] lg:text-[9rem] font-extrabold text-gray-200/50 dark:text-gray-800/60 leading-none whitespace-nowrap select-none pointer-events-none z-0">
            Profil
        </span>

        <div class="relative z-10 grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-[40px] items-center pt-7 sm:pt-12 md:pt-20 lg:pt-[85px]">
            <div class="md:col-span-5 flex flex-col justify-center">
                <span class="text-[0.65rem] sm:text-xs font-bold tracking-[1.5px] sm:tracking-[2px] text-smanda-green uppercase block mb-[8px]">Tentang Kami</span>
                <h2 class="text-xl sm:text-2xl md:text-3xl lg:text-[2.2rem] font-extrabold text-[#4a5568] dark:text-gray-100 leading-[1.2] mb-4 sm:mb-[20px]">
                    SMA Negeri 2 Medan
                </h2>
                <p class="text-[#4a5568] dark:text-gray-300 text-sm sm:text-[0.95rem] md:text-[1.02rem] leading-[1.75] sm:leading-[1.8] font-light mb-3 sm:mb-[16px]">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit. Quisque sollicitudin orci nisl, ut cursus dolor commodo vitae. Aenean vitae erat sagittis, congue enim egestas, auctor mi.
                </p>
                <p class="text-[#4a5568] dark:text-gray-300 text-sm sm:text-[0.95rem] md:text-[1.02rem] leading-[1.75] sm:leading-[1.8] font-light mb-5 sm:mb-[28px]">
                    Integer ullamcorper enim ac porta posuere. Curabitur sit amet ante non odio sodales imperdiet at quis lectus. Etiam dignissim vitae erat ac luctus.
                </p>
                <div>
                    <a href="{{ url('/profil/tentang') }}" class="inline-block bg-smanda-green text-white py-2.5 px-5 sm:py-[11px] sm:px-[26px] rounded-[8px] font-semibold text-[0.82rem] sm:text-[0.9rem] transition-all duration-300 hover:bg-smanda-green-dark">
                        Selengkapnya &rarr;
                    </a>
                </div>
            </div>

            <div class="md:col-span-7">
                <div class="relative w-full rounded-[16px] overflow-hidden shadow-sm bg-[#000] aspect-video">
                    <video controls controlsList="nodownload" poster="https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg" class="w-full h-full object-cover">
                        <source src="{{ asset('videos/contoh_video.mp4') }}" type="video/mp4">
                        Browsermu tidak mendukung pemutaran video.
                    </video>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION VISI & MISI -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-[24px] py-12 sm:py-16 lg:py-[80px] border-t border-gray-200/60 dark:border-gray-800 relative overflow-hidden">
        <span class="absolute top-3 sm:top-4 md:top-5 lg:top-6 left-[20px] text-[3.2rem] sm:text-[5rem] md:text-[7rem] lg:text-[9rem] font-extrabold text-gray-200/50 dark:text-gray-800/60 leading-none whitespace-nowrap select-none pointer-events-none z-0">
            Landasan
        </span>

        <div class="relative z-10 pt-7 sm:pt-12 md:pt-20 lg:pt-[85px]">
            <div class="mb-6 sm:mb-[36px]">
                <span class="text-[0.65rem] sm:text-xs font-bold tracking-[1.5px] sm:tracking-[2px] text-smanda-green uppercase block mb-[6px]">Landasan Utama</span>
                <h2 class="text-xl sm:text-2xl md:text-3xl lg:text-[2.2rem] font-extrabold text-[#4a5568] dark:text-gray-100">Visi & Misi</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 lg:gap-[40px]">
                <div class="md:col-span-5">
                    <span class="text-[0.65rem] sm:text-xs font-bold text-smanda-red uppercase tracking-wider block mb-[10px]">Visi Sekolah</span>
                    <p class="text-[0.95rem] sm:text-[1.05rem] md:text-[1.2rem] font-normal text-[#2d3748] dark:text-gray-200 leading-[1.7] sm:leading-[1.75] italic">
                        “ Terwujudnya warga sekolah berakhlak mulia, disiplin, berdaya saing, dan mencintai lingkungan ”
                    </p>
                </div>

                <div class="md:col-span-7">
                    <span class="text-[0.65rem] sm:text-xs font-bold text-smanda-blue uppercase tracking-wider block mb-[14px]">Misi Sekolah</span>
                    <ol class="list-decimal list-inside space-y-2.5 sm:space-y-[12px] text-[#4a5568] dark:text-gray-300 text-sm sm:text-[0.95rem] md:text-[1rem] leading-[1.65] sm:leading-[1.7] font-light">
                        <li class="pl-1">Meningkatkan keimanan dan ketaqwaan dengan mengoptimalkan kegiatan keagamaan di sekolah.</li>
                        <li class="pl-1">Meningkatkan budaya disiplin dan tanggung jawab seluruh elemen sekolah.</li>
                        <li class="pl-1">Meningkatkan kualitas Sumber Daya Manusia (SDM) dalam kegiatan pembelajaran yang terintegrasi nilai kepramukaan.</li>
                        <li class="pl-1">Meningkatkan kualitas dan kuantitas sarana dan prasarana sekolah.</li>
                        <li class="pl-1">Meningkatkan kesadaran dalam pengelolaan dan pelestarian lingkungan sekolah yang hijau, bersih, nyaman, dan terawat.</li>
                        <li class="pl-1">Meningkatkan kemampuan akademik dan bakat yang sesuai dengan kebutuhan siswa pada konteks global.</li>
                        <li class="pl-1">Meningkatkan pelayanan bimbingan dan konseling kepada peserta didik secara intensif.</li>
                        <li class="pl-1">Meningkatkan jumlah lulusan yang melanjutkan ke perguruan tinggi negeri terbaik.</li>
                        <li class="pl-1">Meningkatkan hubungan baik dengan unsur stakeholder dalam pengembangan sekolah.</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION ARTIKEL & BERITA -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-[24px] py-12 sm:py-16 lg:py-[80px] border-t border-gray-200/60 dark:border-gray-800 relative overflow-hidden">
        <span class="absolute top-3 sm:top-4 md:top-5 lg:top-6 left-[20px] text-[3.2rem] sm:text-[5rem] md:text-[7rem] lg:text-[9rem] font-extrabold text-gray-200/50 dark:text-gray-800/60 leading-none whitespace-nowrap select-none pointer-events-none z-0">
            Informasi
        </span>

        <div class="relative z-10 pt-7 sm:pt-12 md:pt-20 lg:pt-[85px]">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-6 sm:mb-[36px]">
                <div>
                    <span class="text-[0.65rem] sm:text-xs font-bold tracking-[1.5px] sm:tracking-[2px] text-smanda-green uppercase block mb-[6px]">Pusat Informasi</span>
                    <h2 class="text-xl sm:text-2xl md:text-3xl lg:text-[2.2rem] font-extrabold text-[#4a5568] dark:text-gray-100">Kabar Terbaru</h2>
                </div>
                <a href="{{ url('/berita') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-smanda-green hover:underline mt-[10px] sm:mt-0">
                    Lihat Semua Berita &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-[36px]">
                <article class="flex flex-col justify-between group bg-white dark:bg-gray-800 p-4 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm transition-colors duration-300">
                    <div>
                        <div class="relative h-[180px] sm:h-[200px] md:h-[220px] overflow-hidden rounded-[12px] mb-[18px]">
                            <img src="https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg" alt="Judul Berita" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-[16px] left-[16px] bg-white/90 dark:bg-gray-900/90 text-gray-700 dark:text-gray-200 backdrop-blur-md text-[0.62rem] sm:text-[0.7rem] font-bold tracking-wider uppercase px-[12px] py-[4px] rounded-full">
                                Kegiatan
                            </span>
                        </div>
                        <span class="text-[0.7rem] sm:text-xs text-gray-400 block mb-[8px]">2026-05-24</span>
                        <h3 class="text-[1.02rem] sm:text-[1.1rem] md:text-[1.2rem] font-bold text-[#4a5568] dark:text-gray-100 leading-[1.35] mb-[10px] group-hover:text-smanda-green transition-colors line-clamp-2">
                            Peringatan Hari Pendidikan Nasional Berlangsung Khidmat di SMAN 2 Medan
                        </h3>
                        <p class="text-[0.82rem] sm:text-[0.88rem] md:text-[0.92rem] text-[#718096] dark:text-gray-400 font-light line-clamp-3 leading-[1.6] mb-[18px]">
                            Seluruh siswa dan tenaga pendidik mengikuti upacara bendera dalam rangka memperingati Hardiknas dengan penuh semangat.
                        </p>
                    </div>
                    <div>
                        <a href="{{ url('/berita/detail-1') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 group-hover:text-smanda-green transition-colors">
                            Baca Selengkapnya
                        </a>
                    </div>
                </article>

                <article class="flex flex-col justify-between group bg-white dark:bg-gray-800 p-4 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm transition-colors duration-300">
                    <div>
                        <div class="relative h-[180px] sm:h-[200px] md:h-[220px] overflow-hidden rounded-[12px] mb-[18px]">
                            <img src="https://tse2.mm.bing.net/th/id/OIP.qZAOvySOO5XS7LYVS_uj-wHaDt?r=0&rs=1&pid=ImgDetMain&o=7&rm=3" alt="Judul Berita" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-[16px] left-[16px] bg-white/90 dark:bg-gray-900/90 text-gray-700 dark:text-gray-200 backdrop-blur-md text-[0.62rem] sm:text-[0.7rem] font-bold tracking-wider uppercase px-[12px] py-[4px] rounded-full">
                                Prestasi
                            </span>
                        </div>
                        <span class="text-[0.7rem] sm:text-xs text-gray-400 block mb-[8px]">2026-05-18</span>
                        <h3 class="text-[1.02rem] sm:text-[1.1rem] md:text-[1.2rem] font-bold text-[#4a5568] dark:text-gray-100 leading-[1.35] mb-[10px] group-hover:text-smanda-green transition-colors line-clamp-2">
                            Siswa SMAN 2 Medan Raih Juara Olimpiade Sains Tingkat Provinsi
                        </h3>
                        <p class="text-[0.82rem] sm:text-[0.88rem] md:text-[0.92rem] text-[#718096] dark:text-gray-400 font-light line-clamp-3 leading-[1.6] mb-[18px]">
                            Kabar membanggakan datang dari tim olimpiade sains yang berhasil menorehkan prestasi gemilang di tingkat Sumatera Utara.
                        </p>
                    </div>
                    <div>
                        <a href="{{ url('/berita/detail-2') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 group-hover:text-smanda-green transition-colors">
                            Baca Selengkapnya
                        </a>
                    </div>
                </article>

                <article class="flex flex-col justify-between group bg-white dark:bg-gray-800 p-4 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm transition-colors duration-300">
                    <div>
                        <div class="relative h-[180px] sm:h-[200px] md:h-[220px] overflow-hidden rounded-[12px] mb-[18px]">
                            <img src="https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg" alt="Judul Berita" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-[16px] left-[16px] bg-white/90 dark:bg-gray-900/90 text-gray-700 dark:text-gray-200 backdrop-blur-md text-[0.62rem] sm:text-[0.7rem] font-bold tracking-wider uppercase px-[12px] py-[4px] rounded-full">
                                Pengumuman
                            </span>
                        </div>
                        <span class="text-[0.7rem] sm:text-xs text-gray-400 block mb-[8px]">2026-05-10</span>
                        <h3 class="text-[1.02rem] sm:text-[1.1rem] md:text-[1.2rem] font-bold text-[#4a5568] dark:text-gray-100 leading-[1.35] mb-[10px] group-hover:text-smanda-green transition-colors line-clamp-2">
                            Sosialisasi Penerimaan Peserta Didik Baru (PPDB)
                        </h3>
                        <p class="text-[0.82rem] sm:text-[0.88rem] md:text-[0.92rem] text-[#718096] dark:text-gray-400 font-light line-clamp-3 leading-[1.6] mb-[18px]">
                            Informasi lengkap mengenai jadwal, persyaratan, dan alur pendaftaran siswa baru SMAN 2 Medan.
                        </p>
                    </div>
                    <div>
                        <a href="{{ url('/berita/detail-3') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 group-hover:text-smanda-green transition-colors">
                            Baca Selengkapnya
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- SECTION PRESTASI MINGGUAN -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-[24px] py-12 sm:py-16 lg:py-[80px] border-t border-gray-200/60 dark:border-gray-800 relative overflow-hidden">
        <span class="absolute top-3 sm:top-4 md:top-5 lg:top-6 left-[20px] text-[3.2rem] sm:text-[5rem] md:text-[7rem] lg:text-[9rem] font-extrabold text-gray-200/50 dark:text-gray-800/60 leading-none whitespace-nowrap select-none pointer-events-none z-0">
            Prestasi
        </span>

        <div class="relative z-10 pt-7 sm:pt-12 md:pt-20 lg:pt-[85px]">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-6 sm:mb-[36px]">
                <div>
                    <span class="text-[0.65rem] sm:text-xs font-bold tracking-[1.5px] sm:tracking-[2px] text-smanda-green uppercase block mb-[6px]">Kebanggaan Smandu</span>
                    <h2 class="text-xl sm:text-2xl md:text-3xl lg:text-[2.2rem] font-extrabold text-[#4a5568] dark:text-gray-100">Prestasi Minggu Ini</h2>
                </div>
                <a href="{{ url('/akademik/prestasi') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-smanda-green hover:underline mt-[10px] sm:mt-0">
                    Lihat Semua Prestasi &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-[36px]">
                <article class="flex flex-col justify-between group bg-white dark:bg-gray-800 p-4 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm transition-colors duration-300">
                    <div>
                        <div class="relative h-[180px] sm:h-[200px] md:h-[220px] overflow-hidden rounded-[12px] mb-[18px]">
                            <img src="https://tse2.mm.bing.net/th/id/OIP.qZAOvySOO5XS7LYVS_uj-wHaDt?r=0&rs=1&pid=ImgDetMain&o=7&rm=3" alt="Prestasi 1" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-[16px] left-[16px] bg-smanda-yellow text-smanda-dark text-[0.62rem] sm:text-[0.7rem] font-bold tracking-wider uppercase px-[12px] py-[4px] rounded-full shadow-sm">
                                Nasional
                            </span>
                        </div>
                        <span class="text-[0.7rem] sm:text-xs text-gray-400 block mb-[8px]">Minggu Ini • 20 September 2026</span>
                        <h3 class="text-[1.02rem] sm:text-[1.1rem] md:text-[1.2rem] font-bold text-[#4a5568] dark:text-gray-100 leading-[1.35] mb-[10px] group-hover:text-smanda-green transition-colors line-clamp-2">
                            Juara 1 Olimpiade Sains Matematika Tingkat Nasional
                        </h3>
                        <p class="text-[0.82rem] sm:text-[0.88rem] md:text-[0.92rem] text-[#718096] dark:text-gray-400 font-light line-clamp-3 leading-[1.6] mb-[18px]">
                            Siswa SMAN 2 Medan berhasil memboyong medali emas pada ajang kompetisi sains nasional tingkat SMA.
                        </p>
                    </div>
                    <div>
                        <a href="{{ url('/akademik/prestasi') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 group-hover:text-smanda-green transition-colors">
                            Rincian Prestasi &rarr;
                        </a>
                    </div>
                </article>

                <article class="flex flex-col justify-between group bg-white dark:bg-gray-800 p-4 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm transition-colors duration-300">
                    <div>
                        <div class="relative h-[180px] sm:h-[200px] md:h-[220px] overflow-hidden rounded-[12px] mb-[18px]">
                            <img src="https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg" alt="Prestasi 2" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-[16px] left-[16px] bg-smanda-blue text-white text-[0.62rem] sm:text-[0.7rem] font-bold tracking-wider uppercase px-[12px] py-[4px] rounded-full shadow-sm">
                                Provinsi
                            </span>
                        </div>
                        <span class="text-[0.7rem] sm:text-xs text-gray-400 block mb-[8px]">Minggu Ini • 18 September 2026</span>
                        <h3 class="text-[1.02rem] sm:text-[1.1rem] md:text-[1.2rem] font-bold text-[#4a5568] dark:text-gray-100 leading-[1.35] mb-[10px] group-hover:text-smanda-green transition-colors line-clamp-2">
                            Medali Emas Kejuaraan Basket Pelajar Sumatera Utara
                        </h3>
                        <p class="text-[0.82rem] sm:text-[0.88rem] md:text-[0.92rem] text-[#718096] dark:text-gray-400 font-light line-clamp-3 leading-[1.6] mb-[18px]">
                            Tim Basket Utama SMAN 2 Medan kembali mempertahankan gelar juara usai menumbangkan lawan di babak final.
                        </p>
                    </div>
                    <div>
                        <a href="{{ url('/akademik/prestasi') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 group-hover:text-smanda-green transition-colors">
                            Rincian Prestasi &rarr;
                        </a>
                    </div>
                </article>

                <article class="flex flex-col justify-between group bg-white dark:bg-gray-800 p-4 rounded-[16px] border border-gray-100 dark:border-gray-700 shadow-sm transition-colors duration-300">
                    <div>
                        <div class="relative h-[180px] sm:h-[200px] md:h-[220px] overflow-hidden rounded-[12px] mb-[18px]">
                            <img src="https://asset-2.tstatic.net/medan/foto/bank/images/Peringatan-Hari-Pendidikan-Nasional-di-SMA-Negeri-2-Medan.jpg" alt="Prestasi 3" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-[16px] left-[16px] bg-smanda-red text-white text-[0.62rem] sm:text-[0.7rem] font-bold tracking-wider uppercase px-[12px] py-[4px] rounded-full shadow-sm">
                                Kota Medan
                            </span>
                        </div>
                        <span class="text-[0.7rem] sm:text-xs text-gray-400 block mb-[8px]">Minggu Lalu • 12 September 2026</span>
                        <h3 class="text-[1.02rem] sm:text-[1.1rem] md:text-[1.2rem] font-bold text-[#4a5568] dark:text-gray-100 leading-[1.35] mb-[10px] group-hover:text-smanda-green transition-colors line-clamp-2">
                            Juara Terbaik Lomba Debat Bahasa Inggris Tingkat Kota
                        </h3>
                        <p class="text-[0.82rem] sm:text-[0.88rem] md:text-[0.92rem] text-[#718096] dark:text-gray-400 font-light line-clamp-3 leading-[1.6] mb-[18px]">
                            Siswa SMANDA meraih penghargaan Best Speaker pada ajang kompetisi debat antar sekolah se-Kota Medan.
                        </p>
                    </div>
                    <div>
                        <a href="{{ url('/akademik/prestasi') }}" class="text-[0.7rem] sm:text-xs font-bold uppercase tracking-wider text-[#4a5568] dark:text-gray-300 group-hover:text-smanda-green transition-colors">
                            Rincian Prestasi &rarr;
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- SECTION SAMBUTAN KEPALA SEKOLAH -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-[24px] py-12 sm:py-16 lg:py-[80px] border-t border-gray-200/60 dark:border-gray-800 relative overflow-hidden">
        <span class="absolute top-3 sm:top-4 md:top-5 lg:top-6 left-[20px] text-[3.2rem] sm:text-[5rem] md:text-[7rem] lg:text-[9rem] font-extrabold text-gray-200/50 dark:text-gray-800/60 leading-none whitespace-nowrap select-none pointer-events-none z-0">
            Kepala Sekolah
        </span>

        <div class="relative z-10 pt-10 sm:pt-16 md:pt-24 lg:pt-[100px] xl:pt-[120px]">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-[40px] items-center">
                <div class="lg:col-span-5">
                    <div class="relative w-full max-w-[380px] mx-auto lg:mx-0 rounded-[16px] overflow-hidden shadow-sm bg-gray-100 dark:bg-gray-800">
                        <img src="{{ asset('images/kepsek.jpg') }}" alt="Foto Kepala Sekolah" class="w-full h-[300px] sm:h-[360px] lg:h-[420px] object-cover object-top">
                    </div>
                </div>

                <div class="lg:col-span-7 flex flex-col justify-center">
                    <span class="text-[0.65rem] sm:text-xs font-bold tracking-[1.5px] sm:tracking-[2px] text-smanda-green uppercase block mb-[8px]">Sambutan Kepala Sekolah</span>
                    <h2 class="text-xl sm:text-2xl md:text-[1.8rem] lg:text-[2rem] font-extrabold text-[#4a5568] dark:text-gray-100 leading-[1.2] mb-3 sm:mb-[16px]">
                        Membangun Generasi Unggul & Berkarakter
                    </h2>
                    <p class="text-[#4a5568] dark:text-gray-300 text-sm sm:text-[0.95rem] md:text-[1rem] leading-[1.75] sm:leading-[1.8] font-light mb-5 sm:mb-[24px]">
                        Selamat datang di portal resmi SMA Negeri 2 Medan. Mari bersama-sama mewujudkan lingkungan pendidikan yang harmonis, edukatif, bersih, asri, dan tertib demi masa depan peserta didik.
                    </p>
                    <div>
                        <a href="{{ route('profil.kepala-sekolah') }}" class="inline-block bg-smanda-green text-white py-2.5 px-5 sm:py-[11px] sm:px-[26px] rounded-[8px] font-semibold text-[0.82rem] sm:text-[0.9rem] transition-all duration-300 hover:bg-smanda-green-dark">
                            Profil & Sambutan Lengkap &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION ULASAN WEBSITE PENGUNJUNG -->
    <section class="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24 border-t border-gray-200/60 dark:border-gray-800 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
            <div>
                <span class="text-xs font-bold tracking-[2px] text-smanda-green uppercase block mb-2">Ulasan Pengunjung</span>
                <h2 class="text-2xl sm:text-3xl lg:text-[2.2rem] font-extrabold text-[#4a5568] dark:text-gray-100 leading-tight">
                    Ulasan Website <span class="text-smanda-green">SMA Negeri 2 Medan</span>
                </h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if(($rataRatingUlasan ?? null) !== null)
                    <div class="px-4 py-2 rounded-xl bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-700 text-sm font-extrabold text-amber-700 dark:text-amber-300">
                        ★ {{ number_format((float) $rataRatingUlasan, 1) }} ({{ $totalUlasanWebsite ?? 0 }} ulasan)
                    </div>
                @endif
                <a href="{{ route('ulasan.index') }}"
                   class="px-4 py-2 rounded-xl bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold transition-colors shadow-sm">
                    Tulis Ulasan &rarr;
                </a>
            </div>
        </div>

        @if(($ulasanWebsite ?? collect())->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                @foreach($ulasanWebsite as $rev)
                    <article class="bg-white dark:bg-gray-800 rounded-[16px] p-6 border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-3">
                                <div class="font-bold text-sm text-gray-900 dark:text-white truncate">{{ $rev->namaTampil() }}</div>
                                <span class="text-xs font-bold text-amber-500 shrink-0">{{ str_repeat('★', max(1, min(5, (int) $rev->rating))) }}</span>
                            </div>
                            <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed line-clamp-4">
                                {{ $rev->komentar }}
                            </p>
                        </div>
                        @if($rev->created_at)
                            <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-400">
                                {{ $rev->created_at->diffForHumans() }}
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="bg-white dark:bg-gray-800 rounded-[16px] p-6 border border-gray-100 dark:border-gray-700 text-sm text-gray-600 dark:text-gray-300 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-gray-500 dark:text-gray-400">
                    Belum ada ulasan website dari pengunjung. Bagikan masukan atau kesan Anda mengenai portal sekolah kami.
                </p>
                <a href="{{ route('ulasan.index') }}"
                   class="px-4 py-2 rounded-xl bg-smanda-green hover:bg-smanda-green-dark text-white text-xs font-bold shrink-0 text-center transition-colors">
                    Tulis Ulasan Pertama &rarr;
                </a>
            </div>
        @endif
    </section>

</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.dot');
        const sliderSection = slides[0]?.closest('section');
        let slideIndex = 0; // Mulai dari Slide 1
        let autoSlideTimer;

        function showSlide(index) {
            if (!slides.length) return;
            slideIndex = (index + slides.length) % slides.length;

            slides.forEach((slide, i) => {
                const isActive = i === slideIndex;
                slide.classList.toggle('active', isActive);
                slide.classList.toggle('opacity-100', isActive);
                slide.classList.toggle('opacity-0', !isActive);
                slide.classList.toggle('z-[1]', isActive);
                slide.classList.toggle('pointer-events-none', !isActive);
            });

            dots.forEach((dot, i) => {
                const isActive = i === slideIndex;
                dot.classList.toggle('active', isActive);
                dot.classList.toggle('w-[28px]', isActive);
                dot.classList.toggle('rounded-[12px]', isActive);
                dot.classList.toggle('bg-smanda-yellow', isActive);

                dot.classList.toggle('w-[8px]', !isActive);
                dot.classList.toggle('rounded-full', !isActive);
                dot.classList.toggle('bg-white/40', !isActive);
            });
        }

        function startAutoSlide() {
            clearInterval(autoSlideTimer);
            autoSlideTimer = setInterval(() => {
                showSlide(slideIndex + 1);
            }, 5000);
        }

        // Dipanggil oleh tombol < dan >
        window.moveSlide = function (step) {
            showSlide(slideIndex + step);
            startAutoSlide();
        };

        // Dipanggil oleh titik indikator (dots)
        window.currentSlide = function (index) {
            showSlide(index);
            startAutoSlide();
        };

        // Fitur geser (swipe) untuk layar HP
        if (sliderSection) {
            let startX = 0;
            sliderSection.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
            }, { passive: true });

            sliderSection.addEventListener('touchend', (e) => {
                const endX = e.changedTouches[0].clientX;
                const diff = startX - endX;
                if (Math.abs(diff) > 50) {
                    if (diff > 0) {
                        window.moveSlide(1);  // geser kiri -> next
                    } else {
                        window.moveSlide(-1); // geser kanan -> prev
                    }
                }
            }, { passive: true });
        }

        // Inisialisasi slide pertama dan auto-slide
        showSlide(0);
        startAutoSlide();
    });
</script>

@endsection