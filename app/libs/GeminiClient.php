<?php
if (!function_exists('apcu_fetch')) {
    function apcu_fetch($key)          { return false; }
    function apcu_store($key,$val,$t){ /* no-op */   }
}
class GeminiClient
{
    private const FLASH = 'gemini-1.5-flash-latest';
    private const PRO   = 'gemini-1.5-pro-latest';

    private string $apiKey;
    private float  $minGap = 0.3;                 
    private static float $lastCall = 0.0;

    public function __construct()
    {
        $this->apiKey = getenv('GEMINI_API_KEY');
        if (!$this->apiKey) throw new RuntimeException('Missing GEMINI_API_KEY');
    }


    public function ask(string $prompt, int $max = 2048): string
    {   return $this->run(self::FLASH, $prompt, $max); }

    /** luôn gọi Pro – nếu 429 → rớt về Flash */
    public function askPro(string $prompt, int $max = 4096): string
    {   return $this->run(self::PRO,   $prompt, $max, true); }

    /** forcePro = true/false */
    public function askSmart(string $prompt, int $max = 4096, bool $forcePro = false): string
    {   return $this->run($forcePro ? self::PRO : self::FLASH, $prompt, $max, $forcePro); }

    /* ============= CORE ============= */

    private function run(string $model, string $prompt, int $max, bool $fallback = false): string
    {
        $cacheKey = md5($model.$prompt.$max);
        if ($txt = apcu_fetch($cacheKey)) return $txt;            // ⚡ cache 24h

        $this->rateLimit();

        $txt = $this->callApi($model, $prompt, $max);

        /* nếu hết quota Pro ⇒ rớt về Flash */
        if ($this->isQuotaError($txt) && $fallback) {
            $this->rateLimit();
            $txt = $this->callApi(self::FLASH, $prompt, min($max, 2048));
        }

        apcu_store($cacheKey, $txt, 86400);
        return $txt;
    }

    private function callApi(string $model, string $prompt, int $max): string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->apiKey}";
        $body = [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'maxOutputTokens' => $max,
                'temperature'     => 0.8,
                'topP'            => 0.95
            ]
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $resp = curl_exec($ch);
        if ($resp === false) $resp = '{"error":{"message":"'.curl_error($ch).'"}}';
        curl_close($ch);

        $obj = json_decode($resp, true);
        return $obj['candidates'][0]['content']['parts'][0]['text']
               ?? '[Gemini không trả lời được. Phản hồi:] '.$resp;
    }

    private function rateLimit(): void
    {
        $delta = microtime(true) - self::$lastCall;
        if ($delta < $this->minGap) usleep(($this->minGap - $delta)*1e6);
        self::$lastCall = microtime(true);
    }

    private function isQuotaError(string $txt): bool
    {   return str_contains($txt, '"RESOURCE_EXHAUSTED"') || str_contains($txt, 'quota'); }
}
