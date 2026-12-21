<?php
include 'koneksi.php';

// ========================================
// 1. FUNGSI RINGKASAN DATA
// ========================================

function hitungData($conn, $status = null)
{
    if ($status === null) {
        $query = "SELECT COUNT(*) AS jumlah FROM rumah";
        $hasil = mysqli_query($conn, $query);
    } else {
        $query = "SELECT COUNT(*) AS jumlah
                  FROM rumah
                  WHERE status_jentik = ?";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $status);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
    }

    return (int) mysqli_fetch_assoc($hasil)['jumlah'];
}

// Menghitung seluruh data rumah
$total = hitungData($conn);
$bebas = hitungData($conn, 'Bebas Jentik');
$ditemukan = hitungData($conn, 'Ditemukan Jentik');
$belum = hitungData($conn, 'Belum Diperiksa');



// ========================================
// 2. PENCARIAN DAN FILTER DATA
// ========================================

$cari = trim($_GET['cari'] ?? '');
$filterStatus = $_GET['status'] ?? '';
$filterRT = $_GET['rt'] ?? '';
$filterRW = $_GET['rw'] ?? '';

$statusValid = [
    'Belum Diperiksa',
    'Bebas Jentik',
    'Ditemukan Jentik'
];

// Mengambil daftar RT
$queryRT = mysqli_query(
    $conn,
    "SELECT DISTINCT rt FROM rumah
     WHERE rt IS NOT NULL AND rt != ''
     ORDER BY rt"
);

$daftarRT = [];

while ($rowRT = mysqli_fetch_assoc($queryRT)) {
    $daftarRT[] = $rowRT['rt'];
}

// Mengambil daftar RW
$queryRW = mysqli_query(
    $conn,
    "SELECT DISTINCT rw FROM rumah
     WHERE rw IS NOT NULL AND rw != ''
     ORDER BY rw"
);

$daftarRW = [];

while ($rowRW = mysqli_fetch_assoc($queryRW)) {
    $daftarRW[] = $rowRW['rw'];
}

// Menyusun query utama
$query = "SELECT * FROM rumah WHERE 1=1";

$parameter = [];
$tipe = "";

// Filter pencarian kode rumah
if ($cari !== '') {
    $query .= " AND kode_rumah LIKE ?";
    $parameter[] = "%$cari%";
    $tipe .= "s";
}

// Filter status
if (in_array($filterStatus, $statusValid, true)) {
    $query .= " AND status_jentik = ?";
    $parameter[] = $filterStatus;
    $tipe .= "s";
}

// Filter RT
if ($filterRT !== '' && in_array($filterRT, $daftarRT, true)) {
    $query .= " AND rt = ?";
    $parameter[] = $filterRT;
    $tipe .= "s";
}

// Filter RW
if ($filterRW !== '' && in_array($filterRW, $daftarRW, true)) {
    $query .= " AND rw = ?";
    $parameter[] = $filterRW;
    $tipe .= "s";
}

$query .= " ORDER BY kode_rumah";

$stmt = mysqli_prepare($conn, $query);

if (!empty($parameter)) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$parameter);
}

mysqli_stmt_execute($stmt);

$queryData = mysqli_stmt_get_result($stmt);



// ========================================
// 3. MENYIAPKAN DATA TABEL DAN PETA
// ========================================

$dataRumah = [];
$dataPeta = [];

while ($row = mysqli_fetch_assoc($queryData)) {

    $dataRumah[] = $row;

    if (
        is_numeric($row['latitude']) &&
        is_numeric($row['longitude'])
    ) {
        $dataPeta[] = [
            'kode_rumah' => $row['kode_rumah'],
            'alamat' => $row['alamat'],
            'latitude' => (float) $row['latitude'],
            'longitude' => (float) $row['longitude'],
            'status_jentik' => $row['status_jentik'],
            'rw' => $row['rw']
        ];
    }
}


// ========================================
// 4. NOTIFIKASI CRUD
// ========================================

$pesan = $_GET['pesan'] ?? '';

