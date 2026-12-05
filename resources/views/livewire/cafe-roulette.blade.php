{{-- Cafe Roulette — "Bingung? Putar Aja!" --}}
<div x-data="cafeRoulette(@this)">

    {{-- Floating Action Button --}}
    <button class="roulette-fab" id="roulette-fab-btn" type="button" aria-label="Bingung? Pilih acak atau cari dengan suara dan peta"
        title="Pilih acak atau cari kafe dengan suara dan peta" x-show="!$wire.isOpen" wire:click="openModal" @click="activeMode = 'random'"
        :class="{ 'is-dragging': fabDragging }" :style="fabStyle"
        @pointerdown="startFabDrag($event)" @pointermove="moveFab($event)"
        @pointerup="endFabDrag($event)" @pointercancel="endFabDrag($event)"
        @click.capture="if (suppressFabClick) { $event.preventDefault(); $event.stopImmediatePropagation(); suppressFabClick = false; }"
        x-transition:enter="transition ease-out duration-600"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100">
        <i class="ph-bold ph-sparkle" aria-hidden="true"></i>
        <span>Bingung?</span>
    </button>

    {{-- Modal Overlay --}}
    <template x-teleport="body">
        <div class="roulette-overlay" x-show="$wire.isOpen" x-cloak
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click.self="closeModal()">

            {{-- Modal Card --}}
            <div class="roulette-modal" :class="{ 'roulette-modal--map': activeMode === 'map' }" x-show="$wire.isOpen" role="dialog" aria-modal="true" aria-labelledby="roulette-title" x-transition:enter="transition ease-out duration-400"
                x-transition:enter-start="opacity-0 scale-90 translate-y-8"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95" @click.stop>

                {{-- Close --}}
                <button class="roulette-close" type="button" aria-label="Tutup asisten pilih kafe" @click="closeModal()">
                    <i class="ph-bold ph-x"></i>
                </button>

                {{-- Header --}}
                <div class="roulette-header">
                    <div class="roulette-emoji">
                        <i class="ph-fill ph-coffee"></i>
                    </div>
                    <span class="roulette-kicker">WadahNgopi · Asisten kafe</span>
                    <h2 class="roulette-title" id="roulette-title">Mau ngopi di mana?</h2>
                    <p class="roulette-subtitle">Pilih acak atau cari kafe dengan suara dan peta.</p>
                </div>

                <div class="roulette-mode-options" role="group" aria-label="Pilih cara mencari kafe">
                    <button type="button" :aria-pressed="activeMode === 'random'" :class="{ 'is-active': activeMode === 'random' }" @click="activeMode = 'random'">
                        <i class="ph-bold ph-dice-five" aria-hidden="true"></i>
                        <span>
                            <strong>Pilih Acak</strong>
                            <small>Temukan kafe yang sedang buka</small>
                        </span>
                    </button>
                    <button type="button" :aria-pressed="activeMode === 'map'" :class="{ 'is-active': activeMode === 'map' }"
                        @click="activeMode = 'map'; $nextTick(() => window.WadahNgopiCafeMap.invalidateAll())">
                        <i class="ph-bold ph-microphone" aria-hidden="true"></i>
                        <span>
                            <strong>Cari dengan suara &amp; peta</strong>
                            <small>Cari dan lihat hasil langsung di peta</small>
                        </span>
                    </button>
                </div>

                <div x-show="activeMode === 'random'">
                    <div class="roulette-random-panel">
                        <div class="roulette-voice-form-heading">
                            <span class="roulette-voice-step"><i class="ph-bold ph-sparkle"></i></span>
                            <div>
                                <h3>Biarkan kami memilihkan</h3>
                                <p>Kafe yang sedang buka akan dipilih secara acak.</p>
                            </div>
                        </div>

                        {{-- Stage --}}
                        <div class="roulette-stage" id="roulette-stage">
                            {{-- Cards will be injected by Alpine --}}
                            <template x-if="!spinning && !winnerData && candidates.length === 0">
                                <div class="roulette-empty">
                                    <span class="roulette-empty-icon"><i class="ph-fill ph-coffee"></i></span>
                                    <p class="roulette-empty-text">Tekan tombol di bawah untuk mulai memilih.</p>
                                </div>
                            </template>

                            {{-- Spinning cards (Alpine renders) --}}
                            <template x-for="(cafe, index) in displayCards" :key="'rc-'+index">
                                <div class="roulette-card" :class="{ 'is-winner': cafe.isWinner && showWinner }"
                                    :style="cafe.style">
                                    <img :src="cafe.image" :alt="cafe.name" class="roulette-card-img" loading="eager">
                                    <div class="roulette-card-info">
                                        <div class="roulette-card-name" x-text="cafe.name"></div>
                                        <div class="roulette-card-city">
                                            <i class="ph-fill ph-map-pin"></i>
                                            <span x-text="cafe.city"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Confetti --}}
                            <div class="confetti-container" x-show="showConfetti" id="confetti-box"></div>
                        </div>

                        {{-- No open cafe state --}}
                        <template x-if="noOpenCafe">
                            <div class="roulette-empty roulette-empty--no-open">
                                <span class="roulette-empty-icon"><i class="ph-fill ph-clock-countdown"></i></span>
                                <p class="roulette-empty-text">Belum ada kafe yang buka saat ini.</p>
                                <p class="roulette-empty-error" x-show="errorMessage" x-text="errorMessage"></p>
                            </div>
                        </template>

                        {{-- Spin Button --}}
                        <template x-if="!winnerData">
                            <button class="roulette-spin-btn" @click="doSpin()" :disabled="spinning || cooldown"
                                x-text="spinning ? 'Memilih kafe...' : (cooldown ? 'Tunggu sebentar' : 'Pilih kafe sekarang')">
                            </button>
                        </template>

                        {{-- Winner CTA --}}
                        <template x-if="winnerData && showWinner">
                            <div class="roulette-cta-group">
                                <a :href="winnerData.url" class="roulette-cta roulette-cta-primary" @click="closeModal()">
                                    <i class="ph-bold ph-arrow-right"></i>
                                    Lihat kafe
                                </a>
                                <button class="roulette-cta roulette-cta-secondary" @click="resetAndSpin()">
                                    <i class="ph-bold ph-arrows-clockwise"></i>
                                    Putar lagi
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <div x-show="activeMode === 'map'" x-cloak class="roulette-map-panel">
                    <livewire:cafe-map :embedded="true" />
                </div>

            <div x-show="false" x-cloak class="roulette-voice-search">
                <div class="roulette-voice-form-column">
                    <form class="roulette-voice-form" @submit.prevent="searchByVoice()">
                        <div class="roulette-voice-form-heading">
                            <span class="roulette-voice-step">01</span>
                            <div>
                                <h3>Cari dengan suara &amp; peta</h3>
                                <p>Gunakan pencarian suara di peta untuk melihat hasil dan lokasinya sekaligus.</p>
                            </div>
                        </div>
                        <label class="roulette-voice-field">
                            <span>Kriteria pencarian</span>
                            <textarea
                                wire:model="voiceCommand"
                                rows="3"
                                maxlength="500"
                                placeholder="Contoh: cari kafe dengan Wi-Fi dan stopkontak, atau tempat nyaman yang buka 24 jam."
                                aria-label="Kriteria pencarian kafe"
                            ></textarea>
                        </label>
                        <div class="roulette-voice-actions">
                            <button type="button" class="roulette-voice-button roulette-voice-mic" @click="startVoiceRecognition()" :disabled="isListening">
                                <i class="ph-bold ph-microphone"></i>
                                <span x-text="isListening ? 'Mendengarkan...' : 'Cari dengan suara'"></span>
                            </button>
                            <span class="roulette-voice-status" role="status" x-text="voiceStatus"></span>
                        </div>
                        <div class="roulette-voice-suggestions" aria-label="Contoh pencarian">
                            <span>Contoh cepat</span>
                            <button type="button" @click="searchSuggestion('Cari kafe dengan Wi-Fi dan stopkontak')">Wi-Fi · stopkontak</button>
                            <button type="button" @click="searchSuggestion('Cari kafe dengan mushola dan AC')">Mushola · AC</button>
                            <button type="button" @click="searchSuggestion('Cari kafe outdoor yang nyaman')">Outdoor · nyaman</button>
                            <button type="button" @click="searchSuggestion('Cari kafe cozy yang buka 24 jam')">Cozy · 24 jam</button>
                            <button type="button" @click="searchSuggestion('Boleh rekomendasi kafe dong?')">Rekomendasi umum</button>
                            <button type="button" @click="searchSuggestion('212 Coffee itu di jalan mana?', true)">Tanya alamat</button>
                            <button type="button" @click="searchSuggestion('Ada kafe yang dekat dengan lokasi saya saat ini?', true)">Dekat lokasi saya</button>
                        </div>
                        <label class="roulette-voice-speech-toggle">
                            <input type="checkbox" x-model="speakResultsAutomatically">
                            <span>Bacakan ringkasan hasil otomatis</span>
                        </label>
                        <div class="roulette-voice-filter">
                            <label class="roulette-voice-field">
                                <span>Area pencarian <small>Opsional</small></span>
                                <input
                                    type="text"
                                    wire:model="voiceLocationAddress"
                                    maxlength="200"
                                    autocomplete="street-address"
                                    placeholder="Contoh: Samarinda Ulu atau nama jalan"
                                >
                                <small>Kosongkan jika ingin mencari tanpa batas area.</small>
                            </label>
                            <button type="button" class="roulette-voice-location" @click="useCurrentLocation()" :disabled="isGettingLocation">
                                <i class="ph-bold ph-crosshair"></i>
                                <span x-text="isGettingLocation ? 'Mengambil lokasi...' : 'Gunakan lokasi GPS saya'"></span>
                            </button>
                            <label class="roulette-voice-field">
                                <span>Batas harga menu <small>Opsional</small></span>
                                <div class="roulette-voice-price-input">
                                    <span>Rp</span>
                                    <input type="number" wire:model="maxMenuPrice" min="0" max="1000000" step="1000" inputmode="numeric" aria-label="Batas harga menu">
                                </div>
                                <small>Isi 0 untuk mengabaikan batas harga.</small>
                            </label>
                        </div>
                        <details class="roulette-voice-details">
                            <summary>Privasi, lokasi, dan sumber peta</summary>
                            <p>Ucapan “dekat lokasi saya” akan meminta izin GPS. Jika lokasi awal diisi, alamat dikirim ke OpenStreetMap untuk mencari kafe terdekat. Pencarian dibatasi dan hasilnya disimpan sementara. Pengenalan dan pembacaan suara menggunakan fitur browser.</p>
                            <p class="roulette-voice-attribution">Peta dan hasil pencarian: <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">© OpenStreetMap contributors</a>. <a href="https://operations.osmfoundation.org/policies/nominatim/" target="_blank" rel="noopener noreferrer">Aturan penggunaan Nominatim</a>.</p>
                        </details>
                        <div class="roulette-voice-submit-row">
                            <button type="submit" class="roulette-voice-submit" wire:loading.attr="disabled" wire:target="searchNearbyByVoice">
                                <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                                <span wire:loading.remove wire:target="searchNearbyByVoice">Temukan kafe</span>
                                <span wire:loading wire:target="searchNearbyByVoice">Sedang mencari...</span>
                                <i class="ph-bold ph-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="roulette-voice-results" aria-live="polite">
                    @if ($voiceSearchError)
                        <p class="roulette-voice-error" role="alert">
                            <i class="ph-bold ph-warning-circle" aria-hidden="true"></i>
                            {{ $voiceSearchError }}
                        </p>
                    @endif
                    @if ($voiceSearchSummary)
                        <div class="roulette-voice-search-summary">
                            <i class="ph-fill ph-sparkle" aria-hidden="true"></i>
                            <p class="roulette-voice-summary" role="status">{{ $voiceSearchSummary }}</p>
                        </div>
                    @endif
                    @if ($voiceSearchSummary || $voiceSearchError)
                        <div class="roulette-voice-speech-controls">
                            <button type="button" class="roulette-voice-button" x-show="!isSpeaking" @click="speakSearchResults()">
                                <i class="ph-bold ph-speaker-high"></i>
                                Dengarkan hasil
                            </button>
                            <button type="button" class="roulette-voice-button" x-show="isSpeaking" @click="stopSpeaking()">
                                <i class="ph-bold ph-speaker-slash"></i>
                                Hentikan suara
                            </button>
                        </div>
                    @endif
                    @if ($voiceSearchLocationLabel)
                        <p class="roulette-voice-origin">
                            <i class="ph-fill ph-map-pin" aria-hidden="true"></i>
                            Titik pencarian: {{ $voiceSearchLocationLabel }}
                        </p>
                    @endif

                    @if (! $voiceSearchSummary && ! $voiceSearchError)
                        <div class="roulette-voice-empty-state">
                            <span class="roulette-voice-empty-icon"><i class="ph-fill ph-coffee"></i></span>
                            <h3>Tempat ngopi favoritmu dimulai di sini</h3>
                            <p>Sebutkan fasilitas, suasana, jam buka, atau tanyakan alamat kafe. Kami bantu carikan pilihan yang sesuai.</p>
                            <div><i class="ph-bold ph-check-circle"></i> Hasil dikelompokkan berdasarkan kecocokan</div>
                            <div><i class="ph-bold ph-speaker-high"></i> Ringkasan bisa dibacakan untukmu</div>
                        </div>
                    @elseif ($voiceSearchSummary && collect($voiceSearchGroups)->sum('count') === 0)
                        <div class="roulette-voice-empty-state is-no-results">
                            <span class="roulette-voice-empty-icon"><i class="ph-fill ph-magnifying-glass"></i></span>
                            <h3>Belum ketemu kafe yang pas</h3>
                            @if (collect($voiceSearchGroups)->contains('key', 'address'))
                                <p>Coba periksa ejaan nama kafe atau cari dengan nama yang lebih pendek.</p>
                            @else
                                <p>Coba ubah kriteria atau lokasi pencarianmu.</p>
                            @endif
                        </div>
                    @endif

                    @foreach ($voiceSearchGroups as $group)
                        @if ($group['count'] > 0)
                            <section class="roulette-voice-group is-{{ $group['key'] }}" aria-labelledby="voice-group-{{ $group['key'] }}">
                                <header>
                                    <div class="roulette-voice-group-heading">
                                        <span class="roulette-voice-group-icon" aria-hidden="true">
                                            @if ($group['key'] === 'complete')
                                                <i class="ph-fill ph-seal-check"></i>
                                            @elseif ($group['key'] === 'partial')
                                                <i class="ph-fill ph-check-circle"></i>
                                            @else
                                                <i class="ph-fill ph-info"></i>
                                            @endif
                                        </span>
                                        <div>
                                            <h3 id="voice-group-{{ $group['key'] }}">{{ $group['title'] }}</h3>
                                            <p>{{ $group['description'] }}</p>
                                        </div>
                                    </div>
                                    <span class="roulette-voice-group-count">{{ $group['count'] }}</span>
                                </header>
                                @foreach ($group['cafes'] as $cafe)
                                    <article class="roulette-voice-result {{ $group['key'] === 'complete' ? 'is-complete' : '' }}">
                                        <img src="{{ $cafe['image'] }}" alt="Foto {{ $cafe['name'] }}" loading="lazy">
                                        <div class="roulette-voice-result-copy">
                                            <div class="roulette-voice-result-title">
                                                <h4>{{ $cafe['name'] }}</h4>
                                                @if ($group['key'] === 'complete' && $loop->first)
                                                    <span>Paling cocok</span>
                                                @endif
                                            </div>
                                            <div class="roulette-voice-result-meta">
                                                <span><i class="ph-fill ph-map-pin" aria-hidden="true"></i>{{ $cafe['city'] ?: 'Lokasi belum tercatat' }}</span>
                                                @if ($cafe['distance_km'] !== null)
                                                    <span>{{ number_format($cafe['distance_km'], 1, ',', '.') }} km</span>
                                                @endif
                                                @if ($group['key'] !== 'address')
                                                    <span>
                                                        @if ($cafe['minimum_menu_price'] !== null)
                                                            Mulai Rp{{ number_format($cafe['minimum_menu_price'], 0, ',', '.') }}
                                                        @else
                                                            Harga belum tercatat
                                                        @endif
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($group['key'] === 'address')
                                                <p class="roulette-voice-result-address">
                                                    <i class="ph-bold ph-map-pin-line" aria-hidden="true"></i>
                                                    {{ $cafe['address'] ?: 'Alamat belum tercatat' }}
                                                </p>
                                            @elseif (! empty($cafe['address_match']))
                                                <p class="roulette-voice-result-address">
                                                    <i class="ph-bold ph-map-pin-line" aria-hidden="true"></i>
                                                    {{ $cafe['address'] ?: 'Alamat belum tercatat' }}
                                                </p>
                                            @endif
                                            @if ($group['key'] !== 'address')
                                                <div class="roulette-voice-facilities">
                                                    @forelse ($cafe['matched_facilities'] as $facility)
                                                        <span><i class="ph-bold ph-check" aria-hidden="true"></i>{{ $facility }}</span>
                                                    @empty
                                                        <span class="is-unrecorded">
                                                            @if ($group['title'] === 'Rekomendasi kafe')
                                                                Rekomendasi umum
                                                            @elseif (! empty($cafe['address_match']))
                                                                Alamat jalan cocok
                                                            @elseif ($cafe['missing_facilities'] === [])
                                                                Kafe di area ini
                                                            @else
                                                                Kriteria belum tercatat
                                                            @endif
                                                        </span>
                                                    @endforelse
                                                </div>
                                                @if ($cafe['missing_facilities'] !== [])
                                                    <small class="is-missing">Belum tercatat: {{ implode(', ', $cafe['missing_facilities']) }}</small>
                                                @endif
                                            @endif
                                            <a href="{{ $cafe['url'] }}" class="roulette-voice-result-link">
                                                Lihat detail kafe <i class="ph-bold ph-arrow-up-right" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </article>
                                @endforeach
                            </section>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </template>
