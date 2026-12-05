<section @class(['cafe-map-page', 'cafe-map-page--embedded' => $embedded])>
    <header class="cafe-map-header">
        <a class="cafe-map-back-link" href="{{ route('explore') }}">
            <i class="ph-bold ph-arrow-left" aria-hidden="true"></i>
            Jelajahi kafe
        </a>
        <span class="cafe-map-eyebrow">
            <i class="ph-fill ph-map-trifold" aria-hidden="true"></i>
            Temukan kafe di Samarinda
        </span>
        <h1>Mau ngopi di mana?</h1>
        <p>Pilih cara mencari. Lokasi dan hasilnya akan terlihat pada peta.</p>
    </header>

    <div class="cafe-map-mode-picker" role="group" aria-label="Pilih cara mencari kafe">
        <button
            type="button"
            class="cafe-map-mode-option {{ $activeMode === 'search' ? 'is-active' : '' }}"
            wire:click="switchMode('search')"
            aria-pressed="{{ $activeMode === 'search' ? 'true' : 'false' }}"
        >
            <i class="ph-bold ph-microphone" aria-hidden="true"></i>
            <span>
                <strong>Cari dengan suara</strong>
                <small>Sebut nama kafe, fasilitas, atau jalan</small>
            </span>
        </button>
        <button
            type="button"
            class="cafe-map-mode-option {{ $activeMode === 'random' ? 'is-active' : '' }}"
            wire:click="switchMode('random')"
            aria-pressed="{{ $activeMode === 'random' ? 'true' : 'false' }}"
        >
            <i class="ph-bold ph-shuffle" aria-hidden="true"></i>
            <span>
                <strong>Pilih Acak</strong>
                <small>Temukan kafe yang tercatat buka</small>
            </span>
        </button>
    </div>

    @if($activeMode === 'search')
        <section class="cafe-map-mode-panel" aria-label="Cari kafe dengan suara atau teks">
            <form class="cafe-map-voice-form" wire:submit="applyVoiceCommand">
                <label for="cafe-map-voice-command">Apa yang kamu cari?</label>
                <div class="cafe-map-voice-input-row">
                    <textarea
                        id="cafe-map-voice-command"
                        wire:model="voiceCommand"
                        rows="2"
                        maxlength="500"
                        placeholder="Contoh: 212 Coffee atau kafe di Jalan Juanda 2 yang punya Wi-Fi"
                        aria-describedby="cafe-map-voice-status"
                    ></textarea>
                    <button class="cafe-map-mic-button" type="button" data-map-voice-button aria-label="Mulai input suara">
                        <i class="ph-bold ph-microphone" aria-hidden="true"></i>
                        <span>Ucapkan</span>
                    </button>
                    <button class="cafe-map-apply-button" type="submit" wire:loading.attr="disabled" wire:target="applyVoiceCommand">
                        <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                        Cari
                    </button>
                </div>
                <p class="cafe-map-status" id="cafe-map-voice-status" data-map-voice-status role="status" aria-live="polite">
                    Bisa juga ketik nama kafe, fasilitas, atau jalan. Contoh: “212 Coffee”, “kafe dengan parkir”, atau “Jalan Juanda 2”.
                </p>
                @error('voiceCommand')
                    <p class="cafe-map-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="cafe-map-suggestions" aria-label="Contoh pencarian">
                    <button type="button" wire:click="applySuggestedCommand('kafe dengan Wi-Fi dan stopkontak')">Wi-Fi &amp; stopkontak</button>
                    <button type="button" wire:click="applySuggestedCommand('kafe dengan parkir')">Parkir</button>
                    <button type="button" wire:click="applySuggestedCommand('kafe di Jalan Juanda 2')">Jalan Juanda 2</button>
                </div>
            </form>
        </section>
    @else
        <section class="cafe-map-mode-panel cafe-map-random-panel" aria-label="Pilih kafe secara acak">
            <div class="cafe-map-random-intro">
                <span class="cafe-map-random-icon" aria-hidden="true">
                    <i class="ph-fill ph-dice-five"></i>
                </span>
                <div>
                    <h2>Biar kami yang pilihkan</h2>
                    <p>Pilihan diambil dari kafe publik yang terdata buka dan memiliki titik peta.</p>
                </div>
            </div>
            <button type="button" class="cafe-map-random-button" wire:click="pickRandomCafe" wire:loading.attr="disabled" wire:target="pickRandomCafe">
                <i class="ph-bold ph-spinner-gap animate-spin" wire:loading wire:target="pickRandomCafe" aria-hidden="true"></i>
                <i class="ph-bold ph-shuffle" wire:loading.remove wire:target="pickRandomCafe" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="pickRandomCafe">Pilih Acak</span>
                <span wire:loading wire:target="pickRandomCafe">Memilih...</span>
            </button>
            @if($randomCafeMessage)
                <p class="cafe-map-random-message" role="status">{{ $randomCafeMessage }}</p>
            @endif
            @if($randomCafe)
                <a href="{{ $randomCafe['url'] }}" class="cafe-map-random-winner">
                    <img src="{{ $randomCafe['image'] }}" alt="" loading="lazy">
                    <span>
                        <strong>{{ $randomCafe['name'] }}</strong>
                        <small>{{ $randomCafe['address'] ?: $randomCafe['city'] }}</small>
                    </span>
                    <i class="ph-bold ph-arrow-up-right" aria-hidden="true"></i>
                </a>
            @endif
        </section>
    @endif

    <div class="cafe-map-location-controls">
        <button type="button" class="cafe-map-location-button" data-map-location-button>
            <i class="ph-bold ph-crosshair" aria-hidden="true"></i>
            Gunakan lokasi saya
        </button>
        @if($userLatitude !== null && $userLongitude !== null)
            <span class="cafe-map-location-readout">
                {{ number_format($userLatitude, 5, '.', '') }}, {{ number_format($userLongitude, 5, '.', '') }}
            </span>
        @endif
        @if($activeMode === 'search' && ($activeFeatures !== [] || $activeStreet !== null || $activeCafeName !== null))
            <button type="button" class="cafe-map-clear-button" wire:click="clearVoiceFilters">Hapus filter</button>
        @endif
    </div>

    <div class="cafe-map-route-guide" aria-label="Cara melihat rute">
        <strong>Cara melihat rute:</strong>
        <span>Gunakan lokasi saya → pilih pin kafe → tekan Lihat rute.</span>
        <p>Jalur, jarak, dan estimasi waktu berkendara ditampilkan; lalu lintas waktu nyata tidak diperhitungkan.</p>
    </div>

    @if($filterMessage)
        <p class="cafe-map-feedback cafe-map-success" role="status">{{ $filterMessage }}</p>
    @endif
    @if($filterError)
        <p class="cafe-map-feedback cafe-map-error" role="alert">{{ $filterError }}</p>
    @endif
    @if($routeMessage)
        <p class="cafe-map-feedback cafe-map-success" role="status">{{ $routeMessage }}</p>
    @endif
    @if($routeError)
        <p class="cafe-map-feedback cafe-map-error" role="alert">{{ $routeError }}</p>
    @endif

    @if($activeMode === 'search' && ($activeFeatures !== [] || $activeStreet !== null || $activeCafeName !== null))
        <div class="cafe-map-active-filters" aria-label="Filter aktif">
            @if($activeCafeName !== null)
                <span>Kafe: {{ $activeCafeName }}</span>
            @endif
            @foreach($activeFeatures as $feature)
                <span>{{ $feature['label'] }}</span>
            @endforeach
            @if($activeStreet !== null)
                <span><i class="ph-bold ph-road-horizon" aria-hidden="true"></i>{{ $activeStreet }}</span>
            @endif
        </div>
    @endif

    <div class="cafe-map-result-count" role="status" aria-live="polite">
        <strong>{{ count($mapCafes) }}</strong>
        <span>kafe pada peta</span>
        <small>dari {{ $publishedCafeCount }} kafe publik; peta hanya memuat koordinat valid</small>
        @if($mapLocations !== [])
            <small>· {{ count($mapLocations) }} lokasi tambahan</small>
        @endif
    </div>

    <div class="cafe-map-workspace">
        <div class="cafe-map-map-panel">
            <div
                class="cafe-map-canvas"
                data-cafe-map-canvas
                wire:ignore
                aria-label="Peta interaktif kedai kopi"
                role="region"
            ></div>
            <p class="cafe-map-attribution">
                Peta © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>.
                Garis rute menunjukkan jalan berkendara; lingkaran putus-putus menunjukkan radius garis lurus 1, 3, dan 5 km.
            </p>
        </div>

        <details class="cafe-map-results-panel">
            <summary class="cafe-map-disclosure-heading">
                <span>
                    <strong>Daftar kafe pada peta</strong>
                    <small>{{ count($mapCafes) }} hasil · pilih pin untuk melihat lokasi</small>
                </span>
                <span class="cafe-map-results-badge">{{ count($mapCafes) }}</span>
            </summary>
            <div class="cafe-map-results-list">
                @forelse($mapCafes as $cafe)
                    <article class="cafe-map-result-card" wire:key="map-cafe-{{ $cafe['id'] }}">
                        <img src="{{ $cafe['image'] }}" alt="" loading="lazy">
                        <div>
                            <h3>{{ $cafe['name'] }}</h3>
                            <p>{{ $cafe['address'] ?: 'Alamat belum tercatat' }}</p>
                            @if($cafe['street'])
                                <span class="cafe-map-street-label">{{ $cafe['street'] }}</span>
                            @endif
                            @if($cafe['qgis_nearest_road_distance_meters'] !== null)
                                <span class="cafe-map-street-label">
                                    Jalan terdekat (QGIS): {{ $cafe['qgis_nearest_road_name'] ?: 'tanpa nama' }}
                                    · {{ number_format($cafe['qgis_nearest_road_distance_meters'], 1, ',', '.') }} m
                                </span>
                            @endif
                            @if($cafe['match_score'] !== null)
                                <span class="cafe-map-score">Kecocokan {{ $cafe['match_score'] }}%</span>
                            @endif
                        </div>
                        <div class="cafe-map-card-actions">
                            <button type="button" data-map-focus="{{ $cafe['id'] }}" aria-label="Tampilkan {{ $cafe['name'] }} pada peta">
                                <i class="ph-bold ph-map-pin" aria-hidden="true"></i>
                            </button>
                            <a href="{{ $cafe['url'] }}" aria-label="Lihat detail {{ $cafe['name'] }}">Detail</a>
                        </div>
                    </article>
                @empty
                    <p class="cafe-map-empty">Belum ada kafe berkoordinat yang sesuai dengan pencarian ini.</p>
                    @if($activeCafeName !== null && $activeFeatures === [] && $activeStreet === null)
                        <p class="cafe-map-data-note">Kafe tersebut tercatat sebagai kafe publik, tetapi belum memiliki koordinat yang valid untuk ditampilkan pada peta.</p>
                    @endif
                @endforelse
            </div>
        </details>
    </div>

    <section class="cafe-map-accessibility" aria-labelledby="cafe-map-accessibility-title">
        <div class="cafe-map-accessibility-heading">
            <span>Analisis jarak lokal</span>
            <h2 id="cafe-map-accessibility-title">Jangkauan dari lokasi Anda</h2>
            <p>Jarak garis lurus ke kafe yang sedang tampil; ini bukan jarak atau waktu tempuh melalui jalan.</p>
        </div>
        <div class="cafe-map-accessibility-bands" aria-label="Jumlah kafe pada tiap zona jarak">
            <div>
                <strong data-map-accessibility-count="0-1">—</strong>
                <span>0–1 km</span>
            </div>
            <div>
                <strong data-map-accessibility-count="1-3">—</strong>
                <span>&gt;1–3 km</span>
            </div>
            <div>
                <strong data-map-accessibility-count="3-5">—</strong>
                <span>&gt;3–5 km</span>
            </div>
            <div>
                <strong data-map-accessibility-count="5-plus">—</strong>
                <span>&gt;5 km</span>
            </div>
        </div>
        <div class="cafe-map-accessibility-legend" aria-label="Cincin radius pada peta">
            <span><i class="cafe-map-radius-swatch cafe-map-radius-swatch--1" aria-hidden="true"></i>1 km</span>
            <span><i class="cafe-map-radius-swatch cafe-map-radius-swatch--3" aria-hidden="true"></i>3 km</span>
            <span><i class="cafe-map-radius-swatch cafe-map-radius-swatch--5" aria-hidden="true"></i>5 km</span>
        </div>
        <p class="cafe-map-accessibility-summary" data-map-accessibility-summary role="status" aria-live="polite">
            Gunakan lokasi saya untuk menghitung jarak ke kafe yang sedang tampil.
        </p>
    </section>

    <section class="cafe-map-road-analysis" aria-labelledby="cafe-map-road-title">
        <div class="cafe-map-road-heading">
            <div>
                <span>{{ $hasActiveCriteria ? 'Analisis berdasarkan data pencarian' : 'Analisis alamat' }}</span>
                <h2 id="cafe-map-road-title">{{ $hasActiveCriteria ? 'Analisis hasil pencarian' : 'Kafe per jalan' }}</h2>
                @if($hasActiveCriteria)
                    <p>
                        Analisis dihitung dari {{ count($mapCafes) }} kafe terpetakan yang cocok dengan {{ implode(', ', $analysisCriteria) }}.
                        Data fasilitas dan alamat mengikuti catatan yang tersedia.
                    </p>
                @elseif($hasUnrecognizedCommand)
                    <p>Permintaan belum cocok dengan fasilitas atau nama jalan yang tercatat. Angka di bawah adalah ringkasan umum data kafe pada peta, bukan hasil analisis permintaan tersebut.</p>
                @else
                    <p>Ringkasan berdasarkan alamat kafe publik yang memiliki titik peta. Nama jalan diambil dari alamat tercatat, bukan pengukuran jarak ke ruas jalan.</p>
                @endif
            </div>
        </div>
        <div class="cafe-map-road-stats" aria-label="Ringkasan analisis jalan">
            @if($activeFeatures !== [])
                <div>
                    <strong>{{ count($mapCafes) }}</strong>
                    <span>kafe cocok dengan minimal satu fasilitas</span>
                </div>
                <div>
                    <strong>{{ $fullyMatchingCafeCount }}</strong>
                    <span>memenuhi semua fasilitas</span>
                </div>
                <div>
                    <strong>{{ $partiallyMatchingCafeCount }}</strong>
                    <span>memenuhi sebagian fasilitas</span>
                </div>
            @elseif($hasActiveCriteria)
                <div>
                    <strong>{{ count($mapCafes) }}</strong>
                    <span>kafe sesuai kriteria</span>
                </div>
                <div>
                    <strong>{{ $cafesWithStreet }}</strong>
                    <span>hasil dengan nama jalan tercatat</span>
                </div>
                <div>
                    <strong>{{ $roadGroupCount }}</strong>
                    <span>nama jalan pada hasil</span>
                </div>
            @else
                <div>
                    <strong>{{ $cafesWithStreet }}</strong>
                    <span>kafe dengan nama jalan</span>
                </div>
                <div>
                    <strong>{{ $roadGroupCount }}</strong>
                    <span>nama jalan berbeda</span>
                </div>
                <div>
                    <strong>{{ $cafesWithoutStreet }}</strong>
                    <span>alamat tanpa nama jalan</span>
                </div>
            @endif
        </div>
        @if($activeFeatures !== [])
            <div class="cafe-map-active-filters" aria-label="Jumlah hasil untuk setiap fasilitas">
                @foreach($featureCoverage as $coverage)
                    <span>{{ $coverage['label'] }}: {{ $coverage['count'] }} kafe</span>
                @endforeach
            </div>
            <p class="cafe-map-data-note">Kafe yang cocok dengan sebagian fasilitas tetap ditampilkan dan diberi persentase kecocokan. Fasilitas yang tidak tercatat tidak dihitung sebagai tersedia.</p>
        @endif
        @if($hasActiveCriteria && $mapCafes === [])
            <p class="cafe-map-data-note">Belum ada kafe berkoordinat dalam data yang cocok dengan kriteria ini. Ini hanya menunjukkan data yang tersedia di aplikasi.</p>
        @endif
        <details class="cafe-map-road-list">
            <summary>
                <span>{{ $hasActiveCriteria ? 'Lihat jalan dan kafe yang sesuai' : 'Lihat nama jalan dan kafenya' }}</span>
                <i class="ph-bold ph-caret-down" aria-hidden="true"></i>
            </summary>
            <div class="cafe-map-road-grid">
                @forelse($roadAnalysis as $road)
                    <details class="cafe-map-road-card" wire:key="map-road-{{ md5($road['name']) }}">
                        <summary>
                            <span class="cafe-map-road-name">{{ $road['name'] }}</span>
                            <span class="cafe-map-road-count">{{ $road['count'] }}</span>
                        </summary>
                        @if($road['name'] !== 'Nama jalan belum tercantum')
                            <button type="button" class="cafe-map-road-filter" wire:click="filterByStreet(@js($road['name']))">
                                Tampilkan kafe ini
                            </button>
                        @endif
                        <ul>
                            @foreach($road['cafes'] as $roadCafe)
                                <li>
                                    <span>{{ $roadCafe['name'] }}</span>
                                    <small>ID {{ $roadCafe['id'] }}</small>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @empty
                    <p class="cafe-map-empty">Belum ada data alamat dari kafe yang cocok.</p>
                @endforelse
            </div>
        </details>
        <p class="cafe-map-data-note">
            Pengelompokan jalan memakai alamat tercatat. Untuk menghitung kedai yang benar-benar berada di setiap ruas, diperlukan layer jalan tervalidasi dan analisis spasial QGIS.
        </p>
    </section>

    <details class="cafe-map-data-downloads">
        <summary>
            <span>
                <strong>Data dan panduan QGIS</strong>
                <small>Unduh workbook, layer titik, fasilitas, dan ringkasan alamat</small>
            </span>
            <i class="ph-bold ph-caret-down" aria-hidden="true"></i>
        </summary>
        <div class="cafe-map-download-links">
            <a href="{{ asset('downloads/WadahNgopi_QGIS.xlsx') }}" download>
                <i class="ph-bold ph-file-xls" aria-hidden="true"></i>
                Workbook &amp; tutorial QGIS
            </a>
            <a href="{{ asset('downloads/wadahngopi_kafe_qgis.csv') }}" download>
                <i class="ph-bold ph-map-pin" aria-hidden="true"></i>
                CSV titik publik (72)
            </a>
            <a href="{{ asset('downloads/wadahngopi_kafe_lengkap_qgis.csv') }}" download>
                <i class="ph-bold ph-map-pin-line" aria-hidden="true"></i>
                CSV semua status (73)
            </a>
            <a href="{{ asset('downloads/wadahngopi_fasilitas_qgis.csv') }}" download>
                <i class="ph-bold ph-list-bullets" aria-hidden="true"></i>
                CSV fasilitas
            </a>
            <a href="{{ asset('downloads/wadahngopi_analisis_jalan_qgis.csv') }}" download>
                <i class="ph-bold ph-road-horizon" aria-hidden="true"></i>
                CSV analisis alamat per jalan
            </a>
            <a href="{{ asset('downloads/wadahngopi_lokasi_tambahan_qgis.csv') }}" download>
                <i class="ph-bold ph-map-pin-line" aria-hidden="true"></i>
                CSV lokasi tambahan
            </a>
        </div>
    </details>
</section>

@script
<script>
    window.WadahNgopiCafeMap.mount({
        root: $wire.$el,
        cafes: @js($mapCafes),
        locations: @js($mapLocations),
        wire: $wire,
    });
</script>
@endscript
