<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use SQLite3;

class BackupDatabase extends Command
{
    protected $signature = 'eau:backup';

    protected $description = 'Sauvegarde la base de l\'application eau';

    public function handle(): int
    {
        $directory = storage_path('app/backups');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error('Impossible de créer le dossier de sauvegarde.');

            return self::FAILURE;
        }

        $connection = config('database.connections.'.config('database.default'));
        $driver = $connection['driver'] ?? '';
        $stamp = now()->format('Ymd-His');

        if ($driver === 'sqlite') {
            $source = (string) ($connection['database'] ?? '');
            if ($source === '' || $source === ':memory:' || ! is_file($source)) {
                $this->error('Fichier SQLite introuvable.');

                return self::FAILURE;
            }

            $target = $directory.DIRECTORY_SEPARATOR.'eau-'.$stamp.'.sqlite';
            $origin = new SQLite3($source);
            $copy = new SQLite3($target);
            if (! $origin->backup($copy)) {
                $this->error('La sauvegarde SQLite a échoué. Arrêtez l\'application puis copiez le fichier à la main.');

                return self::FAILURE;
            }
            $copy->close();
            $origin->close();
            $this->info('Sauvegarde écrite : '.$target);

            return self::SUCCESS;
        }

        $this->warn('Cette commande copie une base SQLite.');
        $this->line('MySQL : mysqldump -u UTILISATEUR -p '.$connection['database'].' > eau-'.$stamp.'.sql');
        $this->line('PostgreSQL : pg_dump '.$connection['database'].' > eau-'.$stamp.'.sql');

        return self::SUCCESS;
    }
}
