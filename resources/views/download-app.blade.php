@extends('layouts.app')

@section('title', 'Unduh Aplikasi - WadahNgopi')

@section('content')
    <main class="wn-download-page">
        <div class="wn-download-shell">
            <header class="wn-download-heading">
                <div class="wn-download-heading-copy">
                    <p class="wn-download-eyebrow">WADAHNGOPI DI GENGGAMAN</p>
                    <h1 id="wn-download-title">Temukan tempat ngopi favoritmu.</h1>
                    <p>Pilih cara memasang WadahNgopi di perangkatmu.</p>
                </div>
                <div class="wn-download-phone" aria-hidden="true">
                    <div class="wn-download-phone-screen">
                        <div class="wn-download-phone-status"><span>9:41</span><span>•••</span></div>
                        <div class="wn-download-phone-brand">
                            <img src="{{ asset('wadahngopi.png') }}" alt="">
                            <span>Wadah<b>Ngopi</b></span>
                        </div>
                        <p class="wn-download-phone-kicker">NGOPI HARI INI?</p>
                        <div class="wn-download-phone-feature">
                            <i class="ph-fill ph-coffee" aria-hidden="true"></i>
                            <span>Tempat favoritmu<br><b>lebih dekat.</b></span>
                        </div>
                        <div class="wn-download-phone-lines"><span></span><span></span></div>
                        <div class="wn-download-phone-nav">
                            <i class="ph-fill ph-house" aria-hidden="true"></i>
                            <i class="ph-bold ph-compass" aria-hidden="true"></i>
                            <i class="ph-bold ph-user-circle" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </header>

            <section class="wn-download-options" aria-labelledby="wn-download-title">
                <article class="wn-download-card" id="android-download">
                    <div class="wn-download-platform">
                        <span class="wn-download-platform-icon wn-download-android-icon">
                            <i class="ph-bold ph-android-logo" aria-hidden="true"></i>
                        </span>
                        <span>UNTUK ANDROID</span>
                    </div>
                    <h2>Aplikasi Android</h2>
                    <p class="wn-download-description">
                        Jelajahi cafe dan roastery favoritmu lewat aplikasi WadahNgopi.
                    </p>
                    <p class="wn-download-meta">Android 7.0 ke atas <span aria-hidden="true">·</span> APK sekitar 44 MB <span aria-hidden="true">·</span> versi 1.0.0+4</p>

                    <a class="wn-download-button" href="{{ asset('downloads/wadahngopi.apk') }}?v={{ filemtime(public_path('downloads/wadahngopi.apk')) }}" download="WadahNgopi.apk">
                        <i class="ph-bold ph-download-simple" aria-hidden="true"></i>
                        Unduh aplikasi Android
                    </a>

                    <div class="wn-download-instructions">
                        <h3>Cara memasang</h3>
                        <ol class="wn-download-steps">
                            <li><span>1</span><p>Unduh file APK melalui tombol di atas.</p></li>
                            <li><span>2</span><p>Buka file APK dan izinkan pemasangan dari browser jika diminta.</p></li>
                            <li><span>3</span><p>Ketuk <strong>Instal</strong>, lalu buka WadahNgopi.</p></li>
                        </ol>
                    </div>
                    <p class="wn-download-note">
                        <i class="ph-fill ph-shield-check" aria-hidden="true"></i>
                        Izinkan pemasangan hanya untuk browser yang digunakan.
                    </p>
                </article>

                <article class="wn-download-card" id="ios-install">
                    <div class="wn-download-platform">
                        <span class="wn-download-platform-icon wn-download-ios-icon">
                            <i class="ph-bold ph-apple-logo" aria-hidden="true"></i>
                        </span>
                        <span>UNTUK IPHONE &amp; IPAD</span>
                    </div>
                    <h2>Pasang lewat Safari</h2>
                    <p class="wn-download-description">
                        Tambahkan WadahNgopi ke layar utama agar mudah dibuka seperti aplikasi.
                    </p>

                    <div class="wn-download-instructions wn-download-ios-instructions">
                        <h3>Cara memasang</h3>
                        <ol class="wn-download-steps">
                            <li><span>1</span><p>Buka <strong>wadahngopi.com</strong> di Safari.</p></li>
                            <li><span>2</span><p>Ketuk <strong>Bagikan</strong>, lalu <strong>Tambahkan ke Layar Utama</strong>.</p></li>
                            <li><span>3</span><p>Ketuk <strong>Tambahkan</strong>. Ikon WadahNgopi akan muncul di layar utama.</p></li>
                        </ol>
                    </div>
                    <p class="wn-download-note wn-download-ios-note">
                        <i class="ph-bold ph-info" aria-hidden="true"></i>
                        Ini versi web, bukan aplikasi native App Store.
                    </p>
                </article>
            </section>
        </div>
    </main>

    <style>
        .wn-download-page {
            min-height: calc(100vh - 72px);
            min-height: calc(100dvh - 72px);
            padding: 48px 20px 120px;
            background: #fcfaf7;
            color: #2c1810;
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
        }

        .wn-download-shell {
            width: min(100%, 960px);
            margin: 0 auto;
            container-type: inline-size;
        }

        .wn-download-heading {
            display: grid;
            max-width: 860px;
            grid-template-columns: minmax(0, 1fr) 126px;
            align-items: center;
            gap: 20px;
            margin: 0 auto 24px;
            padding: 24px 28px;
            border: 1px solid #eee6dc;
            border-radius: 22px;
            background: linear-gradient(125deg, #fff 0%, #fbf3e7 100%);
        }

        .wn-download-eyebrow {
            margin: 0 0 10px;
            color: #9a6a2b;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .14em;
        }

        .wn-download-heading h1 {
            margin: 0;
            color: #2c1810;
            font-family: 'Outfit', 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(27px, 4vw, 36px);
            font-weight: 800;
            letter-spacing: -.045em;
            line-height: 1.1;
        }

        .wn-download-heading-copy > p:last-child {
            margin: 12px 0 0;
            color: #766b62;
            font-size: 14px;
            line-height: 1.6;
        }

        .wn-download-phone {
            width: 112px;
            justify-self: center;
            padding: 5px;
            transform: rotate(4deg);
            border: 2px solid #392419;
            border-radius: 27px;
            background: #24140e;
            box-shadow: 0 13px 22px rgba(48, 30, 20, .2), inset 0 1px 2px rgba(255, 255, 255, .35);
        }

        .wn-download-phone-screen {
            min-height: 172px;
            overflow: hidden;
            padding: 13px 8px 8px;
            border-radius: 20px;
            background: linear-gradient(180deg, #fffdf9, #f5ead9);
            color: #2c1810;
        }

        .wn-download-phone-status {
            display: flex;
            justify-content: space-between;
            margin: 0 3px 8px;
            color: #796a5d;
            font-size: 6px;
            font-weight: 800;
        }

        .wn-download-phone-brand {
            display: flex;
            align-items: center;
            gap: 4px;
            font-family: 'Outfit', 'Plus Jakarta Sans', sans-serif;
            font-size: 8px;
            font-weight: 800;
        }

        .wn-download-phone-brand img {
            width: 16px;
            height: 16px;
            object-fit: contain;
        }

        .wn-download-phone-brand b { color: #d98b0b; }

        .wn-download-phone-kicker {
            margin: 13px 0 5px;
            color: #927450;
            font-size: 5px;
            font-weight: 900;
            letter-spacing: .1em;
        }

        .wn-download-phone-feature {
            display: flex;
            min-height: 61px;
            align-items: flex-end;
            gap: 5px;
            padding: 7px;
            border-radius: 10px;
            background:
                linear-gradient(180deg, transparent 10%, rgba(32, 18, 11, .8)),
                radial-gradient(ellipse at 70% 35%, #e4b46e 0 20%, transparent 21%),
                linear-gradient(145deg, #895b36, #321d12);
            color: #fff;
        }

        .wn-download-phone-feature > i {
            color: #ffd17d;
            font-size: 13px;
        }

        .wn-download-phone-feature span {
            font-size: 6px;
            line-height: 1.35;
        }

        .wn-download-phone-lines {
            display: grid;
            gap: 4px;
            margin-top: 9px;
        }

        .wn-download-phone-lines span {
            width: 76%;
            height: 4px;
            border-radius: 9px;
            background: #d8c8b3;
        }

        .wn-download-phone-lines span + span {
            width: 54%;
            background: #e4d8c8;
        }

        .wn-download-phone-nav {
            display: flex;
            justify-content: space-around;
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #e8dfd3;
            color: #9b8975;
            font-size: 9px;
        }

        .wn-download-phone-nav i:first-child { color: #d98b0b; }

        .wn-download-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: stretch;
            gap: 18px;
        }

        .wn-download-card {
            padding: 26px;
            border: 1px solid #eee6dc;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 12px 32px rgba(48, 30, 20, .06);
        }

        .wn-download-platform {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: #8a674e;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .12em;
        }

        .wn-download-platform-icon {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border-radius: 12px;
            font-size: 20px;
        }

        .wn-download-android-icon {
            background: #1a0f0a;
            color: #f8b642;
        }

        .wn-download-ios-icon {
            background: #f8f2e9;
            color: #6f4e37;
        }

        .wn-download-card h2 {
            margin: 0;
            color: #24140e;
            font-family: 'Outfit', 'Plus Jakarta Sans', sans-serif;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -.035em;
        }

        .wn-download-description {
            min-height: 46px;
            margin: 9px 0 15px;
            color: #6b625d;
            font-size: 13px;
            line-height: 1.6;
        }

        .wn-download-meta {
            margin: 0 0 14px;
            color: #827a75;
            font-size: 11px;
        }

        .wn-download-meta span {
            margin: 0 4px;
            color: #c29a6d;
        }

        .wn-download-button {
            display: flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            border-radius: 13px;
            background: #1a0f0a;
            color: #fff;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            white-space: nowrap;
            transition: background .18s ease, transform .18s ease;
        }

        .wn-download-button:hover {
            transform: translateY(-1px);
            background: #392318;
            color: #fff;
        }

        .wn-download-button i {
            color: #f8b642;
            font-size: 18px;
        }

        .wn-download-instructions {
            margin-top: 21px;
            padding-top: 18px;
            border-top: 1px solid #eee8e3;
        }

        .wn-download-instructions h3 {
            margin: 0 0 12px;
            color: #382419;
            font-size: 13px;
            font-weight: 800;
        }

        .wn-download-steps {
            display: grid;
            gap: 11px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .wn-download-steps li {
            display: grid;
            grid-template-columns: 24px minmax(0, 1fr);
            align-items: start;
            gap: 9px;
        }

        .wn-download-steps li > span {
            display: grid;
            width: 24px;
            height: 24px;
            place-items: center;
            border-radius: 50%;
            background: #f8f2e9;
            color: #8a5c24;
            font-size: 10px;
            font-weight: 800;
        }

        .wn-download-steps p {
            margin: 2px 0 0;
            color: #5f554d;
            font-size: 12px;
            line-height: 1.55;
        }

        .wn-download-steps strong { color: #382419; }

        .wn-download-note {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 17px 0 0;
            padding: 11px 12px;
            border-radius: 11px;
            background: #fbf6ed;
            color: #6f5c48;
            font-size: 11px;
            line-height: 1.5;
        }

        .wn-download-note i {
            flex: 0 0 auto;
            margin-top: 1px;
            color: #a56a24;
            font-size: 15px;
        }

        .wn-download-ios-note { background: #f7f5f2; }

        .wn-download-page a:focus-visible {
            outline: 3px solid #d99020;
            outline-offset: 3px;
        }

        @media (max-width: 680px) {
            .wn-download-page { padding: 36px 16px 110px; }
            .wn-download-options { grid-template-columns: 1fr; gap: 14px; }
            .wn-download-heading { margin-bottom: 24px; }
            .wn-download-card { padding: 22px; }
        }

        @container (max-width: 720px) {
            .wn-download-options { grid-template-columns: 1fr; }
        }

        @container (max-width: 390px) {
            .wn-download-heading {
                grid-template-columns: 1fr;
                justify-items: center;
                padding: 22px;
                text-align: center;
            }

            .wn-download-phone { width: 104px; }
        }

        @media (max-width: 380px) {
            .wn-download-page { padding-right: 12px; padding-left: 12px; }
            .wn-download-card { padding: 18px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .wn-download-button { transition: none; }
        }
    </style>
@endsection
