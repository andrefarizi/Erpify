<?php

namespace App\Support;

/** Isi satu sel Table yang bukan tulisan atau angka biasa. */
final readonly class Cell
{
    private function __construct(
        public string|float|null $value,
        public ?string $sub = null,
        public string $class = '',
        public ?string $dot = null,
        public ?string $stamp = null,
        public ?string $avatar = null,
        public ?string $href = null,
        public ?string $meter = null,
        public ?string $dialog = null,
    ) {}

    public static function bold(string|float|null $value, ?string $sub = null): self
    {
        return new self($value, $sub, 'font-semibold');
    }

    public static function muted(string|float|null $value): self
    {
        return new self($value, class: 'text-abu-600');
    }

    /** Angka yang perlu perhatian. */
    public static function red(string|float|null $value): self
    {
        return new self($value, class: 'font-semibold text-merah-700');
    }

    public static function link(string $text, ?string $href, ?string $sub = null): self
    {
        return new self($text, $sub, 'font-semibold text-brand-600', href: $href);
    }

    /** Nomor dokumen dengan titik warna modulnya. */
    public static function doc(?string $number, ?string $color = null, ?string $href = null): self
    {
        return new self($number, dot: $color ?? 'bg-modul-biru', href: $href);
    }

    /** Label status. $dialog membuka dialog dengan id itu saat ditekan. */
    public static function stamp(string $label, ?string $status = null, ?string $dialog = null, ?string $href = null): self
    {
        return new self($label, stamp: $status ?? '', href: $href, dialog: $dialog);
    }

    public static function person(string $name, ?string $sub = null): self
    {
        return new self($name, $sub, avatar: $name);
    }

    public static function meter(string $text): self
    {
        return new self($text, meter: $text);
    }
}
