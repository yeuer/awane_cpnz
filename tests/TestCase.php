<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
abstract class TestCase extends BaseTestCase {
    protected function setUp(): void {
        parent::setUp();
        // Never run tests against the user's database. Hard fail on accidental override.
        if(config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')throw new \RuntimeException('Tes hanya diizinkan pada SQLite :memory:.');
        $this->artisan('migrate',['--force'=>true])->assertExitCode(0);
        $this->seed();
    }
}
