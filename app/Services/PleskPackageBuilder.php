<?php

namespace App\Services;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

class PleskPackageBuilder
{
    private const PACKAGE_NAME = 'autosur-plesk-httpdocs';
    private const ZIP_NAME = 'autosur-plesk-httpdocs.zip';
    private const SQL_NAME = 'autosur-plesk-db.sql';
    private const GUIDE_NAME = 'DEPLOY_PLESK.md';
    private const PROCESS_TIMEOUT_SECONDS = 600;

    /**
     * @param  array{
     *     skip_assets:bool,
     *     skip_dependencies:bool,
     *     skip_db_dump:bool,
     *     keep_staging:bool
     * }  $options
     * @return array{zip:string,sql:?string,guide:string,stage:?string}
     */
    public function build(array $options): array
    {
        if (!$options['skip_assets']) {
            $this->prepareAssets();
        }

        $distPath = base_path('dist');
        $stagePath = $distPath.'/'.self::PACKAGE_NAME;
        $zipPath = $distPath.'/'.self::ZIP_NAME;
        $sqlPath = $distPath.'/'.self::SQL_NAME;
        $guidePath = $distPath.'/'.self::GUIDE_NAME;

        File::ensureDirectoryExists($distPath);
        File::deleteDirectory($distPath.'/httpdocs');
        File::deleteDirectory($stagePath);
        File::delete($zipPath);
        File::delete($guidePath);

        if (!$options['skip_db_dump']) {
            File::delete($sqlPath);
        }

        $this->copyProjectStructure($stagePath);
        $this->ensureWritableDirectories($stagePath);
        $this->mirrorPublicStorage($stagePath);
        $this->writeRuntimeEnvTemplate($stagePath.'/.env.plesk.example');
        $this->clearCompiledCaches($stagePath);

        if (!$options['skip_dependencies']) {
            $this->installProductionDependencies($stagePath);
        }

        $this->writeDeploymentGuide($guidePath);
        $this->createZipArchive($stagePath, $zipPath);

        if (!$options['skip_db_dump']) {
            $this->exportDatabaseDump($sqlPath);
        }

        if (!$options['keep_staging']) {
            File::deleteDirectory($stagePath);
        }

        return [
            'zip' => $zipPath,
            'sql' => $options['skip_db_dump'] ? null : $sqlPath,
            'guide' => $guidePath,
            'stage' => $options['keep_staging'] ? $stagePath : null,
        ];
    }

    private function prepareAssets(): void
    {
        $this->runProcess(['npm', 'run', 'build'], base_path());
        $this->runProcess(['npm', 'run', 'sync:adminlte'], base_path());
    }

    private function installProductionDependencies(string $stagePath): void
    {
        $this->runProcess([
            'composer',
            'install',
            '--no-dev',
            '--optimize-autoloader',
            '--no-interaction',
            '--prefer-dist',
        ], $stagePath);
    }

    private function exportDatabaseDump(string $sqlPath): void
    {
        if ((string) config('database.default') !== 'mysql') {
            throw new \RuntimeException(__('Le dump Plesk exige une connexion MySQL active pour produire un SQL importable via phpMyAdmin.'));
        }

        $connection = config('database.connections.mysql');

        if (!is_array($connection)) {
            throw new \RuntimeException(__('Configuration MySQL introuvable.'));
        }

        $database = (string) ($connection['database'] ?? '');
        $username = (string) ($connection['username'] ?? '');
        $password = (string) ($connection['password'] ?? '');
        $host = (string) ($connection['host'] ?? '127.0.0.1');
        $port = (string) ($connection['port'] ?? '3306');

        if ($database === '' || $username === '') {
            throw new \RuntimeException(__('Configuration MySQL incomplète pour générer le dump.'));
        }

        $excludedTables = [
            'sessions',
            'jobs',
            'job_batches',
            'failed_jobs',
            'cache',
            'cache_locks',
        ];

        $arguments = [
            'mysqldump',
            "--host={$host}",
            "--port={$port}",
            "--user={$username}",
            "--password={$password}",
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--routines',
            '--triggers',
            '--set-gtid-purged=OFF',
            '--no-tablespaces',
            $database,
        ];

        foreach ($excludedTables as $table) {
            $arguments[] = "--ignore-table={$database}.{$table}";
        }

        $result = Process::path(base_path())->run($arguments);

        if ($result->failed()) {
            throw new \RuntimeException(trim($result->errorOutput()) !== ''
                ? trim($result->errorOutput())
                : __('Impossible de générer le dump MySQL.'));
        }

        File::put($sqlPath, $result->output());
    }