$daftarPesan = [
    'berhasil' => 'Data rumah berhasil ditambahkan.',
    'diubah' => 'Data rumah berhasil diperbarui.',
    'dihapus' => 'Data rumah berhasil dihapus.'
];

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MONITORING JENTIK | RINTIK</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Leaflet CSS -->
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- CSS PETA -->
    <style>
        #map {
            width: 100%;
            height: 450px;
            border-radius: 10px;
            z-index: 1;
        }

        .teardrop-marker {
            background: transparent;
            border: none;
        }

        .marker-pin {
            position: absolute;
            top: 0;
            left: 0;
            width: 24px;
            height: 24px;
            background: var(--marker-color);
            border: 2px solid white;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.4);
        }

        .marker-pin::after {
            content: "";
            position: absolute;
            top: 6px;
            left: 6px;
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
        }

        .map-legend {
            background: white;
            padding: 10px 14px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            font-size: 13px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 7px;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .legend-free {
            background: #198754;
        }

        .legend-found {
            background: #dc3545;
        }

        .legend-pending {
            background: #808080;
        }
    </style>
</head>

<body>

    <!-- ========================================
         5. NAVBAR
    ======================================== -->

<nav class="navbar navbar-expand-lg navbar-rintik sticky-top">
    <div class="container">

        <!-- LOGO DAN IDENTITAS -->
        <a class="navbar-brand brand-rintik" href="#home"
   style="display: flex; align-items: center; gap: 10px;">

    <img src="assets/img/nyamuk.jpg"
         style="width: 38px !important;
                height: 38px !important;
                max-width: 38px !important;
                object-fit: contain;
                flex-shrink: 0;">

    <div class="brand-text">
    </div>
</a>

        <!-- MENU MOBILE -->
        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarRintik">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- MENU NAVIGASI -->
        <div class="collapse navbar-collapse" id="navbarRintik">
            <ul class="navbar-nav mx-auto nav-rintik">

                <li class="nav-item">
                    <a class="nav-link active" href="#home">
                        <i class="bi bi-house-door-fill"></i>
                        Beranda
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#peta">
                        <i class="bi bi-geo-alt-fill"></i>
                        Peta Monitoring
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#rekap">
                        <i class="bi bi-file-text"></i>
                        Rekapitulasi
                    </a>
                </li>

            </ul>

            <!-- LABEL WILAYAH -->
            <div class="wilayah-badge">
                <i class="bi bi-geo-alt-fill"></i>
                Kel. Krapyak
                <i class="bi bi-chevron-down"></i>
            </div>
        </div>

    </div>
</nav>


        <!-- ========================================
             6. HEADER DASHBOARD
        ======================================== -->
        <section class="dashboard-header" id="home">
            <h3>Jejaring Lokasi dan Informasi Jentik Terpadu</h3>
            <p class="text-secondary">
            </p>
        </section>


        <!-- ========================================
             7. NOTIFIKASI
        ======================================== -->
        <?php if (isset($daftarPesan[$pesan])): ?>
            <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                <?= htmlspecialchars($daftarPesan[$pesan]) ?>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup"
                ></button>
            </div>
        <?php endif; ?>


        <!-- ========================================
             8. RINGKASAN DATA
        ======================================== -->
        <section class="row g-3">
            <div class="col-md-3">
                <div class="dashboard-card">
                    <p class="text-secondary mb-0">Total Rumah</p>
                    <div class="card-number"><?= $total ?></div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="dashboard-card">
                    <p class="text-secondary mb-0">Bebas Jentik</p>
                    <div class="card-number text-success"><?= $bebas ?></div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="dashboard-card">
                    <p class="text-secondary mb-0">Ditemukan Jentik</p>
                    <div class="card-number text-danger"><?= $ditemukan ?></div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="dashboard-card">
                    <p class="text-secondary mb-0">Belum Diperiksa</p>
                    <div class="card-number text-secondary"><?= $belum ?></div>
                </div>
            </div>
        </section>


        <!-- ========================================
             9. PETA PERSEBARAN RUMAH
        ======================================== -->
<section class="section-card" id="peta">
            <h5>Persebaran Rumah</h5>
            <p class="text-secondary small">
                Peta lokasi rumah berdasarkan status pemeriksaan jentik.
            </p>

            <div id="map"></div>

            <!-- Legenda Peta -->
            <div class="mt-3 d-flex flex-wrap gap-3 small">
                <span>
                    <span style="color: #198754;">●</span> Bebas Jentik
                </span>
                <span>
                    <span style="color: #dc3545;">●</span> Ditemukan Jentik
                </span>
                <span>
                    <span style="color: gray;">●</span> Belum Diperiksa
                </span>
            </div>
        </section>


        <!-- ========================================
             10. TABEL DATA RUMAH
        ======================================== -->
        <section class="section-card mb-5" id="rekap">

            <!-- Judul dan tombol tambah -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="mb-1">Data Monitoring Rumah</h5>
                    <p class="text-secondary small mb-0">
                        Rekap data pemeriksaan rumah di Kelurahan Krapyak.
                    </p>
                </div>

                <a href="pages/tambah.php" class="btn btn-success btn-sm">
                    + Tambah Data Rumah
                </a>
            </div>

           
<!-- FORM PENCARIAN DAN FILTER -->
<form method="GET" action="index.php" class="filter-panel mb-4">

    <div class="row g-3 align-items-end">

        <!-- Pencarian -->
        <div class="col-lg-3 col-md-6">
            <label class="form-label">
                <i class="bi bi-search"></i> Cari Rumah
            </label>

            <input
                type="text"
                name="cari"
                class="form-control"
                placeholder="Masukkan kode rumah..."
                value="<?= htmlspecialchars($cari) ?>"
            >
        </div>

        <!-- Filter Status -->
        <div class="col-lg-3 col-md-6">
            <label class="form-label">Status Pemeriksaan</label>

            <select name="status" class="form-select">
                <option value="">Semua Status</option>

                <?php foreach ($statusValid as $status): ?>
                    <option
                        value="<?= htmlspecialchars($status) ?>"
                        <?= $filterStatus === $status ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Filter RT -->
        <div class="col-lg-2 col-md-4">
            <label class="form-label">RT</label>

            <select name="rt" class="form-select">
                <option value="">Semua RT</option>

                <?php foreach ($daftarRT as $rt): ?>
                    <option
                        value="<?= htmlspecialchars($rt) ?>"
                        <?= $filterRT === $rt ? 'selected' : '' ?>
                    >
                        RT <?= htmlspecialchars($rt) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Filter RW -->
        <div class="col-lg-2 col-md-4">
            <label class="form-label">RW</label>

            <select name="rw" class="form-select">
                <option value="">Semua RW</option>

                <?php foreach ($daftarRW as $rw): ?>
                    <option
                        value="<?= htmlspecialchars($rw) ?>"
                        <?= $filterRW === $rw ? 'selected' : '' ?>
                    >
                        RW <?= htmlspecialchars($rw) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Tombol -->
        <div class="col-lg-2 col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-funnel"></i>
            </button>

            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>

    </div>
</form>


            <!-- Tabel data rumah -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Rumah</th>
                            <th>RT</th>
                            <th>RW</th>
                            <th>Status Pemeriksaan</th>
                            <th>Tanggal</th>
                            <th>Foto Pemeriksaan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($dataRumah)): ?>
                            <?php foreach ($dataRumah as $row): ?>
                                <?php
                                $status = $row['status_jentik'];
                                $class = match ($status) {
                                    'Bebas Jentik' => 'status-free',
                                    'Ditemukan Jentik' => 'status-found',
                                    default => 'status-pending'
                                };
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row['kode_rumah']) ?></strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['rt'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['rw'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <span class="status <?= $class ?>">
                                            <?= htmlspecialchars($status) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['tanggal_pemeriksaan'] ?? '-') ?>
                                    </td>

                                    
<td>
    <?php if (!empty($row['foto'])): ?>

        <a
            href="uploads/<?= htmlspecialchars($row['foto']) ?>"
            target="_blank"
            title="Lihat foto pemeriksaan"
        >
            <img
                src="uploads/<?= htmlspecialchars($row['foto']) ?>"
                alt="Foto pemeriksaan <?= htmlspecialchars($row['kode_rumah']) ?>"
                class="foto-thumbnail"
            >
        </a>

    <?php else: ?>

        <span class="foto-kosong">
            <i class="bi bi-image"></i>
            Belum ada foto
        </span>

    <?php endif; ?>
</td>


                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <a
                                                href="pages/edit.php?id=<?= (int) $row['id_rumah'] ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                Edit
                                            </a>

                                            <a
                                                href="pages/hapus.php?id=<?= (int) $row['id_rumah'] ?>"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Yakin ingin menghapus data rumah ini?')"
                                            >
                                                Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Data rumah tidak ditemukan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </section>

    </main>


    <!-- ========================================
         11. LIBRARY JAVASCRIPT
    ======================================== -->
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Esri Leaflet -->
    <script src="https://unpkg.com/esri-leaflet@3.0.19/dist/esri-leaflet.js"></script>


    <!-- ========================================
         12. SCRIPT PETA
    ======================================== -->
    <script>
        // 1. DATA RUMAH DARI DATABASE
        const dataRumah = <?= json_encode(
            $dataPeta,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ) ?>;

        // 2. MEMBUAT PETA
        const map = L.map('map').setView([-6.9832, 110.3683], 50);

        // 3. BASEMAP
        const streetMap = L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }
        );

        const esriImagery = L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            {
                attribution: 'Tiles © Esri',
                maxZoom: 19
            }
        );

        const petaRBI = L.esri.dynamicMapLayer({
            url: 'https://geoservices.big.go.id/rbi/rest/services/BASEMAP/Rupabumi_Indonesia/MapServer',
            opacity: 1,
            attribution: '© Badan Informasi Geospasial'
        });

        // Basemap default
        streetMap.addTo(map);

        // 4. LAYER GEOSERVER WMS
        const alamatWMS = 'http://localhost:8080/geoserver/pgweb/wms';

         const semarangBarat = L.tileLayer.wms(alamatWMS, {
            layers: 'pgweb:Semarang_BaratKEC',
            format: 'image/png',
            transparent: true,
            version: '1.1.1',
            opacity: 0.8
        });

        const admKecamatan = L.tileLayer.wms(alamatWMS, {
            layers: 'pgweb:adm_kec',
            format: 'image/png',
            transparent: true,
            version: '1.1.1',
            opacity: 0.7
        });

        // 5. KONTROL LAYER PETA
        const baseMaps = {
            "Street Map": streetMap,
            "Esri Imagery": esriImagery,
            "Peta Rupabumi Indonesia": petaRBI
        };

        const overlayMaps = {
            "Kelurahan Krapyak": admKecamatan,
            "Kecamatan Semarang Barat": semarangBarat
        };

        L.control.layers(baseMaps, overlayMaps, {
            collapsed: false,
            position: 'topright'
        }).addTo(map);

        // 6. MARKER RUMAH
        const batasMarker = [];

        dataRumah.forEach(function(rumah) {
            let warna = '#808080';

            if (rumah.status_jentik === 'Bebas Jentik') {
                warna = '#198754';
            } else if (rumah.status_jentik === 'Ditemukan Jentik') {
                warna = '#dc3545';
            }

            const koordinat = [
                rumah.latitude,
                rumah.longitude
            ];

            const ikonTeardrop = L.divIcon({
                className: 'teardrop-marker',
                html: `<div class="marker-pin" style="--marker-color: ${warna};"></div>`,
                iconSize: [24, 30],
                iconAnchor: [12, 30],
                popupAnchor: [0, -28]
            });

            const marker = L.marker(koordinat, {
                icon: ikonTeardrop
            }).addTo(map);

            const isiPopup = document.createElement('div');

            const kode = document.createElement('b');
            kode.textContent = rumah.kode_rumah;

            const alamat = document.createElement('p');
            alamat.textContent = rumah.alamat || '-';

            const status = document.createElement('p');
            status.textContent = 'Status: ' + rumah.status_jentik;

            const rw = document.createElement('p');
            rw.textContent = 'RW: ' + (rumah.rw || '-');

            isiPopup.append(kode, alamat, status, rw);

            marker.bindPopup(isiPopup);

            batasMarker.push(koordinat);
        });

        // 7. MENGATUR AREA PETA
        if (batasMarker.length > 0) {
            map.fitBounds(batasMarker, {
                padding: [30, 30]
            });
        }

        // 8. MEMPERBARUI UKURAN PETA
        setTimeout(function() {
            map.invalidateSize();
        }, 300);
    </script>

</body>
</html>