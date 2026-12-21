<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AclService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class AclSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('aros', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('parent_id')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('foreign_key')->nullable();
        });

        Schema::create('acos', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('parent_id')->nullable();
            $table->string('alias')->nullable();
            $table->integer('lft')->nullable();
        });

        Schema::create('aros_acos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('aro_id');
            $table->unsignedInteger('aco_id');
            $table->integer('_create')->default(0);
            $table->integer('_read')->default(0);
            $table->integer('_update')->default(0);
            $table->integer('_delete')->default(0);
        });

        // Group ARO
        DB::table('aros')->insert([
            'id' => 1,
            'parent_id' => null,
            'model' => 'Group',
            'foreign_key' => 6,
        ]);

        // User ARO linked to Group ARO
        DB::table('aros')->insert([
            'id' => 2,
            'parent_id' => 1,
            'model' => 'User',
            'foreign_key' => 100,
        ]);

        // ACO hierarchy: Root -> Dashboard -> index
        DB::table('acos')->insert([
            [
                'id' => 1,
                'parent_id' => null,
                'alias' => 'controllers',
                'lft' => 1,
            ],
            [
                'id' => 2,
                'parent_id' => 1,
                'alias' => 'Dashboard',
                'lft' => 2,
            ],
            [
                'id' => 3,
                'parent_id' => 2,
                'alias' => 'index',
                'lft' => 3,
            ],
        ]);
    }

    private function testUser(): User
    {
        $user = new User();
        $user->id = 100;
        $user->group_id = 6;

        return $user;
    }

    public function test_valid_acl_permission_is_granted(): void
    {
        DB::table('aros_acos')->insert([
            'aro_id' => 2,
            'aco_id' => 3,
            '_read' => 1,
        ]);

        $result = app(AclService::class)->hasAccess(
            $this->testUser(),
            'Dashboard',
            'index',
            'read'
        );

        $this->assertTrue($result);
    }

    public function test_unknown_controller_and_action_are_denied(): void
    {
        $service = app(AclService::class);

        $this->assertFalse(
            $service->hasAccess(
                $this->testUser(),
                'UnknownController',
                'index',
                'read'
            )
        );

        $this->assertFalse(
            $service->hasAccess(
                $this->testUser(),
                'Dashboard',
                'unknownAction',
                'read'
            )
        );
    }

    public function test_sql_injection_controller_and_action_are_denied(): void
    {
        $service = app(AclService::class);

        $payloads = [
            "Dashboard' OR '1'='1",
            "index' OR '1'='1",
            "Dashboard'--",
            "index' UNION SELECT NULL--",
        ];

        foreach ($payloads as $payload) {
            $this->assertFalse(
                $service->hasAccess(
                    $this->testUser(),
                    $payload,
                    'index',
                    'read'
                )
            );

            $this->assertFalse(
                $service->hasAccess(
                    $this->testUser(),
                    'Dashboard',
                    $payload,
                    'read'
                )
            );
        }
    }

    public function test_invalid_permission_name_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(AclService::class)->hasAccess(
            $this->testUser(),
            'Dashboard',
            'index',
            "read' OR '1'='1"
        );
    }
}
