<?php

use Database\Seeders\OrganizationSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('address')->nullable();
            $table->json('phones')->nullable();
            $table->json('emails')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        DB::table('organizations')->orderBy('id')->each(function (object $organization): void {
            $address = $this->clean($organization->address);
            $phone = $this->clean($organization->phone);
            $email = $this->clean($organization->email);

            if ($address === null && $phone === null && $email === null) {
                return;
            }

            DB::table('organization_locations')->insert([
                'organization_id' => $organization->id,
                'address' => $address,
                'phones' => json_encode($phone === null ? [] : [$phone]),
                'emails' => json_encode($email === null ? [] : [$email]),
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'email', 'address']);
        });

        if (DB::table('organizations')->doesntExist()) {
            (new OrganizationSeeder)->run();
        }
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
        });

        DB::table('organization_locations')
            ->orderBy('organization_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->unique('organization_id')
            ->each(function (object $location): void {
                DB::table('organizations')->where('id', $location->organization_id)->update([
                    'address' => $location->address,
                    'phone' => json_decode((string) $location->phones, true)[0] ?? null,
                    'email' => json_decode((string) $location->emails, true)[0] ?? null,
                ]);
            });

        Schema::dropIfExists('organization_locations');
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
};
