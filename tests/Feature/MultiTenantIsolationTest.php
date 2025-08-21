<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Company $acme;
    protected Company $beta;

    protected string $tokenAcme;
    protected string $tokenBeta;

    protected int $taskAcmeId;
    protected int $taskBetaId;

    protected function setUp(): void
    {
        parent::setUp();

        // Evita envio real de e-mails disparados pelos Mailables
        Mail::fake();

        // Tenants
        $this->acme = Company::create(['name' => 'Acme Ltda', 'slug' => 'acme']);
        $this->beta = Company::create(['name' => 'Beta S/A', 'slug' => 'beta']);

        // Usuários
        $alice = User::create([
            'name'       => 'Alice',
            'email'      => 'alice@acme.test',
            'password'   => Hash::make('secret123'),
            'company_id' => $this->acme->id,
        ]);

        $bob = User::create([
            'name'       => 'Bob',
            'email'      => 'bob@beta.test',
            'password'   => Hash::make('secret123'),
            'company_id' => $this->beta->id,
        ]);

        // Tokens via endpoint JWT
        $this->tokenAcme = $this->loginAndGetToken($alice->email, 'secret123');
        $this->tokenBeta = $this->loginAndGetToken($bob->email, 'secret123');

        // Cria uma task por tenant via API (pega o hook creating e o TenantScope)
        $this->taskAcmeId = $this->createTask($this->tokenAcme, 'T1-ACME');
        $this->taskBetaId = $this->createTask($this->tokenBeta, 'T1-BETA');
    }

    /** @test */
    public function lista_e_filtros_sao_isolados_por_empresa()
    {
        // ACME não vê tasks da BETA
        $this->getJson('/api/tasks', $this->authHeaders($this->tokenAcme))
            ->assertOk()
            ->assertJsonFragment(['title' => 'T1-ACME'])
            ->assertJsonMissing(['title' => 'T1-BETA']);

        // BETA não vê tasks da ACME
        $this->getJson('/api/tasks', $this->authHeaders($this->tokenBeta))
            ->assertOk()
            ->assertJsonFragment(['title' => 'T1-BETA'])
            ->assertJsonMissing(['title' => 'T1-ACME']);
    }

    /** @test */
    public function acesso_cruzado_em_ids_de_outra_empresa_retorna_404()
    {
        // ACME tentando acessar task da BETA
        $this->getJson("/api/tasks/{$this->taskBetaId}", $this->authHeaders($this->tokenAcme))
            ->assertStatus(404);

        $this->putJson("/api/tasks/{$this->taskBetaId}", ['title' => 'H4ck'], $this->authHeaders($this->tokenAcme))
            ->assertStatus(404);

        $this->deleteJson("/api/tasks/{$this->taskBetaId}", [], $this->authHeaders($this->tokenAcme))
            ->assertStatus(404);

        // BETA tentando acessar task da ACME
        $this->getJson("/api/tasks/{$this->taskAcmeId}", $this->authHeaders($this->tokenBeta))
            ->assertStatus(404);
    }

    /** @test */
    public function nao_da_pra_forcar_company_id_no_create_o_model_sobrescreve_pelo_tenant_do_token()
    {
        // Tentar injetar company_id incorreto na criação
        $res = $this->postJson('/api/tasks', [
            'title'       => 'Tentativa de hack',
            'company_id'  => 999, // deve ser ignorado pelo creating()
            'priority'    => 'high',
        ], $this->authHeaders($this->tokenAcme));

        // Aceita 201 (ideal) ou 200 (se o controller ainda estiver assim)
        $status = $res->getStatusCode();
        $this->assertTrue(in_array($status, [200, 201]), "Esperado 200 ou 201, recebido {$status}");

        // Confere que a task ficou na empresa da ACME
        $this->assertEquals($this->acme->id, (int) $res->json('data.company.id'));
    }

    // ----------------- Helpers -----------------

    protected function loginAndGetToken(string $email, string $password): string
    {
        $res = $this->postJson('/api/auth/login', compact('email', 'password'));
        $res->assertOk()->assertJsonStructure(['access_token']);
        $token = (string) $res->json('access_token');
        $this->assertNotEmpty($token, 'Token JWT não retornado pelo login.');
        return $token;
    }

    protected function createTask(string $token, string $title): int
    {
        $res = $this->postJson('/api/tasks', ['title' => $title, 'priority' => 'medium'], $this->authHeaders($token));
        $status = $res->getStatusCode();
        $this->assertTrue(in_array($status, [200, 201]), "Esperado 200 ou 201 na criação, recebido {$status}");
        $id = (int) $res->json('data.id');
        $this->assertGreaterThan(0, $id, 'ID da task inválido.');
        return $id;
    }

    protected function authHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer ' . $token];
    }
}
