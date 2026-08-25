<?php

// Usage (called by a router/DDNS client whenever the WAN IP changes):
// https://exemple_url/cloudflare_dns.php?ip=__MYIP__&host=__HOSTNAME__
//
// - ip:   the new public IP to set on the A record(s)
// - host: one or more fully-qualified hostnames, comma-separated
//         (e.g. host=vpn.example.com,dvr.example.com)
// Protected by HTTP Basic Auth (see CF_BASIC_AUTH_USER / CF_BASIC_AUTH_PASS in .env).

require __DIR__ . '/env.php';

$basicAuthUser = env('CF_BASIC_AUTH_USER');
$basicAuthPass = env('CF_BASIC_AUTH_PASS');

$new_ip = null;

if (
    $basicAuthUser !== null && $basicAuthPass !== null
    && hash_equals($basicAuthUser, $_SERVER['PHP_AUTH_USER'] ?? '')
    && hash_equals($basicAuthPass, $_SERVER['PHP_AUTH_PW'] ?? '')
) {

    $token = env('CLOUDFLARE_API_TOKEN');
    $email = env('CLOUDFLARE_API_EMAIL');

    $headers = [
        'X-Auth-Email: ' . $email . '',
        'X-Auth-Key: ' . $token . '',
        'Content-Type: application/json'
    ];

    $new_ip = $_GET['ip'] ?? null;
    if ($new_ip) {

        $hosts = $_GET['host'];
        $hosts = explode(",",$_GET['host']);

        foreach ($hosts as $host) {

    preg_match('/\.(.*)/',$host, $match);
    $domain = $match[1];

            $url = "https://api.cloudflare.com/client/v4/zones?name=$domain";

            $hostname = $host;
            unset($old_ip);

            $data = [
                'type' => 'A',
                'name' => $hostname,
                'content' => $new_ip,
                'ttl' => 1,
                'proxied' => false
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $output = curl_exec($ch);
            $result = json_decode($output, true);
            curl_close($ch);

            $ZoneID = $result['result']['0']['id'];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$ZoneID/dns_records?name=$hostname");
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $output = curl_exec($ch);
            $result = json_decode($output, true);
            curl_close($ch);

            $RecordID = $result['result']['0']['id'];
            $old_ip = $result['result']['0']['content'];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$ZoneID/dns_records/$RecordID");
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $output = curl_exec($ch);
            $result = json_decode($output, true);
            curl_close($ch);

            if (!$result['result']['name']) {

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$ZoneID/dns_records");
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $output = curl_exec($ch);
                $result = json_decode($output, true);
                curl_close($ch);
            } else if ($old_ip != $new_ip) {

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://api.cloudflare.com/client/v4/zones/$ZoneID/dns_records/$RecordID");
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $output = curl_exec($ch);
                $result = json_decode($output, true);
                curl_close($ch);
            }
        }
    }
}
echo "IP:" . $new_ip;
