<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Export assíncrono:
 * - POST /api/tasks/export  -> retorna { export_id, status }
 * - GET  /api/tasks/exports/{export_id} -> 202 enquanto processa, ou faz o download do arquivo quando pronto
 *
 * O Job responsável pela geração deve salvar o arquivo em:
 * storage/app/private/exports/company_{companyId}/tasks_{exportId}.xlsx
 *
 * Exemplo de assinatura do Job (não incluído aqui):
 *   ExportTasksJob::dispatch($companyId, $exportId);
 */
class TaskExportController extends Controller
{
    /**
     * Dispara a exportação de tarefas da empresa do usuário autenticado.
     */
    public function queueExport(Request $request)
    {
        $user = $request->user();
        $companyId = $user->company_id;

        $exportId = (string) Str::uuid();
        $relativeDir = "private/exports/company_{$companyId}";
        $relativePath = "{$relativeDir}/tasks_{$exportId}.xlsx";

        // Garante diretório (útil para ambientes sem o Job rodando ainda)
        Storage::disk('local')->makeDirectory($relativeDir);

        // >>> Disparar Job (implementar ExportTasksJob separadamente) <<<
        // \App\Jobs\ExportTasksJob::dispatch($companyId, $exportId);

        return response()->json([
            'export_id'   => $exportId,
            'status'      => 'queued',
            'download'    => route('tasks.exports.download', ['export' => $exportId]),
            'hint'        => 'Faça GET no endpoint de download para verificar quando o arquivo estiver pronto.',
            'path_hint'   => $relativePath, // apenas informativo (debug)
        ], 202);
    }

    /**
     * Retorna o arquivo quando pronto; caso contrário, 202 (em processamento).
     */
    public function download(Request $request, string $export)
    {
        $user = $request->user();
        $companyId = $user->company_id;

        $relativePath = "private/exports/company_{$companyId}/tasks_{$export}.xlsx";

        if (!Storage::disk('local')->exists($relativePath)) {
            return response()->json([
                'status'  => 'processing',
                'message' => 'Seu arquivo ainda está sendo gerado. Tente novamente em instantes.'
            ], 202);
        }

        $absolutePath = storage_path('app/' . $relativePath);
        $downloadName = "tasks_{$export}.xlsx";

        return response()->download(
            $absolutePath,
            $downloadName,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}
