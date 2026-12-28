<?php

namespace App\Enums;

enum LogAction: string
{
    case Login = 'auth.login';
    case Logout = 'auth.logout';
    case ProjectCreated = 'project.created';
    case ProjectUpdated = 'project.updated';
    case UserCreated = 'user.created';
    case UserActivated = 'user.activated';
    case UserDeactivated = 'user.deactivated';
    case StageUpdated = 'stage.updated';
    case AssetUploaded = 'asset.uploaded';
    case AssetResubmitted = 'asset.resubmitted';
    case ReportDownloaded = 'report.downloaded';
    case AssetApproved = 'asset.approved';
    case RevisionRequested = 'asset.revision_requested';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::Logout => 'Logout',
            self::ProjectCreated => 'Proyek dibuat',
            self::ProjectUpdated => 'Proyek diubah',
            self::UserCreated => 'Akun dibuat',
            self::UserActivated => 'Akun diaktifkan',
            self::UserDeactivated => 'Akun dinonaktifkan',
            self::StageUpdated => 'Perubahan tahap',
            self::AssetUploaded => 'Aset diunggah',
            self::AssetResubmitted => 'Aset revisi diajukan ulang',
            self::ReportDownloaded => 'Rekap diunduh',
            self::AssetApproved => 'Aset disetujui',
            self::RevisionRequested => 'Revisi diminta',
        };
    }

    public function module(): LogModule
    {
        return match ($this) {
            self::Login, self::Logout => LogModule::Akses,
            self::ProjectCreated, self::ProjectUpdated => LogModule::Proyek,
            self::UserCreated, self::UserActivated, self::UserDeactivated => LogModule::Pengguna,
            self::StageUpdated, self::AssetUploaded, self::AssetResubmitted => LogModule::Tugas,
            self::ReportDownloaded => LogModule::Rekap,
            self::AssetApproved, self::RevisionRequested => LogModule::Verifikasi,
        };
    }
}
