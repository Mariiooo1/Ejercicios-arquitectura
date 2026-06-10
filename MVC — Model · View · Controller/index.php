<?php

// --- MODELO (Manejo de Datos y Simulación de Persistencia) ---
class TaskModel {
    // Uso un arreglo estático para simular una base de datos en memoria
    private static array $tasks = [
        ['id' => 1, 'title' => 'Diseñar base de datos', 'done' => false],
        ['id' => 2, 'title' => 'Revisar arquitectura MVC', 'done' => true],
    ];

    public function all(): array {
        return self::$tasks;
    }

    public function create(string $title): void {
        self::$tasks[] = [
            'id'    => count(self::$tasks) + 1,
            'title' => $title,
            'done'  => false
        ];
    }

    public function update(int $id, array $data): void {
        foreach (self::$tasks as &$task) {
            if ($task['id'] === $id) {
                if (isset($data['title'])) $task['title'] = $data['title'];
                if (isset($data['done']))  $task['done']  = $data['done'];
            }
        }
    }

    public function destroy(int $id): void {
        self::$tasks = array_filter(self::$tasks, fn($task) => $task['id'] !== $id);
    }
}

// --- VISTA (Generación de Interfaz de Usuario HTML) ---
class TaskView {
    // Renderiza la lista de tareas aplicando los símbolos ✓ y ✗
    public function renderList(array $tasks): string {
        $html = '<h3>Lista de Tareas</h3><ul>';
        foreach ($tasks as $task) {
            $statusSymbol = $task['done'] ? '✓' : '✗';
            $html .= "<li>[{$statusSymbol}] {$task['title']} (ID: {$task['id']})</li>";
        }
        $html .= '</ul>';
        return $html;
    }

    // Renderiza de forma separada el formulario HTML de creación
    public function renderForm(): string {
        return '
            <h3>Crear Nueva Tarea</h3>
            <form action="?action=store" method="POST">
                <input type="text" name="title" placeholder="Título de la tarea">
                <button type="submit">Guardar</button>
            </form>
        ';
    }
}

// --- CONTROLADOR (Orquestador de la Aplicación) ---
class TaskController {
    private TaskModel $model;
    private TaskView $view;

    public function __construct() {
        $this->model = new TaskModel();
        $this->view  = new TaskView();
    }

    // Muestra la interfaz completa combinando el formulario y la lista
    public function index(): string {
        $tasks = $this->model->all();
        return $this->view->renderForm() . $this->view->renderList($tasks);
    }

    // Procesa el registro validando que el título no llegue vacío
    public function store(array $data): string {
        if (!isset($data['title']) || empty(trim($data['title']))) {
            throw new Exception("Error: El título de la tarea es obligatorio y no puede estar vacío.");
        }

        $this->model->create($data['title']);
        return "Tarea creada con éxito.<br>" . $this->index();
    }

    // Modifica el estado o datos de una tarea por su ID
    public function update(int $id, array $data): string {
        $this->model->update($id, $data);
        return "Tarea {$id} actualizada con éxito.<br>" . $this->index();
    }

    // Elimina un registro por su ID
    public function destroy(int $id): string {
        $this->model->destroy($id);
        return "Tarea {$id} eliminada con éxito.<br>" . $this->index();
    }
}

// --- DEMOSTRACIÓN DE EJECUCIÓN (Simulando el flujo de peticiones) ---
try {
    $controller = new TaskController();

    echo "<h2>--- VISTA INICIAL (INDEX) ---</h2>";
    echo $controller->index();

    echo "<h2>--- PROCESANDO UN REGISTRO (STORE) ---</h2>";
    echo $controller->store(['title' => 'Estudiar para el jurado']);

    echo "<h2>--- PROCESANDO UNA ACTUALIZACIÓN (UPDATE) ---</h2>";
    echo $controller->update(1, ['done' => true]);

    echo "<h2>--- PROCESANDO UNA ELIMINACIÓN (DESTROY) ---</h2>";
    echo $controller->destroy(2);

} catch (Exception $e) {
    echo "<b style='color:red;'>Se produjo un error: " . $e->getMessage() . "</b>";
}