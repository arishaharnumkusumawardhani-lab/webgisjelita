
<?php
include '../koneksi.php';

// Mengambil ID rumah
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: ../index.php");
    exit;
}

// Menghapus data rumah
$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM rumah WHERE id_rumah = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    header("Location: ../index.php?pesan=dihapus");
    exit;

} else {

    echo "Data gagal dihapus: " . htmlspecialchars(mysqli_error($conn));

}
?>
