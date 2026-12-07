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
                    <p class="cafe-map-empty">Belum ada kafe dengan titik lokasi yang cocok dengan pencarian ini.</p>
                    @if($activeCafeName !== null && $activeFeatures === [] && $activeStreet === null)
                        <p class="cafe-map-data-note">Data kafe ini ada, tetapi titik lokasinya belum cukup jelas untuk ditampilkan di peta.</p>
                    @endif
                @endforelse
            </div>
        </details>
    </div>

    <section class="cafe-map-road-analysis" aria-labelledby="cafe-map-road-title">
        <div class="cafe-map-road-heading">
            <div>
                <span>Analisis berbasis data</span>
                <h2 id="cafe-map-road-title">Analisis kafe dan fasilitasnya</h2>
                <p>Ringkasan hanya memakai kafe yang tampil di peta dan memiliki titik lokasi. Tekan tombol untuk mulai menghitung.</p>
            </div>
        </div>
        @if(!$analysisResult)
            <div class="cafe-map-analysis-prompt">
                @if($userLatitude !== null && $userLongitude !== null)
                    <p>Lokasi Anda sudah diterima. Tekan tombol untuk melihat kafe terdekat.</p>
                    <p>Jarak dihitung dari titik ke titik, bukan lewat jalan.</p>
                @else
                    <p>Tekan tombol untuk mulai. Aplikasi akan membandingkan fasilitas dan alamat yang tercatat.</p>
                @endif
                <button
                    type="button"
                    class="cafe-map-analysis-button"
                    wire:click="analyzeMapData"
                    wire:loading.attr="disabled"
                    wire:target="analyzeMapData"
                >
                    <i class="ph-bold ph-spinner-gap animate-spin" wire:loading wire:target="analyzeMapData" aria-hidden="true"></i>
                    <i class="ph-bold ph-chart-line-up" wire:loading.remove wire:target="analyzeMapData" aria-hidden="true"></i>
                    <span wire:loading.remove wire:target="analyzeMapData">{{ $userLatitude !== null && $userLongitude !== null ? 'Lihat analisis lokasi dan data' : 'Lihat analisis data' }}</span>
                    <span wire:loading wire:target="analyzeMapData">Sedang menghitung...</span>
                </button>
            </div>
        @else
            <p class="cafe-map-analysis-scope">
                @if($analysisResult['request_analysis']['location_only'])
                    <span>{{ $analysisResult['cafe_count'] }} kafe di peta, diurutkan dari yang terdekat.</span>
                @elseif($analysisResult['request_analysis']['used_comparison_data'])
                    <span>Belum ada yang cocok. Ringkasan memakai semua {{ $analysisResult['cafe_count'] }} kafe sebagai pembanding.</span>
                @else
                    <span>
                        {{ $analysisResult['cafe_count'] }} kafe dihitung
                        @if($hasActiveCriteria)
                            untuk {{ implode(', ', $analysisCriteria) }}
                        @else
                            tanpa permintaan khusus
                        @endif.
                    </span>
                @endif
                Hasil memakai data fasilitas dan alamat yang tercatat.
            </p>
            <section class="cafe-map-analysis-card" aria-labelledby="cafe-map-request-analysis-title">
                <h3 id="cafe-map-request-analysis-title">Hasil permintaan Anda</h3>
                <p class="cafe-map-analysis-caption">
                    @if($analysisResult['request_analysis']['request'] !== '')
                        Permintaan: “{{ $analysisResult['request_analysis']['request'] }}”
                    @else
                        Anda belum memasukkan permintaan khusus.
                    @endif
                </p>
                @if($analysisResult['request_analysis']['criteria'] !== [])
                    <p class="cafe-map-analysis-caption">
                        Yang berhasil dikenali: {{ implode(', ', $analysisResult['request_analysis']['criteria']) }}.
                    </p>
                @elseif(!$analysisResult['request_analysis']['recognized'])
                    <p class="cafe-map-analysis-caption">Kami belum memahami fasilitas atau alamat yang Anda sebutkan. Coba gunakan nama yang ada pada data kafe.</p>
                @endif
                <p class="cafe-map-analysis-request-summary">{{ $analysisResult['request_analysis']['summary'] }}</p>
                <div class="cafe-map-road-stats" aria-label="Kecocokan dengan yang Anda cari">
                    @if($analysisResult['request_analysis']['location_only'])
                        <div>
                            <strong>{{ $analysisResult['cafe_count'] }}</strong>
                            <span>kafe yang punya titik di peta</span>
                        </div>
                        <div>
                            @if($analysisResult['recommendations']['primary'])
                                @php($nearestDistanceKm = $analysisResult['recommendations']['primary']['distance_km'])
                                <strong>{{ $nearestDistanceKm < 1 ? number_format(round($nearestDistanceKm * 1000), 0, ',', '.').' m' : number_format($nearestDistanceKm, 1, ',', '.').' km' }}</strong>
                                <span>jarak dari titik Anda ke kafe terdekat</span>
                            @else
                                <strong>Tidak tersedia</strong>
                                <span>jarak belum tersedia</span>
                            @endif
                        </div>
                    @else
                        <div>
                            <strong>{{ $analysisResult['request_analysis']['result_count'] }}</strong>
                            <span>kafe yang cocok</span>
                        </div>
                        <div>
                            <strong>{{ number_format($analysisResult['request_analysis']['result_percentage'], 1, ',', '.') }}%</strong>
                            <span>dari {{ $analysisResult['request_analysis']['available_cafe_count'] }} kafe pada peta</span>
                        </div>
                        @if($activeFeatures !== [])
                            <div>
                                <strong>{{ $analysisResult['request_analysis']['fully_matching_count'] }}</strong>
                                <span>mencatat semua fasilitas yang Anda minta</span>
                            </div>
                            <div>
                                <strong>{{ $analysisResult['request_analysis']['partially_matching_count'] }}</strong>
                                <span>mencatat sebagian fasilitas yang Anda minta</span>
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            <section class="cafe-map-recommendations" aria-labelledby="cafe-map-recommendations-title">
                <h3 id="cafe-map-recommendations-title">Kesimpulan dan pilihan kafe</h3>
                <p class="cafe-map-analysis-request-summary">{{ $analysisResult['recommendations']['conclusion'] }}</p>

                @if($analysisResult['recommendations']['primary'])
                    @php($primaryRecommendation = $analysisResult['recommendations']['primary'])
                    <article class="cafe-map-recommendation-primary">
                        <img src="{{ $primaryRecommendation['image'] ?: asset('wadahngopi.png') }}" alt="" loading="lazy">
                        <div class="cafe-map-recommendation-content">
                            <span class="cafe-map-recommendation-label">Pilihan utama dari data</span>
                            <h4>{{ $primaryRecommendation['name'] }}</h4>
                            <p>{{ $primaryRecommendation['address'] ?: 'Alamat belum tercatat' }}</p>
                            @if($primaryRecommendation['reasons'] !== [])
                                <ul>
                                    @foreach($primaryRecommendation['reasons'] as $reason)
                                        <li>{{ $reason }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if($primaryRecommendation['recorded_features'] !== [])
                                <small>Fasilitas yang tercatat di data: {{ implode(', ', $primaryRecommendation['recorded_features']) }}.</small>
                            @endif
                            @if($primaryRecommendation['url'])
                                <a href="{{ $primaryRecommendation['url'] }}">Lihat detail kafe</a>
                            @endif
                        </div>
                    </article>
                @endif

                @php($recommendationOptions = $analysisResult['recommendations']['primary']
                    ? array_slice($analysisResult['recommendations']['options'], 1)
                    : $analysisResult['recommendations']['options'])
                @if($recommendationOptions !== [])
                    <h4 class="cafe-map-recommendation-options-title">
                        {{ $analysisResult['recommendations']['primary'] ? 'Pilihan lain' : 'Kafe yang cocok dengan pencarian' }}
                    </h4>
                    <div class="cafe-map-recommendation-options">
                        @foreach($recommendationOptions as $option)
                            <article class="cafe-map-recommendation-option" wire:key="map-recommendation-{{ $option['id'] }}">
                                <div>
                                    <h4>{{ $option['name'] }}</h4>
                                    <p>{{ $option['address'] ?: 'Alamat belum tercatat' }}</p>
                                    @foreach($option['reasons'] as $reason)
                                        <small>{{ $reason }}</small>
                                    @endforeach
                                </div>
                                @if($option['url'])
                                    <a href="{{ $option['url'] }}">Detail</a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="cafe-map-road-stats" aria-label="Ringkasan data yang dianalisis">
                <div>
                    <strong>{{ $analysisResult['cafe_count'] }}</strong>
                    <span>kafe yang dilihat</span>
                </div>
                <div>
                    <strong>{{ $analysisResult['cafes_with_street'] }}</strong>
                    <span>alamat yang menyebut nama jalan</span>
                </div>
                <div>
                    <strong>{{ $analysisResult['street_group_count'] }}</strong>
                    <span>nama jalan yang berbeda</span>
                </div>
                <div>
                    <strong>{{ $analysisResult['cafes_without_street'] }}</strong>
                    <span>alamat yang belum menyebut nama jalan</span>
                </div>
                <div>
                    <strong>{{ $analysisResult['cafes_with_feature_data'] }}</strong>
                    <span>kafe dengan catatan fasilitas</span>
                </div>
            </div>
            <p class="cafe-map-analysis-caption">
                Catatan yang tersedia: {{ number_format($analysisResult['street_data_coverage_percentage'], 1, ',', '.') }}% alamat menyebut nama jalan dan {{ number_format($analysisResult['feature_data_coverage_percentage'], 1, ',', '.') }}% kafe memiliki catatan fasilitas.
            </p>

            <div class="cafe-map-analysis-insights" aria-label="Kesimpulan berdasarkan data">
                <h3>Temuan dari data</h3>
                <ul>
                    @foreach($analysisResult['insights'] as $insight)
                        <li>{{ $insight }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="cafe-map-analysis-columns">
                <section class="cafe-map-analysis-card" aria-labelledby="cafe-map-features-title">
                    <h3 id="cafe-map-features-title">Fasilitas yang paling sering tercatat</h3>
                    @if($analysisResult['top_features'] !== [])
                        <ul class="cafe-map-analysis-feature-list">
                            @foreach($analysisResult['top_features'] as $feature)
                                <li>
                                    <span>{{ $feature['name'] }}</span>
                                    <strong>{{ $feature['count'] }} kafe · {{ number_format($feature['percentage'], 1, ',', '.') }}%</strong>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="cafe-map-data-note">Belum ada catatan fasilitas yang bisa dibandingkan.</p>
                    @endif
                </section>
                <section class="cafe-map-analysis-card" aria-labelledby="cafe-map-apriori-title">
                    <h3 id="cafe-map-apriori-title">Fasilitas yang sering muncul bersama (Apriori)</h3>
                    <p class="cafe-map-analysis-caption">Apriori mencari fasilitas yang sering tercatat di kafe yang sama.</p>
                    <ul class="cafe-map-analysis-insights">
                        <li>Pasangan harus muncul di minimal {{ $analysisResult['minimum_support_count'] }} kafe.</li>
                        <li>Dari kafe dengan fasilitas pertama, minimal {{ number_format($analysisResult['minimum_confidence_percentage'], 0, ',', '.') }}% juga harus mencatat fasilitas kedua.</li>
                        <li>Keduanya harus lebih sering muncul bersama daripada jika tidak berkaitan.</li>
                        <li>Ini pola dalam data, bukan bukti sebab-akibat.</li>
                    </ul>
                    @if($analysisResult['rules'] !== [])
                        <ul class="cafe-map-analysis-rule-list">
                            @foreach($analysisResult['rules'] as $rule)
                                <li>
                                    <strong>{{ $rule['antecedent'] }} bersama {{ $rule['consequent'] }}</strong>
                                    <span>{{ $rule['count'] }} kafe mencatat keduanya ({{ number_format($rule['support'], 1, ',', '.') }}% dari semua kafe).</span>
                                    <span>Dari kafe yang mencatat {{ $rule['antecedent'] }}, {{ number_format($rule['confidence'], 1, ',', '.') }}% juga mencatat {{ $rule['consequent'] }}.</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="cafe-map-analysis-request-summary">{{ $analysisResult['apriori_status'] }}</p>
                    @endif
                </section>
            </div>

            <section class="cafe-map-analysis-distance" aria-labelledby="cafe-map-accessibility-title">
                <div class="cafe-map-accessibility-heading">
                    <h3 id="cafe-map-accessibility-title">Jarak dari lokasi Anda</h3>
                    <p>Jarak dihitung dari titik lokasi Anda ke titik kafe di peta, bukan lewat jalan.</p>
                </div>
                <div class="cafe-map-accessibility-bands" aria-label="Jumlah kafe pada tiap zona jarak">
                    <div><strong data-map-accessibility-count="0-1">Belum dihitung</strong><span>0 sampai 1 km</span></div>
                    <div><strong data-map-accessibility-count="1-3">Belum dihitung</strong><span>Lebih dari 1 sampai 3 km</span></div>
                    <div><strong data-map-accessibility-count="3-5">Belum dihitung</strong><span>Lebih dari 3 sampai 5 km</span></div>
                    <div><strong data-map-accessibility-count="5-plus">Belum dihitung</strong><span>Lebih dari 5 km</span></div>
                </div>
                <div class="cafe-map-accessibility-legend" aria-label="Cincin radius pada peta">
                    <span><i class="cafe-map-radius-swatch cafe-map-radius-swatch--1" aria-hidden="true"></i>1 km</span>
                    <span><i class="cafe-map-radius-swatch cafe-map-radius-swatch--3" aria-hidden="true"></i>3 km</span>
                    <span><i class="cafe-map-radius-swatch cafe-map-radius-swatch--5" aria-hidden="true"></i>5 km</span>
                </div>
                <p class="cafe-map-accessibility-summary" data-map-accessibility-summary role="status" aria-live="polite">
                    Pilih "Gunakan lokasi saya" untuk melihat jarak ke kafe yang sedang tampil.
                </p>
            </section>

            <div class="cafe-map-analysis-method">
                <strong>Cara membaca hasil:</strong>
                <ul>
                    <li>Kecocokan dihitung dari fasilitas yang tercatat.</li>
                    <li>Nama jalan dihitung dari tulisan alamat.</li>
                    <li>Jarak adalah jarak antara dua titik, bukan jarak lewat jalan.</li>
                    <li>Apriori menunjukkan fasilitas yang sering ada bersama. Ini bukan sebab-akibat.</li>
                    <li>Hasil merangkum data yang ada, bukan ramalan kafe terbaik.</li>
                </ul>
            </div>

            <details class="cafe-map-road-list">
                <summary>
                    <span>Lihat rincian kafe per jalan</span>
                    <i class="ph-bold ph-caret-down" aria-hidden="true"></i>
                </summary>
                <div class="cafe-map-road-grid">
                    @forelse($analysisResult['streets'] as $road)
                        <details class="cafe-map-road-card" wire:key="map-road-{{ md5($road['name']) }}">
                            <summary>
                                <span class="cafe-map-road-name">{{ $road['name'] }}</span>
                                <span class="cafe-map-road-count">{{ $road['count'] }}</span>
                            </summary>
                            <ul>
                                @foreach($road['cafes'] as $roadCafe)
                                    <li><span>{{ $roadCafe }}</span></li>
                                @endforeach
                            </ul>
                        </details>
                    @empty
                        <p class="cafe-map-empty">Belum ada alamat dengan nama jalan yang dapat dianalisis.</p>
                    @endforelse
                </div>
            </details>
        @endif
    </section>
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
