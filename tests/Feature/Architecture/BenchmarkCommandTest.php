<?php

namespace Tests\Feature\Architecture;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BenchmarkCommandTest extends TestCase
{
    public function test_benchmark_command_runs_in_isolated_database_and_outputs_valid_json(): void
    {
        $reportPath = tempnam(sys_get_temp_dir(), 'kaskuno-bench-test-').'.json';

        try {
            $this->artisan('kaskuno:benchmark', [
                '--transactions' => 50,
                '--iterations' => 1,
                '--warmup' => 0,
                '--json' => true,
                '--save' => $reportPath,
            ])->assertExitCode(0);

            $this->assertFileExists($reportPath);
            $decoded = json_decode((string) File::get($reportPath), true);

            $this->assertIsArray($decoded);
            $this->assertArrayHasKey('routes', $decoded);
            $this->assertArrayHasKey('micro', $decoded);
            $this->assertNotEmpty($decoded['routes']);
            $this->assertNotEmpty($decoded['micro']);

            foreach ($decoded['routes'] as $route) {
                $this->assertSame(200, $route['status'], "Unexpected status for {$route['label']}");
                $this->assertGreaterThan(0, $route['p50_ms']);
            }
        } finally {
            @unlink($reportPath);
        }
    }
}
