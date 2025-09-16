<?php
require_once 'functions.php';

// Tarih aralığını al
$startDate = $_GET['startDate'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['endDate'] ?? date('Y-m-d');
$filter = $_GET['ipFilter'] ?? '';

// Rapor oluştur
$csvContent = generateCSVReport($startDate, $endDate);

// Eğer IP filtresi varsa, sadece filtreye uyan satırları dahil et
if ($filter) {
    $lines = explode("\n", $csvContent);
    $header = array_shift($lines); // Başlık satırını ayır
    
    $filteredLines = array_filter($lines, function($line) use ($filter) {
        $ip = explode(',', $line)[0];
        return strpos($ip, $filter) !== false;
    });
    
    $csvContent = $header . "\n" . implode("\n", $filteredLines);
}

// CSV dosyasını indirme başlıklarını ayarla
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=ip_rbl_raporu_' . $startDate . '_' . $endDate . '.csv');

// Çıktıyı gönder
echo $csvContent; 