<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Contracts\Encryption\DecryptException;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();

            if (!Schema::hasColumn('users', 'mobile_number')) {
                $table->string('mobile_number', 11)->nullable();
            }
            if (!Schema::hasColumn('users', 'email_lookup')) {
                $table->char('email_lookup', 64)->nullable();
            }
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false);
            }
        });

        $key = (string) config('app.key');
        $emailHashes = [];

        DB::table('users')->select('id', 'email')->orderBy('id')->chunkById(200, function ($users) use ($key, &$emailHashes) {
            foreach ($users as $user) {
                if (!$user->email) {
                    continue;
                }

                try {
                    $email = Crypt::decryptString($user->email);
                } catch (DecryptException $exception) {
                    $email = $user->email;
                }

                $normalized = mb_strtolower(trim($email));
                $lookup = hash_hmac('sha256', $normalized, $key);
                if (isset($emailHashes[$lookup])) {
                    throw new RuntimeException("Duplicate user email addresses exist for user IDs {$emailHashes[$lookup]} and {$user->id}; resolve them before running this migration.");
                }

                $emailHashes[$lookup] = $user->id;
                DB::table('users')->where('id', $user->id)->update(['email_lookup' => $lookup]);
            }
        });

        if (!Schema::hasIndex('users', 'users_email_lookup_unique', 'unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email_lookup', 'users_email_lookup_unique');
            });
        }

        if (!Schema::hasIndex('users', 'users_mobile_number_unique', 'unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('mobile_number', 'users_mobile_number_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'email')) {
            DB::table('users')->whereNull('email')->orderBy('id')->chunkById(200, function ($users) {
                foreach ($users as $user) {
                    DB::table('users')->where('id', $user->id)->update([
                        'email' => 'mobile-' . $user->id . '@login.invalid',
                    ]);
                }
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasIndex('users', 'users_email_lookup_unique', 'unique')) {
                $table->dropUnique('users_email_lookup_unique');
            }
            if (Schema::hasIndex('users', 'users_mobile_number_unique', 'unique')) {
                $table->dropUnique('users_mobile_number_unique');
            }
            if (Schema::hasColumn('users', 'mobile_number')) {
                $table->dropColumn('mobile_number');
            }
            if (Schema::hasColumn('users', 'email_lookup')) {
                $table->dropColumn('email_lookup');
            }
            if (Schema::hasColumn('users', 'must_change_password')) {
                $table->dropColumn('must_change_password');
            }
            $table->string('email')->nullable(false)->change();
        });
    }
};
