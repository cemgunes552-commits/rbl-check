<?php

// RBL sunucularının listesi
$rblServers = [
    'zen.spamhaus.org',
    'bl.spamcop.net',
    'dnsbl.sorbs.net',
    'cbl.abuseat.org',
    'b.barracudacentral.org',
    'dnsbl.dronebl.org',
    'blacklist.woody.ch',
    'db.wpbl.info',
    'ix.dnsbl.manitu.net'
];

// IP listesini dosyadan oku
function getIPs() {
    $file = 'ip_list.txt';
    if (!file_exists($file)) {
        return [];
    }
    return array_filter(explode("\n", file_get_contents($file)));
}

// IP adresini RBL'lerde kontrol et
function checkRBLStatus($ip) {
    global $rblServers;
    $blockedOn = [];
    
    // IP adresini ters çevir
    $reverseIp = implode(".", array_reverse(explode(".", $ip)));
    
    foreach ($rblServers as $rbl) {
        $lookup = $reverseIp . "." . $rbl;
        
        // DNS sorgusu yap ve hata kontrolü
        try {
            $result = dns_get_record($lookup, DNS_A);
            if ($result !== false && !empty($result)) {
                // A kaydı varsa ve IP 127.0.0.* formatında ise blacklist'te demektir
                foreach ($result as $record) {
                    if (isset($record['ip']) && preg_match('/^127\.0\.0\.\d+$/', $record['ip'])) {
                        $blockedOn[] = $rbl;
                        break;
                    }
                }
            }
        } catch (Exception $e) {
            // DNS sorgusu hatası - bu RBL'yi atla
            continue;
        }
        
        // DNS sorguları arasında kısa bir bekleme
        usleep(100000); // 0.1 saniye
    }
    
    // Sonuçları kaydet
    saveCheckResult($ip, $blockedOn);
    
    return $blockedOn;
}

// İlerleme durumunu kaydet
function saveProgress($current, $total) {
    $data = [
        'current' => $current,
        'total' => $total,
        'timestamp' => time()
    ];
    file_put_contents('progress.json', json_encode($data));
}

// İlerleme durumunu al
function getCheckProgress() {
    if (file_exists('progress.json')) {
        $data = json_decode(file_get_contents('progress.json'), true);
        if ($data && isset($data['current']) && isset($data['total'])) {
            return $data;
        }
    }
    return ['current' => 0, 'total' => 0];
}

// Kontrol sonuçlarını kaydet
function saveCheckResult($ip, $blockedOn) {
    $logFile = 'logs/' . date('Y-m-d') . '.json';
    $directory = dirname($logFile);
    
    if (!file_exists($directory)) {
        mkdir($directory, 0777, true);
    }
    
    $data = [];
    if (file_exists($logFile)) {
        $data = json_decode(file_get_contents($logFile), true) ?? [];
    }
    
    $data[$ip] = [
        'timestamp' => time(),
        'blocked_on' => $blockedOn
    ];
    
    file_put_contents($logFile, json_encode($data, JSON_PRETTY_PRINT));
}

// Son kontrol zamanını getir
function getLastCheckTime($ip) {
    $files = glob('logs/*.json');
    rsort($files); // En yeni dosyadan başla
    
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true) ?? [];
        if (isset($data[$ip])) {
            return date('Y-m-d H:i:s', $data[$ip]['timestamp']);
        }
    }
    
    return 'Henüz kontrol edilmedi';
}

// Belirli bir IP için tüm kontrol geçmişini getir
function getIPHistory($ip) {
    $history = [];
    $files = glob('logs/*.json');
    rsort($files); // En yeni dosyadan başla
    
    foreach ($files as $file) {
        $date = basename($file, '.json');
        $data = json_decode(file_get_contents($file), true) ?? [];
        
        if (isset($data[$ip])) {
            $history[$date] = [
                'timestamp' => $data[$ip]['timestamp'],
                'blocked_on' => $data[$ip]['blocked_on']
            ];
        }
    }
    
    return $history;
}

// Günlük rapor oluştur
function generateDailyReport($date = null) {
    if ($date === null) {
        $date = date('Y-m-d');
    }
    
    $logFile = 'logs/' . $date . '.json';
    if (!file_exists($logFile)) {
        return [];
    }
    
    return json_decode(file_get_contents($logFile), true) ?? [];
}

// CSV rapor oluştur
function generateCSVReport($startDate = null, $endDate = null) {
    if ($startDate === null) {
        $startDate = date('Y-m-d', strtotime('-7 days'));
    }
    if ($endDate === null) {
        $endDate = date('Y-m-d');
    }
    
    $output = "IP Adresi,Tarih,Durum,Engellenen RBL'ler,Kontrol Zamanı\n";
    $files = glob('logs/*.json');
    
    foreach ($files as $file) {
        $date = basename($file, '.json');
        if ($date >= $startDate && $date <= $endDate) {
            $data = json_decode(file_get_contents($file), true) ?? [];
            
            foreach ($data as $ip => $info) {
                $status = empty($info['blocked_on']) ? 'Temiz' : 'Engelli';
                $blockedOn = empty($info['blocked_on']) ? '-' : implode(';', $info['blocked_on']);
                $checkTime = date('H:i:s', $info['timestamp']);
                
                $output .= sprintf(
                    "%s,%s,%s,%s,%s\n",
                    $ip,
                    $date,
                    $status,
                    $blockedOn,
                    $checkTime
                );
            }
        }
    }
    
    return $output;
} 