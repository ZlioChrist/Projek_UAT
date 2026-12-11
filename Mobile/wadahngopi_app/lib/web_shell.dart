import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:url_launcher/url_launcher.dart';

import 'config.dart';
import 'push_service.dart';

/// Layar utama: situs WadahNgopi tampil layar penuh tanpa address bar.
class WebShell extends StatefulWidget {
  const WebShell({super.key});

  @override
  State<WebShell> createState() => _WebShellState();
}

class _WebShellState extends State<WebShell> with WidgetsBindingObserver {
  InAppWebViewController? _controller;
  PullToRefreshController? _pullToRefresh;
  final List<StreamSubscription<String>> _subscriptions = [];

  double _progress = 0;
  bool _offline = false;
  bool _pageReady = false;
  String? _queuedUrl;
  DateTime? _lastBackPress;

  final InAppWebViewSettings _settings = InAppWebViewSettings(
    javaScriptEnabled: true,
    domStorageEnabled: true,
    databaseEnabled: true,
    cacheEnabled: true,
    useShouldOverrideUrlLoading: true,
    useOnDownloadStart: true,
    useHybridComposition: true,
    mediaPlaybackRequiresUserGesture: false,
    allowsInlineMediaPlayback: true,
    geolocationEnabled: true,
    thirdPartyCookiesEnabled: true,
    supportZoom: false,
    builtInZoomControls: false,
    displayZoomControls: false,
    supportMultipleWindows: false,
    javaScriptCanOpenWindowsAutomatically: false,
    safeBrowsingEnabled: true,
    mixedContentMode: MixedContentMode.MIXED_CONTENT_NEVER_ALLOW,
    applicationNameForUserAgent: AppConfig.userAgentSuffix,
    transparentBackground: false,
  );

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);

    _pullToRefresh = PullToRefreshController(
      settings: PullToRefreshSettings(color: AppConfig.coffee),
      onRefresh: () async => _controller?.reload(),
    );

    final push = PushService.instance;
    _queuedUrl = push.pendingUrl;
    push.pendingUrl = null;
    _subscriptions.add(push.onOpenUrl.listen(_openFromNotification));
    _subscriptions.add(push.onToken.listen((_) => _syncPushTokenToWeb()));

    // Minta izin notifikasi saat aplikasi pertama dibuka (UAT-3.3).
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!push.isAvailable) return;
      final status = await push.requestPermission();
      if (status['granted'] == true) _syncPushTokenToWeb();
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    for (final subscription in _subscriptions) {
      subscription.cancel();
    }
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    // Pengguna mungkin baru mengaktifkan notifikasi dari Pengaturan Android.
    if (state == AppLifecycleState.resumed && _pageReady) _syncPushTokenToWeb();
  }

  /* ------------------------------ Notifikasi ------------------------------ */

  void _openFromNotification(String pathOrUrl) {
    final target = AppConfig.resolveInternal(pathOrUrl);
    if (target == null) return;
    if (_controller == null || !_pageReady) {
      _queuedUrl = pathOrUrl;
      return;
    }
    _controller!.loadUrl(urlRequest: URLRequest(url: WebUri.uri(target)));
  }

  Future<void> _syncPushTokenToWeb() async {
    if (_controller == null || !_pageReady) return;
    await _controller!.evaluateJavascript(
      source: 'window.wadahngopiPwa && window.wadahngopiPwa.syncNative && window.wadahngopiPwa.syncNative();',
    );
  }

  void _registerJavaScriptHandlers(InAppWebViewController controller) {
    final push = PushService.instance;
    controller.addJavaScriptHandler(
      handlerName: 'getPushToken',
      callback: (args) => push.currentStatus(),
    );
    controller.addJavaScriptHandler(
      handlerName: 'getPushStatus',
      callback: (args) => push.currentStatus(includeToken: false),
    );
    controller.addJavaScriptHandler(
      handlerName: 'requestPushPermission',
      callback: (args) async {
        final status = await push.requestPermission();
        if (status['granted'] != true && push.isAvailable) {
          // Izin pernah ditolak permanen: arahkan ke pengaturan notifikasi aplikasi.
          final permission = await Permission.notification.status;
          if (permission.isPermanentlyDenied) await openAppSettings();
        }
        return status;
      },
    );
  }

  /* ------------------------------ Navigasi -------------------------------- */

  Future<NavigationActionPolicy> _shouldOverrideUrlLoading(
    InAppWebViewController controller,
    NavigationAction action,
  ) async {
    final uri = action.request.url;
    if (uri == null) return NavigationActionPolicy.ALLOW;

    const inlineSchemes = {'about', 'data', 'blob', 'javascript'};
    if (inlineSchemes.contains(uri.scheme)) return NavigationActionPolicy.ALLOW;

    final isWeb = uri.scheme == 'http' || uri.scheme == 'https';
    // Iframe (peta, video) dibiarkan dimuat di dalam halaman.
    if (isWeb && !action.isForMainFrame) return NavigationActionPolicy.ALLOW;
    if (isWeb && AppConfig.isInternalHost(uri.host)) return NavigationActionPolicy.ALLOW;

    // Google memblokir login OAuth di dalam WebView; arahkan ke browser.
    if (isWeb && uri.host.endsWith('accounts.google.com') && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('Login Google dibuka di browser. Di aplikasi ini, gunakan login WhatsApp atau email.'),
        duration: Duration(seconds: 6),
      ));
    }

    await _launchExternal(uri);
    return NavigationActionPolicy.CANCEL;
  }

  Future<void> _launchExternal(Uri uri) async {
    try {
      Uri target = uri;
      // intent://... (mis. tombol WhatsApp/Maps) -> pakai URL cadangan jika ada.
      if (uri.scheme == 'intent') {
        final fallback = RegExp(r'S\.browser_fallback_url=([^;]+)').firstMatch(uri.toString())?.group(1);
        if (fallback != null) target = Uri.parse(Uri.decodeComponent(fallback));
      }
      final launched = await launchUrl(target, mode: LaunchMode.externalApplication);
      if (!launched && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Tidak ada aplikasi untuk membuka tautan ini.')));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Tautan tidak dapat dibuka.')));
      }
    }
  }

  Future<void> _handleBack() async {
    final controller = _controller;
    if (controller != null && await controller.canGoBack()) {
      await controller.goBack();
      return;
    }
    final now = DateTime.now();
    if (_lastBackPress == null || now.difference(_lastBackPress!) > const Duration(seconds: 2)) {
      _lastBackPress = now;
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Tekan kembali sekali lagi untuk keluar'),
          duration: Duration(seconds: 2),
        ));
      }
      return;
    }
    await SystemNavigator.pop();
  }

  /* ------------------------------- Izin web ------------------------------- */

  Future<GeolocationPermissionShowPromptResponse> _onGeolocationPrompt(
    InAppWebViewController controller,
    String origin,
  ) async {
    final originHost = Uri.tryParse(origin)?.host;
    final internal = AppConfig.isInternalHost(originHost);
    final granted = internal && (await Permission.locationWhenInUse.request()).isGranted;
    return GeolocationPermissionShowPromptResponse(origin: origin, allow: granted, retain: granted);
  }

  Future<PermissionResponse> _onPermissionRequest(
    InAppWebViewController controller,
    PermissionRequest request,
  ) async {
    final internal = AppConfig.isInternalHost(request.origin.host);
    final granted = <PermissionResourceType>[];
    if (internal && request.resources.contains(PermissionResourceType.MICROPHONE)) {
      if ((await Permission.microphone.request()).isGranted) granted.add(PermissionResourceType.MICROPHONE);
    }
    return PermissionResponse(
      resources: granted,
      action: granted.isEmpty ? PermissionResponseAction.DENY : PermissionResponseAction.GRANT,
    );
  }

  /* -------------------------------- Tampilan ------------------------------ */

  Future<void> _retry() async {
    setState(() => _offline = false);
    final current = await _controller?.getUrl();
    if (current == null || current.toString() == 'about:blank') {
      await _controller?.loadUrl(urlRequest: URLRequest(url: WebUri(AppConfig.baseUrl)));
    } else {
      await _controller?.reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) _handleBack();
      },
      child: Scaffold(
        backgroundColor: AppConfig.cream,
        body: SafeArea(
          bottom: false,
          child: Stack(
            children: [
              InAppWebView(
                initialUrlRequest: URLRequest(url: WebUri(AppConfig.baseUrl)),
                initialSettings: _settings,
                pullToRefreshController: _pullToRefresh,
                onWebViewCreated: (controller) {
                  _controller = controller;
                  _registerJavaScriptHandlers(controller);
                },
                shouldOverrideUrlLoading: _shouldOverrideUrlLoading,
                onLoadStart: (controller, url) => setState(() => _offline = false),
                onLoadStop: (controller, url) async {
                  _pullToRefresh?.endRefreshing();
                  _pageReady = true;
                  final queued = _queuedUrl;
                  if (queued != null) {
                    _queuedUrl = null;
                    _openFromNotification(queued);
                  }
                },
                onProgressChanged: (controller, progress) {
                  if (progress == 100) _pullToRefresh?.endRefreshing();
                  setState(() => _progress = progress / 100);
                },
                onReceivedError: (controller, request, error) {
                  _pullToRefresh?.endRefreshing();
                  final isMainFrame = request.isForMainFrame ?? true;
                  final offlineErrors = [
                    WebResourceErrorType.HOST_LOOKUP,
                    WebResourceErrorType.CANNOT_CONNECT_TO_HOST,
                    WebResourceErrorType.TIMEOUT,
                    WebResourceErrorType.NOT_CONNECTED_TO_INTERNET,
                    WebResourceErrorType.NETWORK_CONNECTION_LOST,
                  ];
                  if (isMainFrame && offlineErrors.contains(error.type)) {
                    setState(() => _offline = true);
                  }
                },
                onGeolocationPermissionsShowPrompt: _onGeolocationPrompt,
                onPermissionRequest: _onPermissionRequest,
                onDownloadStartRequest: (controller, request) => _launchExternal(request.url),
                onConsoleMessage: (controller, message) => debugPrint('[web] ${message.message}'),
              ),
              if (_progress < 1)
                Positioned(
                  top: 0,
                  left: 0,
                  right: 0,
                  child: LinearProgressIndicator(
                    value: _progress == 0 ? null : _progress,
                    minHeight: 2.5,
                    color: AppConfig.amber,
                    backgroundColor: Colors.transparent,
                  ),
                ),
              if (_offline) _OfflineView(onRetry: _retry),
            ],
          ),
        ),
      ),
    );
  }
}

class _OfflineView extends StatelessWidget {
  const _OfflineView({required this.onRetry});

  final Future<void> Function() onRetry;

  @override
  Widget build(BuildContext context) {
    return ColoredBox(
      color: AppConfig.cream,
      child: Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.wifi_off_rounded, size: 56, color: AppConfig.coffee),
              const SizedBox(height: 20),
              const Text(
                'Koneksi ke WadahNgopi terputus',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: AppConfig.espresso),
              ),
              const SizedBox(height: 8),
              const Text(
                'Situs WadahNgopi belum dapat dihubungi. Periksa koneksi atau coba lagi beberapa saat.',
                textAlign: TextAlign.center,
                style: TextStyle(color: Color(0xFF78716C), height: 1.5),
              ),
              const SizedBox(height: 24),
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: AppConfig.espresso,
                  minimumSize: const Size(160, 48),
                  shape: const StadiumBorder(),
                ),
                onPressed: onRetry,
                child: const Text('Coba lagi'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
