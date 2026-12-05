import 'package:flutter_test/flutter_test.dart';
import 'package:wadahngopi/config.dart';

void main() {
  test('alamat default aplikasi menggunakan situs WadahNgopi resmi', () {
    expect(AppConfig.baseUrl, 'https://wadahngopi.com');
  });

  test('URL notifikasi hanya membuka halaman wadahngopi', () {
    expect(AppConfig.resolveInternal('/orders/ABC123')?.path, '/orders/ABC123');
    expect(AppConfig.resolveInternal('${AppConfig.baseUrl}/cafes/kopi')?.path, '/cafes/kopi');
    expect(AppConfig.resolveInternal('https://evil.example.com/phish'), isNull);
    expect(AppConfig.resolveInternal('//evil.example.com'), isNull);
    expect(AppConfig.resolveInternal('javascript:alert(1)'), isNull);
    expect(AppConfig.resolveInternal(null), isNull);
  });

  test('host www dan tanpa www dianggap internal', () {
    final host = AppConfig.baseUri.host.replaceFirst('www.', '');
    expect(AppConfig.isInternalHost(host), isTrue);
    expect(AppConfig.isInternalHost('www.$host'), isTrue);
    expect(AppConfig.isInternalHost('accounts.google.com'), isFalse);
  });
}
