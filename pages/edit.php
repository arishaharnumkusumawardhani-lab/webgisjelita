
<?php
include '../koneksi.php';

// ========================================
// 1. MENGAMBIL ID RUMAH
// ========================================

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: ../index.php");
    exit;
}


// ========================================
// 2. MENGAMBIL DATA RUMAH
// ========================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM rumah WHERE id_rumah = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

if (!$data) {
    header("Location: ../index.php");
    exit;
}


// ========================================
// 3. MEMPERBARUI DATA
// ========================================

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kode = trim($_POST['kode_rumah']);
    $rt = trim($_POST['rt']);
    $rw = trim($_POST['rw']);
    $alamat = trim($_POST['alamat']);
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $status = $_POST['status_jentik'];
    $tanggal = $_POST['tanggal_pemeriksaan'] ?: null;

    if (
        $kode === '' ||
        !is_numeric($latitude) ||
        !is_numeric($longitude)
    ) {

        $error = 'Kode rumah dan koordinat harus diisi dengan benar.';

    } else {

        $query = "UPDATE rumah SET
                    kode_rumah = ?,
                    rt = ?,
                    rw = ?,
                    alamat = ?,
                    latitude = ?,
                    longitude = ?,
                    status_jentik = ?,
                    tanggal_pemeriksaan = ?
                  WHERE id_rumah = ?";

        $stmt = mysqli_prepare($conn, $query);

        mysqli_stmt_bind_param(
            $stmt,
            "ssssddssi",
            $kode,
            $rt,
            $rw,
            $alamat,
            $latitude,
            $longitude,
            $status,
            $tanggal,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {

            header("Location: ../index.php?pesan=diubah");
            exit;

        } else {

            $error = 'Data gagal diperbarui: ' . mysqli_error($conn);

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Data Rumah | REKAP JENTIK</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <nav class="navbar navbar-expand-lg">

        <div class="container">

            <a class="navbar-brand brand" href="../index.php">
                REKAP JENTIK
            </a>

            <span class="text-secondary small">
                Monitoring Jentik Nyamuk
            </span>

        </div>

    </nav>


    <main class="container py-4">

        <div class="section-card">

            <h4>Edit Data Rumah</h4>

            <p class="text-secondary small">
                Perbarui informasi rumah dan hasil pemeriksaan jentik.
            </p>


            <?php if ($error !== ''): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label">
                            Kode Rumah
                        </label>

                        <input
                            type="text"
                            name="kode_rumah"
                            class="form-control"
                            value="<?= htmlspecialchars($data['kode_rumah']) ?>"
                            required
                        >

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            RT
                        </label>

                        <input
                            type="text"
                            name="rt"
                            class="form-control"
                            value="<?= htmlspecialchars($data['rt'] ?? '') ?>"
                        >

                    </div>


                    <div class="col-md-4">

                        <label class="form-label">
                            RW
                        </label>

                        <input
                            type="text"
                            name="rw"
                            class="form-control"
                            value="<?= htmlspecialchars($data['rw'] ?? '') ?>"
                        >

                    </div>


                    <div class="col-12">

                        <label class="form-label">
                            Alamat
                        </label>

                        <textarea
                            name="alamat"
                            class="form-control"
                            rows="2"
                        ><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Latitude
                        </label>

                        <input
                            type="number"
                            step="any"
                            name="latitude"
                            class="form-control"
                            value="<?= htmlspecialchars($data['latitude'] ?? '') ?>"
                            required
                        >

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Longitude
                        </label>

                        <input
                            type="number"
                            step="any"
                            name="longitude"
                            class="form-control"
                            value="<?= htmlspecialchars($data['longitude'] ?? '') ?>"
                            required
                        >

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Status Pemeriksaan
                        </label>

                        <select
                            name="status_jentik"
                            class="form-select"
                            required
                        >

                            <option value="Belum Diperiksa"
                                <?= $data['status_jentik'] === 'Belum Diperiksa' ? 'selected' : '' ?>>
                                Belum Diperiksa
                            </option>

                            <option value="Bebas Jentik"
                                <?= $data['status_jentik'] === 'Bebas Jentik' ? 'selected' : '' ?>>
                                Bebas Jentik
                            </option>

                            <option value="Ditemukan Jentik"
                                <?= $data['status_jentik'] === 'Ditemukan Jentik' ? 'selected' : '' ?>>
                                Ditemukan Jentik
                            </option>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Tanggal Pemeriksaan
                        </label>

                        <input
                            type="date"
                            name="tanggal_pemeriksaan"
                            class="form-control"
                            value="<?= htmlspecialchars($data['tanggal_pemeriksaan'] ?? '') ?>"
                        >

                    </div>

                </div>


                <div class="mt-4 d-flex gap-2">

                    <button type="submit" class="btn btn-success">
                        Simpan Perubahan
                    </button>

                    <a href="../index.php" class="btn btn-secondary">
                        Kembali
                    </a>

                </div>

            </form>

        </div>

    </main>

</body>
</html>
