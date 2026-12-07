# WadahNgopi — Aplikasi Android & iOS (Flutter WebView)

Modul 3 UAT: wadahngopi.com dikemas menjadi aplikasi seluler. Aplikasi membuka situs layar penuh
tanpa address bar, mendukung unggah bukti bayar, GPS (check-in/kafe terdekat),
mikrofon (pencarian suara), tarik-untuk-muat-ulang, tombol kembali Android, layar
offline, dan **push notification lewat Firebase Cloud Messaging (FCM) di Android**.

> Android WebView tidak mendukung Web Push milik PWA, jadi notifikasi di APK
> memakai FCM. Server Laravel mengirim ke dua kanal sekaligus: Web Push (browser/PWA)
> dan FCM (APK). Pengguna tidak perlu tahu bedanya.

## 1. Prasyarat

- Flutter SDK stable 3.24 atau lebih baru (`flutter doctor` tanpa error untuk Android)
- Android Studio + Android SDK (JDK bawaan Android Studio sudah cukup)
- Ponsel Android 7.0+ untuk APK rilis saat ini (API 24 ke atas)

## 2. Siapkan Firebase (wajib untuk notifikasi di APK)

1. Buka <https://console.firebase.google.com> → **Add project** (Google Analytics boleh dimatikan).
2. **Add app → Android**, isi package name **`com.akkreatif.wadahngopi`**, lalu unduh
   `google-services.json` dan simpan ke **`android/app/google-services.json`**.
3. Untuk server Laravel: **Project settings → Service accounts → Generate new private key**.
   Simpan file JSON itu di server, misalnya `storage/app/private/firebase-service-account.json`
   (jangan di folder `public`), lalu isi `.env` Laravel:

   ```env
   FCM_PROJECT_ID=id-proyek-firebase
   FCM_SERVICE_ACCOUNT_PATH=storage/app/private/firebase-service-account.json
   ```

   Lalu jalankan `php artisan config:clear` dan cek dengan `php artisan push:test --status`.

Tanpa `google-services.json`, APK tetap bisa dibuat dan dipakai, hanya saja tanpa push notification.
File `google-services.json`, file service account, dan keystore **jangan di-commit** ke Git.

## 3. Build APK

Jalankan di folder ini (`Mobile\wadahngopi_app`):

```powershell
# Sekali saja: melengkapi file pendukung (gradlew, dll). Tidak menimpa file yang sudah ada.
flutter create --platforms=android --org com.akkreatif --project-name wadahngopi .

flutter pub get
flutter build apk --release
```

Hasilnya: `build\app\outputs\flutter-apk\app-release.apk`. Salin ke ponsel lalu pasang
(izinkan "instal dari sumber ini" saat diminta). Secara default aplikasi membuka
`https://wadahngopi.com`. Untuk APK UAT yang sementara memakai tunnel HTTPS, berikan
alamat tunnel saat build:

```powershell
flutter build apk --release --dart-define=BASE_URL=https://alamat-tunnel-anda
```

Alamat tunnel akan tertanam di APK; jika alamat tunnel berubah atau tunnel berhenti,
APK tidak dapat mengakses server sampai dibuild ulang dengan alamat yang aktif.

Tanpa `android/key.properties`, APK rilis ditandatangani kunci debug — cukup untuk UAT/sideload.
Untuk Play Store, buat keystore dan `android/key.properties`:

```properties
storePassword=...
keyPassword=...
keyAlias=wadahngopi
storeFile=C:/path/ke/wadahngopi-release.jks
```

## 4. Build iOS

Proyek iOS sudah disiapkan, tetapi build dan penandatanganan iOS hanya dapat dilakukan di macOS
dengan Xcode. Untuk membagikan aplikasi, diperlukan Apple Developer account dan distribusi melalui
App Store atau TestFlight; pemasangan publik langsung dari website seperti APK Android tidak didukung.

Pengguna iPhone/iPad sudah dapat menambahkan versi web WadahNgopi dari Safari: buka `wadahngopi.com`,
ketuk **Bagikan → Tambahkan ke Layar Utama**. Ini adalah web app, bukan aplikasi native iOS.

1. Di Mac, buka `ios/Runner.xcworkspace` di Xcode.
2. Pada target **Runner → Signing & Capabilities**, pilih Apple Developer team dan pastikan bundle ID
   `com.akkreatif.wadahngopi`.
3. Jalankan:

   ```sh
   flutter pub get
   flutter build ipa --release --dart-define=BASE_URL=https://wadahngopi.com
   ```

4. Unggah hasil IPA ke App Store Connect melalui Xcode/Transporter, lalu rilis lewat App Store atau
   bagikan tautan undangan TestFlight. Setelah tautannya tersedia, ganti petunjuk web app di halaman unduh
   dengan tautan distribusi native iOS yang sebenarnya.

## 5. Uji dengan server lokal (opsional)

```powershell
# Di folder Laravel
php artisan serve --host=0.0.0.0 --port=8000

# Di folder ini, ponsel terhubung via USB / Wi-Fi yang sama
flutter run --dart-define=BASE_URL=http://192.168.1.10:8000
```

Build **debug** untuk pengujian lokal dapat memakai `http://`; build **release** gunakan
alamat HTTPS (misalnya URL tunnel sementara atau domain hosting).
Push di APK (FCM) tetap jalan walau server lokal, selama server bisa menghubungi internet.

## 6. Alur notifikasi di APK

1. Saat pertama dibuka, aplikasi meminta izin notifikasi (Android 13+).
2. Token FCM diserahkan ke halaman web lewat jembatan JavaScript
   (`getPushToken`), lalu web menyimpannya ke `/push/subscriptions` memakai sesi login aktif.
3. Saat status pesanan berubah atau admin mengirim promo, server mengirim ke token tersebut.
4. Notifikasi diketuk → aplikasi membuka halaman terkait (mis. `/orders/KODE`).

## 7. Keterbatasan yang perlu diketahui

- **Login Google** diblokir Google di dalam WebView; aplikasi membukanya di browser luar.
  Di dalam aplikasi gunakan login WhatsApp atau email/password.
- Tautan ke situs lain (WhatsApp, Google Maps, Instagram) dibuka di aplikasinya masing-masing.

## 8. Pemecahan masalah

| Gejala | Solusi |
|---|---|
| `version solving failed` saat `pub get` | `flutter pub upgrade --major-versions` |
| Peringatan versi Android Gradle Plugin/Kotlin | Ikuti versi yang disarankan pesan Flutter di `android/settings.gradle.kts` |
| Log "google-services.json tidak ditemukan" | Lihat langkah 2 |
| Notifikasi tidak muncul | Pastikan izin notifikasi aplikasi aktif, lalu di server jalankan `php artisan push:test --status` |