</div>

@script
<script>
    Alpine.data('cafeRoulette', (wire) => ({
        activeMode: 'random',
        spinning: false,
        candidates: [],
        displayCards: [],
        winnerData: null,
        showWinner: false,
        showConfetti: false,
        cooldown: false,
        noOpenCafe: false,
        errorMessage: '',
        audioCtx: null,
        spinTimeout: null,
        fabDragging: false,
        fabMoved: false,
        suppressFabClick: false,
        fabPointerId: null,
        fabStartClientX: 0,
        fabStartClientY: 0,
        fabStartLeft: 0,
        fabStartTop: 0,
        fabStyle: '',
        isListening: false,
        isGettingLocation: false,
        voiceStatus: '',
        isSpeaking: false,
        speakResultsAutomatically: true,
        speechRequestId: 0,

        startVoiceRecognition() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                this.voiceStatus = 'Pengenalan suara belum didukung browser ini. Ketik kebutuhanmu atau coba Chrome/Edge.';
                return;
            }

            const recognition = new SpeechRecognition();
            recognition.lang = 'id-ID';
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;
            this.isListening = true;
            this.voiceStatus = 'Silakan ucapkan kebutuhan dan lokasi kafe.';

            recognition.onresult = async (event) => {
                const transcript = event.results?.[0]?.[0]?.transcript?.trim() || '';
                if (!transcript) return;

                await wire.set('voiceCommand', transcript);
                const address = this.extractStreetAddress(transcript);
                if (address) {
                    await wire.set('voiceLocationAddress', address);
                    await wire.set('voiceLatitude', null);
                    await wire.set('voiceLongitude', null);
                }

                this.voiceStatus = 'Perintah suara dikenali. Sedang mencari kafe...';
                await this.searchByVoice();
            };
            recognition.onerror = (event) => {
                const messages = {
                    'not-allowed': 'Izin mikrofon ditolak. Izinkan mikrofon di browser atau ketik kebutuhanmu.',
                    'service-not-allowed': 'Layanan pengenalan suara tidak tersedia. Ketik kebutuhanmu sebagai gantinya.',
                    'no-speech': 'Suara belum terdengar. Coba bicara lagi atau ketik kebutuhanmu.',
                    network: 'Layanan suara mengalami gangguan jaringan. Kamu bisa mengetik kebutuhanmu.',
                };
                this.voiceStatus = messages[event.error] || 'Suara tidak dapat dikenali. Coba lagi atau ketik kebutuhanmu.';
            };
            recognition.onend = () => {
                this.isListening = false;
                if (this.voiceStatus === 'Silakan ucapkan kebutuhan dan lokasi kafe.') {
                    this.voiceStatus = 'Belum ada suara yang dikenali. Coba lagi atau ketik kebutuhanmu.';
                }
            };

            try {
                recognition.start();
            } catch {
                this.isListening = false;
                this.voiceStatus = 'Mikrofon belum siap. Coba lagi atau ketik kebutuhanmu.';
            }
        },

        extractStreetAddress(transcript) {
            const match = transcript.match(/\b(?:di|dari|sekitar|dekat)\s+(?:jalan|jl\.?|jln\.?)\s+([^,.;!?]+)/i);
            if (!match) return '';

            const street = match[1]
                .split(/\s+(?=(?:mau|ingin|cari|tolong|dengan|yang|ada|harga|fasilitas)\b)/i)[0]
                .trim();

            return street ? `Jalan ${street}` : '';
        },

        isCurrentLocationRequest(command) {
            return /\b(?:(?:lokasi|posisi)\s+(?:saya|aku)(?:\s+(?:saat\s+ini|sekarang))?|(?:lokasi|posisi)\s+(?:saat\s+ini|sekarang)|(?:dekat|sekitar)(?:\s+(?:dengan|sama))?\s+(?:lokasi\s+)?(?:saya|aku|sini)|di\s+sekitar\s+(?:saya|lokasi\s+saya|sini)|terdekat(?:\s+(?:dari|dengan)\s+(?:saya|aku))?|near\s+me|nearby)\b/i.test(command);
        },

        useCurrentLocation(searchAfterSearch = false) {
            const reportLocationError = (message) => {
                this.voiceStatus = message;
                if (searchAfterSearch && this.speakResultsAutomatically) {
                    this.speakText(message);
                }
            };

            if (!navigator.geolocation) {
                reportLocationError('Browser ini tidak mendukung lokasi GPS. Isi alamat awal secara manual.');
                return;
            }
            if (!window.isSecureContext && location.hostname !== 'localhost') {
                reportLocationError('Lokasi GPS memerlukan HTTPS. Gunakan alamat awal sebagai gantinya.');
                return;
            }

            this.isGettingLocation = true;
            this.voiceStatus = 'Meminta izin lokasi perangkat...';
            navigator.geolocation.getCurrentPosition(async (position) => {
                try {
                    await wire.setVoiceLocation(position.coords.latitude, position.coords.longitude);
                    if (searchAfterSearch) {
                        this.voiceStatus = 'Lokasi didapatkan. Mencari kafe terdekat...';
                        await this.searchByVoice();
                    } else {
                        this.voiceStatus = 'Lokasi GPS siap digunakan.';
                    }
                } catch {
                    reportLocationError('Lokasi GPS gagal disimpan. Coba lagi.');
                } finally {
                    this.isGettingLocation = false;
                }
            }, (error) => {
                this.isGettingLocation = false;
                const messages = {
                    1: 'Izin lokasi ditolak. Izinkan lokasi di browser atau isi alamat awal.',
                    2: 'Lokasi perangkat tidak ditemukan. Coba lagi atau isi alamat awal.',
                    3: 'Permintaan lokasi terlalu lama. Coba lagi atau isi alamat awal.',
                };
                reportLocationError(messages[error.code] || 'Lokasi GPS gagal didapatkan. Isi alamat awal.');
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
        },

        async searchByVoice() {
            this.stopSpeaking();
            this.voiceStatus = 'Mencari kafe sesuai kebutuhan...';
            try {
                const command = wire.get('voiceCommand') || '';
                if (this.isCurrentLocationRequest(command)) {
                    const hasLatitude = wire.get('voiceLatitude') !== null;
                    const hasLongitude = wire.get('voiceLongitude') !== null;
                    if (!hasLatitude || !hasLongitude) {
                        await wire.set('voiceLocationAddress', '');
                        await wire.set('voiceLatitude', null);
                        await wire.set('voiceLongitude', null);
                        await wire.set('voiceSearchError', null);
                        await wire.set('voiceSearchSummary', null);
                        await wire.set('voiceSearchGroups', []);
                        await wire.set('voiceSearchLocationLabel', '');
                        this.useCurrentLocation(true);
                        return;
                    }
                }

                await wire.searchNearbyByVoice();
                if (this.speakResultsAutomatically) {
                    this.speakSearchResults();
                } else {
                    this.voiceStatus = 'Pencarian selesai. Tekan "Dengarkan hasil" untuk mendengarkan ringkasannya.';
                }
            } catch {
                this.voiceStatus = 'Pencarian gagal. Periksa perintah, lokasi, dan batas harga.';
                if (this.speakResultsAutomatically) {
                    this.speakText(this.voiceStatus);
                }
            }
        },

        async searchSuggestion(command, clearLocation = false) {
            await wire.set('voiceCommand', command);
            if (clearLocation) {
                await wire.set('voiceLocationAddress', '');
                await wire.set('voiceLatitude', null);
                await wire.set('voiceLongitude', null);
            }
            await this.searchByVoice();
        },

        buildSearchSpeech() {
            const error = wire.get('voiceSearchError');
            if (error) return error;

            const groups = wire.get('voiceSearchGroups') || [];
            const addressGroup = groups.find((group) => group.key === 'address');
            if (addressGroup) {
                const cafe = addressGroup.cafes?.[0];
                if (!cafe) return wire.get('voiceSearchSummary') || 'Kafe belum ditemukan.';
                return cafe.address
                    ? `${cafe.name} beralamat di ${cafe.address}.`
                    : `Alamat ${cafe.name} belum tercatat.`;
            }

            const complete = groups.find((group) => group.key === 'complete') || { count: 0, cafes: [] };
            const partial = groups.find((group) => group.key === 'partial') || { count: 0, cafes: [] };
            const unrecorded = groups.find((group) => group.key === 'unrecorded') || { count: 0, cafes: [] };

            let group;
            let speech;
            if (complete.count > 0) {
                group = complete;
                speech = complete.title === 'Kafe di sekitar lokasi'
                    ? `Saya menemukan ${complete.count} kafe di sekitar lokasi yang kamu sebutkan.`
                    : complete.title.startsWith('Kafe di Jalan ')
                        ? `Saya menemukan ${complete.count} kafe yang alamatnya cocok dengan ${complete.title.slice('Kafe di '.length)}.`
                    : complete.title === 'Rekomendasi kafe'
                        ? `Ini beberapa rekomendasi kafe untuk kamu.`
                        : `Saya menemukan ${complete.count} kafe yang cocok dengan semua kriteria yang kamu minta.`;
            } else if (partial.count > 0) {
                group = partial;
                speech = `Belum ada yang memenuhi semua kebutuhan. Saya menemukan ${partial.count} kafe yang cocok sebagian.`;
            } else if (unrecorded.count > 0) {
                group = unrecorded;
                speech = `Saya menemukan ${unrecorded.count} kafe, tetapi kriterianya belum tercatat.`;
            } else {
                return wire.get('voiceSearchSummary') || 'Maaf, belum ada kafe yang cocok dengan pencarianmu.';
            }

            const cafes = group.cafes || [];
            cafes.slice(0, 3).forEach((cafe, index) => {
                const criteria = (cafe.matched_facilities || []).join(' dan ');
                const city = cafe.city ? ` di ${cafe.city}` : '';
                const distance = cafe.distance_km !== null
                    ? `, berjarak ${Number(cafe.distance_km).toLocaleString('id-ID', { maximumFractionDigits: 1 })} kilometer`
                    : '';
                const menuPrice = cafe.minimum_menu_price !== null
                    ? `, menu mulai ${new Intl.NumberFormat('id-ID').format(cafe.minimum_menu_price)} rupiah`
                    : '';

                speech += ` Rekomendasi ${index + 1}: ${cafe.name}${city}${distance}${menuPrice}.`;
                if (criteria) speech += ` Kriteria yang cocok: ${criteria}.`;
            });

            return speech;
        },

        speakSearchResults() {
            this.speakText(this.buildSearchSpeech());
        },

        speakText(text) {
            if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
                this.voiceStatus = 'Pembacaan suara tidak didukung browser ini. Hasil tetap tersedia di layar.';
                return;
            }

            const requestId = ++this.speechRequestId;
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'id-ID';
            utterance.rate = 1;
            utterance.onend = () => {
                if (requestId !== this.speechRequestId) return;
                this.isSpeaking = false;
                this.voiceStatus = 'Pembacaan hasil selesai.';
            };
            utterance.onerror = () => {
                if (requestId !== this.speechRequestId) return;
                this.isSpeaking = false;
                this.voiceStatus = 'Suara tidak dapat diputar. Coba tombol dengarkan hasil lagi.';
            };

            this.isSpeaking = true;
            this.voiceStatus = 'Sedang membacakan hasil pencarian...';
            window.speechSynthesis.speak(utterance);
        },

        stopSpeaking() {
            this.speechRequestId++;
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
            this.isSpeaking = false;
        },

        getFabBounds() {
            const container = document.querySelector('.main-container');
            const rect = container?.getBoundingClientRect();

            return rect
                ? { left: rect.left, right: rect.right }
                : { left: 0, right: window.innerWidth };
        },

        startFabDrag(event) {
            if (event.button !== 0) return;

            const rect = event.currentTarget.getBoundingClientRect();
            this.fabPointerId = event.pointerId;
            this.fabMoved = false;
            this.fabStartClientX = event.clientX;
            this.fabStartClientY = event.clientY;
            this.fabStartLeft = rect.left;
            this.fabStartTop = rect.top;
            event.currentTarget.setPointerCapture(event.pointerId);
        },

        moveFab(event) {
            if (event.pointerId !== this.fabPointerId) return;

            const deltaX = event.clientX - this.fabStartClientX;
            const deltaY = event.clientY - this.fabStartClientY;
            if (!this.fabMoved && Math.hypot(deltaX, deltaY) < 7) return;

            event.preventDefault();
            this.fabMoved = true;
            this.fabDragging = true;

            const fab = event.currentTarget;
            const bounds = this.getFabBounds();
            const minLeft = Math.max(8, bounds.left + 8);
            const maxLeft = Math.max(minLeft, Math.min(window.innerWidth, bounds.right) - fab.offsetWidth - 8);
            const maxTop = Math.max(8, window.innerHeight - fab.offsetHeight - 8);
            const left = Math.min(Math.max(minLeft, this.fabStartLeft + deltaX), maxLeft);
            const top = Math.min(Math.max(8, this.fabStartTop + deltaY), maxTop);

            this.fabStyle = `left:${left}px;top:${top}px;right:auto;bottom:auto;`;
        },

        endFabDrag(event) {
            if (event.pointerId !== this.fabPointerId) return;
            this.fabPointerId = null;
            if (!this.fabMoved) return;

            const fab = event.currentTarget;
            const rect = fab.getBoundingClientRect();
            const bounds = this.getFabBounds();
            const minLeft = Math.max(8, bounds.left + 8);
            const maxLeft = Math.max(minLeft, Math.min(window.innerWidth, bounds.right) - fab.offsetWidth - 8);
            const left = Math.min(Math.max(rect.left, minLeft), maxLeft);
            const top = Math.min(Math.max(8, rect.top), Math.max(8, window.innerHeight - fab.offsetHeight - 8));

            this.fabStyle = `left:${left}px;top:${top}px;right:auto;bottom:auto;`;
            this.fabDragging = false;
            this.suppressFabClick = true;
            window.setTimeout(() => { this.suppressFabClick = false; }, 250);
        },

        async doSpin() {
            if (this.spinning || this.cooldown) return;
            this.spinning = true;
            this.showWinner = false;
            this.showConfetti = false;
            this.winnerData = null;
            this.displayCards = [];
            this.noOpenCafe = false;

            // Safety timeout: if spin takes longer than 10s, reset
            this.spinTimeout = setTimeout(() => {
                if (this.spinning) {
                    this.spinning = false;
                    this.noOpenCafe = true;
                }
            }, 10000);

            try {
                // Call Livewire method and wait for response
                await wire.spin();

                clearTimeout(this.spinTimeout);

                // Read data directly from Livewire properties
                // NOTE: Use wire.get if accessing public properties directly to ensure latest state
                const candidates = await wire.get('candidates');
                const winner = await wire.get('winner');

                if (!candidates || candidates.length === 0) {
                    this.spinning = false;
                    this.noOpenCafe = true;
                    return;
                }

                this.candidates = candidates;
                this.winnerData = winner;
                this.startAnimation();
            } catch (e) {
                clearTimeout(this.spinTimeout);
                this.spinning = false;
                this.noOpenCafe = true;
                this.errorMessage = e.message || 'Terjadi kesalahan teknis (' + e + ')';
                console.error('Roulette spin error:', e);
            }
        },

        resetAndSpin() {
            // Cancel any active cooldown so doSpin() won't be blocked
            this.cooldown = false;
            this.spinning = false;
            this.winnerData = null;
            this.showWinner = false;
            this.showConfetti = false;
            this.displayCards = [];
            this.noOpenCafe = false;
            this.$nextTick(() => this.doSpin());
        },

        startAnimation() {
            const total = this.candidates.length;
            if (total === 0) {
                this.spinning = false;
                return;
            }

            // Shuffle helper (Fisher-Yates)
            const shuffle = (arr) => {
                const a = [...arr];
                for (let i = a.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [a[i], a[j]] = [a[j], a[i]];
                }
                return a;
            };

            // - Random number of cycles (2-4) to keep it responsive
            // - Candidates shuffled differently each cycle
            let sequence = [];
            // Reduced cycles: 2-3 times through the list is enough for a "quick" feel
            const cycles = 2 + Math.floor(Math.random() * 2);

            for (let c = 0; c < cycles; c++) {
                const shuffled = shuffle(this.candidates);
                for (let i = 0; i < shuffled.length; i++) {
                    sequence.push({ ...shuffled[i], isWinner: false });
                }
            }

            // Add 2-4 extra random cards near the end for suspense
            const extraCards = 2 + Math.floor(Math.random() * 3);
            const nonWinners = this.candidates.filter(c => c.id !== this.winnerData.id);
            for (let i = 0; i < extraCards && nonWinners.length > 0; i++) {
                const pick = nonWinners[Math.floor(Math.random() * nonWinners.length)];
                sequence.push({ ...pick, isWinner: false });
            }

            // Final winner at the end
            sequence.push({ ...this.winnerData, isWinner: true });

            let step = 0;
            const totalSteps = sequence.length;

            const showNext = () => {
                if (step >= totalSteps) {
                    this.revealWinner();
                    return;
                }

                const card = sequence[step];
                
                // Calculate progress (0.0 to 1.0)
                const progress = step / totalSteps;
                const remaining = totalSteps - step;

                // --- NEW LOGIC: Physics-based "Friction" ---
                // 1. Base speed is fast (40-50ms)
                // 2. Friction kicks in only at the end (last ~25% or last 8 cards)
                // 3. Random "hiccups" to make it unpredictable

                let delay = 40; // Base fast speed

                if (remaining <= 8) {
                    // Final deceleration: Exponential slowdown
                    // The closer to 0 remaining, the higher the delay.
                    // f(x) = base + (factor / x)
                    const decelerationFactor = 300 + Math.random() * 200; 
                    delay = 40 + (decelerationFactor / Math.max(0.5, remaining * 0.5));
                } else if (Math.random() < 0.05 && progress > 0.3 && progress < 0.7) {
                    // Random "Hiccup" (5% chance in the middle): Unexpected brief pause
                    // Makes it feel like the wheel is "slipping" or "thinking"
                    delay = 150 + Math.random() * 100;
                } else {
                    // Normal cruising speed with slight jitter
                    delay = 40 + Math.random() * 10;
                }

                // Hard cap to prevent it from being too slow/boring
                delay = Math.min(delay, 700);

                this.displayCards = [{
                    ...card,
                    style: 'opacity: 1; transform: translateY(0) scale(1);',
                }];

                step++;
                
                // Transition out logic
                setTimeout(() => {
                    if (step < totalSteps) {
                        // Move current card up and fade out
                        this.displayCards = [{
                            ...card,
                            style: 'opacity: 0; transform: translateY(-40px) scale(0.9); transition: all 0.1s ease-in;',
                        }];
                    }
                    // Schedule next frame
                    // Subtracting a bit from delay for the timeout to make the loop tighter
                    setTimeout(showNext, delay * 0.8); 
                }, delay);
            };

            showNext();
        },

        revealWinner() {
            this.showWinner = true;
            this.displayCards = [{
                ...this.winnerData,
                isWinner: true,
                style: '',
            }];

            this.playDing();
            this.spawnConfetti();

            this.spinning = false;
            this.cooldown = true;
            setTimeout(() => { this.cooldown = false; }, 2000);
        },

        playDing() {
            try {
                if (!this.audioCtx) {
                    this.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                }
                const ctx = this.audioCtx;
                const t = ctx.currentTime;

                // "Correct Answer" — ascending triple tone (C5 → E5 → G5)
                const notes = [
                    { freq: 523, start: 0, dur: 0.12 }, // C5
                    { freq: 659, start: 0.12, dur: 0.12 }, // E5
                    { freq: 784, start: 0.24, dur: 0.35 }, // G5 (held longer)
                ];

                notes.forEach(note => {
                    const osc = ctx.createOscillator();
                    const harm = ctx.createOscillator();
                    const gain = ctx.createGain();

                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(note.freq, t + note.start);

                    // Soft harmonic overtone for richness
                    harm.type = 'triangle';
                    harm.frequency.setValueAtTime(note.freq * 2, t + note.start);

                    // Volume envelope
                    gain.gain.setValueAtTime(0, t + note.start);
                    gain.gain.linearRampToValueAtTime(0.18, t + note.start + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, t + note.start + note.dur + 0.15);

                    osc.connect(gain);
                    harm.connect(gain);
                    gain.connect(ctx.destination);

                    osc.start(t + note.start);
                    harm.start(t + note.start);
                    osc.stop(t + note.start + note.dur + 0.2);
                    harm.stop(t + note.start + note.dur + 0.2);
                });
            } catch (e) {
                // AudioContext not supported — silent fail
            }
        },

        spawnConfetti() {
            this.showConfetti = true;
            const container = document.getElementById('confetti-box');
            if (!container) return;

            container.innerHTML = '';
            const colors = ['#F59E0B', '#D97706', '#EF4444', '#10B981', '#3B82F6', '#8B5CF6', '#EC4899'];

            for (let i = 0; i < 30; i++) {
                const particle = document.createElement('div');
                particle.className = 'confetti-particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                particle.style.animationDelay = (Math.random() * 0.5) + 's';
                particle.style.animationDuration = (1 + Math.random() * 1) + 's';
                particle.style.width = (5 + Math.random() * 6) + 'px';
                particle.style.height = (5 + Math.random() * 6) + 'px';
                particle.style.borderRadius = Math.random() > 0.5 ? '50%' : '2px';
                container.appendChild(particle);
            }

            setTimeout(() => {
                this.showConfetti = false;
                if (container) container.innerHTML = '';
            }, 2500);
        },

        closeModal() {
            // Always allow close — force reset everything
            clearTimeout(this.spinTimeout);
            this.stopSpeaking();
            this.spinning = false;
            this.cooldown = false;
            wire.closeModal();
            this.displayCards = [];
            this.winnerData = null;
            this.showWinner = false;
            this.showConfetti = false;
            this.noOpenCafe = false;
            this.candidates = [];
        },
    }));
</script>
@endscript