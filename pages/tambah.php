
<?php
include '../koneksi.php';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kode = trim($_POST['kode_rumah']);
    $rt = trim($_POST['rt']);
    $rw = trim($_POST['rw']);
    $alamat = trim($_POST['alamat']);
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $status = $_POST['status_jentik'];

    $tanggal = !empty($_POST['tanggal_pemeriksaan'])
        ? $_POST['tanggal_pemeriksaan']
        : null;

    // =================================
    // PROSES UPLOAD FOTO
    // =================================

    $namaFoto = null;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $pesan = "Foto gagal diunggah.";
        } else {

            $folderUpload = '../uploads/';

            $jenisFoto = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $fileSementara = $_FILES['foto']['tmp_name'];
            $ukuranFoto = $_FILES['foto']['size'];

            $cekFoto = finfo_open(FILEINFO_MIME_TYPE);
            $tipeFoto = finfo_file($cekFoto, $fileSementara);
            finfo_close($cekFoto);

            if (!isset($jenisFoto[$tipeFoto])) {
                $pesan = "Format foto harus JPG, PNG, atau WEBP.";
            } elseif ($ukuranFoto > 5 * 1024 * 1024) {
                $pesan = "Ukuran foto maksimal 5 MB.";
            } else {

                $namaFoto = uniqid('foto_') . '.' . $jenisFoto[$tipeFoto];

                if (!move_uploaded_file(
                    $fileSementara,
                    $folderUpload . $namaFoto
                )) {
                    $pesan = "Foto gagal disimpan ke folder uploads.";
                    $namaFoto = null;
                }
            }
        }
    }

    // =================================
    // MENYIMPAN DATA KE DATABASE
    // =================================

    if ($pesan === '') {

        $query = "INSERT INTO rumah
            (kode_rumah, rt, rw, alamat, latitude, longitude,
             status_jentik, tanggal_pemeriksaan, foto)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $query);

        mysqli_stmt_bind_param(
            $stmt,
            "ssssddsss",
            $kode,
            $rt,
            $rw,
            $alamat,
            $latitude,
            $longitude,
            $status,
            $tanggal,
            $namaFoto
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: ../index.php?pesan=berhasil");
            exit;
        } else {
            if ($namaFoto !== null && file_exists('../uploads/' . $namaFoto)) {
                unlink('../uploads/' . $namaFoto);
            }

            $pesan = "Gagal menyimpan data: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data Rumah | REKAP JENTIK</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar">
    <div class="container">
        <a class="navbar-brand brand" href="../index.php">
            REKAP JENTIK
        </a>
        <a href="../index.php" class="btn btn-outline-success btn-sm">
            Kembali
        </a>
    </div>
</nav>

<main class="container py-4">

    <h3>Tambah Data Rumah</h3>

    <p class="text-secondary">
        Masukkan informasi rumah dan hasil pemeriksaan jentik.
    </p>

    <?php if ($pesan): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="section-card">

        <form method="POST" enctype="multipart/form-data">

            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Kode Rumah</label>
                    <input type="text" name="kode_rumah"
                        class="form-control" placeholder="Contoh: R011" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">RT</label>
                    <input type="text" name="rt"
                        class="form-control" placeholder="Nomor RT">
                </div>

                <div class="col-md-4">
                    <label class="form-label">RW</label>
                    <input type="text" name="rw"
                        class="form-control" placeholder="Nomor RW">
                </div>

                <div class="col-12">
                    <label class="form-label">Alamat Rumah</label>
                    <textarea name="alamat" class="form-control"
                        rows="2" required></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Latitude</label>
                    <input type="number" step="any" name="latitude"
                        class="form-control" placeholder="-6.9832873" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Longitude</label>
                    <input type="number" step="any" name="longitude"
                        class="form-control" placeholder="110.3686187" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status Pemeriksaan</label>
                    <select name="status_jentik" class="form-select" required>
                        <option value="Belum Diperiksa">Belum Diperiksa</option>
                        <option value="Bebas Jentik">Bebas Jentik</option>
                        <option value="Ditemukan Jentik">Ditemukan Jentik</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Pemeriksaan</label>
                    <input type="date" name="tanggal_pemeriksaan"
                        class="form-control">
                </div>

                <!-- INPUT FOTO -->
                <div class="col-12">
                    <label class="form-label">Foto Pemeriksaan</label>
                    <input
                        type="file"
                        name="foto"
                        class="form-control"
                        accept="image/*"
                    >
                    <small class="text-secondary">
                        Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                    </small>
                </div>

            </div>

            <div class="mt-4 d-flex gap-2">

                <button type="submit" class="btn btn-success">
                    Simpan Data
                </button>

                <a href="../index.php" class="btn btn-secondary">
                    Batal
                </a>

            </div>

        </form>

    </div>

</main>

</body>
</html>
