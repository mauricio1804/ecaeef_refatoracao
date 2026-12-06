# Diagrama de classes

Este documento mostra as classes do sistema em duas visões:

1. **[Domínio](#1-domínio-models-e-relações):** os *models* (as "coisas" que o sistema guarda) e como se relacionam.
2. **[Aplicação](#2-aplicação-quem-chama-quem):** as classes que recebem as requisições, validam, aplicam as regras e montam as telas.

Os diagramas estão escritos em [Mermaid](https://mermaid.js.org/). O GitHub e o VS Code (com a extensão *Markdown Preview Mermaid Support*) desenham os blocos abaixo direto. Para gerar as versões em imagem (SVG e PNG, para relatórios e apresentações), rode `docs/diagramas/gerar.sh` ([detalhes](desenvolvimento.md#gerar-as-imagens-dos-diagramas)); os arquivos aparecem em [`diagramas/`](diagramas/).

> **Como ler as setas**
> - `A "1" --> "*" B : nome` = um A tem vários B (`hasMany`). O texto é o nome do método no model.
> - `A --> B` sem multiplicidade = A pertence a B (`belongsTo`).
> - `<|--` = herança. `..>` = usa/depende de.
> - Atributos com `+` são colunas; métodos com `()` são funções úteis do model.

---

## 1. Domínio: models e relações

Para não virar um emaranhado, o domínio foi dividido em três partes. O ponto de encontro de quase tudo é a **Ficha** (`Sheet`).

### 1.1 Pessoas, ficha e registros clínicos


```mermaid
%% arquivo: classes-ficha
classDiagram
    direction LR

    class User {
        +id
        +name
        +email
        +password
        +document_number
        +phone
        +date_birth
        +role teacher/admin
        +deactivated_at
        +isAdmin() bool
        +isActive() bool
        +scopeActive()
        +roles()$
    }

    class Student {
        +id
        +name
        +document_number - CPF
        +email
        +phone
        +date_birth
        +gender_id
        +occupation
        +retirement_status_id
        +marital_status_id
        +education_level_id
        +income_range_id - faixa de renda
        +is_active
        +endereço e contato de emergência
        +deleted_at
        +scopeSearch(termo)
        +isRetired()
        +PROFILE_RELATIONS$
    }

    class TabelaDeDominio {
        <<Gender, RetirementStatus, MaritalStatus, EducationLevel, IncomeRange>>
        +id
        +name
        +sort_order
        +options()$
        +idFor(nome)$
    }

    Student "*" --> "1" TabelaDeDominio : sexo, aposentadoria, estado civil, escolaridade, renda

    class Sheet {
        <<Ficha>>
        +id
        +student_id
        +user_id - professor responsável
    }

    class DailyRecord {
        <<Avaliação diária>>
        +pse
        +systolic_pressure
        +diastolic_pressure
        +max_heart_rate
        +resting_heart_rate
        +comment
        +PSE_MIN = 0
        +PSE_MAX = 10
    }

    class TrainingProgram {
        <<Treinamento>>
        +started_at
        +ended_at
        +comment
    }

    class TrainingProgramExercise {
        +series
        +intensity
        +repetition_number
        +time_interval - segundos
    }

    class Exercise {
        <<Catálogo>>
        +name
    }

    class MedicamentoContinuo {
        +nome_comercial
        +nome_cientifico
        +dosagem
        +posologia
        +inicio
    }

    class ConsultaMedica {
        +especialidade
        +data_aproximada
        +motivo
    }

    class ExameAdicional {
        +tipo_do_exame
        +data_exame
        +resultados_principais
    }

    User "1" --> "*" Sheet : sheets
    Student "1" --> "0..1" Sheet : assignedSheet
    Sheet --> Student : student
    Sheet --> User : user
    Sheet "1" --> "*" DailyRecord : dailyRecords
    Sheet "1" --> "*" TrainingProgram : trainingPrograms
    TrainingProgram "1" --> "*" TrainingProgramExercise : trainingProgramExercises
    TrainingProgramExercise --> Exercise : exercise
    Sheet "1" --> "*" MedicamentoContinuo : medicamentosContinuos
    Sheet "1" --> "*" ConsultaMedica : consultasMedicas
    Sheet "1" --> "*" ExameAdicional : examesAdicionais
```

### 1.2 Questionários, agenda e auditoria


```mermaid
%% arquivo: classes-questionarios-agenda
classDiagram
    direction LR

    class Sheet {
        <<Ficha>>
    }

    class Questionnaire {
        +name
    }

    class QuestionnaireQuestion {
        +questionnaire_id
        +key - identificador fixo
        +question - texto exibido
        +syncForQuestionnaire(questionnaire, perguntas)$
    }

    class QuestionnaireResponse {
        +sheet_id
        +question_id
        +response - texto
    }

    class Appointment {
        <<Regra de recorrência>>
        +sheet_id
        +start_at - 1º atendimento
        +end_at - fim da recorrência
        +weekday - 0 dom a 6 sáb
        +category
        +comment
        +occursOn(data) bool
        +statuses()$
        +attendanceStatuses()$
        +categories()$
        +weekdays()$
    }

    class AppointmentOccurrence {
        <<O que aconteceu num dia>>
        +appointment_id
        +appointment_date
        +status - 1 presente, 2 falta, 3 justificada
        +note - observação da justificativa
        +rescheduled_appointment_id
    }

    class AuditLog {
        +user_id
        +event - created, updated ou deleted
        +auditable_type
        +auditable_id
        +old_values - JSON
        +new_values - JSON
        +ip_address
        +url
        +MODEL_LABELS$
    }

    class User

    Questionnaire "1" --> "*" QuestionnaireQuestion : questions
    QuestionnaireQuestion "1" --> "*" QuestionnaireResponse : responses
    Sheet "1" --> "*" QuestionnaireResponse : questionnaireResponses
    Sheet "1" --> "*" Appointment : appointments
    Appointment "1" --> "*" AppointmentOccurrence : occurrences
    AppointmentOccurrence --> "0..1" Appointment : rescheduledAppointment (reposição)
    Appointment "0..1" <-- AppointmentOccurrence : rescheduledFrom
    AuditLog --> "0..1" User : user
    AuditLog ..> Sheet : auditable (polimórfico)
```

### 1.3 Estoque e lista de espera


```mermaid
%% arquivo: classes-estoque
classDiagram
    direction LR

    class Equipment {
        +name
        +description
        +asset_number - patrimônio
        +stock_quantity
        +available_quantity - calculado
        +scopeWithAvailability()
        +unitsInUse() int
        +unitsOnOpenLoans() int
    }

    class Loanee {
        <<Quem pegou emprestado>>
        +name
        +cpf
        +phone
    }

    class EquipmentLoan {
        +loanee_id
        +registered_by_id
        +loaned_at
        +due_at
        +returned_at
        +status : EquipmentLoanStatus
    }

    class EquipmentLoanItem {
        +loan_id
        +equipment_id
        +quantity
        +returned_quantity
        +status : EquipmentLoanItemStatus
    }

    class EquipmentClass {
        <<Turma - tabela classes>>
        +name
    }

    class ClassEquipmentAllocation {
        +class_id
        +equipment_id
        +quantity
    }

    class EquipmentLoanStatus {
        <<enumeration>>
        Open = 0
        Returned = 1
        Overdue = 2
        PartiallyReturned = 3
    }

    class EquipmentLoanItemStatus {
        <<enumeration>>
        Loaned = 0
        Returned = 1
        PartiallyReturned = 2
        Lost = 3
    }

    class WaitingList {
        <<Lista de espera>>
        +name
        +priority
        +phone
        +other_contact
        +comment
        +contacted_at
    }

    class User

    Loanee "1" --> "*" EquipmentLoan : loans
    EquipmentLoan --> User : registeredBy
    EquipmentLoan "1" --> "*" EquipmentLoanItem : items
    EquipmentLoanItem --> Equipment : equipment (inclui excluídos)
    Equipment "1" --> "*" EquipmentLoanItem : loanItems
    Equipment "1" --> "*" ClassEquipmentAllocation : classAllocations
    EquipmentClass "1" --> "*" ClassEquipmentAllocation : equipmentAllocations
    EquipmentLoan ..> EquipmentLoanStatus
    EquipmentLoanItem ..> EquipmentLoanItemStatus
```

> A `WaitingList` não se liga a nenhuma outra classe: são pessoas que **ainda não** são alunos.

---

## 2. Aplicação: quem chama quem

O sistema segue o padrão do Laravel. Uma requisição passa pela **rota**, chega a um **controller**, que pede a um **Form Request** para validar os dados, usa os **models** (e, quando a regra é mais complexa, uma **Action** ou classe de **Support**) e devolve uma **view** (tela) ou um redirecionamento.


```mermaid
%% arquivo: classes-aplicacao
classDiagram
    direction TB

    class FormRequest {
        <<Laravel>>
        +rules()
        +validated()
    }

    class NormalizesDates {
        <<trait>>
        +DATE_FORMAT = d/m/Y
        +DATETIME_FORMAT = d/m/Y H:i
        +dateFields()* array
        +validated() converte para Y-m-d
        +notBeforeStudentBirthRule()
    }

    class StudentRequest
    class DailyRecordRequest
    class AppointmentRequest
    class TrainingProgramRequest
    class StoreEquipmentLoanRequest
    class StoreTeacherRequest
    class OutrosRequests["Demais Form Requests"]

    FormRequest <|-- StudentRequest
    FormRequest <|-- DailyRecordRequest
    FormRequest <|-- AppointmentRequest
    FormRequest <|-- TrainingProgramRequest
    FormRequest <|-- StoreEquipmentLoanRequest
    FormRequest <|-- StoreTeacherRequest
    FormRequest <|-- OutrosRequests
    StudentRequest ..|> NormalizesDates
    AppointmentRequest ..|> NormalizesDates
    TrainingProgramRequest ..|> NormalizesDates
    StoreEquipmentLoanRequest ..|> NormalizesDates

    class ValidationRule {
        <<interface Laravel>>
        +validate(atributo, valor, fail)
    }
    class ValidCpf
    class ValidBrazilianPhone
    class PersonName
    class SafeText {
        +texto livre sem HTML
    }
    class UniqueDigits {
        +compara só os dígitos
    }
    ValidationRule <|.. ValidCpf
    ValidationRule <|.. ValidBrazilianPhone
    ValidationRule <|.. PersonName
    ValidationRule <|.. SafeText
    ValidationRule <|.. UniqueDigits
    StudentRequest ..> ValidCpf
    StudentRequest ..> UniqueDigits
    StudentRequest ..> PersonName
    StudentRequest ..> ValidBrazilianPhone
    StudentRequest ..> SafeText

    class QuestionnaireDefinition {
        <<abstract>>
        +NAME
        +fields()* array
        +rules()$ array
        +attributes()$ array
        +questions()$ array
    }
    class AnamneseQuestionnaire {
        +campos condicionais via depends_on
    }
    class AvaliacaoFuncionalQuestionnaire {
        +sections()$
    }
    class PerfilBioquimicoQuestionnaire {
        +sections()$
    }
    QuestionnaireDefinition <|-- AnamneseQuestionnaire
    QuestionnaireDefinition <|-- AvaliacaoFuncionalQuestionnaire
    QuestionnaireDefinition <|-- PerfilBioquimicoQuestionnaire

    class AppointmentController {
        +index() calendário
        +store()
        +updateOccurrenceStatus()
        +destroy()
    }
    class EquipmentLoanController {
        +index() abas aberto/histórico
        +store()
        +confirmReturn()
    }
    class ExportController {
        +MAX_STUDENTS_PDF = 100
        +students() PDF
        +studentsSpreadsheet() CSV
        +attendance() PDF
        +questionnaire() PDF
    }
    class AnamneseController
    class TeacherController {
        +store()
        +updateRole()
        +deactivate()
        +activate()
    }

    AppointmentController ..> AppointmentRequest
    AnamneseController ..> AnamneseQuestionnaire

    class CreateEquipmentLoan {
        <<Action>>
        +handle(dados, usuário) EquipmentLoan
    }
    class ReturnEquipmentLoan {
        <<Action>>
        +handle(empréstimo) bool
    }
    EquipmentLoanController ..> StoreEquipmentLoanRequest
    EquipmentLoanController ..> CreateEquipmentLoan
    EquipmentLoanController ..> ReturnEquipmentLoan

    class AttendanceReport {
        <<Support>>
        +forSheet(ficha, de, até)$
        +attendanceRate()
    }
    class PdfExporter {
        <<Support>>
        +download(view, dados, nome)
    }
    ExportController ..> PdfExporter
    ExportController ..> AttendanceReport

    class SheetPolicy {
        +view(usuário, ficha) bool
    }
    class AuditObserver {
        +created()
        +updated()
        +deleted()
    }
    class EnsureUserIsActive {
        <<Middleware>>
        +handle() desconecta contas desativadas
    }
```

### O papel de cada tipo de classe

| Tipo | Onde fica | O que faz | Exemplo |
|---|---|---|---|
| **Model** | `app/Models/` | Representa uma tabela, suas relações e regras simples | `Appointment::occursOn($data)` |
| **Controller** | `app/Http/Controllers/` | Recebe a requisição, orquestra e devolve a resposta. Deve ser "fino". | `SheetController@index` |
| **Form Request** | `app/Http/Requests/` | Valida e normaliza os dados de um formulário antes de chegar ao controller | `StudentRequest` |
| **Rule** | `app/Rules/` | Regra de validação reutilizável | `ValidCpf`, `UniqueDigits` |
| **Questionnaire** | `app/Questionnaires/` | Define campos, regras e textos de um questionário num só lugar | `AnamneseQuestionnaire` |
| **Action** | `app/Actions/` | Regra de negócio com várias etapas (transação, travas) | `CreateEquipmentLoan` |
| **Support** | `app/Support/` | Serviços auxiliares (relatórios, PDF) | `AttendanceReport`, `PdfExporter` |
| **Policy / Gate** | `app/Policies/`, `AppServiceProvider` | Quem pode fazer o quê | `SheetPolicy`, gate `admin` |
| **Observer** | `app/Observers/` | Reage a eventos dos models | `AuditObserver` grava a auditoria |
| **Middleware** | `app/Http/Middleware/` | Roda em toda requisição | `EnsureUserIsActive` |

Veja como essas peças trabalham juntas em [arquitetura.md](arquitetura.md).