    private function copyProjectStructure(string $stagePath): void
    {
        File::ensureDirectoryExists($stagePath);

        foreach ($this->topLevelDirectories() as $directory) {
            if (File::isDirectory(base_path($directory))) {
                File::copyDirectory(base_path($directory), "{$stagePath}/{$directory}");
            }
        }

        foreach ($this->topLevelFiles() as $file) {
            if (File::exists(base_path($file))) {
                File::copy(base_path($file), "{$stagePath}/{$file}");
            }
        }

        File::delete($stagePath.'/.env');
        File::delete($stagePath.'/.env.example');
        File::deleteDirectory($stagePath.'/.git');
        File::deleteDirectory($stagePath.'/node_modules');
        File::deleteDirectory($stagePath.'/tests');
        File::deleteDirectory($stagePath.'/storage/logs');
        File::deleteDirectory($stagePath.'/docs');
        File::deleteDirectory($stagePath.'/patches');
        File::deleteDirectory($stagePath.'/rules');
        File::delete($stagePath.'/database/database.sqlite');
        File::delete($stagePath.'/phpunit.xml');
        File::delete($stagePath.'/package.json');
        File::delete($stagePath.'/package-lock.json');
        File::delete($stagePath.'/vite.config.js');
        File::delete($stagePath.'/tailwind.config.js');
        File::delete($stagePath.'/postcss.config.js');
        File::delete($stagePath.'/README.md');
        File::delete($stagePath.'/AGENTS.md');
        File::delete($stagePath.'/CLAUDE.md');
        File::delete($stagePath.'/ARCHITECTURE.md');
        File::delete($stagePath.'/.phpunit.result.cache');
        File::delete($stagePath.'/.DS_Store');
    }

    /**
     * @return list<string>
     */
    private function topLevelDirectories(): array
    {
        return [
            'app',
            'bootstrap',
            'config',
            'database',
            'lang',
            'public',
            'resources',
            'routes',
            'scripts',
            'storage',
            'vendor',
        ];
    }

    /**
     * @return list<string>
     */
    private function topLevelFiles(): array
    {
        return [
            '.htaccess',
            'artisan',
            'composer.json',
            'composer.lock',
        ];
    }

    private function ensureWritableDirectories(string $stagePath): void
    {
        foreach ([
            $stagePath.'/bootstrap/cache',
            $stagePath.'/storage/app/private',
            $stagePath.'/storage/app/public',
            $stagePath.'/storage/framework/cache/data',
            $stagePath.'/storage/framework/sessions',
            $stagePath.'/storage/framework/views',
            $stagePath.'/storage/logs',
            $stagePath.'/public/storage',
        ] as $directory) {
            File::ensureDirectoryExists($directory);
        }
    }

    private function mirrorPublicStorage(string $stagePath): void
    {
        $source = base_path('storage/app/public');
        $target = $stagePath.'/public/storage';

        if (File::isDirectory($source)) {
            File::copyDirectory($source, $target);
        }
    }

    private function clearCompiledCaches(string $stagePath): void
    {
        foreach ([
            $stagePath.'/bootstrap/cache/config.php',
            $stagePath.'/bootstrap/cache/events.php',
            $stagePath.'/bootstrap/cache/packages.php',
            $stagePath.'/bootstrap/cache/routes-v7.php',
            $stagePath.'/bootstrap/cache/services.php',
        ] as $compiledFile) {
            File::delete($compiledFile);
        }

        $viewsPath = $stagePath.'/storage/framework/views';

        if (File::isDirectory($viewsPath)) {
            File::cleanDirectory($viewsPath);
        }
    }

