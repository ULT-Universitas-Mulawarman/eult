<?php

namespace App\Libraries;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Klien API OSM UNMUL (porting CI3 application/libraries/Apiclient.php).
 *
 * Alur: ambil token per akses (plpkkn / balai-bahasa) -> POST /login untuk
 * login pegawai -> GET untuk verifikasi data mahasiswa & pegawai.
 * Kredensial dibaca dari .env (EULT_OSM_*), bukan auth.json yang berisi
 * password plaintext di repo CI3.
 */
class OsmClient
{
    /** TTL bawaan cache token /auth OSM (detik). Nilai 0 menonaktifkan cache token. */
    private const TTL_TOKEN_BAWAAN = 300;

    /** Batas atas TTL cache token (detik) agar nilai env ekstrem tetap terkendali. */
    private const TTL_TOKEN_MAKS = 3600;

    /** Margin pengaman sebelum kedaluwarsa klaim `exp` JWT (detik). */
    private const MARGIN_EXP_JWT = 30;

    private string $dasar;

    /** @var array<string, array{username:string,password:string,apikey:string}> */
    private array $kredensial = [];

    private CURLRequest $http;

    private bool $verifikasiSsl;

    private int $ttlToken;

    private ?CacheInterface $cache;

    /** @var array<string, array{token:object,kedaluwarsa:int}> */
    private array $cacheTokenMemori = [];

    public function __construct(?CURLRequest $http = null, ?CacheInterface $cache = null)
    {
        $bacaEnv = static function (string $kunci, string $bawaan = ''): string {
            if (! function_exists('env')) {
                return $bawaan;
            }

            $nilai = env($kunci);
            if ($nilai === null || $nilai === '') {
                return $bawaan;
            }
            if (is_bool($nilai)) {
                return $nilai ? 'true' : 'false';
            }

            return (string) $nilai;
        };

        $this->dasar = rtrim($bacaEnv('EULT_OSM_URL', 'https://osm.unmul.ac.id'), '/');

        // Aktifkan verifikasi sertifikat SSL secara eksplisit (default: true) untuk mencegah serangan MitM
        $envSsl              = strtolower(trim($bacaEnv('EULT_OSM_VERIFY_SSL', 'true')));
        $this->verifikasiSsl = ! in_array($envSsl, ['false', '0', 'no', 'off'], true);

        // TTL cache token /auth (detik); 0 menonaktifkan cache token.
        $envTtl         = trim($bacaEnv('EULT_OSM_TOKEN_TTL', (string) self::TTL_TOKEN_BAWAAN));
        $ttlMentah      = is_numeric($envTtl) ? (int) $envTtl : self::TTL_TOKEN_BAWAAN;
        $this->ttlToken = max(0, min(self::TTL_TOKEN_MAKS, $ttlMentah));
        $this->cache    = $cache;

        $this->kredensial = [
            'plpkkn' => [
                'username' => $bacaEnv('EULT_OSM_PLPKKN_USER'),
                'password' => $bacaEnv('EULT_OSM_PLPKKN_PASS'),
                'apikey'   => $bacaEnv('EULT_OSM_PLPKKN_KEY'),
            ],
            'balai-bahasa' => [
                'username' => $bacaEnv('EULT_OSM_BAHASA_USER'),
                'password' => $bacaEnv('EULT_OSM_BAHASA_PASS'),
                'apikey'   => $bacaEnv('EULT_OSM_BAHASA_KEY'),
            ],
        ];

        $this->http = $http ?? Services::curlrequest([
            'timeout'     => 30,
            'http_errors' => false,
            'verify'      => $this->verifikasiSsl,
            'headers'     => ['User-Agent' => 'eult/unmul'],
        ], null, null, false);
    }

    /**
     * Memeriksa apakah verifikasi sertifikat SSL pada klien HTTP OSM aktif.
     */
    public function apakahVerifikasiSslAktif(): bool
    {
        return $this->verifikasiSsl;
    }

