<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('app:protect-answer-media')]
#[Description('Déplace les médias de réponse vers le stockage privé.')]
class ProtectAnswerMedia extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $publicDisk = Storage::disk('public');
        $privateDisk = Storage::disk('local');
        $failedFiles = 0;

        foreach ($publicDisk->allFiles('answers') as $path) {
            $expectedSize = $publicDisk->size($path);
            $stream = $publicDisk->readStream($path);

            if (! is_resource($stream)) {
                $this->error("Impossible de lire le fichier : {$path}");
                $failedFiles++;

                continue;
            }

            try {
                $fileWasWritten = $privateDisk->writeStream($path, $stream);
            } finally {
                fclose($stream);
            }

            if (
                ! $fileWasWritten
                || ! $privateDisk->exists($path)
                || $privateDisk->size($path) !== $expectedSize
            ) {
                $this->error("Le fichier n’a pas été copié correctement : {$path}");
                $failedFiles++;

                continue;
            }

            if (! $publicDisk->delete($path)) {
                $this->error("La copie publique n’a pas pu être supprimée : {$path}");
                $failedFiles++;
            }
        }

        if ($failedFiles > 0) {
            $this->error("{$failedFiles} fichier(s) doivent être vérifiés.");

            return self::FAILURE;
        }

        $this->info('Les médias de réponse sont maintenant stockés de façon privée.');

        return self::SUCCESS;
    }
}
