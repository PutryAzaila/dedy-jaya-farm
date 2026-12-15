<?php

namespace App\Enums;

/**
 * Single source of truth for every permission slug. The permissions table is seeded
 * from these cases and a Gate is registered per case in AppServiceProvider.
 */
enum PermissionKey: string
{
    case DashboardView = 'dashboard.view';
    case DashboardFinance = 'dashboard.finance';
    case AnimalsView = 'animals.view';
    case AnimalsCreate = 'animals.create';
    case AnimalsUpdate = 'animals.update';
    case AnimalsDelete = 'animals.delete';
    case WeightsManage = 'weights.manage';
    case HealthManage = 'health.manage';
    case BookingsManage = 'bookings.manage';
    case SalesManage = 'sales.manage';
    case SalesCorrect = 'sales.correct';
    case QrManage = 'qr.manage';
    case SettingsManage = 'settings.manage';
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'Lihat beranda dashboard',
            self::DashboardFinance => 'Lihat ringkasan keuangan',
            self::AnimalsView => 'Lihat data ternak',
            self::AnimalsCreate => 'Tambah ternak',
            self::AnimalsUpdate => 'Ubah data ternak',
            self::AnimalsDelete => 'Hapus, arsipkan & pulihkan ternak',
            self::WeightsManage => 'Catat & ubah timbangan',
            self::HealthManage => 'Catat & jadwalkan kesehatan',
            self::BookingsManage => 'Kelola booking & permintaan booking',
            self::SalesManage => 'Catat penjualan',
            self::SalesCorrect => 'Batalkan / koreksi penjualan',
            self::QrManage => 'Kelola & cetak QR',
            self::SettingsManage => 'Ubah pengaturan situs',
            self::UsersManage => 'Kelola pengguna',
            self::RolesManage => 'Kelola peran & hak akses',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::DashboardView, self::DashboardFinance => 'Dashboard',
            self::AnimalsView, self::AnimalsCreate, self::AnimalsUpdate, self::AnimalsDelete => 'Ternak',
            self::WeightsManage => 'Timbangan',
            self::HealthManage => 'Kesehatan',
            self::BookingsManage, self::SalesManage, self::SalesCorrect => 'Booking & penjualan',
            self::QrManage => 'QR',
            self::SettingsManage, self::UsersManage, self::RolesManage => 'Administrasi',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $permission): string => $permission->value, self::cases());
    }

    /**
     * Permissions given to the seeded "Pekerja" (worker) role.
     *
     * @return list<self>
     */
    public static function workerDefaults(): array
    {
        return [self::DashboardView, self::AnimalsView, self::WeightsManage, self::HealthManage];
    }
}
