<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Request giả của Symfony mặc định gửi Accept-Language: en-us; FE thật luôn gửi vi hoặc en.
        $this->withHeader('Accept-Language', 'vi');
    }

    /** Ảnh PNG 1x1 thật, không cần extension GD. */
    protected function fakeImage(string $name = 'anh.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    }

    /** Đủ 4 ảnh các góc xe: trước, sau, trái, phải. */
    protected function fourImages(): array
    {
        return array_map(fn ($goc) => $this->fakeImage($goc.'.png'), ['truoc', 'sau', 'trai', 'phai']);
    }
}
