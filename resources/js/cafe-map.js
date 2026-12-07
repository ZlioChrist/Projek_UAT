import * as L from 'leaflet';
import { MarkerClusterGroup } from 'leaflet.markercluster';
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';

const coffeeGlyph = '<svg class="cafe-map-pin-symbol" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 8h12v7a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4V8Z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M9 5c0-1 .8-1.4.8-2.5M13 5c0-1 .8-1.4.8-2.5"/></svg>';
const locationGlyph = '<svg class="cafe-map-location-symbol" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>';
const accessibilityRadii = [
    { meters: 5000, color: '#cf947c' },
    { meters: 3000, color: '#d08a35' },
    { meters: 1000, color: '#8b5e3c' },
];

const cafeIcon = L.divIcon({
    className: 'cafe-map-pin-icon',
    html: `<span class="cafe-map-pin-face">${coffeeGlyph}</span>`,
    iconSize: [38, 38],
    iconAnchor: [19, 19],
    popupAnchor: [0, -22],
});

const additionalLocationIcon = L.divIcon({
    className: 'cafe-map-additional-pin-icon',
    html: `<span class="cafe-map-additional-face">${locationGlyph}</span>`,
    iconSize: [36, 36],
    iconAnchor: [18, 18],
    popupAnchor: [0, -20],
});

const mapControllers = new WeakMap();
const activeMapControllers = new Set();

function safeExternalUrl(value) {
    if (typeof value !== 'string' || value.trim() === '') return null;

    try {
        const url = new URL(value);
        return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
    } catch (error) {
        console.warn('Tautan peta tambahan tidak valid.', error);
        return null;
    }
}

function popupContent(cafe, wire, root) {
    const card = document.createElement('article');
    card.className = 'cafe-map-popup';

    if (cafe.point_type !== 'additional') {
        const image = document.createElement('img');
        image.className = 'cafe-map-popup-image';
        image.src = cafe.image;
        image.alt = '';
        image.loading = 'lazy';
        card.append(image);
    }

    const title = document.createElement('h2');
    title.textContent = cafe.name;
    card.append(title);

    const city = document.createElement('p');
    city.className = 'cafe-map-popup-category';
    city.textContent = cafe.point_type === 'additional'
        ? cafe.category
        : (cafe.city || 'Kedai Kopi');
    card.append(city);

    if (cafe.point_type !== 'additional' && cafe.street) {
        const street = document.createElement('p');
        street.className = 'cafe-map-popup-street';
        street.textContent = cafe.street;
        card.append(street);
    }

    if (cafe.point_type !== 'additional' && cafe.qgis_nearest_road_distance_meters !== null) {
        const nearestRoad = document.createElement('p');
        nearestRoad.className = 'cafe-map-popup-street';
        const roadName = cafe.qgis_nearest_road_name || 'tanpa nama';
        const distance = Number(cafe.qgis_nearest_road_distance_meters)
            .toLocaleString('id-ID', { maximumFractionDigits: 1 });
        nearestRoad.textContent = `Jalan terdekat (QGIS): ${roadName} · ${distance} m`;
        card.append(nearestRoad);
    }

    if (cafe.address) {
        const address = document.createElement('p');
        address.className = 'cafe-map-popup-address';
        address.textContent = cafe.address;
        card.append(address);
    }

    if (Array.isArray(cafe.facilities) && cafe.facilities.length > 0) {
        const facilities = document.createElement('div');
        facilities.className = 'cafe-map-popup-facilities';
        cafe.facilities.slice(0, 5).forEach((facility) => {
            const tag = document.createElement('span');
            tag.textContent = facility;
            facilities.append(tag);
        });
        card.append(facilities);
    }

    if (cafe.point_type !== 'additional' && cafe.match_score !== null) {
        const score = document.createElement('p');
        score.className = 'cafe-map-popup-score';
        score.textContent = `Match Score: ${cafe.match_score}%`;
        card.append(score);
    }

    const actions = document.createElement('div');
    actions.className = 'cafe-map-popup-actions';

    if (cafe.point_type === 'additional') {
        const mapsUrl = safeExternalUrl(cafe.google_maps_url);
        if (mapsUrl) {
            const mapsLink = document.createElement('a');
            mapsLink.href = mapsUrl;
            mapsLink.target = '_blank';
            mapsLink.rel = 'noopener noreferrer';
            mapsLink.textContent = 'Buka Google Maps';
            actions.append(mapsLink);
        }
    } else {
        const detailLink = document.createElement('a');
        detailLink.href = cafe.url;
        detailLink.textContent = 'Detail kafe';
        actions.append(detailLink);

        const routeButton = document.createElement('button');
        routeButton.type = 'button';
        routeButton.textContent = 'Lihat rute';
        routeButton.setAttribute('aria-label', `Lihat rute berkendara dari lokasi Anda ke ${cafe.name}`);
        routeButton.addEventListener('click', async () => {
            try {
                await wire.$call('calculateRoute', cafe.id);
            } catch (error) {
                const status = root.querySelector('[data-map-voice-status]');
                if (status) status.textContent = 'Permintaan rute gagal. Periksa koneksi lalu coba lagi.';
                console.error('Permintaan rute kafe gagal.', error);
            }
        });
        actions.append(routeButton);
    }

    card.append(actions);

    return card;
}

