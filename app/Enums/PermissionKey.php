<?php

namespace App\Enums;

/**
 * Single source of truth for every permission, formatted "area:feature:action"
 * (e.g. "dashboard:animals:update"). The permissions table is synced from these cases
 * by RbacSeeder, a Gate is registered per case in AuthorizationServiceProvider, and the
 * policies in app/Policies, Blade (@can) and Alpine ($store.auth.can) check the same keys.
 *
 * Case order is the order of the role editor: one group per feature.
 */
enum PermissionKey: string
{
    case HomeView = 'dashboard:home:view';

    case ProfileView = 'dashboard:profile:view';
    case ProfileUpdate = 'dashboard:profile:update';

    case AnimalsView = 'dashboard:animals:view';
    case AnimalsCreate = 'dashboard:animals:create';
    case AnimalsUpdate = 'dashboard:animals:update';
    case AnimalsDelete = 'dashboard:animals:delete';
    case AnimalsRestore = 'dashboard:animals:restore';
    case AnimalsArchive = 'dashboard:animals:archive';
    case AnimalsPublish = 'dashboard:animals:publish';

    case AnimalPhotosManage = 'dashboard:animal-photos:manage';

    case BreedsView = 'dashboard:breeds:view';
    case BreedsCreate = 'dashboard:breeds:create';
    case BreedsUpdate = 'dashboard:breeds:update';
    case BreedsDelete = 'dashboard:breeds:delete';

    case WeightsView = 'dashboard:weights:view';
    case WeightsCreate = 'dashboard:weights:create';
    case WeightsUpdate = 'dashboard:weights:update';
    case WeightsDelete = 'dashboard:weights:delete';

    case HealthView = 'dashboard:health:view';
    case HealthCreate = 'dashboard:health:create';
    case HealthUpdate = 'dashboard:health:update';
    case HealthDelete = 'dashboard:health:delete';
    case HealthComplete = 'dashboard:health:complete';

    case BookingsView = 'dashboard:bookings:view';
    case BookingsCreate = 'dashboard:bookings:create';
    case BookingsExtend = 'dashboard:bookings:extend';
    case BookingsCancel = 'dashboard:bookings:cancel';

    case BookingRequestsView = 'dashboard:booking-requests:view';
    case BookingRequestsConfirm = 'dashboard:booking-requests:confirm';
    case BookingRequestsReject = 'dashboard:booking-requests:reject';

    case SalesView = 'dashboard:sales:view';
    case SalesCreate = 'dashboard:sales:create';

    case SaleCorrectionsView = 'dashboard:sale-corrections:view';
    case SaleCorrectionsCreate = 'dashboard:sale-corrections:create';

    case QrView = 'dashboard:qr:view';
    case QrCreate = 'dashboard:qr:create';
    case QrUpdate = 'dashboard:qr:update';
    case QrAssign = 'dashboard:qr:assign';
    case QrRelease = 'dashboard:qr:release';
    case QrDelete = 'dashboard:qr:delete';
    case QrPrint = 'dashboard:qr:print';

    case ReportsView = 'dashboard:reports:view';

    case FinanceView = 'dashboard:finance:view';

    case SettingsView = 'dashboard:settings:view';
    case SettingsUpdate = 'dashboard:settings:update';

    case UsersView = 'dashboard:users:view';
    case UsersCreate = 'dashboard:users:create';
    case UsersUpdate = 'dashboard:users:update';
    case UsersDeactivate = 'dashboard:users:deactivate';
    case UsersResetPassword = 'dashboard:users:reset-password';

    case RolesView = 'dashboard:roles:view';
    case RolesCreate = 'dashboard:roles:create';
    case RolesUpdate = 'dashboard:roles:update';
    case RolesDelete = 'dashboard:roles:delete';

    public function area(): string
    {
        return explode(':', $this->value)[0];
    }

    public function feature(): string
    {
        return explode(':', $this->value)[1];
    }

    public function action(): string
    {
        return explode(':', $this->value)[2];
    }

    public function areaLabel(): string
    {
        return match ($this->area()) {
            'dashboard' => 'Dashboard pengelola',
        };
    }

    /**
     * Indonesian name of the feature, used as the group heading in the role editor.
     */
    public function group(): string
    {
        return match ($this->feature()) {
            'home' => 'Beranda',
            'profile' => 'Profil saya',
            'animals' => 'Ternak',
            'animal-photos' => 'Foto ternak',
            'breeds' => 'Ras ternak',
            'weights' => 'Timbangan',
            'health' => 'Kesehatan & jadwal',
            'bookings' => 'Booking',
            'booking-requests' => 'Permintaan booking',
            'sales' => 'Penjualan',
            'sale-corrections' => 'Koreksi penjualan',
            'qr' => 'QR Code',
            'reports' => 'Laporan',
            'finance' => 'Keuangan',
            'settings' => 'Pengaturan situs',
            'users' => 'Pengguna',
            'roles' => 'Peran & hak akses',
        };
    }

