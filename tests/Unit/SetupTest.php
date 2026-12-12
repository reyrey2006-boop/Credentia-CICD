<?php

use PHPUnit\Framework\TestCase;

final class SetupTest extends TestCase
{
    public function testPhpEnvironmentIsWorking(): void
    {
        $this->assertTrue(PHP_VERSION_ID >= 80200);
    }

    public function testJsonEncodingIsWorking(): void
    {
        $data = ['status' => 'success'];

        $this->assertSame(
            '{"status":"success"}',
            json_encode($data)
        );
    }
}