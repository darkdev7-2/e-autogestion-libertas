<?php

namespace App\Services;

use App\Models\CommercialClientSubmission;
use App\Models\User;
use App\Support\ClientPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommercialClientSubmissionService
{
    public function __construct(
        private readonly ClientService $clients,
        private readonly VehicleService $vehicles,
    ) {}

    public function submit(User $commercial, array $details): CommercialClientSubmission
    {
        return DB::transaction(fn () => $this->saveSubmission($this->lockCommercial($commercial), $details), 3);
    }

    public function submitBatch(User $commercial, array $rows): int
    {
        return DB::transaction(function () use ($commercial, $rows): int {
            $owner = $this->lockCommercial($commercial);
            foreach ($rows as $number => $details) {
                try {
                    $this->saveSubmission($owner, $details);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'token' => __('client_import.line_error', [
                            'line' => $number, 'message' => $exception->validator->errors()->first(),
                        ]),
                    ]);
                }
            }

            return count($rows);
        }, 3);
    }

    private function lockCommercial(User $commercial): User
    {
        $owner = User::query()->lockForUpdate()->findOrFail($commercial->id);
        abort_unless($owner->can('registerReferredClient', User::class), 403);

        return $owner;
    }

    private function saveSubmission(User $commercial, array $details): CommercialClientSubmission
    {
        $errors = $this->submissionErrors($commercial, $details);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $submission = new CommercialClientSubmission($details);
        $submission->commercial()->associate($commercial);
        $submission->save();

        return $submission;
    }

    public function submissionErrors(User $commercial, array $details): array
    {
        $email = $details['email'] ?? null;
        $phone = $details['phone'];
        $errors = $this->contactErrors($email, $phone);
        $pending = CommercialClientSubmission::query()->where('commercial_id', $commercial->id)->whereNull('approved_at');

        if (! isset($errors['phone']) && (clone $pending)->whereIn('phone', ClientPhone::variants($phone))->exists()) {
            $errors['phone'] = __('commercial.pending_duplicate');
        }
        if ($email !== null && ! isset($errors['email']) && $pending->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $errors['email'] = __('client_import.pending_email');
        }

        return $errors;
    }

    /** Returns the invitation result, or null when the request was already approved. */
    public function approve(CommercialClientSubmission $submission, User $admin, ?string $email): ?bool
    {
        $client = DB::transaction(function () use ($submission, $admin, $email): ?User {
            $locked = CommercialClientSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            if ($locked->approved_at !== null) {
                return null;
            }

            $errors = $this->contactErrors($email, $locked->phone);
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
            $client = $this->clients->createByCommercial($locked->commercial, [
                'name' => $locked->fullName(), 'email' => $email, 'phone' => $locked->phone,
                'address' => $locked->address, 'city' => $locked->city,
            ]);
            $vehicle = $this->vehicles->create($locked->only(CommercialClientSubmission::VEHICLE_FIELDS) + ['statut' => 'actif'], $client->id);

            $locked->forceFill([
                'email' => $email, 'client_id' => $client->id, 'vehicle_id' => $vehicle->id,
                'approved_by' => $admin->id, 'approved_at' => now(),
            ])->save();

            return $client;
        }, 3);

        if ($client === null) {
            return null;
        }

        return $client->usesPhoneAccess() || $this->clients->trySendInvitation($client);
    }

    private function contactErrors(?string $email, string $phone): array
    {
        $errors = [];
        if ($email !== null && User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $errors['email'] = __('commercial.duplicate_email');
        }
        if (User::withTrashed()->whereIn('phone', ClientPhone::variants($phone))->exists()) {
            $errors['phone'] = __('commercial.duplicate_phone');
        }

        return $errors;
    }
}
