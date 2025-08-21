@component('mail::message')
# Nova tarefa criada

**Título:** {{ $task->title }}

@isset($task->due_date)
**Prazo:** {{ \Illuminate\Support\Carbon::parse($task->due_date)->format('d/m/Y H:i') }}
@endisset

**Prioridade:** {{ strtoupper($task->priority) }}

@component('mail::button', ['url' => config('app.url')])
Abrir o sistema
@endcomponent

Obrigado,<br>
{{ config('app.name') }}
@endcomponent