    /**
     * Indonesian description of what the permission allows.
     */
    public function label(): string
    {
        return match ($this) {
            self::HomeView => 'Lihat beranda & tugas hari ini',
            self::ProfileView => 'Lihat profil sendiri',
            self::ProfileUpdate => 'Ubah profil & kata sandi sendiri',
            self::AnimalsView => 'Lihat daftar & detail ternak',
            self::AnimalsCreate => 'Tambah ternak baru',
            self::AnimalsUpdate => 'Ubah data ternak',
            self::AnimalsDelete => 'Hapus ternak (ke sampah)',
            self::AnimalsRestore => 'Lihat sampah & pulihkan ternak',
            self::AnimalsArchive => 'Arsipkan & batalkan arsip ternak',
            self::AnimalsPublish => 'Tampilkan / sembunyikan ternak di situs',
            self::AnimalPhotosManage => 'Unggah, urutkan & hapus foto ternak',
            self::BreedsView => 'Lihat daftar ras',
            self::BreedsCreate => 'Tambah ras baru',
            self::BreedsUpdate => 'Ubah ras',
            self::BreedsDelete => 'Hapus ras',
            self::WeightsView => 'Lihat riwayat timbangan',
            self::WeightsCreate => 'Catat timbangan',
            self::WeightsUpdate => 'Ubah catatan timbangan',
            self::WeightsDelete => 'Hapus catatan timbangan',
            self::HealthView => 'Lihat catatan & jadwal kesehatan',
            self::HealthCreate => 'Catat & jadwalkan kesehatan',
            self::HealthUpdate => 'Ubah catatan kesehatan',
            self::HealthDelete => 'Hapus catatan kesehatan',
            self::HealthComplete => 'Tandai jadwal selesai / dilewati',
            self::BookingsView => 'Lihat booking',
            self::BookingsCreate => 'Buat booking',
            self::BookingsExtend => 'Ubah DP & perpanjang booking',
            self::BookingsCancel => 'Batalkan booking',
            self::BookingRequestsView => 'Lihat permintaan booking',
            self::BookingRequestsConfirm => 'Terima permintaan booking',
            self::BookingRequestsReject => 'Tolak permintaan booking',
            self::SalesView => 'Lihat penjualan',
            self::SalesCreate => 'Catat penjualan',
            self::SaleCorrectionsView => 'Lihat riwayat koreksi',
            self::SaleCorrectionsCreate => 'Batalkan / koreksi penjualan',
            self::QrView => 'Lihat QR & statistik scan',
            self::QrCreate => 'Buat QR baru',
            self::QrUpdate => 'Ubah catatan QR',
            self::QrAssign => 'Pasang QR ke ternak',
            self::QrRelease => 'Lepas QR dari ternak',
            self::QrDelete => 'Hapus QR',
            self::QrPrint => 'Cetak label QR',
            self::ReportsView => 'Lihat laporan',
            self::FinanceView => 'Lihat angka keuangan (omzet & DP)',
            self::SettingsView => 'Lihat pengaturan situs',
            self::SettingsUpdate => 'Ubah pengaturan situs',
            self::UsersView => 'Lihat pengguna',
            self::UsersCreate => 'Tambah pengguna',
            self::UsersUpdate => 'Ubah pengguna & perannya',
            self::UsersDeactivate => 'Nonaktifkan & aktifkan pengguna',
            self::UsersResetPassword => 'Atur ulang kata sandi pengguna',
            self::RolesView => 'Lihat peran & hak akses',
            self::RolesCreate => 'Tambah peran',
            self::RolesUpdate => 'Ubah peran & hak aksesnya',
            self::RolesDelete => 'Hapus peran',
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
     * Any of these opens the "Booking & Penjualan" area (page, menu item and overview).
     *
     * @return list<self>
     */
    public static function salesArea(): array
    {
        return [self::BookingsView, self::BookingRequestsView, self::SalesView, self::SaleCorrectionsView];
    }

    /**
     * Permissions given to the seeded "Pekerja" (worker) role: daily animal care only.
     *
     * @return list<self>
     */
    public static function workerDefaults(): array
    {
        return [
            self::HomeView,
            self::ProfileView,
            self::ProfileUpdate,
            self::AnimalsView,
            self::WeightsView,
            self::WeightsCreate,
            self::WeightsUpdate,
            self::HealthView,
            self::HealthCreate,
            self::HealthUpdate,
            self::HealthComplete,
        ];
    }
}
