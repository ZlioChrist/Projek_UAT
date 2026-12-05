import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart' show kReleaseMode;

/// Konfigurasi aplikasi. Alamat situs bisa diganti saat build tanpa mengubah kode:
///
///   flutter build apk --release --dart-define=BASE_URL=https://wadahngopi.com
///   flutter run --dart-define=BASE_URL=http://192.168.1.10:8000   (uji lokal, build debug)
class AppConfig {
  AppConfig._();

  static const String baseUrl = kReleaseMode
      ? 'https://wadahngopi.com'
      : String.fromEnvironment(
          'BASE_URL',
          defaultValue: 'https://wadahngopi.com',
        );

  /// Ditambahkan ke User-Agent WebView agar web tahu sedang dibuka dari APK.
  /// Harus cocok dengan deteksi di resources/js/pwa.js (WadahNgopiApp/).
  static const String userAgentSuffix = 'WadahNgopiApp/1.0 (Android)';

  static const String notificationChannelId = 'wadahngopi_default';
  static const String notificationChannelName = 'Promo & status pesanan';
  static const String notificationChannelDescription =
      'Info promo kafe dan perubahan status pesanan WadahNgopi';

  static const Color espresso = Color(0xFF1A0F0A);
  static const Color coffee = Color(0xFF6F4E37);
  static const Color cream = Color(0xFFFFFDFB);
  static const Color amber = Color(0xFFF59E0B);

  static Uri get baseUri => Uri.parse(baseUrl);

  /// Host yang dibuka di dalam aplikasi. Selain ini dibuka di aplikasi lain
  /// (browser, WhatsApp, Maps, dll).
  static bool isInternalHost(String? host) {
    if (host == null || host.isEmpty) return false;
    final base = baseUri.host.toLowerCase();
    final candidate = host.toLowerCase();
    final bare = base.startsWith('www.') ? base.substring(4) : base;
    return candidate == base || candidate == bare || candidate == 'www.$bare';
  }

  /// Ubah path dari notifikasi (mis. /orders/ABC) menjadi URL lengkap yang aman.
  static Uri? resolveInternal(String? pathOrUrl) {
    if (pathOrUrl == null || pathOrUrl.trim().isEmpty) return null;
    final parsed = Uri.tryParse(pathOrUrl.trim());
    if (parsed == null) return null;
    if (parsed.hasScheme) {
      final isWeb = parsed.scheme == 'https' || parsed.scheme == 'http';
      return isWeb && isInternalHost(parsed.host) ? parsed : null;
    }
    if (!pathOrUrl.startsWith('/') || pathOrUrl.startsWith('//')) return null;
    return baseUri.resolve(pathOrUrl);
  }
}
