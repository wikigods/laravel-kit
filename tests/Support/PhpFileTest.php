<?php

namespace Wikigods\LaravelKit\Tests\Support;

use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Tests\TestCase;

class PhpFileTest extends TestCase
{
    #[Test]
    public function it_adds_a_trait_with_its_import_sorted(): void
    {
        $path = $this->fixture('User.php.txt', 'app/Models/User.php');
        $file = new PhpFile($path);

        $this->assertTrue($file->addTrait('Laravel\Sanctum\HasApiTokens'));
        $file->save();

        $content = file_get_contents($path);
        $this->assertStringContainsString('    use HasApiTokens, HasFactory, Notifiable;', $content);
        $this->assertStringContainsString(
            "use Illuminate\\Notifications\\Notifiable;\nuse Laravel\\Sanctum\\HasApiTokens;\n",
            $content,
        );
        $this->assertStringContainsString('/** @use HasFactory<UserFactory> */', $content);
    }

    #[Test]
    public function adding_the_same_trait_twice_changes_nothing(): void
    {
        $path = $this->fixture('User.php.txt', 'app/Models/User.php');

        $file = new PhpFile($path);
        $file->addTrait('Laravel\Sanctum\HasApiTokens');
        $file->save();
        $first = file_get_contents($path);

        $file = new PhpFile($path);
        $this->assertFalse($file->addTrait('Laravel\Sanctum\HasApiTokens'));
        $file->save();

        $this->assertSame($first, file_get_contents($path));
    }

    #[Test]
    public function it_adds_a_boot_call_and_a_method_once(): void
    {
        $path = $this->fixture('AppServiceProvider.php.txt', 'app/Providers/AppServiceProvider.php');
        $method = <<<'PHP'
                /**
                 * Blocks migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback and db:wipe.
                 */
                private function protectDatabase(): void
                {
                    DB::prohibitDestructiveCommands($this->app->isProduction());
                }
            PHP;

        foreach ([true, false] as $expected) {
            $file = new PhpFile($path);
            $this->assertSame($expected, $file->addUse('Illuminate\Support\Facades\DB'));
            $this->assertSame($expected, $file->addBootCall('$this->protectDatabase();'));
            $this->assertSame($expected, $file->addMethod('protectDatabase', $method));
            $file->save();
        }

        $content = str_replace("\r\n", "\n", file_get_contents($path));
        $this->assertStringContainsString("public function boot(): void\n    {\n        \$this->protectDatabase();\n    }", $content);
        $this->assertSame(1, substr_count($content, 'function protectDatabase'));
        $this->assertStringContainsString("use Illuminate\\Support\\Facades\\DB;\nuse Illuminate\\Support\\ServiceProvider;", $content);
        $this->assertStringEndsWith("    }\n}\n", $content);
        $this->assertSame(0, $this->lint($path), 'The edited file is not valid PHP.');
    }

    #[Test]
    public function it_appends_boot_calls_after_existing_ones(): void
    {
        $path = $this->fixture('AppServiceProvider.php.txt', 'app/Providers/AppServiceProvider.php');
        $file = new PhpFile($path);

        $file->addBootCall('$this->registerSanctum();');
        $file->addBootCall('$this->registerPaginator();');

        $this->assertStringContainsString(
            "        \$this->registerSanctum();\n        \$this->registerPaginator();\n    }",
            str_replace("\r\n", "\n", $file->content()),
        );
    }

    private function lint(string $path): int
    {
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path), $output, $code);

        return $code;
    }
}
