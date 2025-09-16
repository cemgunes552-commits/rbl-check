<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IP RBL Kontrol Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>IP RBL Kontrol Sistemi</h2>
    
    <!-- IP Yükleme ve Kontrol -->
    <div class="card mb-4">
        <div class="card-header">
            IP Yönetimi
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <form action="upload.php" method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="ipFile" class="form-label">IP Listesi (.txt)</label>
                            <input type="file" class="form-control" id="ipFile" name="ipFile" accept=".txt" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Yükle</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <a href="check_ips.php" class="btn btn-success">IP Kontrolünü Başlat</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Rapor Filtreleme -->
    <div class="card mb-4">
        <div class="card-header">
            Rapor Filtreleme
        </div>
        <div class="card-body">
            <form action="index.php" method="get" class="row g-3">
                <div class="col-md-4">
                    <label for="ipFilter" class="form-label">IP Adresi</label>
                    <input type="text" class="form-control" id="ipFilter" name="ipFilter" placeholder="örn: 192.168.1.1" value="<?php echo htmlspecialchars($_GET['ipFilter'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <label for="startDate" class="form-label">Başlangıç Tarihi</label>
                    <input type="date" class="form-control" id="startDate" name="startDate" value="<?php echo $_GET['startDate'] ?? date('Y-m-d', strtotime('-7 days')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="endDate" class="form-label">Bitiş Tarihi</label>
                    <input type="date" class="form-control" id="endDate" name="endDate" value="<?php echo $_GET['endDate'] ?? date('Y-m-d'); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <button type="submit" class="btn btn-primary">Filtrele</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- IP Listesi ve Durumları -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>IP Adresleri ve RBL Durumları</span>
            <div>
                <?php
                $startDate = $_GET['startDate'] ?? date('Y-m-d', strtotime('-7 days'));
                $endDate = $_GET['endDate'] ?? date('Y-m-d');
                $filterParams = http_build_query([
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                    'ipFilter' => $_GET['ipFilter'] ?? ''
                ]);
                ?>
                <a href="download_report.php?<?php echo $filterParams; ?>" class="btn btn-success">Raporu İndir</a>
            </div>
        </div>
        <div class="card-body">
            <?php
            require_once 'functions.php';
            
            $startDate = $_GET['startDate'] ?? date('Y-m-d', strtotime('-7 days'));
            $endDate = $_GET['endDate'] ?? date('Y-m-d');
            $filter = $_GET['ipFilter'] ?? '';
            
            // Tüm IP'leri getir
            $ips = getIPs();
            
            // Filtreleme uygula
            if ($filter) {
                $ips = array_filter($ips, function($ip) use ($filter) {
                    return strpos($ip, $filter) !== false;
                });
            }
            
            // Sayfalama
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $perPage = 50;
            $totalIPs = count($ips);
            $totalPages = ceil($totalIPs / $perPage);
            $start = ($page - 1) * $perPage;
            $displayIPs = array_slice($ips, $start, $perPage);
            
            if (empty($displayIPs)) {
                echo '<div class="alert alert-info">Henüz IP adresi yüklenmemiş veya filtreye uygun IP bulunamadı.</div>';
            } else {
                echo '<div class="table-responsive">';
                echo '<table class="table table-striped">';
                echo '<thead><tr><th>IP Adresi</th><th>Son Durum</th><th>Son Kontrol</th><th>Geçmiş</th></tr></thead>';
                echo '<tbody>';
                
                foreach ($displayIPs as $ip) {
                    $history = getIPHistory($ip);
                    $lastCheck = getLastCheckTime($ip);
                    
                    // En son durumu bul
                    $lastStatus = 'Henüz kontrol edilmedi';
                    $lastBlockedOn = [];
                    
                    if (!empty($history)) {
                        $lastDate = array_key_first($history);
                        $lastBlockedOn = $history[$lastDate]['blocked_on'];
                        $lastStatus = empty($lastBlockedOn) ? 
                            '<span class="text-success">Temiz</span>' : 
                            '<span class="text-danger">' . implode('<br>', $lastBlockedOn) . '</span>';
                    }
                    
                    echo "<tr>";
                    echo "<td>{$ip}</td>";
                    echo "<td>" . (empty($lastBlockedOn) ? '<span class="text-success">Temiz</span>' : $lastStatus) . "</td>";
                    echo "<td>{$lastCheck}</td>";
                    echo "<td>";
                    if (!empty($history)) {
                        echo '<button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#historyModal" ',
                             'data-ip="' . htmlspecialchars($ip) . '" ',
                             'onclick="showHistory(\'' . htmlspecialchars(json_encode($history)) . '\', \'' . htmlspecialchars($ip) . '\')">',
                             'Geçmişi Göster</button>';
                    }
                    echo "</td>";
                    echo "</tr>";
                }
                
                echo '</tbody></table></div>';
                
                // Sayfalama kontrolleri
                if ($totalPages > 1) {
                    echo '<nav><ul class="pagination">';
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $active = $i == $page ? 'active' : '';
                        $pageParams = http_build_query([
                            'page' => $i,
                            'ipFilter' => $filter,
                            'startDate' => $startDate,
                            'endDate' => $endDate
                        ]);
                        echo "<li class='page-item {$active}'><a class='page-link' href='?{$pageParams}'>{$i}</a></li>";
                    }
                    echo '</ul></nav>';
                }
            }
            ?>
        </div>
    </div>
</div>

<!-- Geçmiş Detay Modal -->
<div class="modal fade" id="historyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">IP Geçmişi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="historyContent"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showHistory(historyData, ip) {
    const history = JSON.parse(historyData);
    let content = `<h6>IP: ${ip}</h6><div class="table-responsive"><table class="table table-sm">`;
    content += '<thead><tr><th>Tarih</th><th>Durum</th><th>Engellenen RBL\'ler</th></tr></thead><tbody>';
    
    for (const [date, data] of Object.entries(history)) {
        const status = data.blocked_on.length === 0 ? 
            '<span class="text-success">Temiz</span>' : 
            '<span class="text-danger">Engelli</span>';
        const blockedOn = data.blocked_on.length === 0 ? '-' : data.blocked_on.join(', ');
        const checkTime = new Date(data.timestamp * 1000).toLocaleString();
        
        content += `<tr>
            <td>${date} ${checkTime}</td>
            <td>${status}</td>
            <td>${blockedOn}</td>
        </tr>`;
    }
    
    content += '</tbody></table></div>';
    document.getElementById('historyContent').innerHTML = content;
}
</script>
</body>
</html> 