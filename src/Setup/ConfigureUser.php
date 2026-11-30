<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Support\Result;

/**
 * User model: the #[Fillable] and #[Hidden] attributes of Laravel 13 back
 * to the traditional $fillable and $hidden properties.
 */
class ConfigureUser implements Step
{
    /** attribute => [property, docblock summary] */
    private const array PROPERTIES = [
        'Fillable' => ['fillable', 'The attributes that are mass assignable.'],
        'Hidden' => ['hidden', 'The attributes that should be hidden for serialization.'],
    ];

    public function name(): string
    {
        return 'User: $fillable y $hidden tradicionales';
    }

    public function run(Context $context): Result
    {
        $user = new PhpFile($context->path('app/Models/User.php'));
        $changes = [];

        foreach (self::PROPERTIES as $attribute => [$property, $summary]) {
            $argument = $user->pullAttribute($attribute);

            if ($argument === null) {
                continue;
            }

            $changes[] = $user->addProperty($property, $this->property($property, $summary, $argument));
            $changes[] = $user->removeUnusedUse("Illuminate\\Database\\Eloquent\\Attributes\\{$attribute}");
            $changes[] = true;
        }

        $user->save();

        return Result::fromChanges(...$changes);
    }

    private function property(string $name, string $summary, string $argument): string
    {
        preg_match_all('/[\'"]([^\'"]+)[\'"]/', $argument, $matches);
        $items = implode("\n", array_map(fn (string $item) => "        '{$item}',", $matches[1]));

        return <<<PHP
                /**
                 * {$summary}
                 *
                 * @var list<string>
                 */
                protected \${$name} = [
            {$items}
                ];
            PHP;
    }
}
