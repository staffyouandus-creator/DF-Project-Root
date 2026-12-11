<?php
/**
 * ECB euro reference rates: fixed official URL; no user-provided network targets.
 * 1 EUR = ECB published amount of currency. Convert foreign -> EUR by division.
 * Cache is private, atomically stored, and rejects stale or malformed rates.
 */
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

final class DF_EcbFxRateService {
    private const ENDPOINT = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';
    private string $cacheFile;
    private $fetch;
    private int $now;
    public function __construct(?string $cacheFile = null, ?callable $fetch = null, ?int $now = null) {
        $this->cacheFile = $cacheFile ?? dirname(__DIR__) . '/runtime/state/ecb-eur-rates.json';
        $this->fetch = $fetch;
        $this->now = $now ?? time();
    }
    public static function parseOfficialXml(string $xml): ?array {
        if (strlen($xml) > 100000 || strlen($xml) < 60) return null;
        if (!preg_match('~<Cube\b[^>]*\btime=[\'\"](20\d{2}-\d{2}-\d{2})[\'\"]~', $xml, $m)) return null;
        $date = $m[1];
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
        if (!$dt || $dt->format('Y-m-d') !== $date) return null;
        preg_match_all('~<Cube\b[^>]*\bcurrency=[\'\"]([A-Z]{3})[\'\"][^>]*\brate=[\'\"]([0-9]+(?:\.[0-9]+)?)[\'\"]~', $xml, $matches, PREG_SET_ORDER);
        $rates = ['EUR' => 1.0];
        foreach ($matches as $entry) {
            $rate = (float)$entry[2];
            if (!is_finite($rate) || $rate <= 0 || $rate > 1e7) return null;
            $rates[$entry[1]] = $rate;
        }
        if (!isset($rates['GBP']) || count($rates) < 10) return null;
        return ['date' => $date, 'rates' => $rates];
    }
    private function loadCached(): ?array {
        if (!is_file($this->cacheFile)) return null;
        $raw = @file_get_contents($this->cacheFile);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data) || !is_array($data['rates']??null) || !isset($data['date'],$data['fetched_at'])) return null;
        if (!isset($data['rates']['GBP']) || !is_numeric($data['rates']['GBP'])) return null;
        return $data;
    }
    private function fetchOfficial(): ?string {
        if ($this->fetch !== null) return ($this->fetch)();
        if (function_exists('curl_init')) {
            $ch = curl_init(self::ENDPOINT);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'DealFinder/FX-ECB']);
            $data = curl_exec($ch); $status=(int)curl_getinfo($ch, CURLINFO_HTTP_CODE);curl_close($ch);
            return is_string($data) && $status===200 ? $data : null;
        }
        $ctx = stream_context_create(['http'=>['timeout'=>5,'follow_location'=>0,'ignore_errors'=>false,'header'=>"User-Agent: DealFinder/FX-ECB\r\n"], 'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
        $data=@file_get_contents(self::ENDPOINT, false, $ctx, 0, 100000);
        return is_string($data)?$data:null;
    }
    public function rates(): ?array {
        $cache=$this->loadCached();
        if ($cache && ($this->now-(int)$cache['fetched_at'])<24*3600 && $this->validAge($cache)) return $cache;
        $raw=$this->fetchOfficial();
        $parsed=is_string($raw)?self::parseOfficialXml($raw):null;
        if ($parsed && $this->validAge($parsed)) {
            $parsed['fetched_at']=$this->now;
            $dir=dirname($this->cacheFile);
            if (is_dir($dir) && is_writable($dir)) {
                $tmp=@tempnam($dir,'fx_');
                if ($tmp!==false) {
                    @chmod($tmp,0600);
                    if (@file_put_contents($tmp,json_encode($parsed,JSON_UNESCAPED_SLASHES),LOCK_EX)!==false) @rename($tmp,$this->cacheFile);
                    else @unlink($tmp);
                }
            }
            return $parsed;
        }
        return $cache && $this->validAge($cache) ? $cache : null;
    }
    private function validAge(array $data): bool {
        $date=(string)($data['date']??'');
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date, new DateTimeZone('UTC'));
        if (!$d || $d->format('Y-m-d')!==$date) return false;
        $age=$this->now-$d->getTimestamp();
        return $age>=(-2*3600) && $age<=5*86400;
    }
    public function toEuros(float $amount, string $from, ?array $snapshot): ?float {
        if (!is_finite($amount) || $amount < 0) return null;
        $from=strtoupper($from);
        if ($from==='EUR') return round($amount,2);
        if (!$snapshot || !isset($snapshot['rates'][$from]) || !is_numeric($snapshot['rates'][$from]))return null;
        $rate=(float)$snapshot['rates'][$from];
        if ($rate<=0 || !is_finite($rate))return null;
        return round($amount/$rate,2);
    }
}