    /**
     * Memeriksa apakah kredensial OSM untuk satu akses sudah lengkap
     * (username, password, dan apikey tidak kosong).
     */
    public function apakahKredensialLengkap(string $akses): bool
    {
        if (! isset($this->kredensial[$akses])) {
            return false;
        }

        $kred = $this->kredensial[$akses];

        return trim($kred['username']) !== ''
            && $kred['password'] !== ''
            && trim($kred['apikey']) !== '';
    }

    /**
     * Mengembalikan TTL cache token /auth OSM dalam detik (0 berarti nonaktif).
     */
    public function ttlToken(): int
    {
        return $this->ttlToken;
    }

    /**
     * Menghapus cache token /auth (memori dan cache persisten) untuk satu
     * akses atau seluruh akses yang terdaftar.
     */
    public function bersihkanCacheToken(?string $akses = null): void
    {
        $daftarAkses = $akses !== null ? [$akses] : array_keys($this->kredensial);
        $cache       = $this->ambilCache();

        foreach ($daftarAkses as $nama) {
            unset($this->cacheTokenMemori[$nama]);
            if ($cache !== null && isset($this->kredensial[$nama])) {
                try {
                    $cache->delete($this->kunciCacheToken($nama));
                } catch (\Throwable $e) {
                    log_message('debug', 'OSM hapus cache token gagal ({akses}): {pesan}', ['akses' => $nama, 'pesan' => $e->getMessage()]);
                }
            }
        }
    }

