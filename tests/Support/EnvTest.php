<?php

namespace Wikigods\LaravelKit\Tests\Support;

use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Support\Env;
use Wikigods\LaravelKit\Tests\TestCase;

class EnvTest extends TestCase
{
    #[Test]
    public function it_replaces_an_existing_key(): void
    {
        $path = $this->fixture('env.txt', '.env');
        $env = new Env($path);

        $this->assertTrue($env->set('SESSION_DRIVER', 'file'));
        $env->save();

        $content = file_get_contents($path);
        $this->assertStringContainsString("SESSION_DRIVER=file\n", $content);
        $this->assertSame(1, substr_count($content, 'SESSION_DRIVER='));
    }

    #[Test]
    public function it_does_not_change_anything_the_second_time(): void
    {
        $path = $this->fixture('env.txt', '.env');
        $values = ['SESSION_DRIVER' => 'file', 'APP_LOCALE' => 'es', 'NEW_KEY' => 'value'];

        $env = new Env($path);
        $env->setMany($values);
        $env->save();
        $first = file_get_contents($path);

        $env = new Env($path);
        $this->assertFalse($env->setMany($values));
        $env->save();

        $this->assertSame($first, file_get_contents($path));
    }

    #[Test]
    public function setting_a_repeated_key_leaves_it_once(): void
    {
        file_put_contents($this->project.'/.env', "BROADCAST_CONNECTION=log\nAPP_ENV=local\r\nBROADCAST_CONNECTION=reverb");
        $env = new Env($this->project.'/.env');

        $this->assertTrue($env->set('BROADCAST_CONNECTION', 'reverb'));
        $this->assertFalse($env->set('BROADCAST_CONNECTION', 'reverb'));
        $this->assertSame("BROADCAST_CONNECTION=reverb\nAPP_ENV=local\r\n", $env->content());
    }

    #[Test]
    public function it_works_with_windows_line_endings(): void
    {
        file_put_contents($this->project.'/.env', "APP_NAME=Laravel\r\nSESSION_DRIVER=database\r\n# DB_DATABASE=laravel\r\n");
        $env = new Env($this->project.'/.env');

        $this->assertSame('Laravel', $env->get('APP_NAME'));
        $this->assertFalse($env->set('APP_NAME', 'Laravel'));
        $this->assertTrue($env->setMany(['SESSION_DRIVER' => 'file', 'DB_DATABASE' => 'blog', 'QUEUE_CONNECTION' => 'database']));
        $this->assertFalse($env->setMany(['SESSION_DRIVER' => 'file', 'DB_DATABASE' => 'blog', 'QUEUE_CONNECTION' => 'database']));

        $this->assertSame(
            "APP_NAME=Laravel\r\nSESSION_DRIVER=file\r\nDB_DATABASE=blog\r\nQUEUE_CONNECTION=database\r\n",
            $env->content(),
        );
    }

    #[Test]
    public function it_uncomments_a_commented_key_instead_of_appending_it(): void
    {
        file_put_contents($this->project.'/.env', "DB_CONNECTION=sqlite\n# DB_DATABASE=laravel\n");
        $env = new Env($this->project.'/.env');

        $env->set('DB_DATABASE', 'safework');

        $this->assertSame("DB_CONNECTION=sqlite\nDB_DATABASE=safework\n", $env->content());
    }

    #[Test]
    public function it_appends_a_missing_key_and_quotes_values_with_spaces(): void
    {
        file_put_contents($this->project.'/.env', "APP_ENV=local\n");
        $env = new Env($this->project.'/.env');

        $env->set('APP_NAME', 'Safe Work');

        $this->assertSame("APP_ENV=local\nAPP_NAME=\"Safe Work\"\n", $env->content());
        $this->assertSame('Safe Work', $env->get('APP_NAME'));
    }
}
