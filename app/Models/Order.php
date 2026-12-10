<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    // Alur status: Menunggu Pembayaran -> Dibayar -> Diterima -> Diproses -> Siap Diambil -> Diambil
    public const MENUNGGU = 'Menunggu Pembayaran';
    public const DIBAYAR = 'Dibayar';
    public const DITERIMA = 'Diterima';
    public const DIPROSES = 'Diproses';
    public const SIAP = 'Siap Diambil';
    public const DIAMBIL = 'Diambil';
    public const DIBATALKAN = 'Dibatalkan';

    /** Status yang tampil di dashboard penjual: menunggu konfirmasi bayar + pesanan berjalan */
    public const AKTIF = [self::MENUNGGU, self::DIBAYAR, self::DITERIMA, self::DIPROSES, self::SIAP];

    /** Perpindahan status yang boleh dilakukan penjual */
    public const TRANSISI = [
        self::MENUNGGU => [self::DIBATALKAN],
        self::DIBAYAR => [self::DITERIMA, self::DIBATALKAN],
        self::DITERIMA => [self::DIPROSES, self::DIBATALKAN],
        self::DIPROSES => [self::SIAP, self::DIBATALKAN],
        self::SIAP => [self::DIAMBIL, self::DIBATALKAN],
    ];

    public const METODE_BAYAR = ['Cash', 'QRIS', 'Gabungan'];

    protected $fillable = [
        'user_id',
        'queue_number',
        'pickup_time',
        'total_price',
        'status',
        'payment_method',
        'payment_reference',
        'cash_amount',
        'qris_amount',
        'paid_at',
        'verification_code',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}