    private function ambilCache(): ?CacheInterface
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        try {
            $this->cache = Services::cache();

            return $this->cache;
        } catch (\Throwable $e) {
            log_message('debug', 'OSM cache tidak tersedia: {pesan}', ['pesan' => $e->getMessage()]);

            return null;
        }
    }

    private function kunciCacheToken(string $akses): string
    {
        $aksesAman = preg_replace('/[^a-zA-Z0-9_-]/', '_', $akses) ?? 'unknown';
        $kred      = $this->kredensial[$akses] ?? ['username' => '', 'password' => '', 'apikey' => ''];
        $sidik     = substr(hash('sha256', $this->dasar . '|' . $kred['username'] . '|' . $kred['password'] . '|' . $kred['apikey']), 0, 16);

        return 'eult_osm_token_' . $aksesAman . '_' . $sidik;
    }

    /**
     * Menghitung TTL cache efektif (detik) dengan menghormati klaim `exp`
     * apabila token berupa JWT, agar token kadaluwarsa tidak disimpan di cache.
     */
    private function hitungTtlEfektif(string $tokenJwt): int
    {
        if ($this->ttlToken <= 0) {
            return 0;
        }

        $bagian = explode('.', $tokenJwt);
        if (count($bagian) !== 3) {
            return $this->ttlToken;
        }

        $payloadB64 = strtr($bagian[1], '-_', '+/');
        $sisaPad    = strlen($payloadB64) % 4;
        if ($sisaPad !== 0) {
            $payloadB64 .= str_repeat('=', 4 - $sisaPad);
        }

        $payloadJson = base64_decode($payloadB64, true);
        if ($payloadJson === false) {
            return $this->ttlToken;
        }

        $payload = json_decode($payloadJson, true);
        if (! is_array($payload) || ! isset($payload['exp']) || ! is_numeric($payload['exp'])) {
            return $this->ttlToken;
        }

        $sisa = (int) $payload['exp'] - time() - self::MARGIN_EXP_JWT;
        if ($sisa <= 0) {
            return 0;
        }

        return min($this->ttlToken, $sisa);
    }

    private function bacaTokenCache(string $akses): object|false
    {
        $sekarang = time();

        if (isset($this->cacheTokenMemori[$akses])) {
            $entri = $this->cacheTokenMemori[$akses];
            if ($entri['kedaluwarsa'] > $sekarang && isset($entri['token']->data->token)) {
                return $entri['token'];
            }
            unset($this->cacheTokenMemori[$akses]);
        }

        $cache = $this->ambilCache();
        if ($cache === null) {
            return false;
        }

        try {
            $tersimpan = $cache->get($this->kunciCacheToken($akses));
        } catch (\Throwable $e) {
            log_message('debug', 'OSM baca cache token gagal ({akses}): {pesan}', ['akses' => $akses, 'pesan' => $e->getMessage()]);

            return false;
        }

        if (! is_array($tersimpan) || ! isset($tersimpan['body'], $tersimpan['kedaluwarsa']) || ! is_string($tersimpan['body']) || ! is_int($tersimpan['kedaluwarsa'])) {
            return false;
        }

        if ($tersimpan['kedaluwarsa'] <= $sekarang) {
            return false;
        }

        $token = json_decode($tersimpan['body']);
        if (! is_object($token) || ! isset($token->data->token) || ! is_string($token->data->token) || $token->data->token === '') {
            return false;
        }

        $this->cacheTokenMemori[$akses] = [
            'token'       => $token,
            'kedaluwarsa' => $tersimpan['kedaluwarsa'],
        ];

        return $token;
    }

    private function simpanTokenCache(string $akses, object $hasil, string $bodyMentah): void
    {
        if (! isset($hasil->data->token) || ! is_string($hasil->data->token) || $hasil->data->token === '') {
            return;
        }

        $ttl = $this->hitungTtlEfektif($hasil->data->token);
        if ($ttl <= 0) {
            return;
        }

        $kedaluwarsa                    = time() + $ttl;
        $this->cacheTokenMemori[$akses] = [
            'token'       => $hasil,
            'kedaluwarsa' => $kedaluwarsa,
        ];

        $cache = $this->ambilCache();
        if ($cache === null) {
            return;
        }

        try {
            $cache->save($this->kunciCacheToken($akses), [
                'body'        => $bodyMentah,
                'kedaluwarsa' => $kedaluwarsa,
            ], $ttl);
        } catch (\Throwable $e) {
            log_message('debug', 'OSM simpan cache token gagal ({akses}): {pesan}', ['akses' => $akses, 'pesan' => $e->getMessage()]);
        }
    }

    /**
     * Meminta token akses OSM untuk satu akun (plpkkn / balai-bahasa).
     * Fail-fast bila kredensial kosong; memakai cache token jika aktif.
     */
    private function ambilToken(string $akses, bool $paksaSegar = false, bool &$dariCache = false): object|false
    {
        $dariCache = false;

        if (! $this->apakahKredensialLengkap($akses)) {
            log_message('warning', 'OSM kredensial belum lengkap ({akses}); permintaan /auth dibatalkan.', ['akses' => $akses]);

            return false;
        }

        if (! $paksaSegar && $this->ttlToken > 0) {
            $tokenCache = $this->bacaTokenCache($akses);
            if ($tokenCache !== false) {
                $dariCache = true;

                return $tokenCache;
            }
        }

        try {
            $respon = $this->http->post($this->dasar . '/auth', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'apikey'       => $this->kredensial[$akses]['apikey'],
                ],
                'body' => json_encode([
                    'username' => $this->kredensial[$akses]['username'],
                    'password' => $this->kredensial[$akses]['password'],
                ]),
            ]);

            $bodyMentah = (string) $respon->getBody();
            $hasil      = json_decode($bodyMentah);

            if (! is_object($hasil)) {
                return false;
            }

            $status = $respon->getStatusCode();
            if ($status >= 200 && $status < 300 && $this->ttlToken > 0) {
                $this->simpanTokenCache($akses, $hasil, $bodyMentah);
            }

            return $hasil;
        } catch (\Throwable $e) {
            log_message('error', 'OSM ambilToken gagal ({akses}): {pesan}', ['akses' => $akses, 'pesan' => $e->getMessage()]);

            return false;
        }
    }

    private function kirimPost(string $akses, string $token, array $param): ResponseInterface
    {
        return $this->http->post($this->dasar . '/login', [
            'headers' => [
                'Content-Type'  => 'application/json',
                'apikey'        => $this->kredensial[$akses]['apikey'],
                'Authorization' => 'Bearer ' . $token,
            ],
            'body' => json_encode($param),
        ]);
    }

    private function kirimGet(string $akses, string $url, string $token): ResponseInterface
    {
        return $this->http->get($url, [
            'headers' => [
                'Content-Type'  => 'application/json',
                'apikey'        => $this->kredensial[$akses]['apikey'],
                'Authorization' => 'Bearer ' . $token,
            ],
        ]);
    }

    /**
     * POST terotentikasi ke endpoint OSM (mempertahankan bug CI3:
     * URL selalu /login terlepas dari $endpoint).
     */
    private function clientPost(string $akses, string $endpoint, array $param = []): object|false
    {
        $dariCache = false;
        $token     = $this->ambilToken($akses, false, $dariCache);

        if (! is_object($token) || ! isset($token->data->token)) {
            return false;
        }

        try {
            $respon = $this->kirimPost($akses, (string) $token->data->token, $param);

            if ($dariCache && $respon->getStatusCode() === 401) {
                $this->bersihkanCacheToken($akses);
                $tokenSegar = $this->ambilToken($akses, true);
                if (! is_object($tokenSegar) || ! isset($tokenSegar->data->token)) {
                    return false;
                }
                $respon = $this->kirimPost($akses, (string) $tokenSegar->data->token, $param);
            }

            $hasil = json_decode((string) $respon->getBody());

            return is_object($hasil) ? $hasil : false;
        } catch (\Throwable $e) {
            log_message('error', 'OSM clientPost gagal ({akses}): {pesan}', ['akses' => $akses, 'pesan' => $e->getMessage()]);

            return false;
        }
    }

    private function clientGet(string $akses, string $endpoint, array $param = []): object|false
    {
        $url = $this->dasar . '/' . $endpoint;
        if ($param !== []) {
            $url .= '?' . http_build_query($param);
        }

        $dariCache = false;
        $token     = $this->ambilToken($akses, false, $dariCache);

        if (! is_object($token) || ! isset($token->data->token)) {
            return false;
        }

        try {
            $respon = $this->kirimGet($akses, $url, (string) $token->data->token);

            if ($dariCache && $respon->getStatusCode() === 401) {
                $this->bersihkanCacheToken($akses);
                $tokenSegar = $this->ambilToken($akses, true);
                if (! is_object($tokenSegar) || ! isset($tokenSegar->data->token)) {
                    return false;
                }
                $respon = $this->kirimGet($akses, $url, (string) $tokenSegar->data->token);
            }

            $hasil = json_decode((string) $respon->getBody());

            return is_object($hasil) ? $hasil : false;
        } catch (\Throwable $e) {
            log_message('error', 'OSM clientGet gagal ({akses} {url}): {pesan}', ['akses' => $akses, 'url' => $url, 'pesan' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Login pegawai ke OSM (dipakai Otentifikasi::check_database).
     */
    public function postLogin(string $username, string $password): object|string|false
    {
        $data = $this->clientPost('plpkkn', 'login', [
            'username' => $username,
            'password' => $password,
            'usertype' => 'PEGAWAI',
        ]);

        if (! isset($data->data)) {
            return $data->message ?? false;
        }
        if (is_object($data->data)) {
            return $data;
        }

        return false;
    }

    /**
     * Ambil data mahasiswa berdasarkan NIM (dipakai Login & Ticketing).
     */
    public function mhsId2(string $id): mixed
    {
        $data = $this->clientGet('balai-bahasa', 'sia/v1/reg_pd/nim/' . $id);

        return isset($data->data) ? $data->data : false;
    }

    /**
     * Ambil data pegawai berdasarkan NIP (dipakai Login & Ticketing).
     */
    public function pegawaiId(string $id): mixed
    {
        $data = $this->clientGet('plpkkn', 'kepegawaian/pegawai/detail/' . $id);

        return isset($data->data) ? $data->data : false;
    }
}
