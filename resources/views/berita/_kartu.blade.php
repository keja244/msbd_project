<article class="bg-white dark:bg-gray-800 rounded-[18px] overflow-hidden border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all flex flex-col justify-between group">
    <a href="{{ route('berita.show', $item->slug) }}" class="block aspect-[16/10] bg-gray-100 dark:bg-gray-900 overflow-hidden">
        <img src="{{ $item->gambar_url }}"
             alt="{{ $item->judul }}"
             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
             loading="lazy">
    </a>

    <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark dark:text-smanda-green">
                    {{ $item->kategori_label ?: 'Umum' }}
                </span>
                @if($item->tanggal_terbit)
                    <time datetime="{{ $item->tanggal_terbit->toDateString() }}" class="text-xs text-gray-400">
                        {{ $item->tanggal_terbit->translatedFormat('d M Y') }}
                    </time>
                @endif
            </div>

            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white leading-snug mb-2 group-hover:text-smanda-green transition-colors">
                <a href="{{ route('berita.show', $item->slug) }}" class="no-underline">
                    {{ $item->judul }}
                </a>
            </h2>

            <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed line-clamp-3">
                {{ $item->ringkasan }}
            </p>
        </div>

        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700 flex items-center justify-end text-xs text-gray-500 dark:text-gray-400">
            <a href="{{ route('berita.show', $item->slug) }}" class="font-bold text-smanda-green hover:underline">
                Baca Selengkapnya &rarr;
            </a>
        </div>
    </div>
</article>
