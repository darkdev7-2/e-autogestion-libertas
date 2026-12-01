<?php

namespace App\Console\Commands;

use App\Services\PleskPackageBuilder;
use Illuminate\Console\Command;

class DeployPackagePlesk extends Command
{
    protected $signature = 'deploy:package-plesk
        {--skip-assets : N’exécute pas npm run build ni sync:adminlte}
        {--skip-dependencies : N’exécute pas composer install --no-dev dans le staging}
        {--skip-db-dump : Ne génère pas le dump SQL MySQL}
        {--keep-staging : Conserve le dossier dist/autosur-plesk-httpdocs après zippage}';

    protected $description = 'Construit une archive httpdocs Plesk prête à déployer, avec SQL et documentation.';

    public function handle(PleskPackageBuilder $builder): int
    {
        $this->info('Nettoyage des caches applicatifs...');
        $this->callSilent('optimize:clear');

        $this->info('Construction du package Plesk...');

        $artifacts = $builder->build([
            'skip_assets' => (bool) $this->option('skip-assets'),
            'skip_dependencies' => (bool) $this->option('skip-dependencies'),
            'skip_db_dump' => (bool) $this->option('skip-db-dump'),
            'keep_staging' => (bool) $this->option('keep-staging'),
        ]);

        $this->line('ZIP  : '.$artifacts['zip']);
        $this->line('GUIDE: '.$artifacts['guide']);

        if (is_string($artifacts['sql'])) {
            $this->line('SQL  : '.$artifacts['sql']);
        }

        if (is_string($artifacts['stage'])) {
            $this->line('STAGE: '.$artifacts['stage']);
        }

        $this->info('Package Plesk généré.');

        return self::SUCCESS;
    }
}
