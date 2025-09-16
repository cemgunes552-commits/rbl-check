<?php
require_once 'functions.php';

set_time_limit(0); // Zaman sınırını kaldır
ini_set('memory_limit', '256M');

// AJAX isteği kontrolü
if (isset($_POST['action']) && $_POST['action'] === 'check_progress') {
    $progress = getCheckProgress();
    header('Content-Type: application/json');
    echo json_encode($progress);
    exit;
}

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IP RBL Kontrol İşlemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>IP RBL Kontrol İşlemi</h2>
    
    <div class="card">
        <div class="card-body">
            <div id="progressArea">
                <div class="progress mb-3">
                    <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                </div>
                <div id="statusText" class="text-center">İşlem başlatılıyor...</div>
            </div>
            
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_check'])) {
                $ips = getIPs();
                $total = count($ips);
                $current = 0;
                
                if ($total > 0) {
                    foreach ($ips as $ip) {
                        $current++;
                        
                        // İlerleme durumunu kaydet
                        saveProgress($current, $total);
                        
                        // IP kontrolü yap
                        checkRBLStatus($ip);
                        
                        // Belleği temizle
                        gc_collect_cycles();
                    }
                    
                    echo '<div class="alert alert-success mt-3">Tüm IP\'ler kontrol edildi. <a href="index.php">Ana sayfaya dön</a></div>';
                } else {
                    echo '<div class="alert alert-warning mt-3">Kontrol edilecek IP adresi bulunamadı. <a href="index.php">Ana sayfaya dön</a></div>';
                }
            } else {
                ?>
                <form method="post">
                    <button type="submit" name="start_check" class="btn btn-primary">Kontrol İşlemini Başlat</button>
                    <a href="index.php" class="btn btn-secondary">Ana Sayfaya Dön</a>
                </form>
                <?php
            }
            ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateProgress() {
    fetch('check_ips.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=check_progress'
    })
    .then(response => response.json())
    .then(data => {
        const progressBar = document.querySelector('.progress-bar');
        const statusText = document.getElementById('statusText');
        
        if (data.total > 0) {
            const percentage = (data.current / data.total) * 100;
            progressBar.style.width = percentage + '%';
            statusText.textContent = `İşleniyor: ${data.current}/${data.total} IP (${Math.round(percentage)}%)`;
            
            if (data.current < data.total) {
                setTimeout(updateProgress, 1000);
            }
        }
    });
}

// Sayfa yüklendiğinde ilerleme kontrolünü başlat
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.progress')) {
        updateProgress();
    }
});
</script>
</body>
</html> 