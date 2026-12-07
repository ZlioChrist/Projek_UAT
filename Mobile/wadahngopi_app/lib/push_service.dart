import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import 'config.dart';

/// Dipanggil Firebase saat pesan datang ketika aplikasi di background/tertutup.
/// Notifikasi bertipe "notification" ditampilkan otomatis oleh Android, jadi
/// handler ini cukup memastikan Firebase siap.
@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
}

/// Push notification untuk APK. Android WebView tidak mendukung Web Push,
/// sehingga aplikasi memakai Firebase Cloud Messaging (FCM). Token FCM diserahkan
/// ke halaman web lewat jembatan JavaScript, lalu web menyimpannya ke server
/// dengan sesi login yang sedang aktif.
class PushService {
  PushService._();

  static final PushService instance = PushService._();

  final FlutterLocalNotificationsPlugin _local = FlutterLocalNotificationsPlugin();
  final StreamController<String> _openUrlController = StreamController<String>.broadcast();
  final StreamController<String> _tokenController = StreamController<String>.broadcast();

  bool _available = false;
  String? _token;

  /// URL dari notifikasi yang membuka aplikasi saat masih tertutup.
  String? pendingUrl;

  /// true jika Firebase berhasil diinisialisasi (google-services.json tersedia saat build).
  bool get isAvailable => _available;

  /// Path/URL yang harus dibuka di WebView ketika notifikasi diketuk.
  Stream<String> get onOpenUrl => _openUrlController.stream;

  /// Token FCM baru (setelah izin diberikan atau token diperbarui Firebase).
  Stream<String> get onToken => _tokenController.stream;

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    AppConfig.notificationChannelId,
    AppConfig.notificationChannelName,
    description: AppConfig.notificationChannelDescription,
    importance: Importance.high,
  );

  Future<void> init() async {
    try {
      await Firebase.initializeApp();
    } catch (error) {
      debugPrint('Firebase tidak aktif (google-services.json belum dipasang?): $error');
      _available = false;
      return;
    }
    _available = true;

    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

    await _local.initialize(
      const InitializationSettings(
        android: AndroidInitializationSettings('@drawable/ic_notification'),
      ),
      onDidReceiveNotificationResponse: (response) => _emitUrl(response.payload),
    );
    await _local
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(_channel);

    // Aplikasi sedang dibuka: Android tidak menampilkan notifikasi otomatis, jadi tampilkan manual.
    FirebaseMessaging.onMessage.listen(_showForegroundNotification);
    // Aplikasi di background lalu notifikasi diketuk.
    FirebaseMessaging.onMessageOpenedApp.listen((message) => _emitUrl(message.data['url']));
    FirebaseMessaging.instance.onTokenRefresh.listen((token) {
      _token = token;
      _tokenController.add(token);
    });

    // Aplikasi tertutup lalu dibuka dari notifikasi.
    final initialMessage = await FirebaseMessaging.instance.getInitialMessage();
    pendingUrl = initialMessage?.data['url'];
    final launchDetails = await _local.getNotificationAppLaunchDetails();
    if (launchDetails?.didNotificationLaunchApp ?? false) {
      pendingUrl ??= launchDetails!.notificationResponse?.payload;
    }
  }

  /// Minta izin notifikasi (dialog sistem di Android 13+) lalu ambil token FCM.
  Future<Map<String, dynamic>> requestPermission() async {
    if (!_available) return _status(false);
    try {
      final settings = await FirebaseMessaging.instance.requestPermission(alert: true, badge: true, sound: true);
      final granted = _isGranted(settings.authorizationStatus);
      if (granted) await _refreshToken();
      return _status(granted);
    } catch (error) {
      debugPrint('Gagal meminta izin notifikasi: $error');
      return _status(false);
    }
  }

  /// Status saat ini tanpa memunculkan dialog izin.
  Future<Map<String, dynamic>> currentStatus({bool includeToken = true}) async {
    if (!_available) return _status(false);
    try {
      final settings = await FirebaseMessaging.instance.getNotificationSettings();
      final granted = _isGranted(settings.authorizationStatus);
      if (granted && includeToken && _token == null) await _refreshToken();
      return _status(granted);
    } catch (error) {
      debugPrint('Gagal membaca status notifikasi: $error');
      return _status(false);
    }
  }

  bool _isGranted(AuthorizationStatus status) =>
      status == AuthorizationStatus.authorized || status == AuthorizationStatus.provisional;

  Future<void> _refreshToken() async {
    try {
      final token = await FirebaseMessaging.instance.getToken();
      if (token != null && token != _token) {
        _token = token;
        _tokenController.add(token);
      }
    } catch (error) {
      // Mis. tidak ada koneksi / Google Play Services tidak tersedia.
      debugPrint('Token FCM belum bisa diambil: $error');
    }
  }

  Map<String, dynamic> _status(bool granted) => <String, dynamic>{
        'available': _available,
        'granted': granted,
        'token': granted ? _token : null,
        'platform':
            defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android',
      };

  Future<void> _showForegroundNotification(RemoteMessage message) async {
    final notification = message.notification;
    if (notification == null) return;

    final tag = message.data['tag'] ?? message.messageId ?? '${DateTime.now().millisecondsSinceEpoch}';
    await _local.show(
      tag.hashCode & 0x7fffffff,
      notification.title,
      notification.body,
      NotificationDetails(
        android: AndroidNotificationDetails(
          _channel.id,
          _channel.name,
          channelDescription: _channel.description,
          importance: Importance.high,
          priority: Priority.high,
          color: AppConfig.coffee,
          tag: message.data['tag'],
          styleInformation: BigTextStyleInformation(notification.body ?? ''),
        ),
      ),
      payload: message.data['url'],
    );
  }

  void _emitUrl(String? url) {
    if (url == null || url.isEmpty) return;
    _openUrlController.add(url);
  }
}
