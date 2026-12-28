<?php
if (is_file(__DIR__ . "/../config/wa.php")) {
    require_once __DIR__ . "/../config/wa.php";
}

function kirimWa($nomor, $pesan)
{
    if (!defined("WA_TOKEN") || WA_TOKEN === "") {
        error_log("[MODE TES] WA ke $nomor: $pesan");
        return;
    }

    $curl = curl_init("https://api.fonnte.com/send");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_POSTFIELDS => ["target" => $nomor, "message" => $pesan],
        CURLOPT_HTTPHEADER => ["Authorization: " . WA_TOKEN],
    ]);
    $response = curl_exec($curl);
    $hasil = json_decode((string) $response, true);

    if (empty($hasil["status"])) {
        error_log("Gagal kirim WA: " . ($response ?: curl_error($curl)));
    }
}
