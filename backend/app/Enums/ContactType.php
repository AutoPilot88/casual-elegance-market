<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContactType: string implements HasLabel
{
    case Phone = 'phone';
    case Instagram = 'instagram';
    case Tiktok = 'tiktok';
    case Telegram = 'telegram';
    case Whatsapp = 'whatsapp';
    case Wechat = 'wechat';
    case Email = 'email';
    case Address = 'address';

    public function getLabel(): string
    {
        return match ($this) {
            self::Phone => 'Телефон',
            self::Instagram => 'Instagram',
            self::Tiktok => 'TikTok',
            self::Telegram => 'Telegram',
            self::Whatsapp => 'WhatsApp',
            self::Wechat => 'WeChat',
            self::Email => 'E-mail',
            self::Address => 'Адрес',
        };
    }

    /** Build a link from a raw value when admin didn't provide a URL. */
    public function defaultUrl(string $value): ?string
    {
        $v = trim($value);
        $handle = ltrim($v, '@');
        $digits = preg_replace('/\D+/', '', $v);

        return match ($this) {
            self::Phone => 'tel:+'.$digits,
            self::Instagram => 'https://instagram.com/'.$handle,
            self::Tiktok => 'https://www.tiktok.com/@'.$handle,
            self::Telegram => 'https://t.me/'.$handle,
            self::Whatsapp => 'https://wa.me/'.$digits,
            self::Email => 'mailto:'.$v,
            self::Wechat, self::Address => null,
        };
    }
}
