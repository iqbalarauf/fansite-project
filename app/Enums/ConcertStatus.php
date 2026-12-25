<?php

namespace App\Enums;

enum ConcertStatus: string
{
    case OffAir = 'off-air';
    case OnAir = 'on-air';
    case Jkt48Concert = 'jkt48-event';
    case Media = 'media';
    case OfcJkt48Event = 'ofc-event';
    case Brand = 'brand';
    case Jkt48SpecialShow = 'jkt48-special-show';
    case Jkt48RamadhanShow = 'jkt48-ramadhan-show';

    public function label(): string
    {
        return match ($this) {
            self::OffAir => 'Off-Air',
            self::OnAir => 'On-Air',
            self::Jkt48Concert => 'JKT48 Concert',
            self::Media => 'Media',
            self::OfcJkt48Event => 'OFC JKT48 Event',
            self::Brand => 'Brand',
            self::Jkt48SpecialShow => 'JKT48 Special Show',
            self::Jkt48RamadhanShow => 'JKT48 Ramadhan Show',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::OffAir => 'zinc',
            self::OnAir => 'lime',
            self::Jkt48Concert => 'purple',
            self::Media => 'blue',
            self::OfcJkt48Event => 'orange',
            self::Brand => 'pink',
            self::Jkt48SpecialShow => 'fuchsia',
            self::Jkt48RamadhanShow => 'teal',
        };
    }
}
