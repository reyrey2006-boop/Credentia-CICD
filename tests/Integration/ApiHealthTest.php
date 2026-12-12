
<?php

use PHPUnit\Framework\TestCase;

final class ApiHealthTest extends TestCase
{
    public function testApiAndDatabaseAreHealthy(): void
    {
        $baseUrl = getenv('API_BASE_URL')
            ?: 'http://localhost/Credentia-CICD';

        $url = rtrim($baseUrl, '/') . '/api/health.php';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ]
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $this->assertNotFalse(
            $response,
            'Connection error: ' . $error
        );

        $this->assertSame(
            200,
            $httpCode,
            'API response: ' . $response
        );

        $data = json_decode($response, true);

        $this->assertIsArray(
            $data,
            'Invalid JSON: ' . json_last_error_msg()
            . PHP_EOL
            . 'Raw response: ' . $response
        );

        $this->assertSame(
            'healthy',
            $data['status'] ?? null
        );

        $this->assertSame(
            'connected',
            $data['database'] ?? null
        );
    }
}
