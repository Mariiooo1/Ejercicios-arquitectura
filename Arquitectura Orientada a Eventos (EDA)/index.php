<?php

class EventBus {
    private array $listeners = [];

    // Modifiqué el método para guardar el manejador junto a una bandera "once"
    public function subscribe(string $event, callable $handler): void {
        $this->listeners[$event][] = [
            'handler' => $handler,
            'once'    => false
        ];
    }

    // [NUEVO] Registrar un listener que se ejecuta una sola vez
    public function subscribeOnce(string $event, callable $handler): void {
        $this->listeners[$event][] = [
            'handler' => $handler,
            'once'    => true
        ];
    }

    // [NUEVO] Eliminar un listener específico
    public function unsubscribe(string $event, callable $handler): void {
        if (!isset($this->listeners[$event])) return;

        foreach ($this->listeners[$event] as $key => $listener) {
            // Comparo si es exactamente la misma función
            if ($listener['handler'] === $handler) {
                unset($this->listeners[$event][$key]);
            }
        }
        // Reindexo el arreglo para que no queden posiciones vacías
        $this->listeners[$event] = array_values($this->listeners[$event]);
    }

    // Modifiqué el método para soportar la eliminación de listeners de un solo uso
    public function publish(string $event, array $payload): void {
        if (!isset($this->listeners[$event])) return;

        foreach ($this->listeners[$event] as $key => $listener) {
            // Ejecuto la función pasándole los datos
            $listener['handler']($payload);

            // Si se configuró para ejecutarse una vez, lo elimino del arreglo
            if ($listener['once']) {
                unset($this->listeners[$event][$key]);
            }
        }
        $this->listeners[$event] = array_values($this->listeners[$event]);
    }
}

// --- PRUEBA DEL SISTEMA ---
$bus = new EventBus();

// Definición de las funciones en variables para poder desuscribirlas si es necesario
$enviarEmail = function(array $user) {
    echo " Email: Enviando correo de bienvenida a {$user['email']}...\n";
};

$crearPerfil = function(array $user) {
    echo " DB: Creando el perfil para el usuario {$user['name']} en la base de datos...\n";
};

$registrarAnalytics = function(array $user) {
    echo " Analytics: Registrando al usuario ID {$user['id']} en el sistema de métricas...\n";
};

// 1. Registro los tres listeners obligatorios para el evento 'user.registered'
$bus->subscribe('user.registered', $enviarEmail);
$bus->subscribe('user.registered', $crearPerfil);
$bus->subscribe('user.registered', $registrarAnalytics);

// 2. Registro un listener de prueba usando subscribeOnce
$bus->subscribeOnce('user.registered', function(array $user) {
    echo " Regalo: Entregando bono de bienvenida único a {$user['name']}...\n";
});

// --- PRIMERA PUBLICACIÓN ---
echo "--- Primera Publicación (Usuario Registrado) ---\n";
$bus->publish('user.registered', [
    'id'    => 101,
    'email' => 'salome@example.com',
    'name'  => 'Salome Zarate'
]);

// 3. Pruebo dar de baja el listener del email
$bus->unsubscribe('user.registered', $enviarEmail);

// --- SEGUNDA PUBLICACIÓN ---
echo "\n--- Segunda Publicación (Otro Usuario Registrado) ---\n";
$bus->publish('user.registered', [
    'id'    => 102,
    'email' => 'carlos@example.com',
    'name'  => 'Carlos Acosta'
]);