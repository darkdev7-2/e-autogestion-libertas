<?php

namespace App\Services;

use App\Imports\CommercialClientsImport;
use App\Models\User;
use App\Support\CommercialClientDetails;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class CommercialClientImportService
{
    public function __construct(private readonly CommercialClientSubmissionService $submissions) {}

    public function preview(User $commercial, UploadedFile $file): array
    {
        $import = new CommercialClientsImport;
        try {
            Excel::import($import, $file);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            Log::warning('Échec de lecture de l’import commercial.', ['exception' => $exception::class]);

            throw ValidationException::withMessages(['file' => __('client_import.cannot_read')]);
        }

        if ($import->rows === []) {
            throw ValidationException::withMessages(['file' => __('client_import.empty')]);
        }

        $rows = [];
        $pending = [];
        $emails = [];
        $phones = [];
        foreach ($import->rows as $number => $raw) {
            $details = CommercialClientDetails::normalize($raw);
            if ($details['type_vehicule'] === 'voiture') {
                $details['type_vehicule'] = 'auto';
            }
            $errors = Validator::make($details, CommercialClientDetails::rules(), [], CommercialClientDetails::attributes())
                ->errors()->getMessages();
            if ($errors === []) {
                $errors = $this->submissions->submissionErrors($commercial, $details);
                $email = $details['email'];
                $phone = \App\Support\ClientPhone::key($details['phone']);
                if ($email !== null && isset($emails[$email]) && ! isset($errors['email'])) {
                    $errors['email'] = __('client_import.duplicate_email');
                }
                if (isset($phones[$phone]) && ! isset($errors['phone'])) {
                    $errors['phone'] = __('client_import.duplicate_phone');
                }
                if ($errors === []) {
                    $pending[$number] = $details;
                    if ($email !== null) {
                        $emails[$email] = true;
                    }
                    $phones[$phone] = true;
                }
            }
            $rows[] = ['number' => $number, 'details' => $details, 'errors' => $errors];
        }

        $token = null;
        if ($pending !== []) {
            $token = (string) Str::uuid();
            if (! Cache::put($this->key($commercial, $token), Crypt::encrypt($pending), now()->addMinutes(15))) {
                throw ValidationException::withMessages(['file' => __('client_import.preview_unavailable')]);
            }
        }

        return ['rows' => $rows, 'validCount' => count($pending), 'token' => $token];
    }

    public function confirm(User $commercial, string $token): int
    {
        $key = $this->key($commercial, $token);
        $count = Cache::lock($key.':lock', 60)->get(function () use ($commercial, $key): int {
            $preview = Cache::get($key);
            if (! is_string($preview)) {
                throw ValidationException::withMessages(['token' => __('client_import.preview_expired')]);
            }

            try {
                $rows = Crypt::decrypt($preview);
            } catch (DecryptException) {
                throw ValidationException::withMessages(['token' => __('client_import.preview_expired')]);
            }

            $count = $this->submissions->submitBatch($commercial, $rows);
            Cache::forget($key);

            return $count;
        });

        if ($count === false) {
            throw ValidationException::withMessages(['token' => __('client_import.preview_busy')]);
        }

        return $count;
    }

    private function key(User $commercial, string $token): string
    {
        return 'commercial-client-import:'.$commercial->id.':'.$token;
    }
}
