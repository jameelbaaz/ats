<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Resumes contain applicant PII and must not live under the public
     * storage symlink where they are downloadable without authentication.
     * They are served through the authenticated applicants.resume route.
     */
    public function up(): void
    {
        $this->moveResumes('public', 'local');
    }

    public function down(): void
    {
        $this->moveResumes('local', 'public');
    }

    protected function moveResumes(string $fromDisk, string $toDisk): void
    {
        $from = Storage::disk($fromDisk);
        $to = Storage::disk($toDisk);

        foreach ($from->files('resumes') as $path) {
            if ($to->exists($path)) {
                $from->delete($path);
                continue;
            }

            $stream = $from->readStream($path);

            if (! is_resource($stream)) {
                continue;
            }

            try {
                if ($to->writeStream($path, $stream)) {
                    $from->delete($path);
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }
    }
};
