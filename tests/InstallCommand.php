<?php

namespace Tests;

use Illuminate\Support\Facades\File;
use OpenAI\Laravel\ServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class InstallCommand extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/openai-laravel-'.bin2hex(random_bytes(8));
        File::makeDirectory($this->directory.'/config', recursive: true);

        // an existing config is kept, so nothing gets published to the Testbench application
        File::put($this->directory.'/config/openai.php', '<?php return [];');

        $this->app?->setBasePath($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            ServiceProvider::class,
        ];
    }

    #[Test]
    public function it_appends_the_variables_to_the_env_files(): void
    {
        File::put($this->directory.'/.env', 'APP_NAME=Laravel');
        File::put($this->directory.'/.env.example', 'APP_NAME=Laravel');

        $this->install();

        $expected = implode(PHP_EOL, ['APP_NAME=Laravel', 'OPENAI_API_KEY=', 'OPENAI_ORGANIZATION=', '']);
        $this->assertSame($expected, File::get($this->directory.'/.env'));
        $this->assertSame($expected, File::get($this->directory.'/.env.example'));
    }

    #[Test]
    public function it_keeps_an_env_file_that_has_the_variables(): void
    {
        File::put($this->directory.'/.env', 'OPENAI_API_KEY=sk-test');

        $this->install();

        $this->assertSame('OPENAI_API_KEY=sk-test', File::get($this->directory.'/.env'));
    }

    #[Test]
    public function it_does_not_create_missing_env_files(): void
    {
        $this->install();

        $this->assertFileDoesNotExist($this->directory.'/.env');
        $this->assertFileDoesNotExist($this->directory.'/.env.example');
    }

    #[Test]
    public function it_keeps_an_existing_config(): void
    {
        $this->install();

        $this->assertSame('<?php return [];', File::get($this->directory.'/config/openai.php'));
    }

    private function install(): void
    {
        $this->artisan('openai:install', ['--no-interaction' => true])->assertSuccessful();
    }
}
