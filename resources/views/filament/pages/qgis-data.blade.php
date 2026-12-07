<x-filament-panels::page>
    <div class="space-y-6">
        <p class="max-w-3xl text-sm leading-6 text-gray-600 dark:text-gray-300">
            Data sumber dan panduan QGIS untuk mengelola peta WadahNgopi. File unduhan ini hanya tersedia untuk developer.
        </p>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($downloads as $download)
                <a
                    href="{{ route('admin.qgis-downloads.download', $download['key']) }}"
                    class="block rounded-xl border border-gray-200 bg-white p-5 transition hover:border-primary-400 hover:shadow-sm dark:border-white/10 dark:bg-gray-900"
                >
                    <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $download['label'] }}</span>
                    <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">{{ $download['description'] }}</span>
                    <span class="mt-4 inline-flex text-sm font-medium text-primary-600 dark:text-primary-400">Unduh file</span>
                </a>
            @endforeach
        </div>

        <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">Catatan analisis</h2>
            <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                Pengelompokan jalan memakai alamat tercatat. Untuk menghitung kedai yang benar-benar berada di setiap ruas,
                diperlukan layer jalan tervalidasi dan analisis spasial QGIS.
            </p>
        </section>
    </div>
</x-filament-panels::page>
