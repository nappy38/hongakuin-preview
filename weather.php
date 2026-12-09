<?php
/* いまの高野山：天気と気温（サーバーが15分ごとに取りに行き、見る人の情報は外に出さない） */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');

$cache = __DIR__ . '/.weather-cache.json';
$ttl = 900;

if (is_file($cache) && time() - filemtime($cache) < $ttl) {
  readfile($cache);
  exit;
}

$url = 'https://api.open-meteo.com/v1/forecast?latitude=34.2135&longitude=135.5853'
     . '&current=temperature_2m,weather_code&timezone=Asia%2FTokyo';
$ctx = stream_context_create(['http' => ['timeout' => 4, 'header' => "User-Agent: hongakuin-site\r\n"]]);
$raw = @file_get_contents($url, false, $ctx);
$d = $raw ? json_decode($raw, true) : null;

if (!isset($d['current']['temperature_2m'], $d['current']['weather_code'])) {
  if (is_file($cache)) { readfile($cache); } else { echo '{"ok":false}'; }
  exit;
}

$c = (int)$d['current']['weather_code'];
if ($c <= 1) $w = '晴';
elseif ($c <= 48) $w = '曇';
elseif (($c >= 71 && $c <= 77) || $c === 85 || $c === 86) $w = '雪';
else $w = '雨';

$out = json_encode(['ok' => true, 't' => (int)round($d['current']['temperature_2m']), 'w' => $w], JSON_UNESCAPED_UNICODE);
@file_put_contents($cache, $out, LOCK_EX);
echo $out;
