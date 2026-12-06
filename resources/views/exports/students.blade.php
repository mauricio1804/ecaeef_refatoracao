<x-pdf.layout title="Cadastro de alunos" :subtitle="$students->count().' aluno(s)'.($search !== '' ? ' · Filtro: '.$search : '')">
    @forelse ($students as $student)
        <div class="avoid-break">
            <h2>{{ $student->name }}</h2>

            <table>
                <tr>
                    <th>CPF</th><td>{{ $student->document_number }}</td>
                    <th>Nascimento</th><td>{{ $student->date_birth?->format('d/m/Y') }} ({{ $student->date_birth?->age }} anos)</td>
                </tr>
                <tr>
                    <th>E-mail</th><td>{{ $student->email }}</td>
                    <th>Telefone</th><td>{{ $student->phone }}</td>
                </tr>
                <tr>
                    <th>Gênero</th><td>{{ $student->gender?->name }}</td>
                    <th>Estado civil</th><td>{{ $student->maritalStatus?->name }}</td>
                </tr>
                <tr>
                    <th>Ocupação</th><td>{{ $student->occupation }}{{ $student->isRetired() ? ' (aposentado(a))' : '' }}</td>
                    <th>Escolaridade</th><td>{{ $student->educationLevel?->name }}</td>
                </tr>
                <tr>
                    <th>Renda mensal</th><td>{{ $student->incomeRange?->name }}</td>
                    <th>Situação</th><td>{{ $student->is_active ? 'Ativo' : 'Inativo' }}</td>
                </tr>
                <tr>
                    <th>Endereço</th>
                    <td colspan="3">
                        {{ collect([
                            trim($student->street.' '.$student->number),
                            $student->complement,
                            $student->neighborhood,
                            $student->city,
                            $student->zip_code ? 'CEP '.$student->zip_code : null,
                        ])->filter()->implode(' · ') ?: 'Não informado' }}
                    </td>
                </tr>
                <tr>
                    <th>Contato de emergência</th>
                    <td colspan="3">
                        {{ collect([
                            $student->emergency_contact_name,
                            $student->emergency_contact_kinship,
                            $student->emergency_contact_phone,
                        ])->filter()->implode(' · ') ?: 'Não informado' }}
                    </td>
                </tr>
                <tr>
                    <th>Professor responsável</th><td colspan="3">{{ $student->assignedSheet?->user?->name ?? 'Não atribuído' }}</td>
                </tr>
            </table>
        </div>
    @empty
        <div class="empty">Nenhum aluno encontrado.</div>
    @endforelse
</x-pdf.layout>
