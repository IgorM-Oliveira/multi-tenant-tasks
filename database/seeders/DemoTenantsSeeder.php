<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoTenantsSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Seeding tenants de demonstração: ACME e BETA');

        // ACME
        $acme = Company::firstOrCreate(
            ['slug' => 'acme'],
            ['name' => 'Acme Ltda']
        );

        $adminAcme = $this->firstOrCreateUser([
            'name'       => 'Alice Admin (ACME)',
            'email'      => 'alice@acme.test',
            'company_id' => $acme->id,
        ]);

        $this->firstOrCreateUser([
            'name'       => 'Ana (ACME)',
            'email'      => 'ana@acme.test',
            'company_id' => $acme->id,
        ]);
        $this->firstOrCreateUser([
            'name'       => 'Andre (ACME)',
            'email'      => 'andre@acme.test',
            'company_id' => $acme->id,
        ]);

        $this->seedTasksForCompany($acme->id, $adminAcme->id, 8);

        // BETA
        $beta = Company::firstOrCreate(
            ['slug' => 'beta'],
            ['name' => 'Beta S/A']
        );

        $adminBeta = $this->firstOrCreateUser([
            'name'       => 'Bob Admin (BETA)',
            'email'      => 'bob@beta.test',
            'company_id' => $beta->id,
        ]);

        $this->firstOrCreateUser([
            'name'       => 'Bianca (BETA)',
            'email'      => 'bianca@beta.test',
            'company_id' => $beta->id,
        ]);
        $this->firstOrCreateUser([
            'name'       => 'Bruno (BETA)',
            'email'      => 'bruno@beta.test',
            'company_id' => $beta->id,
        ]);

        $this->seedTasksForCompany($beta->id, $adminBeta->id, 8);

        $this->command->info('DemoTenantsSeeder concluído.');
    }

    protected function firstOrCreateUser(array $data): User
    {
        /** @var User $user */
        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'name'       => $data['name'],
                'company_id' => $data['company_id'],
                'password'   => Hash::make('secret123'),
            ]
        );
        return $user;
    }

    protected function seedTasksForCompany(int $companyId, int $creatorUserId, int $count = 10): void
    {
        $titles = [
            'Configurar ambiente',
            'Reunião de kick-off',
            'Criar endpoints de Tasks',
            'Implementar filtro e paginação',
            'Ajustar envio de e-mails',
            'Revisar PR de frontend',
            'Escrever testes de API',
            'Preparar exportação (Excel)',
            'Refatorar controller',
            'Revisar logs de erro',
            'Planejar sprint',
        ];

        $statuses = ['pending', 'in_progress', 'done'];
        $priorities = ['low', 'medium', 'high'];

        Model::withoutEvents(function () use ($count, $companyId, $creatorUserId, $titles, $statuses, $priorities) {
            for ($i = 0; $i < $count; $i++) {
                Task::withoutGlobalScopes()->create([
                    'company_id' => $companyId,
                    'user_id'    => $creatorUserId,
                    'title'      => $titles[array_rand($titles)],
                    'description' => 'Tarefa criada via seeder de demonstração.',
                    'status'     => $statuses[array_rand($statuses)],
                    'priority'   => $priorities[array_rand($priorities)],
                    'due_date'   => now()->addDays(rand(0, 14))->setTime(rand(8, 18), [0, 30][rand(0, 1)], 0),
                ]);
            }
        });
    }
}
