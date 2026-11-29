<?php

namespace Tests\Unit;

use Tests\TestCase;

class KonfigurasiPengujianTest extends TestCase
{
    public function test_pengujian_memakai_sqlite_di_memori(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('fake', config('ai.mode'));
    }
}
