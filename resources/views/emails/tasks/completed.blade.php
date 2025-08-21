@component('mail::message')
# Tarefa concluída

**Título:** {{ $task->title }}

Status alterado para **DONE** em {{ now()->format('d/m/Y H:i') }}.

@component('mail::button', ['url' => config('app.url')])
Ver tarefa
@endcomponent

Obrigado,<br>
{{ config('app.name') }}
@endcomponent
