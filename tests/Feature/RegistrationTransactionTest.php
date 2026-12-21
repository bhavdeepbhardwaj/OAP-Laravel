<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Mail\RegistrationSetupMail;
use App\Models\Aro;
use App\Models\User;
use App\Services\AroService;
use App\Services\CaptchaService;
use App\Services\PasswordHashService;
use App\Services\RsaEncryptionService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class RegistrationTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Minimal isolated SQLite schema for this test.
        Schema::create('organizations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('organization_name', 50);
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('level');
        });

        Schema::create('states', function (Blueprint $table) {
            $table->increments('id');
            $table->string('state_name', 30);
        });

        Schema::create('nationalities', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nationality_name', 200);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 20)->unique();
            $table->string('email', 100)->unique();
            $table->string('password', 100);
            $table->string('u_name_title')->nullable();
            $table->string('f_name');
            $table->string('m_name')->nullable();
            $table->string('l_name');
            $table->string('profilepic')->nullable();
            $table->string('mobile_number', 100)->nullable()->unique();
            $table->unsignedInteger('organization_id');
            $table->unsignedInteger('group_id');
            $table->string('status');
            $table->string('password_status');
            $table->boolean('force_password_change')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('password_reset_on')->nullable();
            $table->timestamp('created_on')->nullable();
            $table->timestamp('modified_on')->nullable();
        });

        Schema::create('aros', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('parent_id')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('foreign_key')->nullable();
            $table->string('alias')->nullable();
            $table->integer('lft')->nullable();
            $table->integer('rght')->nullable();
        });

        Schema::create('information_users', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->unique();

            $table->string('uf_f_name');
            $table->string('uf_m_name')->nullable();
            $table->string('uf_l_name');

            $table->string('um_f_name');
            $table->string('um_m_name')->nullable();
            $table->string('um_l_name');

            $table->string('gender');
            $table->string('community')->nullable();
            $table->date('d_o_b');
            $table->unsignedInteger('s_o_b')->nullable();
            $table->string('p_o_b')->nullable();
            $table->unsignedInteger('nationality_id');
            $table->string('other_orgn_name')->nullable();
            $table->string('current_status');
        });

        Schema::create('registration_setup_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('token', 64);
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('users_password_histories', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('password', 255);
            $table->timestamp('created_on')->useCurrent();
        });

        Schema::create('login_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('username', 20);
            $table->string('ip_address', 45);
            $table->string('process_id', 20);
            $table->string('user_agent', 255);
            $table->timestamp('attempt_on')->nullable();
            $table->timestamp('login_at')->nullable();
            $table->timestamp('logout_at')->nullable();
            $table->string('status', 50)->default('Successful');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function test_user_creation_is_rolled_back_when_aro_creation_fails(): void
    {
        // Prepare minimum valid master data.
        DB::table('organizations')->insert([
            'id' => 1,
            'organization_name' => 'Test Organization',
        ]);

        DB::table('groups')->insert([
            'id' => 6,
            'level' => 1,
        ]);

        DB::table('states')->insert([
            'id' => 1,
            'state_name' => 'Test State',
        ]);

        DB::table('nationalities')->insert([
            'id' => 1,
            'nationality_name' => 'Test Nationality',
        ]);

        // Inject failure at the actual ARO service call.
        $aroService = $this->createMock(AroService::class);

        $aroService->expects($this->once())
            ->method('createUserAro')
            ->willThrowException(
                new RuntimeException('INTENTIONAL_ARO_FAILURE')
            );

        $this->app->instance(AroService::class, $aroService);

        // Seed one-time registration CAPTCHA.
        $captcha = 'ABC234';

        $this->withSession([
            'registration_captcha_hash' => hash('sha256', $captcha),
            'registration_captcha_expiry' => time() + 300,
        ]);

        $payload = [
            'u_name_title' => 'Mr.',
            'f_name' => 'Test',
            'l_name' => 'Applicant',
            'username' => 'rollbacktest',
            'email' => 'rollbacktest@example.com',
            'mobile_number' => '9876543210',
            'organization_id' => 1,

            'uf_f_name' => 'Father',
            'uf_l_name' => 'Applicant',
            'um_f_name' => 'Mother',
            'um_l_name' => 'Applicant',

            'gender' => 'Male',
            'community' => 'General',
            'd_o_b' => '01-01-1995',
            's_o_b' => 1,
            'p_o_b' => 'Delhi',
            'nationality_id' => 1,

            'captcha' => $captcha,
        ];

        // Let the exception propagate so we can inspect it.
        $this->withoutExceptionHandling();

        try {
            $this->post(route('register.store'), $payload);

            $this->fail('Expected ARO failure was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame(
                'INTENTIONAL_ARO_FAILURE',
                $e->getMessage()
            );
        }

        // User was created before ARO failure,
        // but the complete transaction must roll back.
        $this->assertDatabaseMissing('users', [
            'username' => 'rollbacktest',
        ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_and_aro_are_rolled_back_when_information_user_creation_fails(): void
    {
        // Prepare valid master data.
        DB::table('organizations')->insert([
            'id' => 1,
            'organization_name' => 'Test Organization',
        ]);

        DB::table('groups')->insert([
            'id' => 6,
            'level' => 1,
        ]);

        DB::table('states')->insert([
            'id' => 1,
            'state_name' => 'Test State',
        ]);

        DB::table('nationalities')->insert([
            'id' => 1,
            'nationality_name' => 'Test Nationality',
        ]);

        // Root Group ARO required by the actual AroService.
        DB::table('aros')->insert([
            'parent_id' => null,
            'model' => 'Group',
            'foreign_key' => 6,
            'alias' => null,
            'lft' => 1,
            'rght' => 2,
        ]);

        // Seed one-time registration CAPTCHA.
        $captcha = 'ABC234';

        $this->withSession([
            'registration_captcha_hash' => hash('sha256', $captcha),
            'registration_captcha_expiry' => time() + 300,
        ]);

        // Force InformationUser insert failure using SQLite trigger.
        DB::statement("
    CREATE TRIGGER fail_information_user_insert
    BEFORE INSERT ON information_users
    BEGIN
        SELECT RAISE(ABORT, 'INTENTIONAL_INFORMATION_USER_FAILURE');
    END
");

        $payload = [
            'u_name_title' => 'Mr.',
            'f_name' => 'Test',
            'l_name' => 'Applicant',
            'username' => 'infrollback',
            'email' => 'infrollback@example.com',
            'mobile_number' => '9876543211',
            'organization_id' => 1,

            'uf_f_name' => 'Father',
            'uf_l_name' => 'Applicant',
            'um_f_name' => 'Mother',
            'um_l_name' => 'Applicant',

            'gender' => 'Male',
            'community' => 'General',
            'd_o_b' => '01-01-1995',
            's_o_b' => 1,
            'p_o_b' => 'Delhi',
            'nationality_id' => 1,

            'captcha' => $captcha,
        ];

        // SQLite trigger intentionally forces InformationUser insert failure.
        $this->withoutExceptionHandling();

        $exception = null;

        try {
            $this->post(route('register.store'), $payload);
        } catch (QueryException $e) {
            $exception = $e;
        }

        $this->assertNotNull(
            $exception,
            'Expected InformationUser database failure was not triggered.'
        );

        // User and newly inserted User ARO must both be rolled back.
        $this->assertDatabaseMissing('users', [
            'username' => 'infrollback',
        ]);

        $this->assertDatabaseCount('users', 0);

        // Only the original Group ARO should remain.
        $this->assertDatabaseCount('aros', 1);

        $this->assertDatabaseHas('aros', [
            'model' => 'Group',
            'foreign_key' => 6,
            'lft' => 1,
            'rght' => 2,
        ]);

        $this->assertDatabaseCount('information_users', 0);
    }

    public function test_successful_registration_creates_user_profile_aro_and_setup_token(): void
    {
        // Prepare master data.
        DB::table('organizations')->insert([
            'id' => 1,
            'organization_name' => 'Test Organization',
        ]);

        DB::table('groups')->insert([
            'id' => 6,
            'level' => 1,
        ]);

        DB::table('states')->insert([
            'id' => 1,
            'state_name' => 'Test State',
        ]);

        DB::table('nationalities')->insert([
            'id' => 1,
            'nationality_name' => 'Test Nationality',
        ]);

        // Root Group ARO.
        DB::table('aros')->insert([
            'parent_id' => null,
            'model' => 'Group',
            'foreign_key' => 6,
            'alias' => null,
            'lft' => 1,
            'rght' => 2,
        ]);

        // Fake outgoing email.
        Mail::fake();

        // Registration CAPTCHA.
        $captcha = 'ABC234';

        $this->withSession([
            'registration_captcha_hash' => hash('sha256', $captcha),
            'registration_captcha_expiry' => time() + 300,
        ]);

        $payload = [
            'u_name_title' => 'Mr.',
            'f_name' => 'Test',
            'l_name' => 'Applicant',
            'username' => 'successuser',
            'email' => 'successuser@example.com',
            'mobile_number' => '9876543212',
            'organization_id' => 1,

            'uf_f_name' => 'Father',
            'uf_l_name' => 'Applicant',
            'um_f_name' => 'Mother',
            'um_l_name' => 'Applicant',

            'gender' => 'Male',
            'community' => 'General',
            'd_o_b' => '01-01-1995',
            's_o_b' => 1,
            'p_o_b' => 'Delhi',
            'nationality_id' => 1,

            'captcha' => $captcha,
        ];

        $response = $this->post(route('register.store'), $payload);

        $response->assertRedirect();

        // User record.
        $this->assertDatabaseHas('users', [
            'username' => 'successuser',
            'email' => 'successuser@example.com',
            'group_id' => 6,
        ]);

        $userId = DB::table('users')
            ->where('username', 'successuser')
            ->value('id');

        // InformationUser record.
        $this->assertDatabaseHas('information_users', [
            'user_id' => $userId,
            'uf_f_name' => 'Father',
            'um_f_name' => 'Mother',
        ]);

        // User ARO.
        $this->assertDatabaseHas('aros', [
            'model' => 'User',
            'foreign_key' => $userId,
            'parent_id' => 1,
        ]);

        // Registration setup token.
        $this->assertDatabaseHas('registration_setup_tokens', [
            'user_id' => $userId,
        ]);

        // Verify setup email and retrieve its actual setup URL.
        $setupUrl = null;

        Mail::assertSent(
            RegistrationSetupMail::class,
            function (RegistrationSetupMail $mail) use (&$setupUrl) {
                $this->assertSame('Test Applicant', $mail->name);

                $setupUrl = $mail->setupUrl;

                return true;
            }
        );

        // Ensure email contains a setup URL.
        $this->assertNotNull($setupUrl);

        // Extract original token from the email URL.
        $plainToken = basename(parse_url($setupUrl, PHP_URL_PATH));

        // Verify email token matches the database SHA-256 hash.
        $this->assertDatabaseHas('registration_setup_tokens', [
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
        ]);

        // Open the actual password setup link.
        $this->get($setupUrl)
            ->assertOk()
            ->assertViewIs('auth.registration-password-setup');

        // Submit a valid new password.
        $password = 'Oap@Secure2026';

        $passwordResponse = $this->post(
            route('registration.password.store', [
                'token' => $plainToken,
            ]),
            [
                'new_password' => $password,
                'new_password_confirmation' => $password,
            ]
        );

        // Verify successful redirect.
        $passwordResponse->assertRedirect(route('login'));

        // Verify account password status.
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'password_status' => 'Changed',
            'force_password_change' => 0,
        ]);

        // Verify password was securely hashed.
        $storedPassword = DB::table('users')
            ->where('id', $userId)
            ->value('password');

        $this->assertTrue(
            password_verify($password, $storedPassword)
        );

        $this->assertSame(
            PASSWORD_ARGON2ID,
            password_get_info($storedPassword)['algoName']
        );

        // Verify password history.
        $this->assertDatabaseHas('users_password_histories', [
            'user_id' => $userId,
            'password' => $storedPassword,
        ]);

        // Verify setup token has been consumed.
        $this->assertDatabaseMissing('registration_setup_tokens', [
            'user_id' => $userId,
        ]);

        // Verify password history count.
        $this->assertDatabaseCount('users_password_histories', 1);
    }

    public function test_expired_registration_token_cannot_set_password(): void
    {
        $plainToken = bin2hex(random_bytes(32));

        // Store an expired token hash.
        DB::table('registration_setup_tokens')->insert([
            'user_id' => 999,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->subMinutes(5),
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        // Attempt password setup using expired token.
        $response = $this->from('/registration/setup/'.$plainToken)
            ->post(
                route('registration.password.store', [
                    'token' => $plainToken,
                ]),
                [
                    'new_password' => 'Oap@Secure2026',
                    'new_password_confirmation' => 'Oap@Secure2026',
                ]
            );

        // Password setup must be rejected.
        $response->assertRedirect('/registration/setup/'.$plainToken);
        $response->assertSessionHasErrors('new_password');

        // Expired token must not be consumed or modified.
        $this->assertDatabaseHas('registration_setup_tokens', [
            'user_id' => 999,
            'token' => hash('sha256', $plainToken),
        ]);

        // No password history should be created.
        $this->assertDatabaseCount('users_password_histories', 0);
    }

    public function test_registration_token_cannot_be_reused_after_password_setup(): void
    {
        // Create a test user.
        $userId = DB::table('users')->insertGetId([
            'username' => 'reusetest',
            'email' => 'reusetest@example.com',
            'password' => bcrypt('Temporary@123'),
            'u_name_title' => 'Mr.',
            'f_name' => 'Reuse',
            'l_name' => 'Test',
            'mobile_number' => '9876543213',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Unchanged',
            'force_password_change' => true,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $plainToken = bin2hex(random_bytes(32));

        DB::table('registration_setup_tokens')->insert([
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $password = 'Oap@Secure2026';

        // First submission must succeed.
        $firstResponse = $this->post(
            route('registration.password.store', ['token' => $plainToken]),
            [
                'new_password' => $password,
                'new_password_confirmation' => $password,
            ]
        );

        $firstResponse->assertRedirect(route('login'));

        // Token must be consumed.
        $this->assertDatabaseMissing('registration_setup_tokens', [
            'user_id' => $userId,
        ]);

        // Second submission using the same token must fail.
        $secondResponse = $this->from('/registration/setup/'.$plainToken)
            ->post(
                route('registration.password.store', ['token' => $plainToken]),
                [
                    'new_password' => 'Another@Password2026',
                    'new_password_confirmation' => 'Another@Password2026',
                ]
            );

        $secondResponse->assertRedirect('/registration/setup/'.$plainToken);
        $secondResponse->assertSessionHasErrors('new_password');

        // Original password must remain unchanged.
        $storedPassword = DB::table('users')
            ->where('id', $userId)
            ->value('password');

        $this->assertTrue(
            password_verify($password, $storedPassword)
        );

        // Only first password history entry should exist.
        $this->assertDatabaseCount('users_password_histories', 1);
    }

    public function test_weak_password_is_rejected_during_registration_password_setup(): void
    {
        // Create test user.
        $userId = DB::table('users')->insertGetId([
            'username' => 'weakpasstest',
            'email' => 'weakpasstest@example.com',
            'password' => bcrypt('Temporary@123'),
            'u_name_title' => 'Mr.',
            'f_name' => 'Weak',
            'l_name' => 'Password',
            'mobile_number' => '9876543214',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Unchanged',
            'force_password_change' => true,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $plainToken = bin2hex(random_bytes(32));

        DB::table('registration_setup_tokens')->insert([
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Weak password: missing uppercase, digit and special character.
        $response = $this->from('/registration/setup/'.$plainToken)
            ->post(
                route('registration.password.store', ['token' => $plainToken]),
                [
                    'new_password' => 'weakpassword',
                    'new_password_confirmation' => 'weakpassword',
                ]
            );

        $response->assertRedirect('/registration/setup/'.$plainToken);
        $response->assertSessionHasErrors('new_password');

        // Original account password must remain unchanged.
        $storedPassword = DB::table('users')
            ->where('id', $userId)
            ->value('password');

        $this->assertTrue(
            password_verify('Temporary@123', $storedPassword)
        );

        // Token must remain valid for another attempt.
        $this->assertDatabaseHas('registration_setup_tokens', [
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
        ]);

        $this->assertDatabaseCount('users_password_histories', 0);
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'mismatchtest',
            'email' => 'mismatchtest@example.com',
            'password' => bcrypt('Temporary@123'),
            'u_name_title' => 'Mr.',
            'f_name' => 'Mismatch',
            'l_name' => 'Test',
            'mobile_number' => '9876543215',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Unchanged',
            'force_password_change' => true,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $plainToken = bin2hex(random_bytes(32));

        DB::table('registration_setup_tokens')->insert([
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->from('/registration/setup/'.$plainToken)
            ->post(
                route('registration.password.store', ['token' => $plainToken]),
                [
                    'new_password' => 'Oap@Secure2026',
                    'new_password_confirmation' => 'Different@2026',
                ]
            );

        $response->assertRedirect('/registration/setup/'.$plainToken);
        $response->assertSessionHasErrors('new_password');

        // Original password remains unchanged.
        $storedPassword = DB::table('users')
            ->where('id', $userId)
            ->value('password');

        $this->assertTrue(
            password_verify('Temporary@123', $storedPassword)
        );

        // Token remains valid.
        $this->assertDatabaseHas('registration_setup_tokens', [
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
        ]);

        $this->assertDatabaseCount('users_password_histories', 0);
    }

    public function test_previous_password_cannot_be_reused(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'historytest',
            'email' => 'historytest@example.com',
            'password' => bcrypt('Temporary@123'),
            'u_name_title' => 'Mr.',
            'f_name' => 'History',
            'l_name' => 'Test',
            'mobile_number' => '9876543216',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Unchanged',
            'force_password_change' => true,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $plainToken = bin2hex(random_bytes(32));

        DB::table('registration_setup_tokens')->insert([
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Store previous password using configured Argon2id hasher.
        $previousPasswordHash = app(
            PasswordHashService::class
        )->hash('Oap@Secure2026');

        DB::table('users_password_histories')->insert([
            'user_id' => $userId,
            'password' => $previousPasswordHash,
            'created_on' => now(),
        ]);

        // Try to reuse the previous password.
        $response = $this->from('/registration/setup/'.$plainToken)
            ->post(
                route('registration.password.store', ['token' => $plainToken]),
                [
                    'new_password' => 'Oap@Secure2026',
                    'new_password_confirmation' => 'Oap@Secure2026',
                ]
            );

        $response->assertRedirect('/registration/setup/'.$plainToken);
        $response->assertSessionHasErrors('new_password');

        // Existing account password remains unchanged.
        $storedPassword = DB::table('users')
            ->where('id', $userId)
            ->value('password');

        $this->assertTrue(
            password_verify('Temporary@123', $storedPassword)
        );

        // Setup token remains valid.
        $this->assertDatabaseHas('registration_setup_tokens', [
            'user_id' => $userId,
            'token' => hash('sha256', $plainToken),
        ]);

        // No additional history record should be created.
        $this->assertDatabaseCount('users_password_histories', 1);
    }

    public function test_user_can_login_successfully_using_rsa_encrypted_password(): void
    {
        $plainPassword = 'Oap@Secure2026';

        // Create an active user with Argon2id password.
        $userId = DB::table('users')->insertGetId([
            'username' => 'loginuser',
            'email' => 'loginuser@example.com',
            'password' => app(PasswordHashService::class)->hash($plainPassword),
            'f_name' => 'Login',
            'l_name' => 'User',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        // Generate RSA key pair.
        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        // Encrypt password using public key (browser-side simulation).
        $encryptedPassword = '';

        $this->assertTrue(
            openssl_public_encrypt(
                $plainPassword,
                $encryptedPassword,
                $keys['public_key'],
                OPENSSL_PKCS1_PADDING
            )
        );

        $encryptedPassword = base64_encode($encryptedPassword);

        // Mock CAPTCHA verification only.
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with(
                    'ABC234',
                    \Mockery::type('string')
                )
                ->andReturn(true);
        });

        // Submit actual login request.
        // $response = $this->withSession([
        //     'login_private_key' => $keys['private_key'],
        // ])->post(route('login.authenticate'), [
        //     'username' => 'loginuser',
        //     'password' => $encryptedPassword,
        //     'captcha' => 'ABC234',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            'login_private_keys' => [
                $keyId => [
                    'private_key' => $keys['private_key'],
                    'expires_at' => time() + 300,
                ],
            ],
        ])->post(route('login.authenticate'), [
            'username' => 'loginuser',
            'password' => $encryptedPassword,
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        $response->assertRedirect(route('dashboard'));

        // Verify authentication.
        $user = User::findOrFail($userId);

        $this->assertAuthenticatedAs($user);

        // Verify successful login log.
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $userId,
            'username' => 'loginuser',
            'status' => 'Successful',
        ]);

        $loginLog = DB::table('login_logs')
            ->where('user_id', $userId)
            ->where('status', 'Successful')
            ->first();

        $this->assertNotNull($loginLog);
        $this->assertNotNull($loginLog->login_at);

        // Verify login log ID is stored in session.
        $response->assertSessionHas('auth_login_log_id', $loginLog->id);
    }

    public function test_login_fails_with_incorrect_password_and_records_failed_attempt(): void
    {
        $correctPassword = 'Oap@Secure2026';
        $wrongPassword = 'Wrong@Password2026';

        // Create active user.
        $userId = DB::table('users')->insertGetId([
            'username' => 'wrongpassuser',
            'email' => 'wrongpass@example.com',
            'password' => app(PasswordHashService::class)->hash($correctPassword),
            'f_name' => 'Wrong',
            'l_name' => 'Password',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        // Generate RSA key pair.
        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        // Encrypt incorrect password using public key.
        $encryptedPassword = '';

        $this->assertTrue(
            openssl_public_encrypt(
                $wrongPassword,
                $encryptedPassword,
                $keys['public_key'],
                OPENSSL_PKCS1_PADDING
            )
        );

        $encryptedPassword = base64_encode($encryptedPassword);

        // CAPTCHA passes; password is intentionally incorrect.
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('ABC234', \Mockery::type('string'))
                ->andReturn(true);
        });

        // Submit login request.
        // $response = $this->withSession([
        //     'login_private_key' => $keys['private_key'],
        // ])->post(route('login.authenticate'), [
        //     'username' => 'wrongpassuser',
        //     'password' => $encryptedPassword,
        //     'captcha' => 'ABC234',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            'login_private_keys' => [
                $keyId => [
                    'private_key' => $keys['private_key'],
                    'expires_at' => time() + 300,
                ],
            ],
        ])->post(route('login.authenticate'), [
            'username' => 'wrongpassuser',
            'password' => $encryptedPassword,
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        // Login must be rejected.
        $response->assertRedirect();
        $response->assertSessionHasErrors('username');

        // User must remain unauthenticated.
        $this->assertGuest();

        // Failed attempt must be recorded.
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $userId,
            'username' => 'wrongpassuser',
            'status' => 'Failed-Wrong Credentials',
            'login_at' => null,
        ]);

        $this->assertDatabaseCount('login_logs', 1);
    }

    public function test_login_fails_with_invalid_captcha_and_records_failed_attempt(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'captchafailuser',
            'email' => 'captchafail@example.com',
            'password' => app(PasswordHashService::class)->hash('Oap@Secure2026'),
            'f_name' => 'Captcha',
            'l_name' => 'Fail',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('WRONG1', \Mockery::type('string'))
                ->andReturn(false);
        });

        // $response = $this->withSession([
        //     'login_private_key' => 'TEST_PRIVATE_KEY',
        // ])->post(route('login.authenticate'), [
        //     'username' => 'captchafailuser',
        //     'password' => 'VALIDBASE64',
        //     'captcha' => 'WRONG1',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            'login_private_keys' => [
                $keyId => [
                    'private_key' => 'TEST_PRIVATE_KEY',
                    'expires_at' => time() + 300,
                ],
            ],
        ])->post(route('login.authenticate'), [
            'username' => 'captchafailuser',
            'password' => 'VALIDBASE64',
            'captcha' => 'WRONG1',
            'key_id' => $keyId,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('captcha');

        // RSA private key must be removed after CAPTCHA failure.
        // $response->assertSessionMissing('login_private_key');

        $response->assertSessionHas('login_private_keys', []);

        $this->assertGuest();

        $this->assertDatabaseHas('login_logs', [
            'user_id' => null,
            'username' => 'captchafailuser',
            'status' => 'Failed-Wrong Captcha',
            'login_at' => null,
        ]);

        $this->assertDatabaseCount('login_logs', 1);

        // User account must remain unchanged.
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'status' => 'Active',
        ]);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $username = 'ratelimituser';

        // Generate RSA key pair.
        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        $encryptedPassword = '';

        $this->assertTrue(
            openssl_public_encrypt(
                'Wrong@Password2026',
                $encryptedPassword,
                $keys['public_key'],
                OPENSSL_PKCS1_PADDING
            )
        );

        $encryptedPassword = base64_encode($encryptedPassword);

        // CAPTCHA always passes.
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->times(5)
                ->with('ABC234', \Mockery::type('string'))
                ->andReturn(true);
        });

        // Five failed attempts.
        for ($i = 1; $i <= 5; $i++) {
            // $response = $this->withSession([
            //     'login_private_key' => $keys['private_key'],
            // ])->post(route('login.authenticate'), [
            //     'username' => $username,
            //     'password' => $encryptedPassword,
            //     'captcha' => 'ABC234',
            // ]);

            $keyId = (string) Str::uuid();

            $response = $this->withSession([
                'login_private_keys' => [
                    $keyId => [
                        'private_key' => $keys['private_key'],
                        'expires_at' => time() + 300,
                    ],
                ],
            ])->post(route('login.authenticate'), [
                'username' => $username,
                'password' => $encryptedPassword,
                'captcha' => 'ABC234',
                'key_id' => $keyId,
            ]);

            $response->assertRedirect();
            $response->assertSessionHasErrors('username');
        }

        // Sixth attempt must be blocked before CAPTCHA verification.
        // $response = $this->withSession([
        //     'login_private_key' => $keys['private_key'],
        // ])->post(route('login.authenticate'), [
        //     'username' => $username,
        //     'password' => $encryptedPassword,
        //     'captcha' => 'ABC234',
        // ]);

        // Sixth attempt must be blocked before CAPTCHA verification.
        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            // No RSA private key: rate limiter should block first.
        ])->post(route('login.authenticate'), [
            'username' => $username,
            'password' => $encryptedPassword,
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('username');

        // Five failed credential attempts should be logged.
        $this->assertDatabaseCount('login_logs', 5);

        $this->assertDatabaseHas('login_logs', [
            'username' => $username,
            'status' => 'Failed-Wrong Credentials',
        ]);

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        // Create an active user.
        $userId = DB::table('users')->insertGetId([
            'username' => 'logoutuser',
            'email' => 'logoutuser@example.com',
            'password' => app(PasswordHashService::class)->hash('Oap@Secure2026'),
            'f_name' => 'Logout',
            'l_name' => 'User',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $user = User::findOrFail($userId);

        // Simulate an existing successful login log.
        $loginLogId = DB::table('login_logs')->insertGetId([
            'user_id' => $userId,
            'username' => 'logoutuser',
            'ip_address' => '127.0.0.1',
            'process_id' => (string) getmypid(),
            'user_agent' => 'PHPUnit Test',
            'attempt_on' => now(),
            'login_at' => now(),
            'status' => 'Successful',
        ]);

        $oldToken = str_repeat('a', 40);

        // Authenticate user and prepare session.
        $response = $this->actingAs($user)
            ->withSession([
                'auth_login_log_id' => $loginLogId,
                '_token' => $oldToken,
            ])
            ->post(route('logout'));

        // Verify redirect and success message.
        $response->assertRedirect(route('login'));
        $response->assertSessionHas(
            'success',
            'You have been logged out successfully.'
        );

        // User must no longer be authenticated.
        $this->assertGuest();

        // Previous login session data must be removed.
        $response->assertSessionMissing('auth_login_log_id');

        // CSRF token must be regenerated.
        $this->assertNotSame($oldToken, session()->token());

        // Verify logout audit log.
        $this->assertDatabaseHas('login_logs', [
            'id' => $loginLogId,
            'user_id' => $userId,
            'status' => 'Logged Out',
        ]);

        $logoutLog = DB::table('login_logs')
            ->where('id', $loginLogId)
            ->first();

        $this->assertNotNull($logoutLog->logout_at);
    }

    public function test_authenticated_user_can_change_password_using_rsa_encryption(): void
    {
        $currentPassword = 'Oap@Secure2026';
        $newPassword = 'New@Secure2026';

        $userId = DB::table('users')->insertGetId([
            'username' => 'changepassuser',
            'email' => 'changepass@example.com',
            'password' => app(PasswordHashService::class)->hash($currentPassword),
            'f_name' => 'Change',
            'l_name' => 'Password',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Unchanged',
            'force_password_change' => true,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $user = User::findOrFail($userId);

        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        $keyId = (string) Str::uuid();

        $encrypt = function (string $password) use ($keys): string {
            $encrypted = '';

            $this->assertTrue(
                openssl_public_encrypt(
                    $password,
                    $encrypted,
                    $keys['public_key'],
                    OPENSSL_PKCS1_PADDING
                )
            );

            return base64_encode($encrypted);
        };

        $response = $this->actingAs($user)
            ->withSession([
                'password_change_private_keys' => [
                    $keyId => [
                        'private_key' => $keys['private_key'],
                        'expires_at' => time() + 300,
                    ],
                ],
            ])
            ->post(route('password.update'), [
                'key_id' => $keyId,
                'current_password' => $encrypt($currentPassword),
                'new_password' => $encrypt($newPassword),
                'new_password_confirmation' => $encrypt($newPassword),
            ]);

        $response->assertRedirect(route('login'));

        $response->assertSessionHas(
            'status',
            'Password changed successfully. Please login again.'
        );

        $this->assertGuest();

        $updatedUser = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                $newPassword,
                $updatedUser->password
            )
        );

        $this->assertSame('Changed', $updatedUser->password_status);
        $this->assertFalse((bool) $updatedUser->force_password_change);

        $this->assertDatabaseHas('users_password_histories', [
            'user_id' => $userId,
        ]);

        $this->assertDatabaseCount('users_password_histories', 1);
    }

    public function test_password_change_rejects_incorrect_current_password(): void
    {
        $currentPassword = 'Oap@Secure2026';
        $wrongPassword = 'Wrong@Secure2026';
        $newPassword = 'New@Secure2026';

        $userId = DB::table('users')->insertGetId([
            'username' => 'incorrectcurrentuser',
            'email' => 'incorrectcurrent@example.com',
            'password' => app(PasswordHashService::class)->hash($currentPassword),
            'f_name' => 'Incorrect',
            'l_name' => 'Current',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $user = User::findOrFail($userId);

        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        $keyId = (string) Str::uuid();

        $encrypt = function (string $password) use ($keys): string {
            $encrypted = '';

            $this->assertTrue(
                openssl_public_encrypt(
                    $password,
                    $encrypted,
                    $keys['public_key'],
                    OPENSSL_PKCS1_PADDING
                )
            );

            return base64_encode($encrypted);
        };

        $response = $this->actingAs($user)
            ->withSession([
                'password_change_private_keys' => [
                    $keyId => [
                        'private_key' => $keys['private_key'],
                        'expires_at' => time() + 300,
                    ],
                ],
            ])
            ->post(route('password.update'), [
                'key_id' => $keyId,
                'current_password' => $encrypt($wrongPassword),
                'new_password' => $encrypt($newPassword),
                'new_password_confirmation' => $encrypt($newPassword),
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('current_password');

        $this->assertAuthenticatedAs($user);

        $updatedUser = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                $currentPassword,
                $updatedUser->password
            )
        );

        $this->assertDatabaseCount('users_password_histories', 0);
    }

    public function test_password_change_rejects_previous_password_reuse(): void
    {
        $currentPassword = 'Current@2026';
        $previousPassword = 'Previous@2026';

        $userId = DB::table('users')->insertGetId([
            'username' => 'reusepassuser',
            'email' => 'reusepass@example.com',
            'password' => app(PasswordHashService::class)->hash($currentPassword),
            'f_name' => 'Reuse',
            'l_name' => 'Password',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $user = User::findOrFail($userId);

        DB::table('users_password_histories')->insert([
            'user_id' => $userId,
            'password' => app(PasswordHashService::class)->hash($previousPassword),
            'created_on' => now(),
        ]);

        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        $keyId = (string) Str::uuid();

        $encrypt = function (string $password) use ($keys): string {
            $encrypted = '';

            $this->assertTrue(
                openssl_public_encrypt(
                    $password,
                    $encrypted,
                    $keys['public_key'],
                    OPENSSL_PKCS1_PADDING
                )
            );

            return base64_encode($encrypted);
        };

        $response = $this->actingAs($user)
            ->withSession([
                'password_change_private_keys' => [
                    $keyId => [
                        'private_key' => $keys['private_key'],
                        'expires_at' => time() + 300,
                    ],
                ],
            ])
            ->post(route('password.update'), [
                'key_id' => $keyId,
                'current_password' => $encrypt($currentPassword),
                'new_password' => $encrypt($previousPassword),
                'new_password_confirmation' => $encrypt($previousPassword),
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('new_password');

        $this->assertAuthenticatedAs($user);

        $updatedUser = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                $currentPassword,
                $updatedUser->password
            )
        );

        $this->assertDatabaseCount('users_password_histories', 1);
    }

    public function test_password_change_rejects_expired_rsa_session(): void
    {
        $currentPassword = 'Oap@Secure2026';

        $userId = DB::table('users')->insertGetId([
            'username' => 'expiredsessionuser',
            'email' => 'expiredsession@example.com',
            'password' => app(PasswordHashService::class)->hash($currentPassword),
            'f_name' => 'Expired',
            'l_name' => 'Session',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $user = User::findOrFail($userId);

        $keyId = (string) Str::uuid();

        $response = $this->actingAs($user)
            ->withSession([
                'password_change_private_keys' => [
                    $keyId => [
                        'private_key' => 'expired-private-key',
                        'expires_at' => time() - 10,
                    ],
                ],
            ])
            ->post(route('password.update'), [
                'key_id' => $keyId,
                'current_password' => base64_encode('encrypted-current'),
                'new_password' => base64_encode('encrypted-new'),
                'new_password_confirmation' => base64_encode('encrypted-confirmation'),
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('current_password');

        $this->assertAuthenticatedAs($user);

        $updatedUser = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                $currentPassword,
                $updatedUser->password
            )
        );

        $this->assertDatabaseCount('users_password_histories', 0);
    }

    public function test_password_change_rejects_reused_rsa_key(): void
    {
        $user = User::findOrFail(
            DB::table('users')->insertGetId([
                'username' => 'reusedrsakey',
                'email' => 'reusedrsakey@example.com',
                'password' => app(PasswordHashService::class)->hash('Current@2026'),
                'f_name' => 'Reused',
                'l_name' => 'Key',
                'profilepic' => 'default.png',
                'mobile_number' => '9876543210',
                'organization_id' => 1,
                'group_id' => 6,
                'status' => 'Active',
                'password_status' => 'Changed',
                'force_password_change' => false,
                'created_on' => now(),
                'modified_on' => now(),
            ])
        );

        $keyId = (string) Str::uuid();

        $sessionKeys = [
            $keyId => [
                'private_key' => 'already-consumed-key',
                'expires_at' => time() + 300,
            ],
        ];

        $this->actingAs($user)->withSession([
            'password_change_private_keys' => $sessionKeys,
        ]);

        // First request consumes the key. The key is deliberately invalid PEM,
        // but it is present, so decryption fails and consumes it.
        $payload = [
            'key_id' => $keyId,
            'current_password' => base64_encode('encrypted-current'),
            'new_password' => base64_encode('encrypted-new'),
            'new_password_confirmation' => base64_encode('encrypted-confirmation'),
        ];

        $firstResponse = $this->post(route('password.update'), $payload);

        $firstResponse->assertSessionHasErrors('current_password');

        // Same key must now be rejected as missing/reused.
        $secondResponse = $this->post(route('password.update'), $payload);

        $secondResponse->assertSessionHasErrors('current_password');

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_change_consumes_only_the_submitted_tab_key(): void
    {
        $keyA = (string) Str::uuid();
        $keyB = (string) Str::uuid();

        $sessionKeys = [
            $keyA => [
                'private_key' => 'invalid-private-key-A',
                'expires_at' => time() + 300,
            ],
            $keyB => [
                'private_key' => 'invalid-private-key-B',
                'expires_at' => time() + 300,
            ],
        ];

        $user = User::findOrFail(
            DB::table('users')->insertGetId([
                'username' => 'multitabuser',
                'email' => 'multitabuser@example.com',
                'password' => app(PasswordHashService::class)->hash('Current@2026'),
                'f_name' => 'Multi',
                'l_name' => 'Tab',
                'profilepic' => 'default.png',
                'mobile_number' => '9876543210',
                'organization_id' => 1,
                'group_id' => 6,
                'status' => 'Active',
                'password_status' => 'Changed',
                'force_password_change' => false,
                'created_on' => now(),
                'modified_on' => now(),
            ])
        );

        $this->actingAs($user)->withSession([
            'password_change_private_keys' => $sessionKeys,
        ]);

        $response = $this->post(route('password.update'), [
            'key_id' => $keyA,
            'current_password' => base64_encode('encrypted-current'),
            'new_password' => base64_encode('encrypted-new'),
            'new_password_confirmation' => base64_encode('encrypted-confirmation'),
        ]);

        $response->assertSessionHasErrors('current_password');

        $response->assertSessionHas(
            'password_change_private_keys',
            function ($keys) use ($keyA, $keyB) {
                return ! isset($keys[$keyA])
                    && isset($keys[$keyB]);
            }
        );
    }

    public function test_inactive_user_cannot_login_even_with_correct_password(): void
    {
        $password = 'Oap@Secure2026';

        // Create inactive user.
        $userId = DB::table('users')->insertGetId([
            'username' => 'inactiveuser',
            'email' => 'inactive@example.com',
            'password' => app(PasswordHashService::class)->hash($password),
            'f_name' => 'Inactive',
            'l_name' => 'User',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Inactive',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        // Generate RSA key pair.
        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        $encryptedPassword = '';

        $this->assertTrue(
            openssl_public_encrypt(
                $password,
                $encryptedPassword,
                $keys['public_key'],
                OPENSSL_PKCS1_PADDING
            )
        );

        $encryptedPassword = base64_encode($encryptedPassword);

        // Valid CAPTCHA.
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('ABC234', \Mockery::type('string'))
                ->andReturn(true);
        });

        // Attempt login.
        // $response = $this->withSession([
        //     'login_private_key' => $keys['private_key'],
        // ])->post(route('login.authenticate'), [
        //     'username' => 'inactiveuser',
        //     'password' => $encryptedPassword,
        //     'captcha' => 'ABC234',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            'login_private_keys' => [
                $keyId => [
                    'private_key' => $keys['private_key'],
                    'expires_at' => time() + 300,
                ],
            ],
        ])->post(route('login.authenticate'), [
            'username' => 'inactiveuser',
            'password' => $encryptedPassword,
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        // Login must be rejected.
        $response->assertRedirect();
        $response->assertSessionHasErrors('username');

        $this->assertGuest();

        // Failed login must be recorded.
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $userId,
            'username' => 'inactiveuser',
            'status' => 'Failed-Wrong Credentials',
            'login_at' => null,
        ]);

        // User status must remain unchanged.
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'status' => 'Inactive',
        ]);
    }

    public function test_legacy_sha1_password_is_migrated_to_argon2id_after_login(): void
    {
        $plainPassword = 'Legacy@Secure2026';
        $salt = 'TEST_LEGACY_SECURITY_SALT';

        // Set legacy CakePHP security salt for this test.
        config(['legacy_auth.security_salt' => $salt]);

        // Generate legacy CakePHP SHA-1 password hash.
        $legacyHash = sha1($salt.md5($plainPassword));

        $userId = DB::table('users')->insertGetId([
            'username' => 'legacyuser',
            'email' => 'legacyuser@example.com',
            'password' => $legacyHash,
            'f_name' => 'Legacy',
            'l_name' => 'User',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        // Generate RSA key pair.
        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        $encryptedPassword = '';

        $this->assertTrue(
            openssl_public_encrypt(
                $plainPassword,
                $encryptedPassword,
                $keys['public_key'],
                OPENSSL_PKCS1_PADDING
            )
        );

        $encryptedPassword = base64_encode($encryptedPassword);

        // CAPTCHA verification.
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('ABC234', \Mockery::type('string'))
                ->andReturn(true);
        });

        // Login using legacy password.
        // $response = $this->withSession([
        //     'login_private_key' => $keys['private_key'],
        // ])->post(route('login.authenticate'), [
        //     'username' => 'legacyuser',
        //     'password' => $encryptedPassword,
        //     'captcha' => 'ABC234',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            'login_private_keys' => [
                $keyId => [
                    'private_key' => $keys['private_key'],
                    'expires_at' => time() + 300,
                ],
            ],
        ])->post(route('login.authenticate'), [
            'username' => 'legacyuser',
            'password' => $encryptedPassword,
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        $response->assertRedirect(route('dashboard'));

        // Verify authentication.
        $user = User::findOrFail($userId);

        $this->assertAuthenticatedAs($user);

        // Verify legacy SHA-1 hash has been replaced.
        $this->assertNotSame($legacyHash, $user->password);

        // Verify new password hash is Argon2id.
        $this->assertSame(
            PASSWORD_ARGON2ID,
            password_get_info($user->password)['algo']
        );

        // Verify new hash still matches original password.
        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                $plainPassword,
                $user->password
            )
        );

        // Verify successful login log.
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $userId,
            'username' => 'legacyuser',
            'status' => 'Successful',
        ]);
    }

    public function test_login_rejects_invalid_rsa_encrypted_password(): void
    {
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('ABC234', \Mockery::type('string'))
                ->andReturn(true);
        });

        // Generate a valid RSA key pair, but submit malformed ciphertext.
        $rsa = app(RsaEncryptionService::class);
        $keys = $rsa->generateKeyPair();

        // $response = $this->withSession([
        //     'login_private_key' => $keys['private_key'],
        // ])->post(route('login.authenticate'), [
        //     'username' => 'malformeduser',
        //     'password' => base64_encode('invalid-ciphertext'),
        //     'captcha' => 'ABC234',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->withSession([
            'login_private_keys' => [
                $keyId => [
                    'private_key' => $keys['private_key'],
                    'expires_at' => time() + 300,
                ],
            ],
        ])->post(route('login.authenticate'), [
            'username' => 'malformeduser',
            'password' => base64_encode('invalid-ciphertext'),
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('username');

        $this->assertGuest();

        $this->assertDatabaseHas('login_logs', [
            'user_id' => null,
            'username' => 'malformeduser',
            'status' => 'Failed-Wrong Credentials',
            'login_at' => null,
        ]);

        $this->assertDatabaseCount('login_logs', 1);
    }

    public function test_login_rejects_missing_rsa_private_key_from_session(): void
    {
        $this->mock(CaptchaService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('ABC234', \Mockery::type('string'))
                ->andReturn(true);
        });

        // Submit login without login_private_key in session.
        // $response = $this->post(route('login.authenticate'), [
        //     'username' => 'missingkeyuser',
        //     'password' => base64_encode('some-encrypted-value'),
        //     'captcha' => 'ABC234',
        // ]);

        $keyId = (string) Str::uuid();

        $response = $this->post(route('login.authenticate'), [
            'username' => 'missingkeyuser',
            'password' => base64_encode('some-encrypted-value'),
            'captcha' => 'ABC234',
            'key_id' => $keyId,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('password');

        $this->assertGuest();

        // Controller should reject before creating login audit entry.
        $this->assertDatabaseCount('login_logs', 0);
    }

    // public function test_login_captcha_is_rejected_after_expiry(): void
    // {
    //     $this->withSession([
    //         'login_captcha_hash' => hash('sha256', 'ABC234'),
    //         'login_captcha_expiry' => time() - 1,
    //     ]);

    //     $captcha = app(CaptchaService::class);

    //     $this->assertFalse($captcha->verify('ABC234'));

    //     // Expired CAPTCHA must be consumed.
    //     $this->assertNull(session('login_captcha_hash'));
    //     $this->assertNull(session('login_captcha_expiry'));
    // }

    public function test_login_captcha_is_rejected_after_expiry(): void
    {
        $keyId = (string) Str::uuid();

        $this->withSession([
            'login_captchas' => [
                $keyId => [
                    'hash' => hash('sha256', 'ABC234'),
                    'expires_at' => time() - 1,
                ],
            ],
        ]);

        $captcha = app(CaptchaService::class);

        $this->assertFalse($captcha->verify('ABC234', $keyId));

        // Expired CAPTCHA must be consumed.
        $this->assertSame([], session('login_captchas', []));
    }

    // public function test_login_captcha_cannot_be_reused(): void
    // {
    //     $this->withSession([
    //         'login_captcha_hash' => hash('sha256', 'ABC234'),
    //         'login_captcha_expiry' => time() + 300,
    //     ]);

    //     $captcha = app(CaptchaService::class);

    //     // First verification should succeed.
    //     $this->assertTrue($captcha->verify('ABC234'));

    //     // Second verification must fail.
    //     $this->assertFalse($captcha->verify('ABC234'));

    //     // CAPTCHA session values must be consumed.
    //     $this->assertNull(session('login_captcha_hash'));
    //     $this->assertNull(session('login_captcha_expiry'));
    // }

    public function test_login_captcha_cannot_be_reused(): void
    {
        $keyId = (string) Str::uuid();

        $this->withSession([
            'login_captchas' => [
                $keyId => [
                    'hash' => hash('sha256', 'ABC234'),
                    'expires_at' => time() + 300,
                ],
            ],
        ]);

        $captcha = app(CaptchaService::class);

        // First verification should succeed.
        $this->assertTrue($captcha->verify('ABC234', $keyId));

        // Second verification must fail.
        $this->assertFalse($captcha->verify('ABC234', $keyId));

        // CAPTCHA session values must be consumed.
        $this->assertSame([], session('login_captchas', []));
    }

    public function test_user_can_logout_when_login_log_session_id_is_missing(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'logoutwithoutlog',
            'email' => 'logoutwithoutlog@example.com',
            'password' => app(PasswordHashService::class)->hash('Oap@Secure2026'),
            'f_name' => 'Logout',
            'l_name' => 'Without Log',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $user = User::findOrFail($userId);

        $response = $this->actingAs($user)
            ->post(route('logout'));

        $response->assertRedirect(route('login'));

        $response->assertSessionHas(
            'success',
            'You have been logged out successfully.'
        );

        $this->assertGuest();

        // No login log should be created or modified.
        $this->assertDatabaseCount('login_logs', 0);
    }

    public function test_forgot_password_sends_reset_email_and_stores_hashed_token(): void
    {
        Mail::fake();

        $userId = DB::table('users')->insertGetId([
            'username' => 'resetuser',
            'email' => 'resetuser@example.com',
            'password' => app(PasswordHashService::class)->hash('Old@Password123'),
            'f_name' => 'Reset',
            'l_name' => 'User',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'resetuser@example.com',
        ]);

        $response->assertSessionHas('status');

        $resetUrl = null;

        Mail::assertSent(PasswordResetMail::class, function ($mail) use (&$resetUrl) {
            $resetUrl = $mail->resetUrl;

            return true;
        });

        $this->assertNotNull($resetUrl);

        parse_str(parse_url($resetUrl, PHP_URL_QUERY), $query);

        $plainToken = basename(parse_url($resetUrl, PHP_URL_PATH));

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'resetuser@example.com',
        ]);

        $storedToken = DB::table('password_reset_tokens')
            ->where('email', 'resetuser@example.com')
            ->value('token');

        $this->assertNotEmpty($storedToken);
        $this->assertNotSame($plainToken, $storedToken);
        $this->assertSame('resetuser@example.com', $query['email'] ?? null);
    }

    public function test_valid_reset_token_resets_password_and_cannot_be_reused(): void
    {
        $oldPassword = 'Old@Password123';
        $newPassword = 'New@Password456';

        $userId = DB::table('users')->insertGetId([
            'username' => 'resetvaliduser',
            'email' => 'resetvalid@example.com',
            'password' => app(PasswordHashService::class)->hash($oldPassword),
            'f_name' => 'Reset',
            'l_name' => 'Valid',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $plainToken = 'test-reset-token-123456789';

        DB::table('password_reset_tokens')->insert([
            'email' => 'resetvalid@example.com',
            'token' => app('hash')->make($plainToken),
            'created_at' => now(),
        ]);

        // Simulate an existing authenticated session.
        DB::table('sessions')->insert([
            'id' => 'old-session-reset-test',
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Browser',
            'payload' => 'test-session-payload',
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->post(route('password.reset.store'), [
            'token' => $plainToken,
            'email' => 'resetvalid@example.com',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect(route('login'));

        $user = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify($newPassword, $user->password)
        );

        $this->assertFalse((bool) $user->force_password_change);
        $this->assertSame('Changed', $user->password_status);
        $this->assertNotNull($user->password_reset_on);

        $this->assertDatabaseHas('users_password_histories', [
            'user_id' => $userId,
        ]);

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'resetvalid@example.com',
        ]);

        // Previous authenticated session must be revoked.
        $this->assertDatabaseMissing('sessions', [
            'id' => 'old-session-reset-test',
        ]);

        // Same token must not work again.
        $reuseResponse = $this->post(route('password.reset.store'), [
            'token' => $plainToken,
            'email' => 'resetvalid@example.com',
            'password' => 'Another@789',
            'password_confirmation' => 'Another@789',
        ]);

        $reuseResponse->assertSessionHasErrors('email');
    }

    public function test_password_reset_rejects_previous_password_reuse(): void
    {
        $oldPassword = 'Old@Password123';

        $userId = DB::table('users')->insertGetId([
            'username' => 'historyresetuser',
            'email' => 'historyreset@example.com',
            'password' => app(PasswordHashService::class)->hash($oldPassword),
            'f_name' => 'History',
            'l_name' => 'Reset',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        DB::table('users_password_histories')->insert([
            'user_id' => $userId,
            'password' => app(PasswordHashService::class)->hash($oldPassword),
            'created_on' => now(),
        ]);

        $plainToken = 'history-reset-token-123456';

        DB::table('password_reset_tokens')->insert([
            'email' => 'historyreset@example.com',
            'token' => app('hash')->make($plainToken),
            'created_at' => now(),
        ]);

        $response = $this->post(route('password.reset.store'), [
            'token' => $plainToken,
            'email' => 'historyreset@example.com',
            'password' => $oldPassword,
            'password_confirmation' => $oldPassword,
        ]);

        $response->assertSessionHasErrors('password');

        $user = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify($oldPassword, $user->password)
        );

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'historyreset@example.com',
        ]);
    }

    public function test_forgot_password_does_not_reveal_unknown_email(): void
    {
        Mail::fake();

        $response = $this->post(route('password.email'), [
            'email' => 'unknown@example.com',
        ]);

        $response->assertSessionHas(
            'status',
            'If an account exists with this email address, a password reset link will be sent.'
        );

        Mail::assertNothingSent();

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'unknown@example.com',
        ]);
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'expiredresetuser',
            'email' => 'expiredreset@example.com',
            'password' => app(PasswordHashService::class)->hash('Old@Password123'),
            'f_name' => 'Expired',
            'l_name' => 'Reset',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        $plainToken = 'expired-reset-token-123456';

        DB::table('password_reset_tokens')->insert([
            'email' => 'expiredreset@example.com',
            'token' => app('hash')->make($plainToken),
            'created_at' => now()->subMinutes(61),
        ]);

        $response = $this->post(route('password.reset.store'), [
            'token' => $plainToken,
            'email' => 'expiredreset@example.com',
            'password' => 'New@Password456',
            'password_confirmation' => 'New@Password456',
        ]);

        $response->assertSessionHasErrors('email');

        $user = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                'Old@Password123',
                $user->password
            )
        );
    }

    public function test_invalid_password_reset_token_is_rejected(): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'invalidresetuser',
            'email' => 'invalidreset@example.com',
            'password' => app(PasswordHashService::class)->hash('Old@Password123'),
            'f_name' => 'Invalid',
            'l_name' => 'Reset',
            'profilepic' => 'default.png',
            'mobile_number' => '9876543210',
            'organization_id' => 1,
            'group_id' => 6,
            'status' => 'Active',
            'password_status' => 'Changed',
            'force_password_change' => false,
            'created_on' => now(),
            'modified_on' => now(),
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => 'invalidreset@example.com',
            'token' => app('hash')->make('correct-token-123456'),
            'created_at' => now(),
        ]);

        $response = $this->post(route('password.reset.store'), [
            'token' => 'wrong-token-123456',
            'email' => 'invalidreset@example.com',
            'password' => 'New@Password456',
            'password_confirmation' => 'New@Password456',
        ]);

        $response->assertSessionHasErrors('email');

        $user = User::findOrFail($userId);

        $this->assertTrue(
            app(PasswordHashService::class)->verify(
                'Old@Password123',
                $user->password
            )
        );
    }

    public function test_login_rejects_sql_injection_username_payload(): void
    {
        $payloads = [
            "' OR '1'='1",
            "admin'--",
            "' UNION SELECT NULL--",
        ];

        foreach ($payloads as $index => $username) {

            $keyId = (string) Str::uuid();

            $rsa = app(RsaEncryptionService::class);
            $keys = $rsa->generateKeyPair();

            $this->mock(CaptchaService::class, function ($mock) {
                $mock->shouldReceive('verify')
                    ->once()
                    ->with('ABC234', \Mockery::type('string'))
                    ->andReturn(true);
            });

            $response = $this->withSession([
                'login_private_keys' => [
                    $keyId => [
                        'private_key' => $keys['private_key'],
                        'expires_at' => time() + 300,
                    ],
                ],
            ])->post(route('login.authenticate'), [
                'username' => $username,
                'password' => base64_encode('invalid-ciphertext'),
                'captcha' => 'ABC234',
                'key_id' => $keyId,
            ]);

            $response->assertRedirect();
            $response->assertSessionHasErrors('username');

            $this->assertGuest();
        }

        $this->assertDatabaseCount('login_logs', count($payloads));

        $this->assertDatabaseMissing('users', [
            'username' => "' OR '1'='1",
        ]);
    }

    public function test_registration_rejects_sql_injection_username_payload(): void
    {
        $payloads = [
            "admin'--",
            'user;DROP',
            'abc OR 1=1',
        ];

        foreach ($payloads as $username) {
            $response = $this->post(route('register.store'), [
                'u_name_title' => 'Mr.',
                'f_name' => 'Test',
                'm_name' => '',
                'l_name' => 'User',
                'username' => $username,
                'email' => 'test@example.com',
                'mobile_number' => '9876543210',
                'organization_id' => 1,
                'other_orgn_name' => '',
                'uf_f_name' => 'Father',
                'uf_m_name' => '',
                'uf_l_name' => 'Test',
                'um_f_name' => 'Mother',
                'um_m_name' => '',
                'um_l_name' => 'Test',
                'gender' => 'Male',
                'community' => 'General',
                'd_o_b' => '01-01-1990',
                's_o_b' => 1,
                'p_o_b' => 'Delhi',
                'nationality_id' => 1,
                'captcha' => 'ABC234',
            ]);

            $response->assertSessionHasErrors('username');
        }

        $this->assertDatabaseCount('users', 0);
    }
}
