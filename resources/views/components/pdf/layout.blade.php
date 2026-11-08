@props(['title', 'subtitle' => null, 'student' => null])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 90px 36px 56px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #1f2937; font-size: 10px; line-height: 1.45; }
        header { position: fixed; top: -66px; left: 0; right: 0; border-bottom: 2px solid #b51f3a; padding-bottom: 6px; }
        header .brand { color: #b51f3a; font-size: 9px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        header .title { font-size: 15px; font-weight: bold; margin-top: 2px; }
        header .subtitle { color: #6b7280; font-size: 9px; }
        footer { position: fixed; bottom: -30px; left: 0; right: 0; border-top: 1px solid #e5e7eb; padding-top: 4px; color: #6b7280; font-size: 8px; }
        h2 { color: #b51f3a; font-size: 11px; margin: 16px 0 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f9fafb; color: #374151; font-size: 9px; font-weight: bold; }
        .data th { width: 38%; }
        .identity td { border: none; padding: 2px 8px 2px 0; }
        .identity .label { color: #6b7280; width: 1%; white-space: nowrap; }
        .muted { color: #9ca3af; }
        .empty { border: 1px dashed #d1d5db; color: #6b7280; padding: 14px; text-align: center; }
        .badge { border-radius: 8px; font-size: 8px; font-weight: bold; padding: 1px 6px; }
        .badge-present { background: #dcfce7; color: #166534; }
        .badge-absent { background: #fee2e2; color: #991b1b; }
        .badge-justified { background: #fef3c7; color: #92400e; }
        .summary td { border: 1px solid #e5e7eb; text-align: center; width: 25%; }
        .summary .value { font-size: 16px; font-weight: bold; }
        .avoid-break, tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <header>
        <div class="brand">{{ config('app.name') }}</div>
        <div class="title">{{ $title }}</div>
        @if ($subtitle)
            <div class="subtitle">{{ $subtitle }}</div>
        @endif
    </header>

    <footer>
        Gerado em {{ now()->format('d/m/Y H:i') }} por {{ auth()->user()?->name }}. Documento com dados pessoais de saúde (LGPD): manuseie com sigilo.
    </footer>

    @if ($student)
        <table class="identity">
            <tr>
                <td class="label">Aluno</td><td><strong>{{ $student->name }}</strong></td>
                <td class="label">CPF</td><td>{{ $student->document_number }}</td>
            </tr>
            <tr>
                <td class="label">Nascimento</td><td>{{ $student->date_birth?->format('d/m/Y') }} ({{ $student->date_birth?->age }} anos)</td>
                <td class="label">Telefone</td><td>{{ $student->phone }}</td>
            </tr>
        </table>
    @endif

    {{ $slot }}
</body>
</html>
