<?php

namespace Tests\Unit;

use App\Http\Controllers\ApiController;
use Illuminate\Filesystem\Filesystem;
use ReflectionClass;
use Tests\TestCase;

class ApiControllerCacheTest extends TestCase
{
    protected $storage_path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage_path = sys_get_temp_dir() . '/policescorecard-cache-test-' . bin2hex(random_bytes(16));
        mkdir($this->storage_path, 0700);

        // Exercise real file caching without writing to the deployed site's storage.
        $this->app->useStoragePath($this->storage_path);
        config(['cache.default' => 'array']);
    }

    public function testLargeApiResponsesAreStoredInRawFileCache()
    {
        $response = '{"data":"' . str_repeat('x', ApiController::CACHE_LARGE_RESPONSE_THRESHOLD) . '"}';
        $cache_key = 'api:query:test-large-' . uniqid();

        $this->invokeApiCacheMethod('cacheResponse', [$cache_key, $response]);

        $path = $this->invokeApiCacheMethod('largeResponseCachePath', [$cache_key]);
        $this->assertStringStartsWith($this->storage_path . '/', $path);
        $this->assertFileExists($path);
        $handle = fopen($path, 'rb');
        $expires = intval(trim(fgets($handle)));
        $response_start = fread($handle, 9);
        fclose($handle);

        $this->assertGreaterThan(time(), $expires);
        $this->assertSame('{"data":"', $response_start);
        $this->assertSame($response, $this->invokeApiCacheMethod('getCachedResponse', [$cache_key]));
    }

    public function testCompressedCacheResponsesStillDecode()
    {
        if (!function_exists('gzencode') || !function_exists('gzdecode')) {
            $this->markTestSkipped('zlib is required for compressed API cache tests.');
        }

        $response = '{"data":{"ok":true}}';
        $cached_response = ApiController::CACHE_GZIP_PREFIX . gzencode($response, 6);

        $this->assertSame($response, $this->invokeApiCacheMethod('decodeCachedResponse', [$cached_response]));
    }

    public function testRawCacheResponsesStillDecode()
    {
        $response = '{"data":{"ok":true}}';

        $this->assertSame($response, $this->invokeApiCacheMethod('decodeCachedResponse', [$response]));
    }

    protected function tearDown(): void
    {
        try {
            if ($this->storage_path) {
                (new Filesystem)->deleteDirectory($this->storage_path);
            }
        } finally {
            parent::tearDown();
        }
    }

    protected function invokeApiCacheMethod($method, array $arguments)
    {
        $reflection = new ReflectionClass(ApiController::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $cache_method = $reflection->getMethod($method);
        $cache_method->setAccessible(true);

        return $cache_method->invokeArgs($controller, $arguments);
    }
}
