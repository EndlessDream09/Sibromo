<?php
require_once __DIR__ . '/_module_helpers.php';

$active_page = 'pengguna';
$error = '';
$success = $_GET['success'] ?? '';
$edit = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $action = $_POST['action'] ?? '';

        if ($action === 'save') {

            $id = trim($_POST['id_admin'] ?? '');
            $name = trim($_POST['nama_lengkap'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $role = $_POST['id_role'] ?? '';
            $active = (int) ($_POST['is_active'] ?? 1);
            $password = $_POST['password'] ?? '';

            if (
                $name === '' ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                $role === '' ||
                !in_array($active, [0, 1], true)
            ) {
                throw new RuntimeException(
                    'Nama, email, role, dan status harus valid.'
                );
            }

            if ($id === '') {

                if (strlen($password) < 8) {
                    throw new RuntimeException(
                        'Password pengguna baru minimal 8 karakter.'
                    );
                }

                $id = admin_id('ADM', 2);

                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $query = $koneksi->prepare(
                    'INSERT INTO admin
                    (id_admin, id_role, nama_lengkap, email, password_hash, is_active)
                    VALUES (?, ?, ?, ?, ?, ?)'
                );

                $query->bind_param(
                    'sssssi',
                    $id,
                    $role,
                    $name,
                    $email,
                    $hash,
                    $active
                );

            } elseif ($password !== '') {

                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $query = $koneksi->prepare(
                    'UPDATE admin
                    SET id_role = ?,
                        nama_lengkap = ?,
                        email = ?,
                        password_hash = ?,
                        is_active = ?
                    WHERE id_admin = ?'
                );

                $query->bind_param(
                    'ssssis',
                    $role,
                    $name,
                    $email,
                    $hash,
                    $active,
                    $id
                );

            } else {

                $query = $koneksi->prepare(
                    'UPDATE admin
                    SET id_role = ?,
                        nama_lengkap = ?,
                        email = ?,
                        is_active = ?
                    WHERE id_admin = ?'
                );

                $query->bind_param(
                    'sssis',
                    $role,
                    $name,
                    $email,
                    $active,
                    $id
                );
            }

            $query->execute();
            $query->close();

            admin_redirect(
                'pengguna.php',
                'Data pengguna berhasil disimpan.'
            );
        }

        if ($action === 'delete') {

            $id = $_POST['id_admin'] ?? '';

            if ($id === ($_SESSION['admin_id'] ?? '')) {
                throw new RuntimeException(
                    'Akun yang sedang digunakan tidak dapat dihapus.'
                );
            }

            $query = $koneksi->prepare(
                'DELETE FROM admin WHERE id_admin = ?'
            );

            $query->bind_param('s', $id);
            $query->execute();
            $query->close();

            admin_redirect(
                'pengguna.php',
                'Pengguna berhasil dihapus.'
            );
        }
    }

} catch (Throwable $exception) {

    $error = $exception->getMessage();
}

if (!empty($_GET['edit'])) {

    $query = $koneksi->prepare(
        'SELECT
            id_admin,
            id_role,
            nama_lengkap,
            email,
            is_active
        FROM admin
        WHERE id_admin = ?'
    );

    $query->bind_param(
        's',
        $_GET['edit']
    );

    $query->execute();

    $edit = $query
        ->get_result()
        ->fetch_assoc();

    $query->close();
}

/*
|--------------------------------------------------------------------------
| DATA ROLE ADMIN
|--------------------------------------------------------------------------
*/

$roles_result = $koneksi->query(
    'SELECT
        id_role,
        nama_role
     FROM role_admin
     ORDER BY nama_role'
);

$roles = $roles_result
    ? $roles_result->fetch_all(MYSQLI_ASSOC)
    : [];

$role_names = [];

foreach ($roles as $role) {
    $role_names[$role['id_role']] = $role['nama_role'];
}

