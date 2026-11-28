<?php



namespace App;



enum AuditAction: string

{

    case OwnerSeeded = 'owner.seeded';

    case PasswordChanged = 'password.changed';

    case SessionRevoked = 'session.revoked';

    case SessionOthersRevoked = 'session.others_revoked';

    case PasswordLinkIssued = 'password.link_issued';

    case PasswordReset = 'password.reset';

    case StaffCreated = 'staff.created';

    case CustomerBlocked = 'customer.blocked';

    case CustomerUnblocked = 'customer.unblocked';

    case StaffDeleted = 'staff.deleted';

    case LoginFailed = 'login.failed';

    case SettingsUpdated = 'settings.updated';

    case ProductCreated = 'product.created';

    case ProductUpdated = 'product.updated';

    case ProductDeleted = 'product.deleted';

    case OrderCreated = 'order.created';

    case OrderProofUploaded = 'order.proof_uploaded';

    case OrderVerified = 'order.verified';

    case OrderRejected = 'order.rejected';

    case OrderShipped = 'order.shipped';

    case OrderCompleted = 'order.completed';

    case OrderExpired = 'order.expired';



    public function label(): string

    {

        return match ($this) {

            self::OwnerSeeded => 'Owner awal disiapkan',

            self::PasswordChanged => 'Password diubah',

            self::SessionRevoked => 'Satu sesi diakhiri',

            self::SessionOthersRevoked => 'Sesi lain diakhiri',

            self::PasswordLinkIssued => 'Link password dibuat',

            self::PasswordReset => 'Password ditetapkan melalui link',

            self::StaffCreated => 'Akun staf dibuat',

            self::CustomerBlocked => 'Akun pelanggan diblokir',

            self::CustomerUnblocked => 'Blokir pelanggan dibuka',

            self::StaffDeleted => 'Akun staf dihapus',

            self::LoginFailed => 'Login gagal',

            self::SettingsUpdated => 'Pengaturan warung diubah',

            self::ProductCreated => 'Produk ditambahkan',

            self::ProductUpdated => 'Produk diperbarui',

            self::ProductDeleted => 'Produk dihapus',

            self::OrderCreated => 'Pesanan dibuat',

            self::OrderProofUploaded => 'Bukti pembayaran diunggah',

            self::OrderVerified => 'Pembayaran diverifikasi',

            self::OrderRejected => 'Pembayaran ditolak',

            self::OrderShipped => 'Pesanan dikirim',

            self::OrderCompleted => 'Pesanan selesai',

            self::OrderExpired => 'Pesanan kedaluwarsa',

        };

    }

}

