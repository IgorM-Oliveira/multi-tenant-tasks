<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Task;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class BootstrapCompany extends Command
{
    protected $signature = 'app:bootstrap-company
        {--name= : Nome da empresa}
        {--slug= : Slug único da empresa (padrão: slug do nome)}
        {--user= : Nome do usuário admin}
        {--email= : E-mail do usuário admin}
        {--password= : Senha do usuário (gera aleatória se omitida)}
        {--seed-tasks : Cria algumas tarefas de exemplo}
        {--force : Reutiliza empresa existente com o mesmo slug sem perguntar}';

    protected $description = 'Cria a primeira empresa e o usuário admin para o sistema multi-tenant.';

    public function handle(): int
    {
        // 1) Coleta e valida entradas
        $name = $this->option('name') ?: $this->ask('Nome da empresa');
        $slugInput = $this->option('slug');
        $userName = $this->option('user') ?: $this->ask('Nome do usuário admin');
        $email = $this->option('email') ?: $this->ask('E-mail do usuário admin');

        $v = Validator::make(compact('name', 'email'), [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($v->fails()) {
            foreach ($v->errors()->all() as $err) $this->error($err);
            return 1;
        }

        $slug = $slugInput ?: Str::slug($name);
        $force = (bool) $this->option('force');

        // 2) Resolve empresa (cria, reutiliza ou gera slug único)
        $company = Company::where('slug', $slug)->first();

        if ($company) {
            if (!$force) {
                if (!$this->confirm("A empresa '{$company->name}' (slug '{$slug}') já existe. Deseja reutilizá-la?", true)) {
                    $newSlug = $this->generateUniqueSlug($slug);
                    $this->warn("Usando novo slug: {$newSlug}");
                    $slug = $newSlug;
                    $company = null;
                }
            } else {
                $this->info("Reutilizando empresa existente [{$company->id}] {$company->name} ({$company->slug})");
            }
        }

        if (!$company) {
            $company = Company::create(['name' => $name, 'slug' => $slug]);
            $this->info("Empresa criada [{$company->id}] {$company->name} ({$company->slug})");
        }

        // 3) Usuário admin
        if (User::where('email', $email)->exists()) {
            $this->error("Já existe um usuário com o e-mail {$email}.");
            return 1;
        }

        $password = $this->option('password') ?: $this->secret('Senha do usuário (deixe em branco para gerar)');
        $generated = false;
        if (!$password) {
            $password = Str::random(12);
            $generated = true;
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'name'       => $userName,
                'email'      => $email,
                'password'   => Hash::make($password),
                'company_id' => $company->id,
            ]);

            // 4) (Opcional) Semear tarefas de exemplo
            if ($this->option('seed-tasks')) {
                Model::withoutEvents(function () use ($company, $user) {
                    Task::create([
                        'company_id' => $company->id,
                        'user_id'    => $user->id,
                        'title'      => 'Configurar ambiente',
                        'description' => 'Subir containers, configurar .env e Mailhog',
                        'status'     => 'pending',
                        'priority'   => 'high',
                        'due_date'   => now()->addDays(2),
                    ]);
                    Task::create([
                        'company_id' => $company->id,
                        'user_id'    => $user->id,
                        'title'      => 'Criar usuário do time',
                        'description' => 'Adicionar colegas e definir prioridades',
                        'status'     => 'in_progress',
                        'priority'   => 'medium',
                        'due_date'   => now()->addDays(5),
                    ]);
                    Task::create([
                        'company_id' => $company->id,
                        'user_id'    => $user->id,
                        'title'      => 'Fechar onboarding',
                        'description' => 'Checklist final de onboarding',
                        'status'     => 'pending',
                        'priority'   => 'low',
                        'due_date'   => now()->addWeek(),
                    ]);
                });
            }

            DB::commit();

            // 5) Saída amigável
            $this->line('');
            $this->info('Bootstrap concluído com sucesso!');
            $this->table(
                ['Empresa', 'Slug', 'Usuário', 'E-mail'],
                [[$company->name, $company->slug, $user->name, $user->email]]
            );
            if ($generated) {
                $this->warn("Senha gerada: {$password}");
            }
            $this->line('Use estas credenciais no endpoint /api/auth/login para obter o JWT.');

            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Falha ao criar registros: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Gera um slug único com sufixos "-1", "-2", ...
     */
    protected function generateUniqueSlug(string $base): string
    {
        $base = Str::slug($base);
        $slug = $base;
        $i = 1;
        while (Company::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