function distanceInKilometers(origin, destination) {
    const radians = (degrees) => degrees * Math.PI / 180;
    const latitudeDelta = radians(destination.latitude - origin.latitude);
    const longitudeDelta = radians(destination.longitude - origin.longitude);
    const originLatitude = radians(origin.latitude);
    const destinationLatitude = radians(destination.latitude);
    const rawHaversine = Math.sin(latitudeDelta / 2) ** 2
        + Math.cos(originLatitude) * Math.cos(destinationLatitude)
        * Math.sin(longitudeDelta / 2) ** 2;
    const haversine = Math.min(1, Math.max(0, rawHaversine));

    return 6371 * 2 * Math.atan2(Math.sqrt(haversine), Math.sqrt(1 - haversine));
}

function formatDistance(distanceKilometers) {
    if (distanceKilometers < 1) {
        return `${Math.round(distanceKilometers * 1000).toLocaleString('id-ID')} m`;
    }

    return `${distanceKilometers.toLocaleString('id-ID', { maximumFractionDigits: 1 })} km`;
}

function createMapController({ root, cafes, locations, wire }) {
    const element = root.querySelector('[data-cafe-map-canvas]');
    if (!element || mapControllers.has(element)) return;

    const map = L.map(element, {
        scrollWheelZoom: false,
        preferCanvas: true,
    });
    const tileLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
    });
    tileLayer.addTo(map);

    const markers = new MarkerClusterGroup({
        maxClusterRadius: 48,
        showCoverageOnHover: false,
        iconCreateFunction(cluster) {
            const count = cluster.getChildCount();
            return L.divIcon({
                className: 'cafe-map-cluster',
                html: `<span class="cafe-map-cluster-badge">${count}</span>`,
                iconSize: [44, 44],
                iconAnchor: [22, 22],
            });
        },
    });
    map.addLayer(markers);
    const cafeMarkers = new Map();

    const routeLayer = L.geoJSON(null, {
        style: {
            color: '#6f4e37',
            weight: 6,
            opacity: 0.9,
        },
    }).addTo(map);
    const reachabilityLayer = L.featureGroup().addTo(map);
    const originLayer = L.layerGroup().addTo(map);
    let currentCafes = [];
    let currentOrigin = null;

    const updateAccessibility = () => {
        const countElements = root.querySelectorAll('[data-map-accessibility-count]');
        if (currentOrigin === null) {
            countElements.forEach((element) => {
                element.textContent = 'Belum dihitung';
            });
            const summary = root.querySelector('[data-map-accessibility-summary]');
            if (summary) summary.textContent = 'Analisis jarak belum dihitung karena lokasi perangkat belum dibagikan. Gunakan tombol lokasi untuk menghitungnya.';
            return;
        }

        const cafeDistances = currentCafes.map((cafe) => ({
            cafe,
            distance: distanceInKilometers(currentOrigin, cafe),
        }));
        const bands = {
            '0-1': cafeDistances.filter(({ distance }) => distance <= 1).length,
            '1-3': cafeDistances.filter(({ distance }) => distance > 1 && distance <= 3).length,
            '3-5': cafeDistances.filter(({ distance }) => distance > 3 && distance <= 5).length,
            '5-plus': cafeDistances.filter(({ distance }) => distance > 5).length,
        };
        countElements.forEach((element) => {
            element.textContent = String(bands[element.dataset.mapAccessibilityCount] ?? 0);
        });

        const withinFiveKilometers = bands['0-1'] + bands['1-3'] + bands['3-5'];
        const nearest = cafeDistances.reduce((closest, candidate) => (
            closest === null || candidate.distance < closest.distance ? candidate : closest
        ), null);
        const summary = root.querySelector('[data-map-accessibility-summary]');
        if (summary) {
            const nearestText = nearest
                ? ` Kafe terdekat: ${nearest.cafe.name}, ${formatDistance(nearest.distance)} garis lurus.`
                : '';
            summary.textContent = currentCafes.length === 0
                ? 'Tidak ada kafe berkoordinat pada hasil saat ini untuk dianalisis.'
                : `${currentCafes.length} kafe pada hasil saat ini dianalisis; ${withinFiveKilometers} berada dalam radius garis lurus 5 km.${nearestText}`;
        }
    };

    const updateCafes = (nextCafes, nextLocations = [], fit = true) => {
        markers.clearLayers();
        cafeMarkers.clear();
        const validCafes = Array.isArray(nextCafes)
            ? nextCafes.filter((cafe) => Number.isFinite(cafe.latitude) && Number.isFinite(cafe.longitude))
            : [];
        const validLocations = Array.isArray(nextLocations)
            ? nextLocations.filter((location) => Number.isFinite(location.latitude) && Number.isFinite(location.longitude))
            : [];
        currentCafes = validCafes;
        const bounds = [];

        validCafes.forEach((cafe) => {
            const marker = L.marker([cafe.latitude, cafe.longitude], { icon: cafeIcon })
                .bindPopup(popupContent(cafe, wire, root), { maxWidth: 280 });
            markers.addLayer(marker);
            cafeMarkers.set(Number(cafe.id), marker);
            bounds.push([cafe.latitude, cafe.longitude]);
        });

        validLocations.forEach((location) => {
            const marker = L.marker([location.latitude, location.longitude], { icon: additionalLocationIcon })
                .bindPopup(popupContent(location, wire, root), { maxWidth: 280 });
            markers.addLayer(marker);
            bounds.push([location.latitude, location.longitude]);
        });

        if (currentOrigin !== null) {
            bounds.push([currentOrigin.latitude, currentOrigin.longitude]);
            const reachabilityBounds = reachabilityLayer.getBounds();
            if (reachabilityBounds.isValid()) {
                bounds.push(reachabilityBounds.getSouthWest(), reachabilityBounds.getNorthEast());
            }
        }

        if (fit && bounds.length > 0) {
            if (bounds.length === 1) {
                map.setView(bounds[0], 15);
            } else {
                map.fitBounds(bounds, { padding: [28, 28], maxZoom: 15 });
            }
        } else if (bounds.length === 0 && !map._loaded) {
            map.setView([-0.5, 117.15], 12);
        }

        if (pendingCafeFocus !== null) {
            const cafeId = pendingCafeFocus;
            pendingCafeFocus = null;
            focusCafe({ id: cafeId });
        }

        updateAccessibility();
    };

    const updateOrigin = (latitude, longitude) => {
        originLayer.clearLayers();
        reachabilityLayer.clearLayers();
        currentOrigin = null;
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
            updateAccessibility();
            return;
        }

        currentOrigin = { latitude, longitude };
        const origin = L.circleMarker([latitude, longitude], {
            radius: 9,
            color: '#fff',
            weight: 3,
            fillColor: '#2563eb',
            fillOpacity: 1,
        }).bindPopup('Lokasi perangkat Anda');
        origin.addTo(originLayer);
        accessibilityRadii.forEach((radius) => {
            L.circle([latitude, longitude], {
                radius: radius.meters,
                color: radius.color,
                weight: 2,
                opacity: 0.9,
                fill: false,
                dashArray: '5 7',
                interactive: false,
            }).addTo(reachabilityLayer);
        });
        const reachabilityBounds = reachabilityLayer.getBounds();
        if (reachabilityBounds.isValid()) {
            map.fitBounds(reachabilityBounds, { padding: [24, 24], maxZoom: 13 });
        } else {
            map.setView([latitude, longitude], Math.max(map.getZoom(), 13));
        }
        updateAccessibility();
    };

    const showRoute = (route) => {
        routeLayer.clearLayers();
        if (!route?.geometry) return;

        routeLayer.addData(route.geometry);
        const bounds = routeLayer.getBounds();
        if (bounds.isValid()) {
            map.fitBounds(bounds, { padding: [32, 32] });
        }
    };

    let pendingCafeFocus = null;
    const focusCafe = (cafe) => {
        const marker = cafeMarkers.get(Number(cafe?.id));
        if (!marker) {
            pendingCafeFocus = Number(cafe?.id) || null;
            return;
        }

        markers.zoomToShowLayer(marker, () => {
            map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 16), { duration: 0.6 });
            marker.openPopup();
        });
    };

    const setStatus = (message) => {
        const status = root.querySelector('[data-map-voice-status]');
        if (status) status.textContent = message;
    };

    root.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-map-focus]');
        if (!button) return;

        const marker = cafeMarkers.get(Number(button.dataset.mapFocus));
        if (!marker) return;

        focusCafe({ id: button.dataset.mapFocus });
    });

    root.addEventListener('click', (event) => {
        const voiceButton = event.target.closest?.('[data-map-voice-button]');
        if (!voiceButton) return;

        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            setStatus('Browser belum mendukung input suara. Silakan ketik perintah.');
            return;
        }

        const recognition = new SpeechRecognition();
        recognition.lang = 'id-ID';
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;
        voiceButton.disabled = true;
        setStatus('Mendengarkan. Silakan ucapkan kriteria kafe.');

        recognition.onresult = async (event) => {
            const transcript = event.results?.[0]?.[0]?.transcript?.trim();
            const commandInput = root.querySelector('#cafe-map-voice-command');
            if (!transcript || !commandInput) {
                setStatus('Ucapan belum dapat dikenali. Coba lagi atau ketik perintah.');
                return;
            }

            commandInput.value = transcript;
            commandInput.dispatchEvent(new Event('input', { bubbles: true }));
            setStatus(`Teks dikenali: “${transcript}”. Memproses filter…`);
            try {
                await wire.$set('voiceCommand', transcript);
                await wire.$call('applyVoiceCommand');
            } catch (error) {
                setStatus('Perintah suara gagal diproses. Coba lagi atau masukkan teks.');
                console.error('Perintah suara peta gagal diproses.', error);
            }
        };
        recognition.onerror = (event) => {
            const messages = {
                'not-allowed': 'Izin mikrofon ditolak. Aktifkan izin mikrofon atau ketik perintah.',
                'no-speech': 'Suara belum terdengar. Coba lagi atau ketik perintah.',
                'network': 'Pengenalan suara memerlukan koneksi internet. Ketik perintah sebagai alternatif.',
            };
            setStatus(messages[event.error] || 'Input suara gagal. Coba lagi atau ketik perintah.');
        };
        recognition.onend = () => {
            voiceButton.disabled = false;
        };

        try {
            recognition.start();
        } catch (error) {
            voiceButton.disabled = false;
            setStatus('Mikrofon belum siap. Coba lagi atau ketik perintah.');
            console.error('Tidak dapat memulai input suara.', error);
        }
    });

    root.addEventListener('click', (event) => {
        const locationButton = event.target.closest?.('[data-map-location-button]');
        if (!locationButton) return;

        if (!navigator.geolocation) {
            setStatus('Browser tidak mendukung lokasi perangkat.');
            return;
        }

        locationButton.disabled = true;
        setStatus('Meminta izin lokasi perangkat…');
        navigator.geolocation.getCurrentPosition(
            async (position) => {
                updateOrigin(position.coords.latitude, position.coords.longitude);
                try {
                    await wire.$call('setUserLocation', position.coords.latitude, position.coords.longitude);
                    setStatus('Lokasi berhasil didapatkan. Jalankan analisis untuk melihat kafe terdekat, atau pilih marker untuk melihat rute.');
                } catch (error) {
                    setStatus('Lokasi gagal disimpan. Coba ambil lokasi kembali.');
                    console.error('Lokasi perangkat gagal dikirim ke server.', error);
                } finally {
                    locationButton.disabled = false;
                }
            },
            (error) => {
                locationButton.disabled = false;
                const messages = {
                    1: 'Izin lokasi ditolak. Aktifkan izin lokasi atau gunakan peta tanpa rute.',
                    2: 'Lokasi tidak ditemukan. Periksa GPS perangkat dan coba lagi.',
                    3: 'Permintaan lokasi melewati batas waktu. Coba lagi.',
                };
                setStatus(messages[error.code] || 'Gagal mendapatkan lokasi perangkat.');
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 },
        );
    });

    wire.on('cafe-map-cafes-updated', (event) => {
        const detail = event?.detail ?? event;
        updateCafes(detail?.cafes, detail?.locations);
    });
    wire.on('cafe-map-origin-updated', (event) => {
        const detail = event?.detail ?? event;
        updateOrigin(detail?.latitude, detail?.longitude);
    });
    wire.on('cafe-map-route-updated', (event) => {
        const detail = event?.detail ?? event;
        showRoute(detail?.route);
    });
    wire.on('cafe-map-route-cleared', () => routeLayer.clearLayers());
    wire.on('cafe-map-focus-cafe', (event) => {
        const detail = event?.detail ?? event;
        focusCafe(detail?.cafe);
    });

    updateCafes(cafes, locations);
    window.requestAnimationFrame(() => map.invalidateSize());

    const controller = {
        invalidateSize() {
            window.requestAnimationFrame(() => map.invalidateSize({ pan: false }));
        },
        destroy() {
            map.remove();
            mapControllers.delete(element);
            activeMapControllers.delete(controller);
        },
    };
    mapControllers.set(element, controller);
    activeMapControllers.add(controller);
}

window.WadahNgopiCafeMap = {
    mount: createMapController,
    invalidateAll() {
        activeMapControllers.forEach((controller) => controller.invalidateSize());
    },
    destroyAll() {
        document.querySelectorAll('[data-cafe-map-canvas]').forEach((element) => {
            mapControllers.get(element)?.destroy();
        });
    },
};

document.addEventListener('livewire:navigating', () => {
    window.WadahNgopiCafeMap.destroyAll();
});
