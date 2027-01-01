<?php
/**
 * 在线语音合成代理（无障碍朗读兜底）
 * 当访问者浏览器没有本地中文语音（例如仅带 Google 在线语音、且网络无法访问 Google TTS）时，
 * 前端改由本接口生成语音：服务端请求百度翻译 TTS，缓存为 mp3 后输出。
 * 仅接受 GET 参数 t（待朗读文本，纯文本、长度受限），不涉及用户隐私数据。
 */
define('TTS_CACHE_DIR', __DIR__ . '/uploads/tts');
define('TTS_MAX_LEN', 160);
define('TTS_MIN_BYTES', 500);

function tts_fetch_audio($text)
{
    $url = 'https://fanyi.baidu.com/gettts?lan=zh&text=' . rawurlencode($text) . '&spd=5&source=web';
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_HTTPHEADER => ['Accept: */*'],
        ]);
        $data = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        if ($code === 200 && is_string($data) && strlen($data) >= TTS_MIN_BYTES && stripos($type, 'audio') !== false) {
            return $data;
        }
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "User-Agent: {$ua}\r\nAccept: */*\r\n",
        ],
    ]);
    $data = @file_get_contents($url, false, $ctx);
    if (is_string($data) && strlen($data) >= TTS_MIN_BYTES) return $data;
    return '';
}

function tts_prune_cache()
{
    $files = @glob(TTS_CACHE_DIR . '/*.mp3');
    if (!is_array($files) || count($files) <= 800) return;
    usort($files, function ($a, $b) { return @filemtime($a) - @filemtime($b); });
    $drop = array_slice($files, 0, count($files) - 600);
    foreach ($drop as $f) @unlink($f);
}

$text = isset($_GET['t']) ? (string)$_GET['t'] : '';
$text = strip_tags($text);
$text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text);
$text = preg_replace('/\s+/u', ' ', $text);
$text = trim($text);
if ($text === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('missing text');
}
$text = function_exists('mb_substr') ? mb_substr($text, 0, TTS_MAX_LEN, 'UTF-8') : substr($text, 0, TTS_MAX_LEN * 3);

$file = TTS_CACHE_DIR . '/' . md5($text) . '.mp3';
if (!is_file($file) || filesize($file) < TTS_MIN_BYTES) {
    if (!is_dir(TTS_CACHE_DIR)) @mkdir(TTS_CACHE_DIR, 0755, true);
    $audio = tts_fetch_audio($text);
    if ($audio !== '') {
        @file_put_contents($file, $audio);
        if (mt_rand(1, 50) === 1) tts_prune_cache();
    }
}

if (!is_file($file) || filesize($file) < TTS_MIN_BYTES) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    exit('tts unavailable');
}

header('Content-Type: audio/mpeg');
header('Content-Length: ' . filesize($file));
header('Cache-Control: public, max-age=2592000');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
