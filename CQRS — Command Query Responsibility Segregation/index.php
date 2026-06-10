<?php

// --- EL COMPONENTE SOLICITADO: COMMAND BUS ---
class CommandBus {
    // Almacena el mapeo de clases de comando hacia sus respectivos manejadores
    private array $handlers = [];

    public function register(string $commandClass, callable $handler): void {
        $this->handlers[$commandClass] = $handler;
    }

    public function dispatch(object $command): void {
        // Obtengo el nombre completo de la clase del objeto comando enviado
        $commandClass = get_class($command);

        // Si no existe un manejador para esa clase, lanzo un error de inmediato
        if (!isset($this->handlers[$commandClass])) {
            throw new Exception("Error: No se encontró un handler registrado para el comando: '{$commandClass}'");
        }

        // Ejecuto el handler correspondiente pasándole el objeto del comando como argumento
        $this->handlers[$commandClass]($command);
    }
}

// --- COMMANDS Y HANDLERS DE CREACIÓN (Del ejemplo) ---
class CreateProductCommand {
    public function __construct(
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class CreateProductHandler {
    public function handle(CreateProductCommand $cmd): void {
        echo " [COMMAND SIDE] Guardando nuevo producto '{$cmd->name}' ($ {$cmd->price}) en la DB de escritura.\n";
    }
}

// --- [NUEVO] COMMANDS Y HANDLERS DE ACTUALIZACIÓN ---
class UpdateProductCommand {
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class UpdateProductHandler {
    public function handle(UpdateProductCommand $cmd): void {
        echo " [COMMAND SIDE] Modificando producto ID '{$cmd->id}' -> Nuevo nombre: '{$cmd->name}' ($ {$cmd->price}) en la DB de escritura.\n";
    }
}

// --- PRUEBA DE EJECUCIÓN DEL COMMAND BUS ---
try {
    $bus = new CommandBus();

    // Instancio las clases que contienen la lógica de ejecución (Handlers)
    $createHandler = new CreateProductHandler();
    $updateHandler = new UpdateProductHandler();

    // 1. Registro los comandos vinculándolos a su método de ejecución ejecutable (callable)
    $bus->register(CreateProductCommand::class, [$createHandler, 'handle']);
    $bus->register(UpdateProductCommand::class, [$updateHandler, 'handle']);

    // 2. Pruebo el despacho de la creación de un producto
    echo "--- Despachando Comando de Creación ---\n";
    $bus->dispatch(new CreateProductCommand('Teclado Mecánico', 49.99));

    // 3. Pruebo el despacho de la actualización de un producto
    echo "\n--- Despachando Comando de Actualización ---\n";
    $bus->dispatch(new UpdateProductCommand('prod_12345', 'Teclado Gamer RGB', 59.99));

    // 4. Pruebo el comportamiento ante un comando que no fue registrado
    echo "\n--- Probando Control de Errores (Comando no registrado) ---\n";
    class DeleteProductCommand {}
    $bus->dispatch(new DeleteProductCommand());

} catch (Exception $e) {
    echo " Excepción: " . $e->getMessage() . "\n";
}