@extends('layouts.app')

@section('title', 'Unduh Aplikasi Android - WadahNgopi')

@section('content')
    <main class="wn-app-download">
        <section class="wn-app-download-card" aria-labelledby="wn-app-download-title">
            <div class="wn-app-download-icon" aria-hidden="true">
                <i class="ph-bold ph-coffee"></i>
            </div>
            <p class="wn-app-download-eyebrow">WADAHNGOPI UNTUK ANDROID</p>
            <h1 id="wn-app-download-title">Temukan tempat ngopi favoritmu, langsung dari ponsel.</h1>
            <p class="wn-app-download-description">
                Nikmati WadahNgopi dalam aplikasi Android dengan fitur dan konten yang sama seperti di website.
                Aplikasi memerlukan koneksi internet untuk digunakan.
            </p>

            <a class="wn-app-download-button" href="{{ asset('downloads/wadahngopi.apk') }}?v={{ filemtime(public_path('downloads/wadahngopi.apk')) }}" download="WadahNgopi.apk">
                <i class="ph-bold ph-download-simple" aria-hidden="true"></i>
                Unduh aplikasi Android
            </a>
            <p class="wn-app-download-meta">APK untuk Android 7.0 ke atas · sekitar 44 MB</p>

            <div class="wn-app-download-divider" aria-hidden="true"></div>

            <h2>Cara memasang</h2>
            <ol class="wn-app-download-steps">
                <li>Unduh file APK melalui tombol di atas.</li>
                <li>Buka file yang selesai diunduh. Jika diminta, izinkan browser memasang aplikasi dari sumber ini.</li>
                <li>Ketuk <strong>Instal</strong>, lalu buka WadahNgopi setelah pemasangan selesai.</li>
            </ol>
            <p class="wn-app-download-note">
                Android mungkin meminta konfirmasi karena aplikasi dipasang dari luar Play Store.
                Izinkan pemasangan hanya untuk browser yang digunakan, lalu nonaktifkan kembali setelah selesai.
            </p>
        </section>
    </main>

    <style>
        .wn-app-download {
            min-height: calc(100vh - 72px);
            min-height: calc(100dvh - 72px);
            display: grid;
            place-items: center;
            padding: 32px 18px 112px;
            color: #2c1810;
        }

        .wn-app-download-card {
            width: min(100%, 620px);
            padding: clamp(26px, 6vw, 52px);
            border: 1px solid rgba(111, 78, 55, .12);
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(48, 30, 20, .1);
        }

        .wn-app-download-icon {
            display: grid;
            width: 58px;
            height: 58px;
            place-items: center;
            border-radius: 18px;
            background: #1a0f0a;
            color: #f8b642;
            font-size: 28px;
        }

        .wn-app-download-eyebrow {
            margin: 24px 0 10px;
            color: #8a674e;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .16em;
        }

        .wn-app-download h1 {
            margin: 0;
            color: #24140e;
            font-size: clamp(27px, 6vw, 42px);
            font-weight: 850;
            letter-spacing: -.04em;
            line-height: 1.12;
        }

        .wn-app-download-description {
            margin: 16px 0 24px;
            color: #6b625d;
            font-size: 15px;
            line-height: 1.7;
        }

        .wn-app-download-button {
            display: flex;
            min-height: 54px;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 16px;
            background: #1a0f0a;
            color: #fff;
            font-size: 15px;
            font-weight: 800;
            text-decoration: none;
            transition: background .18s ease, transform .18s ease;
        }

        .wn-app-download-button:hover {
            transform: translateY(-1px);
            background: #392318;
            color: #fff;
        }

        .wn-app-download-button i {
            color: #f8b642;
            font-size: 20px;
        }

        .wn-app-download-meta {
            margin: 10px 0 0;
            color: #827a75;
            font-size: 12px;
            text-align: center;
        }

        .wn-app-download-divider {
            height: 1px;
            margin: 28px 0 22px;
            background: #eee8e3;
        }

        .wn-app-download h2 {
            margin: 0 0 12px;
            color: #24140e;
            font-size: 17px;
            font-weight: 800;
        }

        .wn-app-download-steps {
            display: grid;
            gap: 10px;
            margin: 0;
            padding-left: 22px;
            color: #554a43;
            font-size: 14px;
            line-height: 1.6;
        }

        .wn-app-download-steps li::marker {
            color: #a56a24;
            font-weight: 800;
        }

        .wn-app-download-note {
            margin: 18px 0 0;
            padding: 12px 14px;
            border-radius: 12px;
            background: #fbf6ed;
            color: #6f5c48;
            font-size: 12px;
            line-height: 1.6;
        }

        .wn-app-download a:focus-visible {
            outline: 3px solid #d99020;
            outline-offset: 3px;
        }
    </style>
@endsection
