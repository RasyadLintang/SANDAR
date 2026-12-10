<?php

return [
    // Pesanan yang belum dibayar lebih dari X menit akan dibatalkan scheduler (KF-15)
    'payment_timeout_minutes' => (int) env('PAYMENT_TIMEOUT_MINUTES', 15),

    // true = tombol "Simulasikan Pembayaran" aktif (untuk demo/tugas tanpa payment gateway asli)
    'payment_simulation' => (bool) env('PAYMENT_SIMULATION', true),

    // Token rahasia yang harus dikirim payment gateway di header X-Callback-Token
    'webhook_token' => env('PAYMENT_WEBHOOK_TOKEN', ''),

    // Jam operasional bawaan (WIB). Dipakai kalau penjual belum mengatur sendiri.
    'timezone' => env('SANDAR_TIMEZONE', 'Asia/Jakarta'),
    'open_time' => env('SANDAR_OPEN_TIME', '07:00'),
    'close_time' => env('SANDAR_CLOSE_TIME', '18:00'),
    'last_order_time' => env('SANDAR_LAST_ORDER_TIME', '17:30'),
];