<?php

use App\Libraries\OsmClient;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockCache;
use CodeIgniter\Test\Mock\MockResponse;
use Config\App as AppConfig;

/**
 * Unit test untuk App\Libraries\OsmClient:
 * - Fail-fast saat kredensial EULT_OSM_* kosong/tidak lengkap (tanpa HTTP call).
 * - Caching token /auth (memori + persisten), penghormatan klaim `exp` JWT,
 *   isolasi kunci cache per kredensial, dan retry otomatis saat HTTP 401.
 * - Pembacaan env EULT_OSM_VERIFY_SSL dan EULT_OSM_TOKEN_TTL serta dokumentasi `env`.
 *
 * @internal
 */
final class OsmClientTest extends CIUnitTestCase
{
    /** @var list<string> */
    private const KUNCI_ENV_OSM = [
        'EULT_OSM_URL',
        'EULT_OSM_VERIFY_SSL',
        'EULT_OSM_TOKEN_TTL',
        'EULT_OSM_PLPKKN_USER',
        'EULT_OSM_PLPKKN_PASS',
        'EULT_OSM_PLPKKN_KEY',
        'EULT_OSM_BAHASA_USER',
        'EULT_OSM_BAHASA_PASS',
        'EULT_OSM_BAHASA_KEY',
    ];

