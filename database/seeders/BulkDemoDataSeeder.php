<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Client;
use App\Models\Employee;
use App\Models\EmployeeSanction;
use App\Models\Falta;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\RagChunk;
use App\Models\RagConversation;
use App\Models\RagDocument;
use App\Models\RagMessage;
use App\Models\Task;
use App\Models\TaskState;
use App\Models\TerminosReferencia;
use App\Models\User;
use App\Notifications\EmployeeOverloadedNotification;
use App\Notifications\ProjectDelayedNotification;
use App\Notifications\ProjectHighRiskNotification;
use App\Notifications\TaskDueSoonNotification;
use App\Notifications\TaskWorkflowNotification;
use App\RAG\Chunkers\TextChunkerInterface;
use App\Services\ProjectRiskService;
use App\Support\Enums\EmployeeSpecialty;
use App\Support\Enums\EmployeeStatus;
use App\Support\Enums\Priority;
use App\Support\Enums\ProjectStatus;
use App\Support\Enums\ProjectType;
use App\Support\Enums\RagDocumentStatus;
use App\Support\Enums\RagSourceType;
use App\Support\Enums\RoleName;
use App\Support\Enums\TaskStatus;
use App\Support\TdrPlantillas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Volumen de datos de demostración para todas las tablas de negocio.
 *
 * Se ejecuta después de DemoDataSeeder y es idempotente: los códigos, correos,
 * títulos y llaves son deterministas, por lo que volver a correr `db:seed`
 * actualiza los registros en lugar de duplicarlos.
 *
 * Los eventos de modelo se desactivan durante la carga para que la creación de
 * cientos de tareas no dispare notificaciones ni correos.
 */
class BulkDemoDataSeeder extends Seeder
{
    /** @var array<int, Employee> */
    private array $employees = [];

    /** @var array<int, User> */
    private array $users = [];

    /** @var array<int, Client> */
    private array $clients = [];

    /** @var array<int, Project> */
    private array $projects = [];

    /** @var array<int, RagDocument> */
    private array $documents = [];

    /** @var array<int, Employee> */
    private array $managerEmployees = [];

    /** @var array<int, Employee> */
    private array $leadEmployees = [];

    /** @var array<int, User> */
    private array $adminUsers = [];

    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(AreaSeeder::class);

        Model::withoutEvents(function (): void {
            $this->seedAreas();
            $this->seedClients();
            $this->seedEmployees();
            $this->assignAreaLeaders();
            $this->refreshPools();
            $this->seedProjects();
            $this->refreshPools();
            $this->seedTasks();
            $this->seedNormativa();
            $this->seedKnowledgeBase();
            $this->seedConversations();
            $this->seedNotifications();
            $this->seedActivityLogs();
        });

