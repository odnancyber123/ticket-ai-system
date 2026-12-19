<?php

namespace App\Enums;

enum TicketCategory: string
{
    case BILLING = 'billing';
    case TECHNICAL = 'technical';
    case ACCOUNT = 'account';
    case DELIVERY = 'delivery';
    case PRODUCT_QUALITY = 'product_quality';
    case GENERAL = 'general';

    public function label(): string
    {
        return match ($this) {
            self::BILLING => 'Pembayaran & Billing',
            self::TECHNICAL => 'Teknis & Aplikasi',
            self::ACCOUNT => 'Akun & Keamanan',
            self::DELIVERY => 'Pengiriman & Logistik',
            self::PRODUCT_QUALITY => 'Kualitas Produk',
            self::GENERAL => 'Umum & Layanan',
        };
    }

    public function badgeClass(): string
    {
        return 'bg-neutral-100/80 text-neutral-700 border-neutral-200/80';
    }
}
