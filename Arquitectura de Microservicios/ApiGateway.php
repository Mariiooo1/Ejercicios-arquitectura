<?php

class ApiGateway {
    // Mapa de rutas para redirigir a cada microservicio independiente
    private array $routes = [
        'users'    => 'http://user-service/api/users',
        'orders'   => 'http://order-service/api/orders',
        'payments' => 'http://payment-service/api/payments'
    ];

    public function routeRequest(string $service, string $method, string $endpoint, array $data = []): array {
        // 1. Validación del servicio
        if (!isset($this->routes[$service])) {
            return [
                'status' => 404,
                'error'  => 'Servicio no encontrado en el Gateway'
            ];
        }

        // Construyo la URL de destino final hacia el microservicio correspondiente
        $targetUrl = $this->routes[$service] . $endpoint;
        
        // Registro el momento exacto en el que inicia la petición
        $startTime = microtime(true);

        try {
            // 2. Ejecución del envío con control de tiempo
            $responseBody = $this->executeNetworkCall($targetUrl, $method, $data);
            $statusCode = 200;
            $responseData = json_decode($responseBody, true) ?? ['message' => $responseBody];
        } catch (Exception $e) {
            // Si el servicio falla o supera los 3 segundos, retorno este error estándar
            $statusCode = 504;
            $responseData = [
                'error'   => 'Gateway Timeout',
                'message' => 'El servicio solicitado no respondió a tiempo.'
            ];
        }

        // Calculo el tiempo transcurrido en milisegundos o segundos
        $responseTime = microtime(true) - $startTime;

        // 3. Registro la petición en el archivo de logs
        $this->writeLog($method, $service, $responseTime);

        return [
            'status' => $statusCode,
            'data'   => $responseData
        ];
    }

    private function executeNetworkCall(string $url, string $method, array $data): string {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        
        // CONFIGURACIÓN CRÍTICA: Límite estricto de 3 segundos de espera
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);

        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }

        $result = curl_exec($ch);

        // Si ocurre un error de red o de timeout, lanzo una excepción
        if (curl_errno($ch)) {
            $errorMsg = curl_error($ch);
            curl_close($ch);
            throw new Exception($errorMsg);
        }

        curl_close($ch);
        return $result;
    }

    private function writeLog(string $method, string $service, float $responseTime): void {
        // Formateo la línea de texto que se guardará en el registro
        $logLine = sprintf(
            "[%s] METODO: %s | SERVICIO: %s | TIEMPO DE RESPUESTA: %.4f segundos\n",
            date('Y-m-d H:i:s'),
            $method,
            $service,
            $responseTime
        );

        // Escribo el log de forma persistente en un archivo local
        file_put_contents('gateway.log', $logLine, FILE_APPEND);
    }
}