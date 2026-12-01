<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProtectedStorageService
{
    /**
     * @var array<string, Filesystem|object>
     */
    private array $resolvedDisks = [];

    public function store(UploadedFile $file, string $directory, ?string $filename = null): string
    {
        $filename ??= now()->timestamp . '_' . bin2hex(random_bytes(4)) . '.' . $file->getClientOriginalExtension();

        return $file->storeAs($directory, $filename, $this->disk());
    }

    public function temporaryUrl(string $path): string
    {
        if ($this->isLocalDisk()) {
            $this->ensureExists($path);

            throw new RuntimeException('Les URLs temporaires ne sont pas utilisees pour le stockage local protege.');
        }

        return $this->filesystem()->temporaryUrl(
            $path,
            now()->addMinutes((int) config('libertas.signed_url_ttl_minutes', 15))
        );
    }

    public function inlineResponse(string $path): Response
    {
        $this->ensureExists($path);

        if ($this->isLocalDisk()) {
            return response()->file($this->path($path));
        }

        return redirect($this->temporaryUrl($path));
    }

    public function downloadResponse(string $path, ?string $downloadName = null): Response
    {
        $this->ensureExists($path);

        if ($this->isLocalDisk()) {
            return response()->download($this->path($path), $downloadName ?? basename($path));
        }

        return redirect($this->temporaryUrl($path));
    }

    public function delete(?string $path): void
    {
        if (!$path) {
            return;
        }

        $this->filesystem()->delete($path);
    }

    public function exists(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        $disk = $this->filesystem();

        if (!method_exists($disk, 'exists')) {
            return !$this->isLocalDisk();
        }

        return $disk->exists($path);
    }

    public function disk(): string
    {
        $disk = (string) config('libertas.protected_files_disk', 'local');

        if ($disk === 'public') {
            Log::warning('Unsafe protected files disk configured. Falling back to local storage.', [
                'configured_disk' => $disk,
            ]);

            return 'local';
        }

        if (!in_array($disk, ['local', 's3'], true)) {
            throw new RuntimeException("Le disque protege [{$disk}] n'est pas pris en charge.");
        }

        return $disk;
    }

    private function isLocalDisk(): bool
    {
        return $this->disk() === 'local';
    }

    private function path(string $path): string
    {
        return $this->filesystem()->path($path);
    }

    private function filesystem(): object
    {
        $disk = $this->disk();

        if (!array_key_exists($disk, $this->resolvedDisks)) {
            $this->resolvedDisks[$disk] = Storage::disk($disk);
        }

        return $this->resolvedDisks[$disk];
    }

    private function ensureExists(string $path): void
    {
        if ($this->exists($path)) {
            return;
        }

        throw new NotFoundHttpException(__('Le fichier demande est introuvable.'));
    }
}
