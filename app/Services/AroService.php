<?php

namespace App\Services;

use App\Models\Aro;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AroService
{
    /**
     * Create a CakePHP-compatible User ARO.
     *
     * Must be called inside an existing DB transaction.
     */
    public function createUserAro(User $user): Aro
    {
        if (! DB::transactionLevel()) {
            throw new RuntimeException(
                'ARO creation must run inside a database transaction.'
            );
        }

        if (! $user->group_id) {
            throw new RuntimeException(
                'User group is required for ARO creation.'
            );
        }

        // Lock the group ARO to serialize concurrent inserts.
        // $groupAro = Aro::where('model', 'Group')
        //     ->where('foreign_key', $user->group_id)
        //     ->whereNull('parent_id')
        //     ->lockForUpdate()
        //     ->first();

        // Lock all root Group ARO records in a consistent order.
        // This serializes global nested-set boundary updates
        // across concurrent registrations in different groups.
        $groupAros = Aro::where('model', 'Group')
            ->whereNull('parent_id')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $groupAro = $groupAros->firstWhere(
            'foreign_key',
            $user->group_id
        );

        if (! $groupAro) {
            throw new RuntimeException(
                'Group ARO was not found.'
            );
        }

        // Prevent duplicate User ARO.
        $existingAro = Aro::where('model', 'User')
            ->where('foreign_key', $user->id)
            ->first();

        if ($existingAro) {
            return $existingAro;
        }

        // Append the new User ARO as the last child.
        $insertAt = (int) $groupAro->rght;

        // Shift existing nested-set boundaries.
        DB::table('aros')
            ->where('rght', '>=', $insertAt)
            ->increment('rght', 2);

        DB::table('aros')
            ->where('lft', '>', $insertAt)
            ->increment('lft', 2);

        // Insert the new User ARO.
        $aro = Aro::create([
            'parent_id' => $groupAro->id,
            'model' => 'User',
            'foreign_key' => $user->id,
            'alias' => null,
            'lft' => $insertAt,
            'rght' => $insertAt + 1,
        ]);

        return $aro;
    }
}
