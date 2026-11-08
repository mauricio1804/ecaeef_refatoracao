<x-pdf.layout :title="$questionnaire->name" subtitle="Avaliações do aluno" :student="$sheet->student">
    @isset($sections)
        @foreach ($sections as $section)
            <h2>{{ $section['title'] }}</h2>

            <table class="data">
                @foreach ($section['rows'] as [$label, $value])
                    <tr>
                        <th>{{ $label }}</th>
                        <td>
                            @if ($value === null || $value === '')
                                <span class="muted">Não informado</span>
                            @else
                                {!! nl2br(e($value)) !!}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endisset

    @isset($table)
        <h2>Registros</h2>

        @if ($table['rows']->isEmpty())
            <div class="empty">Nenhum registro cadastrado.</div>
        @else
            <table>
                <thead>
                    <tr>
                        @foreach ($table['headers'] as $header)
                            <th>{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($table['rows'] as $row)
                        <tr class="avoid-break">
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endisset
</x-pdf.layout>