/*
|--------------------------------------------------------------------------
| DATA ADMIN
|--------------------------------------------------------------------------
*/

$admins_result = $koneksi->query(
    'SELECT
        a.id_admin,
        a.id_role,
        a.nama_lengkap,
        a.email,
        a.is_active,
        r.nama_role
     FROM admin a
     INNER JOIN role_admin r
        ON r.id_role = a.id_role
     ORDER BY a.nama_lengkap'
);

$admins = $admins_result
    ? $admins_result->fetch_all(MYSQLI_ASSOC)
    : [];

/*
|--------------------------------------------------------------------------
| DATA KASIR
|--------------------------------------------------------------------------
|
| Sesuaikan nama tabel jika database menggunakan nama berbeda.
|
*/

$kasir = [];

$kasir_table_check = $koneksi->query(
    "SHOW TABLES LIKE 'kasir'"
);

if ($kasir_table_check && $kasir_table_check->num_rows > 0) {

    $kasir_result = $koneksi->query(
        'SELECT *
         FROM kasir
         ORDER BY nama_lengkap'
    );

    if ($kasir_result) {
        $kasir = $kasir_result->fetch_all(
            MYSQLI_ASSOC
        );
    }
}

/*
|--------------------------------------------------------------------------
| DATA PELANGGAN
|--------------------------------------------------------------------------
*/

$pelanggan_result = $koneksi->query(
    'SELECT
        id_pelanggan,
        nama_lengkap,
        email,
        no_whatsapp,
        tipe_pelanggan,
        bromo_point,
        tanggal_daftar
     FROM pelanggan
     ORDER BY nama_lengkap'
);

$pelanggan = $pelanggan_result
    ? $pelanggan_result->fetch_all(MYSQLI_ASSOC)
    : [];

$total_admin = count($admins);
$total_kasir = count($kasir);
$total_pelanggan = count($pelanggan);
$total_pengguna = $total_admin + $total_kasir + $total_pelanggan;
?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1">

    <title>
        Pengguna | Dashboard Admin SIBROMO
    </title>

    <link
        rel="stylesheet"
        href="../assets/style.css">

</head>

