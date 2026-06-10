<?php

// --- PUERTO (Capa de Dominio) ---
// Define el contrato obligatorio. No le importa CÓMO se envía, solo QUÉ se necesita.
interface NotificationPort {
    public function send(string $to, string $message): void;
}

// --- ADAPTADORES (Capa de Infraestructura) ---

// Adaptador 1: Envío simulado por correo electrónico
class EmailNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        echo " [EMAIL] Enviando correo a {$to}: {$message}\n";
    }
}

// Adaptador 2: Envío simulado por mensaje de texto móvil
class SmsNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        echo " [SMS] Enviando mensaje de texto al número {$to}: {$message}\n";
    }
}

// Adaptador 3: No hace nada (Útil para pruebas automatizadas)
class NullNotification implements NotificationPort {
    public function send(string $to, string $message): void {
        // Se deja vacío a propósito para simular un entorno libre de efectos de red
    }
}

// --- CASO DE USO (Capa de Aplicación) ---
// Orquesta la acción del negocio. Depende puramente del Puerto (Abstracción).
class SendWelcomeUseCase {
    // Inyecto la interfaz del puerto, ocultando la tecnología real
    public function __construct(private NotificationPort $notifier) {}

    public function execute(string $target, string $name): void {
        $welcomeMessage = "¡Hola {$name}! Tu cuenta ha sido activada con éxito.";
        
        // El caso de uso ejecuta la orden sin saber qué adaptador está detrás
        $this->notifier->send($target, $welcomeMessage);
    }
}

// --- PRUEBA DE INTERCAMBIABILIDAD ---

echo "--- Probando con Adaptador de Email ---\n";
$useCaseEmail = new SendWelcomeUseCase(new EmailNotification());
$useCaseEmail->execute('carlos@correo.com', 'Carlos');

echo "\n--- Probando con Adaptador de SMS ---\n";
$useCaseSms = new SendWelcomeUseCase(new SmsNotification());
$useCaseSms->execute('+573177875585', 'Carlos');

echo "\n--- Probando con Adaptador Null (No produce salidas) ---\n";
$useCaseNull = new SendWelcomeUseCase(new NullNotification());
$useCaseNull->execute('prueba@correo.com', 'Prueba');