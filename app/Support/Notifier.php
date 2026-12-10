<?php

namespace App\Support;

use App\Models\AppNotification;

class Notifier
{
    public static function send(string $category, string $title, ?string $body = null): AppNotification
    {
        return AppNotification::create([
            'category' => $category,
            'title' => $title,
            'body' => $body,
        ]);
    }

    /** Kirim hanya jika notifikasi dengan judul yang sama belum ada hari ini (mencegah dobel). */
    public static function once(string $category, string $title, ?string $body = null): void
    {
        $exists = AppNotification::where('title', $title)
            ->whereDate('created_at', today())
            ->exists();

        if (! $exists) {
            self::send($category, $title, $body);
        }
    }
}