<?php

namespace Wikigods\LaravelKit;

class Kit
{
    /**
     * Artisan commands of the kit.
     *
     * @return array<int, class-string>
     */
    public static function commands(): array
    {
        return [
            Commands\SetupCommand::class,
            Commands\InstallCommand::class,
            Commands\AddCommand::class,
            Commands\StatusCommand::class,
            Commands\NewCommand::class,
            Commands\ProductionCommand::class,
            Commands\RemoveCommand::class,
            Commands\UpdateCommand::class,
        ];
    }

    /**
     * Features shown by kit:install.
     *
     * @return array<int, class-string<Feature>>
     */
    public static function features(): array
    {
        return [
            Features\CoreFeature::class,
            Features\LangFeature::class,
            Features\AuthFeature::class,
            Features\AdminFeature::class,
            Features\SidebarFeature::class,
            Features\FrontendFeature::class,
            Features\PermissionFeature::class,
            Features\ActivityLogFeature::class,
            Features\BreadcrumbsFeature::class,
            Features\DataTablesFeature::class,
            Features\PdfFeature::class,
            Features\FpdiFeature::class,
            Features\ExcelFeature::class,
            Features\RealtimeFeature::class,
            Features\AiFeature::class,
            Features\DevToolsFeature::class,
            Features\TestingFeature::class,
            Features\AssertionsFeature::class,
            Features\BlueprintFeature::class,
        ];
    }

    /**
     * Instances of the features shown by kit:install, in their order.
     *
     * @return array<int, Feature>
     */
    public static function available(): array
    {
        return array_map(fn (string $class) => new $class, static::features());
    }

    /**
     * Features installed only by name with kit:add.
     *
     * @return array<int, class-string<Feature>>
     */
    public static function optional(): array
    {
        return [
            Features\Optional\BanFeature::class,
            Features\Optional\BarcodeFeature::class,
            Features\Optional\SocialiteFeature::class,
            Features\Optional\BackupFeature::class,
            Features\Optional\CspFeature::class,
            Features\Optional\FeedFeature::class,
            Features\Optional\SitemapFeature::class,
            Features\Optional\CaptchaFeature::class,
            Features\Optional\InstallerFeature::class,
            Features\Optional\ParatestFeature::class,
            Features\Optional\CalendarFeature::class,
            Features\Optional\DropzoneFeature::class,
            Features\Optional\EditorFeature::class,
            Features\Optional\QuillFeature::class,
            Features\Optional\SortableFeature::class,
            Features\Optional\PwaFeature::class,
            Features\Optional\MapsFeature::class,
        ];
    }

    /**
     * Instances of the optional features (kit:add).
     *
     * @return array<int, Feature>
     */
    public static function optionalAvailable(): array
    {
        return array_map(fn (string $class) => new $class, static::optional());
    }

    /**
     * Finds a feature (regular or optional) by its kebab-case name.
     */
    public static function find(string $name): ?Feature
    {
        foreach ([...static::features(), ...static::optional()] as $class) {
            $feature = new $class;

            if ($feature->name === $name) {
                return $feature;
            }
        }

        return null;
    }
}