        $this->command?->info(sprintf(
            'Datos masivos: %d empleados, %d clientes, %d proyectos, %d tareas, %d documentos.',
            Employee::count(),
            Client::count(),
            Project::count(),
            Task::count(),
            RagDocument::count(),
        ));
    }

    private function seedAreas(): void
    {
        $definitions = [
            ['codigo' => 'DIS', 'nombre' => 'Diseño', 'descripcion' => 'Diseño gráfico, UX/UI y piezas visuales.', 'presupuesto' => 85000, 'color' => '#f59e0b'],
            ['codigo' => 'CON', 'nombre' => 'Contenido', 'descripcion' => 'Redacción, guiones y estrategia de contenidos.', 'presupuesto' => 62000, 'color' => '#10b981'],
            ['codigo' => 'RRS', 'nombre' => 'Redes sociales', 'descripcion' => 'Gestión de comunidades y pauta en redes.', 'presupuesto' => 54000, 'color' => '#3b82f6'],
            ['codigo' => 'SEO', 'nombre' => 'SEO/SEM', 'descripcion' => 'Posicionamiento orgánico y publicidad en buscadores.', 'presupuesto' => 71000, 'color' => '#8b5cf6'],
            ['codigo' => 'AUD', 'nombre' => 'Audiovisual', 'descripcion' => 'Producción de video, foto y motion graphics.', 'presupuesto' => 93000, 'color' => '#ec4899'],
            ['codigo' => 'EST', 'nombre' => 'Estrategia', 'descripcion' => 'Planificación, cuentas y dirección de proyectos.', 'presupuesto' => 120000, 'color' => '#0f766e'],
            ['codigo' => 'DEV', 'nombre' => 'Desarrollo', 'descripcion' => 'Desarrollo de software, web y APIs.', 'presupuesto' => 145000, 'color' => '#2563eb'],
            ['codigo' => 'CAL', 'nombre' => 'Calidad', 'descripcion' => 'Aseguramiento de calidad y pruebas.', 'presupuesto' => 48000, 'color' => '#64748b'],
            ['codigo' => 'INV', 'nombre' => 'Investigación', 'descripcion' => 'Investigación de usuarios, mercado y tendencias.', 'presupuesto' => 39000, 'color' => '#a855f7'],
            ['codigo' => 'PRO', 'nombre' => 'Producción', 'descripcion' => 'Producción de piezas y coordinación de proveedores.', 'presupuesto' => 58000, 'color' => '#f97316'],
            ['codigo' => 'INN', 'nombre' => 'Innovación', 'descripcion' => 'Laboratorio de ideas, prototipos y nuevos servicios.', 'presupuesto' => 44000, 'color' => '#06b6d4'],
            ['codigo' => 'OPE', 'nombre' => 'Operaciones', 'descripcion' => 'Procesos internos, compras y soporte administrativo.', 'presupuesto' => 67000, 'color' => '#84cc16'],
        ];

        foreach ($definitions as $definition) {
            Area::updateOrCreate(
                ['nombre' => $definition['nombre']],
                $definition + ['activa' => true],
            );
        }
    }

    private function seedClients(): void
    {
        $names = [
            'EnerPlus', 'Corporación Andina', 'Tiendas Nativas', 'Café Lumen', 'RetailMax',
            'Grupo Horizonte', 'Clínica Vida Sana', 'Constructora Altiplano', 'Banco del Sur', 'AgroFértil',
            'Transportes Rápidos', 'Inmobiliaria Cumbre', 'Textiles Monarca', 'Farmacias Bienestar', 'Óptica Central',
            'Academia Futuro', 'Hotel Mirador', 'Restaurante Sabores', 'Distribuidora Norte', 'Seguros Confianza',
            'Tecnología Nova', 'Panadería El Trigal', 'Automotriz Rueda', 'Estudio Jurídico Lex', 'Editorial Página',
            'Fundación Semilla', 'Gimnasio Energía', 'Ferretería El Tornillo', 'Lácteos del Valle', 'Turismo Aventura',
            'Consultora Estratégica', 'Muebles Artesanales', 'Logística Express', 'Energía Solar Andina', 'Laboratorio Químico',
            'Comercial La Estrella', 'Servicios Integrales', 'Moda Urbana', 'Bebidas Refrescantes', 'Cooperativa Unión',
        ];

        $sectors = ['Retail', 'Industrial', 'Energía', 'Gastronomía', 'Salud', 'Educación', 'Tecnología', 'Construcción', 'Finanzas', 'Turismo'];
        $contacts = ['María Fernández', 'Jorge Salazar', 'Lucía Mendoza', 'Andrés Rojas', 'Paola Céspedes', 'Raúl Villarroel', 'Camila Ortiz', 'Sergio Navarro', 'Valeria Castro', 'Diego Fuentes'];

        foreach ($names as $index => $name) {
            $this->clients[] = Client::updateOrCreate(
                ['nombre' => $name],
                [
                    'identificacion_fiscal' => 'BULK-'.str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                    'nombre_contacto' => $contacts[$index % count($contacts)],
                    'correo' => 'contacto'.($index + 1).'@cliente'.($index + 1).'.test',
                    'telefono' => '+591 7'.str_pad((string) (2100000 + ($index * 137)), 7, '0', STR_PAD_LEFT),
                    'sector' => $sectors[$index % count($sectors)],
                    'estado' => $index % 11 === 0 ? 'inactive' : 'active',
                ],
            );
        }
    }

    private function seedEmployees(): void
    {
        $firstNames = ['Alejandra', 'Boris', 'Cecilia', 'Damián', 'Erika', 'Fabián', 'Gabriela', 'Hugo', 'Irene', 'Javier', 'Karen', 'Luis', 'Mónica', 'Nicolás', 'Olga', 'Pablo', 'Rocío', 'Santiago'];
        $lastNames = ['Quispe', 'Mamani', 'Vargas', 'Rojas', 'Flores', 'Condori', 'Chávez', 'Aguilar', 'Paredes', 'Medina', 'Salazar', 'Torrez', 'Cruz', 'Ortiz', 'Ramos', 'Gutiérrez', 'Cáceres', 'Miranda'];
        $specialties = EmployeeSpecialty::cases();
        $areaBySpecialty = [
            EmployeeSpecialty::Marketing->value => 'Contenido',
            EmployeeSpecialty::Seo->value => 'SEO/SEM',
            EmployeeSpecialty::Advertising->value => 'Redes sociales',
            EmployeeSpecialty::GraphicDesign->value => 'Diseño',
            EmployeeSpecialty::Frontend->value => 'Desarrollo',
            EmployeeSpecialty::UxUi->value => 'Diseño',
            EmployeeSpecialty::Backend->value => 'Desarrollo',
            EmployeeSpecialty::FullStack->value => 'Desarrollo',
            EmployeeSpecialty::ProjectManager->value => 'Estrategia',
            EmployeeSpecialty::Other->value => 'Innovación',
        ];

        $areasByName = Area::pluck('id', 'nombre');

        // 72 colaboradores nuevos + los 8 de DemoDataSeeder = 80 empleados.
        for ($i = 0; $i < 72; $i++) {
            $firstName = $firstNames[$i % count($firstNames)];
            $lastName = $lastNames[intdiv($i, count($firstNames)) % count($lastNames)];
            $fullName = "{$firstName} {$lastName}";
            $email = Str::slug($fullName, '.').'.bulk'.($i + 1).'@lumen.test';
            $specialty = $specialties[$i % count($specialties)];
            $areaName = $areaBySpecialty[$specialty->value] ?? 'Estrategia';
            $status = match (true) {
                $i % 23 === 0 => EmployeeStatus::Inactive,
                $i % 17 === 0 => EmployeeStatus::OnLeave,
                default => EmployeeStatus::Active,
            };
            $role = match (true) {
                $i === 1 => RoleName::Administrator,
                $i <= 4 => RoleName::Manager,
                $i <= 16 => RoleName::ProjectLead,
                default => RoleName::Employee,
            };

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $fullName,
                    'password' => 'password',
                    'email_verified_at' => now(),
                    'notify_by_email' => $i % 4 !== 0,
                    'notify_in_app' => true,
                    'is_active' => $status === EmployeeStatus::Active,
                    'force_password_change' => false,
                ],
            );
            $user->syncRoles([$role->value]);

            $employee = Employee::updateOrCreate(
                ['correo' => $email],
                [
                    'usuario_id' => $user->id,
                    'nombres' => $firstName,
                    'apellidos' => $lastName,
                    'documento_identidad' => 'BULK-'.str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT),
                    'telefono' => '+591 6'.str_pad((string) (3100000 + ($i * 193)), 7, '0', STR_PAD_LEFT),
                    'cargo' => $specialty->label().' '.($i % 3 === 0 ? 'Senior' : ($i % 3 === 1 ? 'Semi Senior' : 'Junior')),
                    'especialidad' => $specialty->value,
                    'area_id' => $areasByName[$areaName] ?? null,
                    'estado' => $status->value,
                    'fecha_contratacion' => now()->subDays(90 + (($i * 47) % 1400))->toDateString(),
                ],
            );

            $this->employees[] = $employee;
            $this->users[] = $user;
        }

        // Sumamos a los empleados y usuarios que ya creó DemoDataSeeder.
        foreach (Employee::with('user')->get() as $employee) {
            if (! collect($this->employees)->contains('id', $employee->id)) {
                $this->employees[] = $employee;
            }

            if ($employee->user !== null && ! collect($this->users)->contains('id', $employee->user->id)) {
                $this->users[] = $employee->user;
            }
        }
    }

    private function assignAreaLeaders(): void
    {
        foreach (Area::all() as $area) {
            $leader = Employee::query()
                ->where('area_id', $area->id)
                ->whereIn('estado', [EmployeeStatus::Active->value, EmployeeStatus::OnLeave->value])
                ->orderBy('id')
                ->first();

            if ($leader !== null) {
                $area->forceFill(['responsable_id' => $leader->id])->save();
            }
        }
    }

    private function refreshPools(): void
    {
        $this->adminUsers = User::role(RoleName::Administrator->value)->where('is_active', true)->get()->values()->all();
        $this->managerEmployees = Employee::query()
            ->whereHas('user', fn ($query) => $query->role(RoleName::Manager->value))
            ->where('estado', EmployeeStatus::Active->value)
            ->get()
            ->values()
            ->all();
        $this->leadEmployees = Employee::query()
            ->whereHas('user', fn ($query) => $query->role(RoleName::ProjectLead->value))
            ->where('estado', EmployeeStatus::Active->value)
            ->get()
            ->values()
            ->all();

        if ($this->adminUsers === []) {
            $this->adminUsers = User::where('is_active', true)->limit(1)->get()->values()->all();
        }

        if ($this->managerEmployees === []) {
            $this->managerEmployees = Employee::where('estado', EmployeeStatus::Active->value)->get()->values()->all();
        }

        if ($this->leadEmployees === []) {
            $this->leadEmployees = Employee::where('estado', EmployeeStatus::Active->value)->get()->values()->all();
        }
    }

    private function seedProjects(): void
    {
        $templates = [
            ['Campaña de lanzamiento digital', ProjectType::DigitalMarketing, 'Plan integral de lanzamiento con pauta, contenidos y landing page.'],
            ['Rediseño del sitio corporativo', ProjectType::WebDevelopment, 'Nueva arquitectura, diseño responsivo y migración de contenidos.'],
            ['Auditoría y posicionamiento SEO', ProjectType::Seo, 'Auditoría técnica, optimización on-page y plan de contenidos.'],
            ['Identidad de marca y manual', ProjectType::Branding, 'Logotipo, paleta, tipografías y aplicaciones de marca.'],
            ['Campaña publicitaria multicanal', ProjectType::Campaign, 'Plan de medios en TV, digital y vía pública.'],
            ['Desarrollo de plataforma interna', ProjectType::SoftwareDevelopment, 'Módulos de gestión, APIs y base de datos.'],
            ['Investigación y prototipado UX', ProjectType::UxUiDesign, 'Entrevistas, mapas de viaje, wireframes y prototipo navegable.'],
            ['Catálogo gráfico para retail', ProjectType::GraphicDesign, 'Piezas para catálogo, vitrinas y material promocional.'],
            ['Plan de contenidos trimestral', ProjectType::DigitalMarketing, 'Calendario editorial, guiones y producción de piezas.'],
            ['Migración y soporte técnico', ProjectType::SoftwareDevelopment, 'Migración de servicios, monitoreo y soporte correctivo.'],
        ];

        $statusPattern = [
            ProjectStatus::InProgress, ProjectStatus::InProgress, ProjectStatus::Review, ProjectStatus::Planning,
            ProjectStatus::Completed, ProjectStatus::Blocked, ProjectStatus::InProgress, ProjectStatus::Paused,
            ProjectStatus::Cancelled, ProjectStatus::Completed,
        ];
        $priorityPattern = [Priority::High, Priority::Medium, Priority::Critical, Priority::Low, Priority::High, Priority::Medium];

        foreach ($this->clients as $index => $client) {
            if ($index >= 30) {
                break;
            }

            [$baseName, $type, $description] = $templates[$index % count($templates)];
            $code = 'DEMO-'.str_pad((string) (101 + $index), 3, '0', STR_PAD_LEFT);
            $name = $baseName.' '.$client->nombre;
            $status = $statusPattern[$index % count($statusPattern)];
            $priority = $priorityPattern[$index % count($priorityPattern)];
            $start = now()->subDays(20 + (($index * 11) % 150));
            $duration = 45 + (($index * 7) % 80);
            $end = $start->copy()->addDays($duration);
            $responsible = $this->leadEmployees[$index % count($this->leadEmployees)];
            $manager = $this->managerEmployees[$index % count($this->managerEmployees)];

            $project = Project::updateOrCreate(
                ['codigo' => $code],
                [
                    'nombre' => $name,
                    'descripcion' => $description.' Cliente: '.$client->nombre.'.',
                    'tipo' => $type->value,
                    'cliente_id' => $client->id,
                    'fecha_inicio' => $start->toDateString(),
                    'fecha_fin_estimada' => $end->toDateString(),
                    'fecha_fin_real' => $status === ProjectStatus::Completed ? $end->copy()->subDays(2)->toDateString() : null,
                    'estado' => $status->value,
                    'prioridad' => $priority->value,
                    'empleado_responsable_id' => $responsible->id,
                    'empleado_gerente_id' => $manager->id,
                    'presupuesto' => 8000 + (($index * 1730) % 62000),
                    'observaciones' => $index % 4 === 0 ? 'Proyecto con alta visibilidad para el cliente; requiere reportes semanales.' : null,
                ],
            );

            TaskState::seedDefaults($project->id);
            $this->attachProjectAreas($project, $type, $index);
            $this->attachProjectMembers($project, $responsible, $manager, $index);

            $this->projects[] = $project;
        }
    }

    private function attachProjectAreas(Project $project, ProjectType $type, int $index): void
    {
        $areaNames = match ($type) {
            ProjectType::SoftwareDevelopment => ['Desarrollo', 'Calidad', 'Estrategia'],
            ProjectType::WebDevelopment => ['Desarrollo', 'Diseño', 'SEO/SEM'],
            ProjectType::UxUiDesign => ['Diseño', 'Investigación', 'Estrategia'],
            ProjectType::GraphicDesign => ['Diseño', 'Producción', 'Contenido'],
            ProjectType::DigitalMarketing => ['Contenido', 'Redes sociales', 'SEO/SEM', 'Estrategia'],
            ProjectType::Seo => ['SEO/SEM', 'Contenido'],
            ProjectType::Advertising => ['Redes sociales', 'Contenido', 'Producción'],
            ProjectType::Branding => ['Diseño', 'Contenido', 'Estrategia'],
            ProjectType::Campaign => ['Redes sociales', 'Producción', 'Estrategia'],
            default => ['Estrategia', 'Innovación'],
        };

        $areas = Area::whereIn('nombre', $areaNames)->get()->values();
        $total = max($areas->count(), 1);
        $base = intdiv(100, $total);
        $remainder = 100 - ($base * $total);
        $sync = [];

        foreach ($areas as $position => $area) {
            $percentage = $base + ($position === 0 ? $remainder : 0);

            $sync[$area->id] = [
                'lider_area_id' => $area->responsable_id,
                'porcentaje_presupuesto' => $percentage,
            ];
        }

        if ($sync !== []) {
            $project->areas()->sync($sync);
        }
    }

    private function attachProjectMembers(Project $project, Employee $responsible, Employee $manager, int $index): void
    {
        $members = collect([$responsible, $manager])->keyBy('id');

        $candidates = Employee::query()
            ->where('estado', EmployeeStatus::Active->value)
            ->whereIn('area_id', $project->areas()->pluck('areas.id'))
            ->orderBy('id')
            ->get();

        foreach ($candidates->slice($index % max($candidates->count(), 1), 4) as $candidate) {
            $members->put($candidate->id, $candidate);
        }

        $roles = ['Responsable del proyecto', 'Gerente de cuenta', 'Especialista', 'Analista', 'Apoyo técnico', 'Diseñador'];
        $position = 0;

        foreach ($members as $employee) {
            ProjectMember::updateOrCreate(
                ['proyecto_id' => $project->id, 'empleado_id' => $employee->id],
                [
                    'rol_en_proyecto' => $roles[$position % count($roles)],
                    'asignado_en' => $project->fecha_inicio->toDateString(),
                    'retirado_en' => null,
                    'estado' => 'active',
                ],
            );
            $position++;
        }
    }

    private function seedTasks(): void
    {
        $progressRows = [];
        $historyRows = [];
        $evidenceRows = [];
        $riskService = app(ProjectRiskService::class);

        $activityTitles = [
            'Levantamiento de requerimientos',
            'Definición de alcance y objetivos',
            'Plan de trabajo y cronograma',
            'Ejecución de la primera fase',
            'Producción de entregables',
            'Revisión interna de calidad',
            'Ajustes con el cliente',
            'Cierre, documentación y presentación',
        ];
        $subtaskTitles = [
            'Investigar antecedentes y benchmark',
            'Redactar documento base',
            'Diseñar pieza o prototipo',
            'Validar propuesta con el líder',
            'Configurar herramientas y accesos',
            'Cargar contenidos y datos',
            'Revisar calidad y consistencia',
            'Corregir observaciones',
            'Publicar versión aprobada',
            'Documentar el proceso',
        ];

        foreach ($this->projects as $projectIndex => $project) {
            $states = TaskState::where('proyecto_id', $project->id)->get()->keyBy('slug');
            $members = $project->members()->wherePivot('estado', 'active')->get();
            $assignees = $members->isNotEmpty() ? $members : Employee::where('estado', EmployeeStatus::Active->value)->limit(5)->get();
            $creatorId = $this->adminUsers === [] ? null : $this->adminUsers[$projectIndex % count($this->adminUsers)]->id;
            $activityCount = 4 + ($projectIndex % 3);
            $counter = 0;

            for ($activityIndex = 0; $activityIndex < $activityCount; $activityIndex++) {
                $mode = $this->activityMode($project->estado, $projectIndex, $activityIndex);
                $code = "{$project->codigo}-T".(++$counter);
                $assignee = $assignees[($projectIndex + $activityIndex) % max($assignees->count(), 1)];
                $start = $project->fecha_inicio->copy()->addDays($activityIndex * 6);
                $due = $start->copy()->addDays(12 + ($activityIndex * 3 % 10));
                $activityStatus = $this->statusForMode($mode);
                $childCount = 2 + (($projectIndex + $activityIndex) % 4);
                $completedChildren = match ($mode) {
                    'completed', 'review' => $childCount,
                    'in_progress' => max(1, intdiv($childCount, 2)),
                    default => 0,
                };
                $activityProgress = $mode === 'in_progress'
                    ? (int) round($completedChildren / $childCount * 100)
                    : ($completedChildren > 0 ? 100 : 0);
                $activityCompletedAt = $activityStatus === TaskStatus::Completed
                    ? $due->copy()->endOfDay()
                    : null;

                $activity = Task::updateOrCreate(
                    ['proyecto_id' => $project->id, 'codigo' => $code],
                    [
                        'tarea_padre_id' => null,
                        'asignado_a' => $assignee->id,
                        'creado_por' => $creatorId,
                        'titulo' => $activityTitles[$activityIndex % count($activityTitles)],
                        'descripcion' => 'Actividad del proyecto '.$project->nombre.' orientada a '.mb_strtolower($activityTitles[$activityIndex % count($activityTitles)]).'.',
                        'estado' => $activityStatus->value,
                        'estado_id' => $this->stateId($states, $activityStatus),
                        'prioridad' => $this->priorityForIndex($projectIndex + $activityIndex)->value,
                        'fecha_inicio' => $start->toDateString(),
                        'fecha_vencimiento' => $due->toDateString(),
                        'completado_en' => $activityCompletedAt?->toDateTimeString(),
                        'porcentaje_progreso' => $activityProgress,
                        'horas_estimadas' => 10 + (($activityIndex * 6) % 35),
                        'horas_reales' => $activityStatus === TaskStatus::Completed ? 12 + (($activityIndex * 5) % 30) : null,
                        'motivo_bloqueo' => $activityStatus === TaskStatus::Blocked ? 'Pendiente de validación y accesos del cliente.' : null,
                        'motivo_rechazo' => null,
                    ],
                );

                if ($activity->wasRecentlyCreated) {
                    $historyRows[] = $this->historyRow($activity->id, null, $this->stateId($states, TaskStatus::Pending), $creatorId, 'Actividad creada.', $start);
                }

                for ($childIndex = 0; $childIndex < $childCount; $childIndex++) {
                    $childCode = "{$project->codigo}-T".(++$counter);
                    $childStatus = $this->childStatus($mode, $childIndex, $completedChildren);
                    $childProgress = match ($childStatus) {
                        TaskStatus::Completed => 100,
                        TaskStatus::InProgress => 20 + (($childIndex * 17) % 60),
                        default => 0,
                    };
                    $childStart = $start->copy()->addDays($childIndex * 2);
                    $childDue = $mode === 'blocked'
                        ? now()->subDays(3 + $childIndex)->startOfDay()
                        : $due->copy()->subDays(max(0, $childCount - $childIndex - 1));
                    $childCompletedAt = $childStatus === TaskStatus::Completed ? $childDue->copy()->subHours(4) : null;
                    $childAssignee = $assignees[($projectIndex + $activityIndex + $childIndex + 1) % max($assignees->count(), 1)];
                    $child = Task::updateOrCreate(
                        ['proyecto_id' => $project->id, 'codigo' => $childCode],
                        [
                            'tarea_padre_id' => $activity->id,
                            'asignado_a' => $childAssignee->id,
                            'creado_por' => $creatorId,
                            'titulo' => $subtaskTitles[($activityIndex * 3 + $childIndex) % count($subtaskTitles)],
                            'descripcion' => 'Tarea operativa de la actividad '.$activity->titulo.'.',
                            'estado' => $childStatus->value,
                            'estado_id' => $this->stateId($states, $childStatus),
                            'prioridad' => $this->priorityForIndex($projectIndex + $activityIndex + $childIndex)->value,
                            'fecha_inicio' => $childStart->toDateString(),
                            'fecha_vencimiento' => $childDue->toDateString(),
                            'completado_en' => $childCompletedAt?->toDateTimeString(),
                            'porcentaje_progreso' => $childProgress,
                            'horas_estimadas' => 3 + (($childIndex * 4) % 16),
                            'horas_reales' => $childStatus === TaskStatus::Completed ? 4 + (($childIndex * 3) % 14) : null,
                            'motivo_bloqueo' => $childStatus === TaskStatus::Blocked ? 'El cliente no entregó los insumos comprometidos para esta tarea.' : null,
                            'motivo_rechazo' => null,
                        ],
                    );

                    if (! $child->wasRecentlyCreated) {
                        continue;
                    }

                    $historyRows[] = $this->historyRow($child->id, null, $this->stateId($states, TaskStatus::Pending), $creatorId, 'Tarea creada.', $childStart);

                    if ($childStatus !== TaskStatus::Pending) {
                        $historyRows[] = $this->historyRow(
                            $child->id,
                            $this->stateId($states, TaskStatus::Pending),
                            $this->stateId($states, TaskStatus::InProgress),
                            $childAssignee->usuario_id,
                            'Se inició el trabajo.',
                            $childStart->copy()->addDay(),
                        );
                    }

                    if ($childStatus === TaskStatus::Blocked) {
                        $historyRows[] = $this->historyRow(
                            $child->id,
                            $this->stateId($states, TaskStatus::InProgress),
                            $this->stateId($states, TaskStatus::Blocked),
                            $childAssignee->usuario_id,
                            'Tarea bloqueada por dependencia externa.',
                            $childDue,
                        );
                    }

                    if ($childStatus === TaskStatus::Completed) {
                        $historyRows[] = $this->historyRow(
                            $child->id,
                            $this->stateId($states, TaskStatus::InProgress),
                            $this->stateId($states, TaskStatus::Completed),
                            $childAssignee->usuario_id,
                            'Tarea completada con evidencia.',
                            $childDue,
                        );
                        $progressRows[] = [
                            'tarea_id' => $child->id,
                            'usuario_id' => $childAssignee->usuario_id,
                            'porcentaje_anterior' => 0,
                            'porcentaje_nuevo' => 45,
                            'comentario' => 'Primer avance registrado.',
                            'created_at' => $childStart->copy()->addDay()->toDateTimeString(),
                        ];
                        $progressRows[] = [
                            'tarea_id' => $child->id,
                            'usuario_id' => $childAssignee->usuario_id,
                            'porcentaje_anterior' => 45,
                            'porcentaje_nuevo' => 100,
                            'comentario' => 'Tarea completada con evidencia.',
                            'created_at' => $childDue->copy()->toDateTimeString(),
                        ];
                        $evidenceRows[] = [
                            'tarea_id' => $child->id,
                            'usuario_id' => $childAssignee->usuario_id,
                            'tipo' => 'enlace',
                            'ruta_archivo' => null,
                            'nombre_archivo' => null,
                            'url' => 'https://drive.demo.lumen.test/evidencias/'.Str::slug($childCode),
                            'comentario' => 'Enlace al entregable revisado por el líder.',
                            'created_at' => $childDue->copy()->subHour()->toDateTimeString(),
                        ];
                    } elseif ($childStatus === TaskStatus::InProgress) {
                        $progressRows[] = [
                            'tarea_id' => $child->id,
                            'usuario_id' => $childAssignee->usuario_id,
                            'porcentaje_anterior' => 0,
                            'porcentaje_nuevo' => $childProgress,
                            'comentario' => 'Avance parcial registrado.',
                            'created_at' => $childStart->copy()->addDays(2)->toDateTimeString(),
                        ];
                    }
                }

                if ($activity->wasRecentlyCreated && $activityProgress > 0) {
                    $progressRows[] = [
                        'tarea_id' => $activity->id,
                        'usuario_id' => $assignee->usuario_id,
                        'porcentaje_anterior' => 0,
                        'porcentaje_nuevo' => $activityProgress,
                        'comentario' => 'Avance calculado a partir de las tareas completadas.',
                        'created_at' => $due->copy()->subDay()->toDateTimeString(),
                    ];
                }
            }

            $project->forceFill(['contador_tareas' => max($counter, (int) $project->contador_tareas)])->save();
            $this->insertRows('historial_estados_tarea', $historyRows);
            $this->insertRows('avances_tarea', $progressRows);
            $this->insertRows('evidencias_tarea', $evidenceRows);
            $historyRows = $progressRows = $evidenceRows = [];

            $riskService->recalculate($project);
        }
    }

    private function activityMode(ProjectStatus $projectStatus, int $projectIndex, int $activityIndex): string
    {
        $patterns = [
            ProjectStatus::Completed->value => ['completed', 'completed', 'completed', 'completed'],
            ProjectStatus::Cancelled->value => ['cancelled', 'cancelled', 'cancelled'],
            ProjectStatus::Planning->value => ['pending', 'pending', 'pending', 'in_progress'],
            ProjectStatus::Review->value => ['review', 'review', 'completed', 'review'],
            ProjectStatus::Blocked->value => ['blocked', 'blocked', 'in_progress', 'pending'],
            ProjectStatus::Paused->value => ['pending', 'in_progress', 'pending', 'blocked'],
            ProjectStatus::InProgress->value => ['in_progress', 'completed', 'in_progress', 'review', 'pending', 'in_progress'],
        ];

        $pattern = $patterns[$projectStatus->value] ?? $patterns[ProjectStatus::InProgress->value];

        return $pattern[($projectIndex + $activityIndex) % count($pattern)];
    }

    private function statusForMode(string $mode): TaskStatus
    {
        return match ($mode) {
            'completed' => TaskStatus::Completed,
            'review' => TaskStatus::Review,
            'in_progress' => TaskStatus::InProgress,
            'blocked' => TaskStatus::Blocked,
            'cancelled' => TaskStatus::Cancelled,
            default => TaskStatus::Pending,
        };
    }

    private function childStatus(string $mode, int $childIndex, int $completedChildren): TaskStatus
    {
        return match ($mode) {
            'completed', 'review' => TaskStatus::Completed,
            'in_progress' => $childIndex < $completedChildren
                ? TaskStatus::Completed
                : ($childIndex === $completedChildren ? TaskStatus::InProgress : TaskStatus::Pending),
            'blocked' => $childIndex === 0 ? TaskStatus::Blocked : TaskStatus::Pending,
            'cancelled' => TaskStatus::Cancelled,
            default => TaskStatus::Pending,
        };
    }

    private function priorityForIndex(int $index): Priority
    {
        $priorities = [Priority::Medium, Priority::High, Priority::Low, Priority::Critical, Priority::Medium, Priority::High];

        return $priorities[$index % count($priorities)];
    }

    /**
     * @param  Collection<string, TaskState>  $states
     */
    private function stateId($states, TaskStatus $status): ?int
    {
        return $states->get(TaskState::slugForEnum($status))?->id;
    }

    private function historyRow(int $taskId, ?int $fromId, ?int $toId, ?int $userId, string $comment, Carbon $date): array
    {
        return [
            'tarea_id' => $taskId,
            'estado_origen_id' => $fromId,
            'estado_destino_id' => $toId,
            'usuario_id' => $userId,
            'comentario' => $comment,
            'created_at' => $date->toDateTimeString(),
        ];
    }

    private function seedNormativa(): void
    {
        foreach (TdrPlantillas::todas() as $area => $plantilla) {
            TerminosReferencia::firstOrCreate(
                ['area' => $area],
                [
                    'nombre' => $plantilla['nombre'],
                    'contenido' => $plantilla['contenido'],
                    'entregables' => $plantilla['entregables'],
                    'version' => 1,
                ],
            );
        }

        $faltas = [
            ['Leve', 'Incumplimiento del horario de coordinación', 'No asistir a una reunión de coordinación sin aviso previo.', 'Llamada de atención escrita.', 0],
            ['Leve', 'Entrega tardía de un avance parcial', 'Presentar un avance fuera del plazo acordado sin justificación.', 'Llamada de atención y registro en el expediente.', 0],
            ['Leve', 'Uso inadecuado de canales internos', 'Usar canales no oficiales para comunicar información del proyecto.', 'Capacitación obligatoria.', 0],
            ['Leve', 'Desorden en la documentación', 'Guardar archivos fuera de la estructura definida por el proyecto.', 'Corrección en plazo de 48 horas.', 0],
            ['Leve', 'Falta de actualización del estado de tareas', 'Mantener tareas sin avance registrado por más de cinco días.', 'Llamada de atención.', 0],
            ['Leve', 'Uso de imágenes sin licencia', 'Emplear recursos gráficos sin verificar su licencia.', 'Retiro inmediato del material.', 0],
            ['Grave', 'Incumplimiento de un entregable mensual', 'No entregar un entregable comprometido en el plazo contractual.', 'Penalidad y plan de recuperación.', 350],
            ['Grave', 'Ausencia injustificada a una revisión', 'No presentarse a la revisión de evidencias sin aviso.', 'Descuento proporcional y apercibimiento.', 250],
            ['Grave', 'Entrega de evidencia insuficiente', 'Presentar evidencia que no permite verificar el trabajo realizado.', 'Rechazo de la actividad y nueva presentación.', 0],
            ['Grave', 'Comunicación indebida con el cliente', 'Negociar condiciones o plazos sin autorización del gerente.', 'Apercibimiento formal.', 400],
            ['Grave', 'Reutilización de trabajos anteriores', 'Entregar trabajo de otro proyecto como si fuera nuevo.', 'Rehacer el entregable y registro disciplinario.', 500],
            ['Grave', 'Acceso a información de otro proyecto', 'Consultar documentación sin autorización.', 'Restricción inmediata de accesos.', 0],
            ['Muy grave', 'Divulgación de información confidencial', 'Revelar datos del cliente o de la empresa a terceros.', 'Resolución del convenio y acción legal.', 2500],
            ['Muy grave', 'Falsificación de evidencias', 'Presentar documentos o capturas alteradas como prueba de trabajo.', 'Resolución del convenio.', 3000],
            ['Muy grave', 'Sustracción de activos digitales', 'Copiar o llevarse bases de datos, código o material del cliente.', 'Denuncia y resolución del convenio.', 5000],
            ['Muy grave', 'Acoso o conducta inapropiada', 'Agredir verbal o físicamente a un integrante del equipo.', 'Resolución del convenio y denuncia.', 0],
            ['Muy grave', 'Conflicto de interés no declarado', 'Participar en decisiones que beneficien a un tercero vinculado.', 'Resolución del convenio.', 2000],
            ['Muy grave', 'Alteración de registros del sistema', 'Modificar marcas de tiempo o estados sin autorización.', 'Resolución del convenio.', 3000],
            ['Leve', 'Falta de respuesta en horario laboral', 'No responder mensajes del equipo durante la jornada.', 'Llamada de atención.', 0],
            ['Grave', 'Uso compartido de credenciales', 'Compartir accesos personales con otra persona.', 'Cambio obligatorio de credenciales y apercibimiento.', 600],
            ['Leve', 'Entrega sin formato acordado', 'Presentar documentos sin el formato o plantilla definidos.', 'Corrección en 24 horas.', 0],
            ['Grave', 'Retraso reiterado en tres tareas', 'Acumular tres tareas vencidas en un mismo mes.', 'Plan de mejora y seguimiento semanal.', 300],
            ['Muy grave', 'Uso de información para fines personales', 'Aprovechar datos del cliente para beneficio propio.', 'Resolución del convenio.', 4000],
            ['Leve', 'Falta de firma de aceptación de TDR', 'No aceptar la versión vigente de los términos de referencia.', 'Bloqueo temporal de asignaciones.', 0],
        ];
        $areas = [null, 'software', 'web', 'marketing', null, 'marketing'];

        foreach ($faltas as $index => [$gravedad, $titulo, $descripcion, $sancion, $monto]) {
            Falta::updateOrCreate(
                ['codigo' => 'MFS-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'titulo' => $titulo,
                    'descripcion' => $descripcion,
                    'gravedad' => match ($gravedad) {
                        'Muy grave' => 'muy_grave',
                        'Grave' => 'grave',
                        default => 'leve',
                    },
                    'area' => $areas[$index % count($areas)],
                    'sancion' => $sancion,
                    'monto' => $monto > 0 ? $monto : null,
                    'activa' => $index % 13 !== 12,
                ],
            );
        }

        foreach ($this->employees as $index => $employee) {
            if ($index % 4 === 3) {
                continue;
            }

            $area = $employee->especialidad?->tdrArea();
            $tdr = $area === null ? TerminosReferencia::query()->orderBy('id')->first() : TerminosReferencia::porArea($area);

            if ($tdr === null) {
                continue;
            }

            $employee->forceFill([
                'normativa_tdr_id' => $tdr->id,
                'normativa_version_aceptada' => $tdr->version,
                'normativa_aceptada_en' => now()->subDays(30 + ($index * 3) % 200),
            ])->save();
        }

        $clausulas = Falta::where('activa', true)->orderBy('codigo')->get();
        $admin = $this->adminUsers[0] ?? User::query()->orderBy('id')->first();

        if ($admin === null || $clausulas->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 18; $i++) {
            $employee = $this->employees[$i % count($this->employees)];
            $falta = $clausulas[$i % $clausulas->count()];
            $fechaHechos = now()->subDays(5 + ($i * 9) % 120)->toDateString();

            EmployeeSanction::firstOrCreate(
                [
                    'empleado_id' => $employee->id,
                    'fecha_hechos' => $fechaHechos,
                    'hechos' => 'Incidente de demostración: '.$falta->titulo.'.',
                ],
                [
                    'aplicado_por' => $admin->id,
                    'clausula_infringida' => $falta->referencia(),
                    'monto' => $falta->monto,
                ],
            );
        }
    }

    private function seedKnowledgeBase(): void
    {
        $chunker = app(TextChunkerInterface::class);
        $documents = [];

        foreach ($this->projects as $index => $project) {
            $client = $project->client;
            $kinds = ['informe', 'contrato', 'auditoria', 'manual', 'cronograma', 'ficha'];
            $kind = $kinds[$index % count($kinds)];

            $documents[] = [
                'proyecto' => $project,
                'titulo' => ucfirst($kind).' de '.$project->nombre,
                'kind' => $kind,
                'client' => $client,
            ];
        }

        $globales = [
            ['titulo' => 'Manual de políticas de evidencia y revisión', 'kind' => 'manual'],
            ['titulo' => 'Procedimiento de gestión de cambios', 'kind' => 'manual'],
            ['titulo' => 'Guía de buenas prácticas SEO y contenidos', 'kind' => 'auditoria'],
            ['titulo' => 'Marco de riesgo operativo y escalamiento', 'kind' => 'manual'],
            ['titulo' => 'Plantilla de informe mensual de actividades', 'kind' => 'informe'],
            ['titulo' => 'Preguntas frecuentes de normativa interna', 'kind' => 'manual'],
        ];

        foreach ($globales as $global) {
            $documents[] = [
                'proyecto' => null,
                'titulo' => $global['titulo'],
                'kind' => $global['kind'],
                'client' => null,
            ];
        }

        foreach ($documents as $index => $definition) {
            $project = $definition['proyecto'];
            $title = $definition['titulo'];
            $content = $this->documentContent($definition['kind'], $title, $project, $definition['client']);
            $extension = $index % 5 === 4 ? 'md' : 'txt';
            $mime = $extension === 'md' ? 'text/markdown' : 'text/plain';
            $sourceType = $extension === 'md' ? RagSourceType::Markdown : RagSourceType::Txt;
            $path = 'rag-documents/demo/'.Str::slug($title).'-'.($index + 1).'.'.$extension;
            $state = match (true) {
                $index % 23 === 21 => RagDocumentStatus::Failed,
                $index % 19 === 18 => RagDocumentStatus::Pending,
                $index % 17 === 16 => RagDocumentStatus::Processing,
                default => RagDocumentStatus::Processed,
            };

            Storage::disk(config('rag.storage_disk'))->put($path, $content);

            $document = RagDocument::updateOrCreate(
                [
                    'proyecto_id' => $project?->id,
                    'titulo' => $title,
                ],
                [
                    'subido_por' => $this->users === [] ? null : $this->users[$index % count($this->users)]->id,
                    'nombre_archivo' => basename($path),
                    'ruta_archivo' => $path,
                    'tipo_mime' => $mime,
                    'tipo_origen' => $sourceType->value,
                    'estado' => $state->value,
                    'motivo_fallo' => $state === RagDocumentStatus::Failed ? 'El archivo de demostración no pudo procesarse porque contiene una tabla dañada.' : null,
                    'metadatos' => [
                        'origen' => 'seed',
                        'categoria' => $definition['kind'],
                        'cliente' => $definition['client']?->nombre,
                        'caracteres' => mb_strlen($content),
                    ],
                ],
            );

            $chunks = $state === RagDocumentStatus::Processed
                ? $chunker->chunk($content)
                : ($state === RagDocumentStatus::Processing ? array_slice($chunker->chunk($content), 0, 2) : []);

            foreach ($chunks as $chunkIndex => $chunkContent) {
                RagChunk::updateOrCreate(
                    ['documento_id' => $document->id, 'indice_fragmento' => $chunkIndex],
                    [
                        'contenido' => $chunkContent,
                        'metadatos' => ['posicion' => $chunkIndex + 1],
                        'referencia_vector' => null,
                    ],
                );
            }

            $this->documents[] = $document;
        }
    }

    private function documentContent(string $kind, string $title, ?Project $project, ?Client $client): string
    {
        $projectName = $project?->nombre ?? 'Portafolio general';
        $clientName = $client?->nombre ?? 'Uso interno';
        $responsible = $project?->responsibleEmployee?->fullName() ?? 'Equipo de operaciones';
        $budget = $project?->presupuesto !== null ? number_format((float) $project->presupuesto, 2, '.', ',') : 'No aplica';
        $end = $project?->fecha_fin_estimada?->format('d/m/Y') ?? 'Sin fecha';

        $sections = [
            "1. RESUMEN EJECUTIVO\nDocumento {$title}. Proyecto: {$projectName}. Cliente: {$clientName}. Responsable: {$responsible}. Fecha estimada de cierre: {$end}. Presupuesto de referencia: Bs {$budget}.",
            "2. ALCANCE DEL TRABAJO\nEl alcance comprende el levantamiento de requerimientos, la planificación de actividades, la ejecución de entregables y la revisión de evidencias. Cada actividad del proyecto se divide en tareas verificables y cada tarea requiere evidencia para considerarse completada.",
            "3. ENTREGABLES Y EVIDENCIAS\nLos entregables se registran en el sistema con enlaces o archivos de respaldo. El líder del proyecto revisa la evidencia, aprueba la actividad o la devuelve indicando observaciones. Sin evidencia, una tarea no puede marcarse como completada.",
            "4. CRONOGRAMA Y HITOS\nEl cronograma se organiza por semanas. Los hitos principales son la aprobación del plan, la entrega del primer avance, la revisión de calidad y el cierre formal. Cualquier cambio de fecha debe comunicarse con anticipación al líder y registrarse en el sistema.",
            "5. RIESGOS Y DEPENDENCIAS\nSe identifican riesgos por retraso de insumos del cliente, baja disponibilidad del equipo, cambios de alcance y dependencia de proveedores externos. Los riesgos altos se escalan al gerente de cuenta y se revisan en la reunión semanal.",
            "6. PRESUPUESTO Y CONTROL\nEl control presupuestal compara horas estimadas contra horas reales y verifica que el porcentaje de avance sea coherente con el consumo de recursos. Las desviaciones mayores al diez por ciento requieren justificación escrita.",
            "7. CRITERIOS DE ACEPTACIÓN\nSe acepta el entregable cuando cumple el alcance, la calidad esperada y cuenta con evidencia completa. Las observaciones menores se corrigen en un plazo máximo de cuarenta y ocho horas. Las observaciones mayores reabren la actividad.",
            "8. NORMATIVA APLICABLE\nEste documento se rige por los términos de referencia vigentes, el manual de faltas y sanciones y las políticas de confidencialidad de la empresa. El colaborador debe aceptar la versión vigente de la normativa antes de ejecutar actividades.",
            "9. RECOMENDACIONES\nMantener actualizado el estado de cada tarea, documentar las decisiones relevantes y conservar los enlaces de evidencia. Revisar semanalmente el tablero de riesgos y comunicar cualquier impedimento tan pronto se detecte.",
            "10. APROBACIONES\nEl presente documento fue revisado por el líder del proyecto y el gerente de cuenta. Versión de demostración generada para pruebas del asistente RAG. Cualquier consulta sobre entregables, plazos o evidencias puede realizarse al equipo de operaciones.",
        ];

        if ($kind === 'contrato') {
            $sections[] = "11. CONDICIONES CONTRACTUALES\nEl servicio se presta bajo la modalidad de colaboración profesional. El pago se realiza contra entregable aprobado. La confidencialidad se mantiene vigente después del cierre del proyecto. Las penalidades por mora se calculan según la fórmula establecida en los términos de referencia.";
        }

        if ($kind === 'auditoria') {
            $sections[] = "12. HALLAZGOS DE AUDITORÍA\nSe revisaron títulos, metadatos, velocidad de carga, enlaces internos y contenido duplicado. Se recomienda corregir redirecciones, mejorar la estructura de encabezados y publicar contenidos con palabras clave priorizadas. El reporte incluye prioridad alta, media y baja.";
        }

        return implode("\n\n", $sections);
    }

    private function seedConversations(): void
    {
        if ($this->users === [] || $this->projects === []) {
            return;
        }

        $questions = [
            '¿Cuáles son los entregables pendientes del proyecto?',
            'Resume el estado de avance y los riesgos principales.',
            '¿Qué evidencias faltan para cerrar las actividades?',
            '¿Cuál es el cronograma aprobado y la próxima fecha de entrega?',
            '¿Qué documentos de normativa aplican a este proyecto?',
            '¿Qué tareas están bloqueadas y por qué motivo?',
        ];
        $answers = [
            'El proyecto tiene entregables en ejecución y actividades en revisión. Te recomiendo revisar las tareas sin evidencia y priorizar las que vencen esta semana.',
            'El avance refleja tareas completadas con evidencia. Los riesgos principales son dependencias del cliente y tareas bloqueadas; conviene escalarlos en la reunión semanal.',
            'Las actividades completadas cuentan con enlace de evidencia. Las tareas pendientes aún no registran archivos ni enlaces, por lo que no pueden cerrarse.',
            'El cronograma vigente mantiene la fecha de cierre estimada. Cualquier cambio debe registrarse y comunicarse al líder del proyecto.',
            'Aplican los términos de referencia del área, el manual de faltas y las políticas de confidencialidad. El colaborador debe aceptar la versión vigente.',
            'Las tareas bloqueadas esperan insumos del cliente o accesos pendientes. Mientras no se resuelva la dependencia, el avance de la actividad queda detenido.',
        ];

        $conversationCount = min(20, count($this->users) * 2);

        for ($i = 0; $i < $conversationCount; $i++) {
            $user = $this->users[$i % count($this->users)];
            $project = $this->projects[$i % count($this->projects)];
            $task = $i % 3 === 0
                ? Task::where('proyecto_id', $project->id)->whereNull('tarea_padre_id')->orderBy('id')->first()
                : null;
            $title = $i % 4 === 0
                ? 'Consulta general sobre entregables'
                : 'Consulta sobre '.$project->nombre;

            $conversation = RagConversation::updateOrCreate(
                ['usuario_id' => $user->id, 'titulo' => $title],
                [
                    'proyecto_id' => $i % 5 === 0 ? null : $project->id,
                    'tarea_id' => $task?->id,
                    'contexto' => ['entity' => 'documents', 'project_id' => $project->id],
                ],
            );

            for ($pair = 0; $pair < 2 + ($i % 3); $pair++) {
                $question = $questions[($i + $pair) % count($questions)];
                $answer = $answers[($i + $pair) % count($answers)];
                $document = $this->documents[($i + $pair) % max(count($this->documents), 1)] ?? null;

                RagMessage::firstOrCreate(
                    [
                        'conversacion_id' => $conversation->id,
                        'rol' => 'user',
                        'contenido' => $question,
                    ],
                    ['fuentes' => null],
                );

                RagMessage::firstOrCreate(
                    [
                        'conversacion_id' => $conversation->id,
                        'rol' => 'assistant',
                        'contenido' => $answer,
                    ],
                    [
                        'fuentes' => $document === null ? [] : [[
                            'kind' => 'document',
                            'title' => $document->titulo,
                            'document_id' => $document->id,
                            'url' => route('rag-documents.source', $document),
                            'score' => 1.0,
                        ]],
                    ],
                );
            }
        }
    }

    private function seedNotifications(): void
    {
        if ($this->users === [] || $this->projects === []) {
            return;
        }

        $tasks = Task::query()->select(['id', 'proyecto_id', 'titulo', 'porcentaje_progreso'])->orderBy('id')->get();
        $taskCount = max($tasks->count(), 1);

        for ($i = 0; $i < 72; $i++) {
            $user = $this->users[$i % count($this->users)];
            $project = $this->projects[$i % count($this->projects)];
            $task = $tasks[$i % $taskCount] ?? null;
            $kind = $i % 5;

            $type = match ($kind) {
                0 => TaskDueSoonNotification::class,
                1 => ProjectDelayedNotification::class,
                2 => ProjectHighRiskNotification::class,
                3 => EmployeeOverloadedNotification::class,
                default => TaskWorkflowNotification::class,
            };

            $data = match ($kind) {
                0 => [
                    'type' => 'task_due_soon',
                    'task_id' => $task?->id,
                    'project_id' => $project->id,
                    'message' => 'La tarea "'.($task?->titulo ?? 'Entregable').'" vence pronto y tiene solamente '.($task?->porcentaje_progreso ?? 0).'% de avance.',
                    'progress_percentage' => $task?->porcentaje_progreso ?? 0,
                ],
                1 => [
                    'type' => 'project_delayed',
                    'project_id' => $project->id,
                    'message' => 'El proyecto "'.$project->nombre.'" tiene tareas atrasadas que requieren seguimiento.',
                    'overdue_tasks' => 1 + ($i % 4),
                ],
                2 => [
                    'type' => 'project_high_risk',
                    'project_id' => $project->id,
                    'message' => 'El proyecto "'.$project->nombre.'" presenta riesgo alto y requiere revisión.',
                    'risk_score' => $project->puntuacion_riesgo ?? (55 + $i % 40),
                ],
                3 => [
                    'type' => 'employee_overloaded',
                    'employee_id' => $this->employees[$i % count($this->employees)]->id,
                    'message' => 'Un colaborador tiene una carga de trabajo superior al límite recomendado.',
                    'active_tasks' => 7 + ($i % 6),
                ],
                default => [
                    'type' => 'task_event',
                    'event' => $i % 2 === 0 ? 'review' : 'assigned',
                    'task_id' => $task?->id,
                    'project_id' => $project->id,
                    'message' => $i % 2 === 0
                        ? 'La actividad "'.($task?->titulo ?? 'Entregable').'" tiene evidencias pendientes de revisión.'
                        : 'Te asignaron la actividad "'.($task?->titulo ?? 'Entregable').'".',
                    'delivery_key' => hash('sha256', 'bulk-notification-'.$i),
                ],
            };

            DB::table('notifications')->updateOrInsert(
                ['id' => $this->uuid('bulk-notification-'.$i)],
                [
                    'type' => $type,
                    'notifiable_type' => User::class,
                    'notifiable_id' => $user->id,
                    'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'read_at' => $i % 3 === 0 ? now()->subDays($i % 14)->subHours($i % 12) : null,
                    'created_at' => now()->subDays($i % 21)->subHours($i % 23),
                    'updated_at' => now()->subDays($i % 21)->subHours($i % 23),
                ],
            );
        }
    }

    private function seedActivityLogs(): void
    {
        if ($this->users === [] || $this->projects === []) {
            return;
        }

        $tasks = Task::query()->select(['id', 'titulo', 'proyecto_id'])->orderBy('id')->get();
        $documents = RagDocument::query()->select(['id', 'titulo'])->orderBy('id')->get();

        if ($tasks->isEmpty() || $documents->isEmpty()) {
            return;
        }

        $taskCount = $tasks->count();
        $documentCount = max($documents->count(), 1);
        $actions = ['created', 'updated', 'progress_recorded', 'reviewed', 'uploaded', 'assigned'];
        $rows = [];

        for ($i = 0; $i < 160; $i++) {
            $user = $this->users[$i % count($this->users)];
            $project = $this->projects[$i % count($this->projects)];
            $task = $tasks[$i % $taskCount];
            $document = $documents[$i % $documentCount];
            $kind = $i % 4;
            $action = $actions[$i % count($actions)];

            [$subjectType, $subjectId, $description] = match ($kind) {
                0 => [Project::class, $project->id, 'Actualizó la planificación del proyecto '.$project->nombre.'.'],
                1 => [Task::class, $task->id, 'Registró avance de la tarea '.$task->titulo.'.'],
                2 => [RagDocument::class, $document->id, 'Subió el documento '.$document->titulo.' a la base de conocimiento.'],
                default => [Employee::class, $this->employees[$i % count($this->employees)]->id, 'Revisó el expediente y la normativa del colaborador.'],
            };

            $date = now()->subDays($i % 45)->subMinutes(($i * 13) % 600);

            $exists = DB::table('registros_actividad')
                ->where('usuario_id', $user->id)
                ->where('sujeto_tipo', $subjectType)
                ->where('sujeto_id', $subjectId)
                ->where('accion', $action)
                ->where('descripcion', $description)
                ->exists();

            if ($exists) {
                continue;
            }

            $rows[] = [
                'usuario_id' => $user->id,
                'sujeto_tipo' => $subjectType,
                'sujeto_id' => $subjectId,
                'accion' => $action,
                'descripcion' => Str::limit($description, 500, ''),
                'created_at' => $date->toDateTimeString(),
            ];
        }

        $this->insertRows('registros_actividad', $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function insertRows(string $table, array $rows, int $chunkSize = 400): void
    {
        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function uuid(string $seed): string
    {
        $hash = md5($seed);

        return substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-'.substr($hash, 12, 4).'-'.substr($hash, 16, 4).'-'.substr($hash, 20, 12);
    }
}
