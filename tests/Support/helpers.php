<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;

/**
 * @return list<class-string<Model>>
 */
function appModels(): array
{
    $models = [];
    $root = app_path();
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $relative = str_replace(['/', '\\'], '\\', substr($file->getPathname(), strlen($root) + 1, -4));
        $class = 'App\\'.$relative;

        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $models[] = $class;
        }
    }

    return $models;
}