    private function writeRuntimeEnvTemplate(string $destinationPath): void
    {
        $stub = File::get(base_path('.env.plesk.example'));
        $appKey = $this->resolveAppKey();

        File::put($destinationPath, str_replace('__APP_KEY__', $appKey, $stub));
    }

    private function resolveAppKey(): string
    {
        $currentKey = (string) config('app.key');

        if ($currentKey !== '') {
            return $currentKey;
        }

        return 'base64:'.base64_encode(Encrypter::generateKey((string) config('app.cipher')));
    }

    private function writeDeploymentGuide(string $destinationPath): void
    {
        $content = <<<MD
# Déploiement Plesk — AUTO SÛR

## Contenu livré
- `autosur-plesk-httpdocs.zip`
- `.env.plesk.example`

## Pré-requis hébergement
- PHP **8.3** obligatoire
- Extensions PHP minimales : `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- `storage/` et `bootstrap/cache/` doivent rester accessibles en écriture par PHP

## Étapes côté Plesk
1. Sauvegarder l'ancien site et la base courante.
2. Vider le contenu de `httpdocs/` si nécessaire.
3. Dézipper `autosur-plesk-httpdocs.zip` directement dans `httpdocs/`.
4. Vérifier que les fichiers arrivent bien à la racine de `httpdocs/` (`.htaccess`, `artisan`, `public/`, `vendor/`) et non dans un sous-dossier `httpdocs/httpdocs/`.
5. Copier `.env.plesk.example` vers `.env`, puis compléter les accès base de données et les clés d'intégration.
6. Pointer la version PHP du domaine vers **PHP 8.3** dans Plesk avant le premier chargement.
7. Vérifier que `storage/` et `bootstrap/cache/` restent accessibles en écriture.

## Important
- Aucun `storage:link` n'est nécessaire : les fichiers publics utilisent directement `public/storage/`.
- Les documents protégés restent dans `storage/app/private/` et sont servis via Laravel.
- `QUEUE_CONNECTION=sync` est prévu pour l'hébergement sans worker.
- Sans cron, utiliser l'écran **Administration > Paramètres > Exploitation mutualisée** pour lancer :
  - la mise à jour des expirations,
  - le traitement des rappels,
  - la vérification des paiements pending,
  - l'envoi du rapport hebdomadaire.

## Vérifications post-déploiement
- Accueil public : `/`
- Connexion client : `/client/login`
- Connexion admin : `/admin/login`
- API : `/api/...`
- Assets : `public/build`, `public/vendor`, `public/assets/brand`
MD;

        File::put($destinationPath, $content.PHP_EOL);
    }

    private function createZipArchive(string $stagePath, string $zipPath): void
    {
        $zipBinary = File::exists('/usr/bin/zip') ? '/usr/bin/zip' : '';

        if ($zipBinary !== '') {
            $result = Process::path($stagePath)->run([$zipBinary, '-rq', $zipPath, '.']);

            if ($result->failed()) {
                throw new \RuntimeException(trim($result->errorOutput()) !== ''
                    ? trim($result->errorOutput())
                    : __('Impossible de créer l’archive ZIP de déploiement.'));
            }

            return;
        }

        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException(__('L’extension ZipArchive est requise pour générer le package de déploiement.'));
        }

        $zip = new ZipArchive();
        $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($opened !== true) {
            throw new \RuntimeException(__('Impossible de créer l’archive ZIP de déploiement.'));
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($stagePath, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $absolutePath = $item->getPathname();
            $relativePath = ltrim(str_replace($stagePath, '', $absolutePath), DIRECTORY_SEPARATOR);

            if ($item->isDir()) {
                $zip->addEmptyDir($relativePath);
                continue;
            }

            $zip->addFile($absolutePath, $relativePath);
        }

        $zip->close();
    }

    /**
     * @param  list<string>  $command
     */
    private function runProcess(array $command, string $workingDirectory): void
    {
        $result = Process::path($workingDirectory)
            ->timeout(self::PROCESS_TIMEOUT_SECONDS)
            ->run($command);

        if ($result->failed()) {
            throw new \RuntimeException(trim($result->errorOutput()) !== ''
                ? trim($result->errorOutput())
                : __('La commande de packaging a échoué.'));
        }
    }
}
