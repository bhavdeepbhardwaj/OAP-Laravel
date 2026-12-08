<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AclService
{
    private const PERMISSION_FIELDS = [
        '_create',
        '_read',
        '_update',
        '_delete',
    ];

    /**
     * Check CakePHP-compatible ACL permission.
     *
     * $permission can be:
     * *, create, read, update, delete
     */
    public function hasAccess(
        User $user,
        string $controller,
        string $action,
        string $permission = '*'
    ): bool {

        $permission = strtolower($permission);

        if (
            $permission !== '*' &&
            ! in_array(
                '_' . $permission,
                self::PERMISSION_FIELDS,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid ACL permission.'
            );
        }

        $aroPath = $this->getAroPath($user);

        if (empty($aroPath)) {
            return false;
        }

        $acoPath = $this->getAcoPath(
            $controller,
            $action
        );

        if (empty($acoPath)) {
            return false;
        }

        $inherited = [];

        /*
         * CakePHP evaluation order:
         * User ARO first, then Group ARO.
         *
         * Within each ARO:
         * Action ACO, Controller ACO, Root ACO.
         */
        foreach ($aroPath as $aro) {

            $permissions = DB::table('aros_acos')
                ->join(
                    'acos',
                    'acos.id',
                    '=',
                    'aros_acos.aco_id'
                )
                ->where('aros_acos.aro_id', $aro->id)
                ->whereIn('aros_acos.aco_id', $acoPath)
                ->orderByDesc('acos.lft')
                ->select([
                    'aros_acos._create',
                    'aros_acos._read',
                    'aros_acos._update',
                    'aros_acos._delete',
                ])
                ->get();

            foreach ($permissions as $row) {

                if ($permission === '*') {

                    foreach (self::PERMISSION_FIELDS as $field) {

                        $value = (int) $row->{$field};

                        if ($value === -1) {
                            return false;
                        }

                        if ($value === 1) {
                            $inherited[$field] = 1;
                        }
                    }

                    if (
                        count($inherited) ===
                        count(self::PERMISSION_FIELDS)
                    ) {
                        return true;
                    }

                    continue;
                }

                $field = '_' . $permission;
                $value = (int) $row->{$field};

                if ($value === -1) {
                    return false;
                }

                if ($value === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get ARO hierarchy:
     * User -> Group -> Root
     */
    // private function getAroPath(User $user): array
    // {
    //     $userAro = DB::table('aros')
    //         ->where('model', 'User')
    //         ->where('foreign_key', $user->id)
    //         ->orderBy('lft')
    //         ->first();

    //     if (! $userAro) {
    //         return [];
    //     }

    //     $path = [];
    //     $current = $userAro;

    //     while ($current) {

    //         $path[] = $current;

    //         if ($current->parent_id === null) {
    //             break;
    //         }

    //         $current = DB::table('aros')
    //             ->where('id', $current->parent_id)
    //             ->first();

    //         if (! $current) {
    //             return [];
    //         }
    //     }

    //     return $path;
    // }

    /**
     * Get ARO hierarchy using the user's current group.
     * User -> Current Group -> Root
     */
    private function getAroPath(User $user): array
    {
        if (! $user->group_id) {
            return [];
        }

        // Find the ARO of the user's current group.
        $groupAro = DB::table('aros')
            ->where('model', 'Group')
            ->where('foreign_key', $user->group_id)
            ->whereNull('parent_id')
            ->orderBy('id')
            ->first();

        if (! $groupAro) {
            return [];
        }

        // Find the User ARO linked to that exact Group ARO.
        $userAro = DB::table('aros')
            ->where('model', 'User')
            ->where('foreign_key', $user->id)
            ->where('parent_id', $groupAro->id)
            ->orderBy('id')
            ->first();

        if (! $userAro) {
            return [];
        }

        return [
            $userAro,
            $groupAro,
        ];
    }


    /**
     * Get ACO hierarchy:
     * Action -> Controller -> Root
     */
    private function getAcoPath(
        string $controller,
        string $action
    ): array {

        $root = DB::table('acos')
            ->whereNull('parent_id')
            ->where('alias', 'controllers')
            ->first();

        if (! $root) {
            return [];
        }

        $controllerNode = DB::table('acos')
            ->where('parent_id', $root->id)
            ->whereRaw('LOWER(alias) = ?', [strtolower($controller)])
            ->first();

        if (! $controllerNode) {
            return [];
        }

        $actionNode = DB::table('acos')
            ->where('parent_id', $controllerNode->id)
            ->whereRaw('LOWER(alias) = ?', [strtolower($action)])
            ->first();

        if (! $actionNode) {
            return [];
        }

        return [
            $actionNode->id,
            $controllerNode->id,
            $root->id,
        ];
    }
}
