<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class SampleRandomTenantsSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('pt_BR');

        $tenants = (int) (env('SEED_TENANTS', 3));
        $this->command->info("Gerando {$tenants} tenants aleatórios...");

        for ($t = 0; $t < $tenants; $t++) {
            $name = $faker->unique()->company;
            $slug = Str::slug($name);

            $company = Company::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );

            // 3 usuários por tenant
            $users = [];
            for ($u = 0; $u < 3; $u++) {
                $user = User::firstOrCreate(
                    ['email' => $faker->unique()->safeEmail],
                    [
                        'name'       => $faker->name,
                        'company_id' => $company->id,
                        'password'   => Hash::make('secret123'),
                    ]
                );
                $users[] = $user;
            }

            $creatorId = $users[0]->id;

            // 6–10 tarefas por tenant
            $tasksCount = rand(6, 10);
            Model::withoutEvents(function () use ($tasksCount, $company, $creatorId, $faker) {
                for ($i = 0; $i < $tasksCount; $i++) {
                    Task::withoutGlobalScopes()->create([
                        'company_id' => $company->id,
                        'user_id'    => $creatorId,
                        'title'      => ucfirst($faker->words(rand(2, 5), true)),
                        'description' => $faker->sentence(),
                        'status'     => $faker->randomElement(['pending', 'in_progress', 'done']),
                        'priority'   => $faker->randomElement(['low', 'medium', 'high']),
                        'due_date'   => now()->addDays(rand(0, 20))->setTime(rand(8, 18), [0, 30][rand(0, 1)], 0),
                    ]);
                }
            });

            $this->command->line(" - Tenant '{$company->name}' ({$company->slug}) ok");
        }

        $this->command->info('SampleRandomTenantsSeeder concluído.');
    }
}
