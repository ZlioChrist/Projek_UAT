import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';

import 'config.dart';
import 'push_service.dart';
import 'web_shell.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  if (kDebugMode && defaultTargetPlatform == TargetPlatform.android) {
    // Memungkinkan inspeksi lewat chrome://inspect saat build debug.
    await InAppWebViewController.setWebContentsDebuggingEnabled(true);
  }

  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(
    statusBarColor: Colors.transparent,
    statusBarIconBrightness: Brightness.dark,
    systemNavigationBarColor: AppConfig.cream,
    systemNavigationBarIconBrightness: Brightness.dark,
  ));

  await PushService.instance.init();

  runApp(const WadahNgopiApp());
}

class WadahNgopiApp extends StatelessWidget {
  const WadahNgopiApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'WadahNgopi',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: AppConfig.coffee, surface: AppConfig.cream),
        scaffoldBackgroundColor: AppConfig.cream,
        useMaterial3: true,
      ),
      home: const WebShell(),
    );
  }
}
