<?php

declare(strict_types=1);

$copyMissingTree = static function (string $source, string $target) use (&$copyMissingTree): void {
    if (! is_dir($source)) {
        return;
    }

    if (! is_dir($target)) {
        mkdir($target, 0777, true);
    }

    $entries = scandir($source);

    if ($entries === false) {
        return;
    }

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $sourcePath = $source . DIRECTORY_SEPARATOR . $entry;
        $targetPath = $target . DIRECTORY_SEPARATOR . $entry;

        if (is_dir($sourcePath)) {
            $copyMissingTree($sourcePath, $targetPath);
            continue;
        }

        if (! is_file($targetPath)) {
            copy($sourcePath, $targetPath);
        }
    }
};

$frameworkIlluminatePath = __DIR__ . '/../vendor/laravel/framework/src/Illuminate';
$copyMissingTree(__DIR__ . '/../vendor/laravel/framework/src/Illuminate 2', $frameworkIlluminatePath);
$copyMissingTree(__DIR__ . '/../vendor/laravel/framework 2/src/Illuminate', $frameworkIlluminatePath);

$filesystemFunctionsPath = __DIR__ . '/../vendor/laravel/framework/src/Illuminate/Filesystem/functions.php';

if (! is_file($filesystemFunctionsPath)) {
    if (! is_dir(dirname($filesystemFunctionsPath))) {
        mkdir(dirname($filesystemFunctionsPath), 0777, true);
    }

    file_put_contents(
        $filesystemFunctionsPath,
        "<?php\n\n// Compatibility shim for framework distributions missing this optional autoloaded file.\n"
    );
}

$databaseConfigPath = __DIR__ . '/../vendor/laravel/framework/config/database.php';

if (! is_file($databaseConfigPath)) {
    return;
}

$contents = file_get_contents($databaseConfigPath);

if ($contents === false) {
    fwrite(STDERR, "Unable to read Laravel framework database config.\n");

    exit(1);
}

if (str_contains($contents, '\\Pdo\\Mysql::ATTR_SSL_CA')) {
    return;
}

$useStatement = "use Illuminate\\Support\\Str;\n\nreturn [";
$patchedUseStatement = "use Illuminate\\Support\\Str;\n\n\$mysqlSslCa = extension_loaded('pdo_mysql') && class_exists(\\Pdo\\Mysql::class)\n    ? \\Pdo\\Mysql::ATTR_SSL_CA\n    : PDO::MYSQL_ATTR_SSL_CA;\n\nreturn [";

if (! str_contains($contents, $useStatement)) {
    fwrite(STDERR, "Unexpected Laravel framework database config format.\n");

    exit(1);
}

$contents = str_replace($useStatement, $patchedUseStatement, $contents);
$contents = str_replace(
    "PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA')",
    "\$mysqlSslCa => env('MYSQL_ATTR_SSL_CA')",
    $contents,
    $replacements,
);

if ($replacements < 2) {
    fwrite(STDERR, "Unable to patch all MySQL SSL CA attributes in Laravel framework config.\n");

    exit(1);
}

if (file_put_contents($databaseConfigPath, $contents) === false) {
    fwrite(STDERR, "Unable to write Laravel framework database config patch.\n");

    exit(1);
}
