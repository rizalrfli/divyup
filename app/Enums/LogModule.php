<?php

namespace App\Enums;

/** Bidang pada log aktivitas; namanya mengikuti use case diagram utama. */
enum LogModule: string
{
    case Akses = 'akses';
    case Proyek = 'proyek';
    case Pengguna = 'pengguna';
    case Tugas = 'tugas';
    case Rekap = 'rekap';
    case Verifikasi = 'verifikasi';

    public function label(): string
    {
        return match ($this) {
            self::Akses => 'Login dan Logout',
            self::Proyek => 'Setup Proyek',
            self::Pengguna => 'Setup Pengguna',
            self::Tugas => 'Setup Tugas',
            self::Rekap => 'Rekap Progress Bulanan',
            self::Verifikasi => 'Verifikasi Proyek',
        };
    }

    /** @return list<string> */
    public function actions(): array
    {
        return array_values(array_map(
            fn (LogAction $action) => $action->value,
            array_filter(LogAction::cases(), fn (LogAction $action) => $action->module() === $this),
        ));
    }
}