<body class="admin-body">

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main module-main">

        <header class="admin-topbar">

            <button
                class="menu-toggle"
                type="button"
                data-sidebar-open
                aria-label="Buka menu">
                ☰
            </button>

            <div>

                <span class="eyebrow">
                    Kontrol akses
                </span>

                <h1>
                    Manajemen pengguna
                </h1>

                <p>
                    Kelola dan pantau seluruh pengguna SIBROMO.
                </p>

            </div>

        </header>

        <?php if ($error !== ''): ?>

            <div class="notice module-notice">
                <?= admin_e($error) ?>
            </div>

        <?php elseif ($success !== ''): ?>

            <div class="success-notice module-notice">
                <?= admin_e($success) ?>
            </div>

        <?php endif; ?>

        <section class="metric-grid">

            <article class="metric-card">

                <div class="metric-icon peach">
                    A
                </div>

                <div>

                    <span>
                        Administrator
                    </span>

                    <strong>
                        <?= number_format(
                            $total_admin,
                            0,
                            ',',
                            '.'
                        ) ?>
                    </strong>

                    <small>
                        Akun administrator
                    </small>

                </div>

            </article>

            <article class="metric-card">

                <div class="metric-icon gold">
                    K
                </div>

                <div>

                    <span>
                        Kasir
                    </span>

                    <strong>
                        <?= number_format(
                            $total_kasir,
                            0,
                            ',',
                            '.'
                        ) ?>
                    </strong>

                    <small>
                        Akun kasir terdaftar
                    </small>

                </div>

            </article>

            <article class="metric-card">

                <div class="metric-icon sage">
                    P
                </div>

                <div>

                    <span>
                        Pelanggan
                    </span>

                    <strong>
                        <?= number_format(
                            $total_pelanggan,
                            0,
                            ',',
                            '.'
                        ) ?>
                    </strong>

                    <small>
                        Pelanggan terdaftar
                    </small>

                </div>

            </article>

            <article class="metric-card">

                <div class="metric-icon rose">
                    #
                </div>

                <div>

                    <span>
                        Total pengguna
                    </span>

                    <strong>
                        <?= number_format(
                            $total_pengguna,
                            0,
                            ',',
                            '.'
                        ) ?>
                    </strong>

                    <small>
                        Semua akun SIBROMO
                    </small>

                </div>

            </article>

        </section>

        <section class="module-grid">

            <div class="panel module-table-panel">

                <div class="module-heading">

                    <div>

                        <span class="eyebrow">
                            Seluruh akun
                        </span>

                        <h2>
                            Daftar pengguna
                        </h2>

                    </div>

                    <a
                        class="btn btn-primary"
                        href="../kasir/register.php">
                        + Registrasi Kasir
                    </a>

                </div>

                <div class="table-wrap">

                    <table class="module-table">

                        <thead>

                            <tr>

                                <th>
                                    Pengguna
                                </th>

                                <th>
                                    Email / Kontak
                                </th>

                                <th>
                                    Tipe
                                </th>

                                <th>
                                    Detail
                                </th>

                                <th>
                                    Status
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($admins as $user): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= admin_e(
                                            $user['nama_lengkap']
                                        ) ?>
                                    </strong>

                                    <small>
                                        <?= admin_e(
                                            $user['id_admin']
                                        ) ?>
                                    </small>

                                </td>

                                <td>
                                    <?= admin_e(
                                        $user['email']
                                    ) ?>
                                </td>

                                <td>

                                    <span class="soft-badge badge-vip">
                                        Administrator
                                    </span>

                                </td>

                                <td>

                                    <span class="soft-badge badge-reguler">

                                        <?= admin_e(
                                            $user['nama_role']
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <span
                                        class="product-status <?= $user['is_active']
                                            ? 'is-ready'
                                            : 'is-low' ?>">

                                        <?= $user['is_active']
                                            ? 'Aktif'
                                            : 'Nonaktif' ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php foreach ($kasir as $user): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= admin_e(
                                            $user['nama_lengkap']
                                        ) ?>
                                    </strong>

                                    <small>
                                        <?= admin_e(
                                            $user['id_kasir']
                                                ?? $user['id_admin']
                                                ?? ''
                                        ) ?>
                                    </small>

                                </td>

                                <td>

                                    <?php if (!empty($user['email'])): ?>

                                        <?= admin_e(
                                            $user['email']
                                        ) ?>

                                    <?php elseif (!empty($user['no_whatsapp'])): ?>

                                        <?= admin_e(
                                            $user['no_whatsapp']
                                        ) ?>

                                    <?php else: ?>

                                        -

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="soft-badge badge-reguler">
                                        Kasir
                                    </span>

                                </td>

                                <td>

                                    <span class="soft-badge badge-reguler">
                                        Kasir
                                    </span>

                                </td>

                                <td>

                                    <span
                                        class="product-status <?= !isset($user['is_active']) || $user['is_active']
                                            ? 'is-ready'
                                            : 'is-low' ?>">

                                        <?= !isset($user['is_active']) || $user['is_active']
                                            ? 'Aktif'
                                            : 'Nonaktif' ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php foreach ($pelanggan as $user): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= admin_e(
                                            $user['nama_lengkap']
                                        ) ?>
                                    </strong>

                                    <small>
                                        <?= admin_e(
                                            $user['id_pelanggan']
                                        ) ?>
                                    </small>

                                </td>

                                <td>

                                    <?= admin_e(
                                        $user['email']
                                    ) ?>

                                    <small>
                                        <?= admin_e(
                                            $user['no_whatsapp']
                                        ) ?>
                                    </small>

                                </td>

                                <td>

                                    <span class="soft-badge badge-reguler">
                                        Pelanggan
                                    </span>

                                </td>

                                <td>

                                    <span class="soft-badge badge-reguler">

                                        <?= admin_e(
                                            ucfirst(
                                                $user['tipe_pelanggan']
                                            )
                                        ) ?>

                                    </span>

                                    <small>
                                        <?= number_format(
                                            (int) $user['bromo_point'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                        Bromo Point
                                    </small>

                                </td>

                                <td>

                                    <span class="product-status is-ready">
                                        Terdaftar
                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (
                            !$admins &&
                            !$kasir &&
                            !$pelanggan
                        ): ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="empty-state">

                                    Belum ada pengguna.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <div
                class="panel module-form-panel"
                id="user-form">

                <div class="module-heading">

                    <div>

                        <span class="eyebrow">
                            Hak akses administrator
                        </span>

                        <h2>
                            <?= $edit
                                ? 'Edit administrator'
                                : 'Tambah administrator' ?>
                        </h2>

                    </div>

                    <?php if ($edit): ?>

                        <a
                            class="text-link"
                            href="pengguna.php">
                            Batal
                        </a>

                    <?php endif; ?>

                </div>

                <form method="post">

                    <input
                        type="hidden"
                        name="action"
                        value="save">

                    <input
                        type="hidden"
                        name="id_admin"
                        value="<?= admin_e(
                            $edit['id_admin'] ?? ''
                        ) ?>">

                    <div class="form-group">

                        <label for="user-name">
                            Nama lengkap
                        </label>

                        <input
                            class="admin-input"
                            id="user-name"
                            name="nama_lengkap"
                            value="<?= admin_e(
                                $edit['nama_lengkap'] ?? ''
                            ) ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="user-email">
                            Email
                        </label>

                        <input
                            class="admin-input"
                            id="user-email"
                            type="email"
                            name="email"
                            value="<?= admin_e(
                                $edit['email'] ?? ''
                            ) ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="user-role">
                            Hak akses
                        </label>

                        <select
                            class="admin-input"
                            id="user-role"
                            name="id_role"
                            required>

                            <?php foreach ($roles as $role): ?>

                                <option
                                    value="<?= admin_e(
                                        $role['id_role']
                                    ) ?>"
                                    <?= (
                                        $edit['id_role'] ?? 'ROL02'
                                    ) === $role['id_role']
                                        ? 'selected'
                                        : '' ?>>

                                    <?= admin_e(
                                        $role['nama_role']
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="user-status">
                            Status akun
                        </label>

                        <select
                            class="admin-input"
                            id="user-status"
                            name="is_active">

                            <option
                                value="1"
                                <?= (
                                    $edit['is_active'] ?? 1
                                )
                                    ? 'selected'
                                    : '' ?>>

                                Aktif

                            </option>

                            <option
                                value="0"
                                <?= isset($edit['is_active'])
                                    && !$edit['is_active']
                                    ? 'selected'
                                    : '' ?>>

                                Nonaktif

                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="user-password">

                            Password

                            <?= $edit
                                ? '(kosongkan jika tetap)'
                                : '' ?>

                        </label>

                        <input
                            class="admin-input"
                            id="user-password"
                            type="password"
                            name="password"
                            minlength="8"
                            <?= $edit
                                ? ''
                                : 'required' ?>>

                    </div>

                    <button
                        class="btn btn-primary module-submit"
                        type="submit">

                        <?= $edit
                            ? 'Simpan perubahan'
                            : 'Simpan administrator' ?>

                    </button>

                </form>

            </div>

        </section>

    </main>

</div>

<script>

document
    .querySelectorAll('[data-sidebar-open]')
    .forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                document.body.classList.add(
                    'sidebar-open'
                );

            }
        );

    });

document
    .querySelectorAll('[data-sidebar-close]')
    .forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                document.body.classList.remove(
                    'sidebar-open'
                );

            }
        );

    });

</script>

</body>
</html>
```
