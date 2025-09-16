<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['ipFile'])) {
    $file = $_FILES['ipFile'];
    $error = null;
    
    // Dosya yükleme hatası kontrolü
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Dosya yükleme hatası.';
    }
    
    // Dosya türü kontrolü
    if (!$error && $file['type'] !== 'text/plain') {
        $error = 'Lütfen sadece .txt dosyası yükleyin.';
    }
    
    // Dosya içeriğini kontrol et ve IP'leri doğrula
    if (!$error) {
        $content = file_get_contents($file['tmp_name']);
        $ips = array_filter(explode("\n", $content));
        $validIps = [];
        
        foreach ($ips as $ip) {
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                $validIps[] = $ip;
            }
        }
        
        if (empty($validIps)) {
            $error = 'Dosyada geçerli IP adresi bulunamadı.';
        } else {
            // Geçerli IP'leri kaydet
            file_put_contents('ip_list.txt', implode("\n", $validIps));
        }
    }
    
    // Sonucu göster ve ana sayfaya yönlendir
    if ($error) {
        header('Location: index.php?error=' . urlencode($error));
    } else {
        header('Location: index.php?success=1');
    }
    exit;
}

// POST olmayan istekleri ana sayfaya yönlendir
header('Location: index.php');
exit; 