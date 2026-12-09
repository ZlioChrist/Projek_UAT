@extends('layouts.app')
@section('title', 'Notifikasi - WadahNgopi')
@section('content')
<style>
    .wn-notifications-page {
        --notification-ink: #30271f;
        --notification-muted: #887b70;
        --notification-gold: #b87923;
        --notification-border: #eee5da;
    }

    .wn-notifications-hero {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 22px;
        border: 1px solid #eee4d7;
        border-radius: 24px;
        background:
            radial-gradient(circle at 92% 10%, rgba(234, 190, 110, 0.2), transparent 35%),
            linear-gradient(135deg, #fffaf1, #fff 72%);
        box-shadow: 0 12px 30px rgba(67, 45, 25, 0.055);
    }

    .wn-notifications-hero__icon {
        display: grid;
        width: 58px;
        height: 58px;
        flex: 0 0 auto;
        place-items: center;
        border: 1px solid #f1dfbf;
        border-radius: 19px;
        background: #fff2d8;
        color: #96611e;
        font-size: 1.65rem;
    }

    .wn-notifications-hero__copy {
        min-width: 0;
        flex: 1;
    }

    .wn-notifications-hero__eyebrow {
        color: #9b713a;
        font-size: 0.65rem;
        font-weight: 850;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .wn-notifications-hero h1 {
        margin: 3px 0 0;
        color: var(--notification-ink);
        font-family: var(--font-heading);
        font-size: clamp(1.55rem, 5vw, 2rem);
        font-weight: 850;
        letter-spacing: -0.045em;
        line-height: 1.15;
    }

    .wn-notifications-hero p {
        margin: 6px 0 0;
        color: var(--notification-muted);
        font-size: 0.78rem;
        line-height: 1.55;
    }

    .wn-notifications-unread-count {
        display: inline-flex;
        min-height: 34px;
        flex: 0 0 auto;
        align-items: center;
        gap: 7px;
        padding: 7px 11px;
        border: 1px solid #f0dfc2;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.82);
        color: #81581f;
        font-size: 0.69rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .wn-notifications-unread-count::before {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #d5922e;
        content: "";
    }

    .wn-notifications-feed {
        overflow: hidden;
        margin-top: 18px;
        border: 1px solid var(--notification-border);
        border-radius: 22px;
        background: #fff;
        box-shadow: 0 12px 30px rgba(54, 39, 24, 0.055);
    }

    .wn-notifications-feed__header {
        display: flex;
        min-height: 58px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 18px;
        border-bottom: 1px solid #f1ece5;
        background: #fff;
    }

    .wn-notifications-feed__title {
        margin: 0;
        color: var(--notification-ink);
        font-size: 0.82rem;
        font-weight: 850;
    }

    .wn-notifications-feed__total {
        color: #9a9087;
        font-size: 0.68rem;
        font-weight: 700;
    }

    .wn-notifications-list {
        display: grid;
    }

    .wn-notification {
        display: grid;
        min-width: 0;
        grid-template-columns: 46px minmax(0, 1fr) 8px;
        align-items: start;
        gap: 13px;
        padding: 17px 18px;
        border-bottom: 1px solid #f2eee8;
        background: #fff;
        color: var(--notification-ink);
        transition: background 160ms ease;
    }

    .wn-notification:last-child {
        border-bottom: 0;
    }

    .wn-notification:hover {
        background: #fffdf9;
    }

    .wn-notification.is-unread {
        background: #fffaf0;
    }

    .wn-notification.is-unread:hover {
        background: #fff7e8;
    }

    .wn-notification__icon {
        display: grid;
        width: 44px;
        height: 44px;
        place-items: center;
        border: 1px solid #eee7df;
        border-radius: 15px;
        background: #f7f4ef;
        color: #786b5d;
        font-size: 1.25rem;
    }

    .wn-notification__icon--order {
        border-color: #e4e9f4;
        background: #f0f3fb;
        color: #52688d;
    }

    .wn-notification__icon--business {
        border-color: #e1ece4;
        background: #eff7f0;
        color: #507657;
    }

    .wn-notification__icon--promo {
        border-color: #f2e3c9;
        background: #fff4df;
        color: #a76b1c;
    }

    .wn-notification__content {
        min-width: 0;
    }

    .wn-notification__meta {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 18px;
    }

    .wn-notification__kind {
        color: #9b713a;
        font-size: 0.62rem;
        font-weight: 850;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .wn-notification__new {
        padding: 3px 7px;
        border-radius: 999px;
        background: #f8e9c9;
        color: #80581e;
        font-size: 0.57rem;
        font-weight: 850;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .wn-notification__time {
        margin-left: auto;
        color: #a09890;
        font-size: 0.66rem;
        font-weight: 650;
        white-space: nowrap;
    }

    .wn-notification__title {
        margin: 0;
        color: var(--notification-ink);
        font-size: 0.88rem;
        font-weight: 850;
        line-height: 1.4;
    }

    .wn-notification__message {
        margin: 5px 0 0;
        color: var(--notification-muted);
        font-size: 0.76rem;
        line-height: 1.55;
    }

    .wn-notification__business {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 8px;
        padding: 4px 8px;
        border: 1px solid #eee7df;
        border-radius: 999px;
        background: #fff;
        color: #76695d;
        font-size: 0.63rem;
        font-weight: 750;
    }

    .wn-notification__footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 9px;
    }

    .wn-notification__read-state {
        color: #a09890;
        font-size: 0.64rem;
        font-weight: 700;
    }

    .wn-notification__open {
        display: inline-flex;
        min-height: 30px;
        align-items: center;
        gap: 5px;
        padding: 4px 0;
        border: 0;
        background: transparent;
        color: #8a5c1d;
        font: inherit;
        font-size: 0.68rem;
        font-weight: 800;
        cursor: pointer;
        text-align: left;
        transition: color 160ms ease, gap 160ms ease;
    }

    .wn-notification__open:hover {
        gap: 8px;
        color: #5f3d16;
    }

    .wn-notification__open:focus-visible {
        border-radius: 4px;
        outline: 3px solid rgba(224, 168, 70, 0.5);
        outline-offset: 2px;
    }

    .wn-notification__unread-dot {
        width: 8px;
        height: 8px;
        margin-top: 6px;
        border-radius: 50%;
        background: #d5922e;
        box-shadow: 0 0 0 3px rgba(213, 146, 46, 0.12);
    }

    .wn-notifications-pagination {
        margin-top: 20px;
    }

    .wn-notifications-empty {
        margin-top: 18px;
    }

    @media (max-width: 640px) {
        .wn-notifications-hero {
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
            padding: 17px;
        }

        .wn-notifications-hero__icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            font-size: 1.4rem;
        }

        .wn-notifications-hero__copy {
            flex-basis: calc(100% - 64px);
        }

        .wn-notifications-unread-count {
            margin-left: 60px;
        }

        .wn-notification {
            grid-template-columns: 40px minmax(0, 1fr) 7px;
            gap: 10px;
            padding: 14px 12px;
        }

        .wn-notification__icon {
            width: 38px;
            height: 38px;
            border-radius: 13px;
            font-size: 1.08rem;
        }

        .wn-notification__meta {
            flex-wrap: wrap;
            gap: 5px 7px;
        }

        .wn-notification__time {
            margin-left: 0;
        }

        .wn-notifications-feed__header {
            padding: 12px 14px;
        }
    }

    @media (max-width: 480px) {
        .wn-notifications-hero__copy {
            flex-basis: calc(100% - 60px);
        }

        .wn-notifications-hero p {
            font-size: 0.73rem;
        }

        .wn-notifications-unread-count {
            margin-left: 0;
        }

        .wn-notification__footer {
            align-items: flex-start;
            flex-direction: column;
            gap: 2px;
        }
    }
</style>

<main class="wn-customer-page wn-notifications-page">
    <a href="{{ route('account') }}" class="wn-customer-back"><i class="ph ph-arrow-left" aria-hidden="true"></i> Kembali ke akun</a>
    <header class="wn-notifications-hero">
        <span class="wn-notifications-hero__icon" aria-hidden="true"><i class="ph-fill ph-bell-ringing"></i></span>
        <div class="wn-notifications-hero__copy">
            <span class="wn-notifications-hero__eyebrow">Pusat pembaruan</span>
            <h1>Notifikasi</h1>
            <p>Kabar pesanan, promo, dan tempat favoritmu ada di sini.</p>
        </div>
        <span class="wn-notifications-unread-count">
            {{ $unreadCount > 0 ? $unreadCount.' belum dibaca' : 'Semua sudah dibaca' }}
        </span>
    </header>

    <section class="wn-notifications-feed" aria-label="Daftar notifikasi">
        <header class="wn-notifications-feed__header">
            <h2 class="wn-notifications-feed__title">Pembaruan terbaru</h2>
            <span class="wn-notifications-feed__total">{{ $notifications->total() }} notifikasi</span>
        </header>
        <div class="wn-notifications-list" role="list">
            @forelse($notifications as $notification)
                @php
                    $kind = $notification->data['kind'] ?? 'general';
                    $isOrderNotification = in_array($kind, ['order_ready', 'order_payment_verified', 'payment_qr_changed'], true);
                    [$icon, $kindLabel, $iconVariant] = match ($kind) {
                        'order_ready' => ['ph-package', 'Pesanan', 'order'],
                        'order_payment_verified' => ['ph-credit-card', 'Pembayaran', 'order'],
                        'payment_qr_changed' => ['ph-qr-code', 'Pembayaran', 'order'],
                        'business_update' => ['ph-storefront', 'Info kedai', 'business'],
                        'promo' => ['ph-tag', 'Promo', 'promo'],
                        default => ['ph-bell-simple', 'Pembaruan', 'general'],
                    };
                @endphp
                <article class="wn-notification {{ $notification->read_at ? 'is-read' : 'is-unread' }}" role="listitem">
                    <span class="wn-notification__icon wn-notification__icon--{{ $iconVariant }}" aria-hidden="true">
                        <i class="ph {{ $icon }}"></i>
                    </span>
                    <div class="wn-notification__content">
                        <div class="wn-notification__meta">
                            <span class="wn-notification__kind">{{ $kindLabel }}</span>
                            @unless($notification->read_at)
                                <span class="wn-notification__new">Baru</span>
                            @endunless
                            <time class="wn-notification__time" datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('d M Y, H:i') }}">
                                {{ $notification->created_at->diffForHumans() }}
                            </time>
                        </div>
                        <h3 class="wn-notification__title">{{ $notification->data['title'] ?? 'Pembaruan WadahNgopi' }}</h3>
                        @if(! empty($notification->data['message']))
                            <p class="wn-notification__message">{{ $notification->data['message'] }}</p>
                        @endif
                        @if(! empty($notification->data['business_name']))
                            <span class="wn-notification__business">
                                <i class="ph ph-storefront" aria-hidden="true"></i>
                                {{ $notification->data['business_name'] }}
                            </span>
                        @endif
                        @if(! empty($notification->data['url']))
                            <div class="wn-notification__footer">
                                @unless($notification->read_at)
                                    <span class="wn-notification__read-state">Belum dibaca</span>
                                @endunless
                                <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="wn-notification__open">
                                        {{ $notification->read_at ? ($isOrderNotification ? 'Buka pesanan' : 'Buka') : ($isOrderNotification ? 'Tandai dibaca & buka pesanan' : 'Tandai dibaca & buka') }}
                                        <i class="ph ph-arrow-up-right" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        @elseif(! $notification->read_at)
                            <div class="wn-notification__footer">
                                <span class="wn-notification__read-state">Belum dibaca</span>
                            </div>
                        @endif
                    </div>
                    @unless($notification->read_at)
                        <span class="wn-notification__unread-dot" aria-label="Belum dibaca"></span>
                    @endunless
                </article>
            @empty
                <div class="wn-customer-empty wn-notifications-empty">
                    <span aria-hidden="true">
                        <i class="ph ph-bell-slash"></i>
                    </span>
                    <strong>Belum ada notifikasi</strong>
                    <p>Promo, pembaruan kedai favorit, dan status pesanan akan muncul di sini.</p>
                    <a href="{{ route('explore') }}">Jelajahi kafe</a>
                </div>
            @endforelse
        </div>
    </section>

    @if($notifications->hasPages())
        <div class="wn-notifications-pagination">
            {{ $notifications->links('pagination.customer') }}
        </div>
    @endif
</main>
@endsection