    /** @var array<string, array{env:mixed,server:mixed,getenv:string|false}> */
    private array $snapshotEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->snapshotEnv = [];
        foreach (self::KUNCI_ENV_OSM as $kunci) {
            $this->snapshotEnv[$kunci] = [
                'env'    => $_ENV[$kunci] ?? null,
                'server' => $_SERVER[$kunci] ?? null,
                'getenv' => getenv($kunci),
            ];
            $this->hapusEnv($kunci);
        }
    }

    protected function tearDown(): void
    {
        foreach (self::KUNCI_ENV_OSM as $kunci) {
            $asal = $this->snapshotEnv[$kunci] ?? ['env' => null, 'server' => null, 'getenv' => false];

            if ($asal['env'] === null) {
                unset($_ENV[$kunci]);
            } else {
                $_ENV[$kunci] = $asal['env'];
            }

            if ($asal['server'] === null) {
                unset($_SERVER[$kunci]);
            } else {
                $_SERVER[$kunci] = $asal['server'];
            }

            if ($asal['getenv'] === false) {
                putenv($kunci);
            } else {
                putenv($kunci . '=' . $asal['getenv']);
            }
        }

        parent::tearDown();
    }

    private function setelEnv(string $kunci, string $nilai): void
    {
        $_ENV[$kunci]    = $nilai;
        $_SERVER[$kunci] = $nilai;
        putenv($kunci . '=' . $nilai);
    }

    private function hapusEnv(string $kunci): void
    {
        unset($_ENV[$kunci], $_SERVER[$kunci]);
        putenv($kunci);
    }

    private function buatRespon(int $status, array $body): ResponseInterface
    {
        $respon = new MockResponse(new AppConfig());
        $respon->setStatusCode($status);
        $respon->setBody((string) json_encode($body));

        return $respon;
    }

    private function buatJwtDenganExp(int $exp): string
    {
        $encode = static fn (array $data): string => rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');

        return $encode(['alg' => 'HS256', 'typ' => 'JWT'])
            . '.'
            . $encode(['sub' => 'uji', 'exp' => $exp])
            . '.tanda_tangan_uji';
    }

    private function buatCachePencatat(): MockCache
    {
        return new class () extends MockCache {
            /** @var list<array{key:string,ttl:int}> */
            public array $catatanSimpan = [];

            public function save(string $key, $value, int $ttl = 60): bool
            {
                $this->catatanSimpan[] = ['key' => $key, 'ttl' => $ttl];

                return parent::save($key, $value, $ttl);
            }
        };
    }

    // ------------------------------------------------------------ fail-fast ---

    public function testFailFastSaatKredensialKosongTidakMemanggilHttp(): void
    {
        $http = $this->createMock(CURLRequest::class);
        $http->expects($this->never())->method('post');
        $http->expects($this->never())->method('get');

        $klien = new OsmClient($http, new MockCache());

        $this->assertFalse($klien->apakahKredensialLengkap('plpkkn'));
        $this->assertFalse($klien->apakahKredensialLengkap('balai-bahasa'));
        $this->assertFalse($klien->apakahKredensialLengkap('simkeu'));
        $this->assertFalse($klien->apakahKredensialLengkap('akses-asing'));

        $this->assertFalse($klien->postLogin('pegawai01', 'rahasia'));
        $this->assertFalse($klien->mhsId2('2109016001'));
        $this->assertFalse($klien->pegawaiId('198501012010011001'));
    }

    public function testFailFastSaatSebagianKredensialKosong(): void
    {
        $this->setelEnv('EULT_OSM_PLPKKN_USER', 'akun_uji');
        $this->setelEnv('EULT_OSM_PLPKKN_PASS', 'sandi_uji');
        $this->setelEnv('EULT_OSM_PLPKKN_KEY', '   ');

        $http = $this->createMock(CURLRequest::class);
        $http->expects($this->never())->method('post');
        $http->expects($this->never())->method('get');

        $klien = new OsmClient($http, new MockCache());

        $this->assertFalse($klien->apakahKredensialLengkap('plpkkn'));
        $this->assertFalse($klien->pegawaiId('198501012010011001'));
    }

    // ---------------------------------------------------------- cache token ---

    public function testCacheTokenMenghindariPanggilanAuthBerulangAntarRequest(): void
    {
        $this->setelEnv('EULT_OSM_BAHASA_USER', 'user_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_PASS', 'pass_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_bahasa_123');
        $this->setelEnv('EULT_OSM_TOKEN_TTL', '300');

        $cache = new MockCache();

        $http1 = $this->createMock(CURLRequest::class);
        $http1->expects($this->once())
            ->method('post')
            ->with('https://osm.unmul.ac.id/auth', $this->anything())
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-statis-001']]));
        $http1->expects($this->exactly(2))
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '2109016001']]));

        $klien1 = new OsmClient($http1, $cache);
        $this->assertTrue($klien1->apakahKredensialLengkap('balai-bahasa'));

        $hasil1 = $klien1->mhsId2('2109016001');
        $hasil2 = $klien1->mhsId2('2109016001');

        $this->assertIsObject($hasil1);
        $this->assertSame('2109016001', $hasil1->nim);
        $this->assertIsObject($hasil2);

        // Instance baru yang memakai cache bersama juga tidak boleh memanggil /auth ulang.
        $http2 = $this->createMock(CURLRequest::class);
        $http2->expects($this->never())->method('post');
        $http2->expects($this->once())
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '2109016002']]));

        $klien2 = new OsmClient($http2, $cache);
        $hasil3 = $klien2->mhsId2('2109016002');

        $this->assertIsObject($hasil3);
        $this->assertSame('2109016002', $hasil3->nim);
    }

    public function testCacheTokenRetryOtomatisSaatGetMendapat401(): void
    {
        $this->setelEnv('EULT_OSM_BAHASA_USER', 'user_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_PASS', 'pass_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_bahasa_123');

        $cache = new MockCache();

        // Panggilan pertama mengisi cache dengan token-lama.
        $httpAwal = $this->createMock(CURLRequest::class);
        $httpAwal->expects($this->once())
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-lama']]));
        $httpAwal->expects($this->once())
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '111']]));

        (new OsmClient($httpAwal, $cache))->mhsId2('111');

        // Panggilan berikutnya memakai token-lama dari cache -> 401 -> ambil token-baru -> retry 200.
        $urutanAuthHeader = [];
        $httpUlang        = $this->createMock(CURLRequest::class);
        $httpUlang->expects($this->once())
            ->method('post')
            ->with('https://osm.unmul.ac.id/auth', $this->anything())
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-baru']]));

        $panggilanGet = 0;
        $httpUlang->expects($this->exactly(2))
            ->method('get')
            ->willReturnCallback(function (string $url, array $opsi) use (&$panggilanGet, &$urutanAuthHeader): ResponseInterface {
                $panggilanGet++;
                $urutanAuthHeader[] = $opsi['headers']['Authorization'] ?? '';

                if ($panggilanGet === 1) {
                    return $this->buatRespon(401, ['message' => 'Token expired']);
                }

                return $this->buatRespon(200, ['data' => ['nim' => '222']]);
            });

        $hasil = (new OsmClient($httpUlang, $cache))->mhsId2('222');

        $this->assertIsObject($hasil);
        $this->assertSame('222', $hasil->nim);
        $this->assertSame(['Bearer token-lama', 'Bearer token-baru'], $urutanAuthHeader);
    }

    public function testCacheTokenRetryOtomatisSaatPostLoginMendapat401(): void
    {
        $this->setelEnv('EULT_OSM_PLPKKN_USER', 'user_plpkkn');
        $this->setelEnv('EULT_OSM_PLPKKN_PASS', 'pass_plpkkn');
        $this->setelEnv('EULT_OSM_PLPKKN_KEY', 'key_plpkkn_123');

        $cache = new MockCache();

        // Isi cache token-lama terlebih dahulu.
        $httpSeed = $this->createMock(CURLRequest::class);
        $httpSeed->expects($this->once())
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-lama']]));
        $httpSeed->expects($this->once())
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nama' => 'Pegawai A']]));

        (new OsmClient($httpSeed, $cache))->pegawaiId('19850101');

        // postLogin memakai token-lama -> /login 401 -> /auth token-baru -> /login 200.
        $panggilanLogin = 0;
        $http           = $this->createMock(CURLRequest::class);
        $http->expects($this->exactly(3))
            ->method('post')
            ->willReturnCallback(function (string $url, array $opsi) use (&$panggilanLogin): ResponseInterface {
                if (str_ends_with($url, '/auth')) {
                    return $this->buatRespon(200, ['data' => ['token' => 'token-baru']]);
                }

                $panggilanLogin++;
                if ($panggilanLogin === 1) {
                    $this->assertSame('Bearer token-lama', $opsi['headers']['Authorization'] ?? '');

                    return $this->buatRespon(401, ['message' => 'Expired token']);
                }

                $this->assertSame('Bearer token-baru', $opsi['headers']['Authorization'] ?? '');

                return $this->buatRespon(200, ['data' => ['id' => 'pegawai01']]);
            });

        $hasil = (new OsmClient($http, $cache))->postLogin('pegawai01', 'rahasia');

        $this->assertIsObject($hasil);
        $this->assertSame('pegawai01', $hasil->data->id);
    }

    public function testCacheTokenNonaktifSaatTtlNol(): void
    {
        $this->setelEnv('EULT_OSM_BAHASA_USER', 'user_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_PASS', 'pass_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_bahasa_123');
        $this->setelEnv('EULT_OSM_TOKEN_TTL', '0');

        $cache = $this->buatCachePencatat();
        $http  = $this->createMock(CURLRequest::class);
        $http->expects($this->exactly(2))
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-segar']]));
        $http->expects($this->exactly(2))
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '123']]));

        $klien = new OsmClient($http, $cache);
        $this->assertSame(0, $klien->ttlToken());

        $klien->mhsId2('123');
        $klien->mhsId2('123');

        $this->assertSame([], $cache->catatanSimpan);
    }

    public function testCacheTokenMenghormatiKlaimExpJwt(): void
    {
        $this->setelEnv('EULT_OSM_BAHASA_USER', 'user_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_PASS', 'pass_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_bahasa_123');
        $this->setelEnv('EULT_OSM_TOKEN_TTL', '300');

        // JWT kedaluwarsa 90 detik lagi -> margin 30 detik -> TTL efektif ~60 detik (< 300).
        $jwtPendek = $this->buatJwtDenganExp(time() + 90);
        $cache     = $this->buatCachePencatat();

        $http = $this->createMock(CURLRequest::class);
        $http->expects($this->once())
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => $jwtPendek]]));
        $http->expects($this->once())
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '123']]));

        (new OsmClient($http, $cache))->mhsId2('123');

        $this->assertCount(1, $cache->catatanSimpan);
        $this->assertGreaterThanOrEqual(55, $cache->catatanSimpan[0]['ttl']);
        $this->assertLessThanOrEqual(62, $cache->catatanSimpan[0]['ttl']);

        // JWT hampir kedaluwarsa (sisa 10 detik <= margin 30 detik) tidak boleh disimpan ke cache.
        $jwtHampirHabis = $this->buatJwtDenganExp(time() + 10);
        $cache2         = $this->buatCachePencatat();

        $http2 = $this->createMock(CURLRequest::class);
        $http2->expects($this->once())
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => $jwtHampirHabis]]));
        $http2->expects($this->once())
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '456']]));

        (new OsmClient($http2, $cache2))->mhsId2('456');

        $this->assertSame([], $cache2->catatanSimpan);
    }

    public function testKunciCacheBerubahSaatApiKeyBerubah(): void
    {
        $this->setelEnv('EULT_OSM_BAHASA_USER', 'user_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_PASS', 'pass_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_lama');

        $cache = new MockCache();

        $http1 = $this->createMock(CURLRequest::class);
        $http1->expects($this->once())
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-key-lama']]));
        $http1->expects($this->once())
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '123']]));

        (new OsmClient($http1, $cache))->mhsId2('123');

        // Rotasi API key -> tidak boleh memakai token dari key_lama.
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_baru');

        $http2 = $this->createMock(CURLRequest::class);
        $http2->expects($this->once())
            ->method('post')
            ->willReturn($this->buatRespon(200, ['data' => ['token' => 'token-key-baru']]));
        $http2->expects($this->once())
            ->method('get')
            ->willReturnCallback(function (string $url, array $opsi): ResponseInterface {
                $this->assertSame('Bearer token-key-baru', $opsi['headers']['Authorization'] ?? '');
                $this->assertSame('key_baru', $opsi['headers']['apikey'] ?? '');

                return $this->buatRespon(200, ['data' => ['nim' => '123']]);
            });

        (new OsmClient($http2, $cache))->mhsId2('123');
    }

    // --------------------------------------------------- konfigurasi & env ---

    public function testEnvVerifySslDanTtlTokenTerbacaBenar(): void
    {
        $klienDefault = new OsmClient(null, new MockCache());
        $this->assertTrue($klienDefault->apakahVerifikasiSslAktif());
        $this->assertSame(300, $klienDefault->ttlToken());

        $propHttp    = new ReflectionProperty(OsmClient::class, 'http');
        $httpDefault = $propHttp->getValue($klienDefault);
        $propOpsi    = new ReflectionProperty($httpDefault, 'defaultOptions');
        $opsiDefault = $propOpsi->getValue($httpDefault);
        $this->assertTrue($opsiDefault['verify']);

        // CI4 env() mengonversi string 'false' menjadi boolean false; harus tetap terbaca false.
        $this->setelEnv('EULT_OSM_VERIFY_SSL', 'false');
        $this->setelEnv('EULT_OSM_TOKEN_TTL', '99999');

        $klienNonaktif = new OsmClient(null, new MockCache());
        $this->assertFalse($klienNonaktif->apakahVerifikasiSslAktif());
        $this->assertSame(3600, $klienNonaktif->ttlToken(), 'TTL cache harus dibatasi maksimal 3600 detik.');

        $httpNonaktif = $propHttp->getValue($klienNonaktif);
        $opsiNonaktif = $propOpsi->getValue($httpNonaktif);
        $this->assertFalse($opsiNonaktif['verify']);
    }

    public function testBersihkanCacheTokenMemaksaPengambilanTokenBaru(): void
    {
        $this->setelEnv('EULT_OSM_BAHASA_USER', 'user_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_PASS', 'pass_bahasa');
        $this->setelEnv('EULT_OSM_BAHASA_KEY', 'key_bahasa_123');

        $cache = new MockCache();
        $http  = $this->createMock(CURLRequest::class);
        $http->expects($this->exactly(2))
            ->method('post')
            ->willReturnOnConsecutiveCalls(
                $this->buatRespon(200, ['data' => ['token' => 'token-1']]),
                $this->buatRespon(200, ['data' => ['token' => 'token-2']]),
            );
        $http->expects($this->exactly(2))
            ->method('get')
            ->willReturn($this->buatRespon(200, ['data' => ['nim' => '123']]));

        $klien = new OsmClient($http, $cache);
        $klien->mhsId2('123');
        $klien->bersihkanCacheToken('balai-bahasa');
        $klien->mhsId2('123');
    }

    public function testTemplateEnvMendokumentasikanVariabelOsm(): void
    {
        $isi = file_get_contents(ROOTPATH . 'env');

        $this->assertNotFalse($isi);
        $this->assertStringContainsString('EULT_OSM_URL', $isi);
        $this->assertStringContainsString('EULT_OSM_VERIFY_SSL', $isi);
        $this->assertStringContainsString('EULT_OSM_TOKEN_TTL', $isi);
        $this->assertStringContainsString('EULT_OSM_PLPKKN_KEY', $isi);
        $this->assertStringContainsString('EULT_OSM_BAHASA_KEY', $isi);
        $this->assertStringNotContainsString('EULT_OSM_SIMKEU_KEY', $isi);
    }
}
