<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('documents')
            ->join('vehicles', 'vehicles.id', '=', 'documents.vehicle_id')
            ->select([
                'documents.id',
                'vehicles.user_id as vehicle_owner_id',
            ])
            ->where(function ($query): void {
                $query
                    ->whereNull('documents.user_id')
                    ->orWhereColumn('documents.user_id', '!=', 'vehicles.user_id');
            })
            ->orderBy('documents.id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('documents')
                        ->where('id', $row->id)
                        ->update([
                            'user_id' => $row->vehicle_owner_id,
                            'updated_at' => now(),
                        ]);
                }
            }, 'documents.id', 'id');
    }

    public function down(): void
    {
        // Migration non réversible : la valeur précédente de user_id n'est pas conservée.
    }
};
