<?php

declare(strict_types=1);

namespace App\Services;

// Limita los intentos fallidos de inicio de sesión (fuerza bruta).
// Por cada combinación de IP y usuario se permiten MAX_INTENTOS fallos en VENTANA segundos;
// después se responde 429 hasta que pase la ventana. Los contadores se guardan en archivos
// temporales del contenedor, así no hace falta otra base de datos.
final class LimiteIntentos {

    public const MAX_INTENTOS = 5;
    public const VENTANA = 900; // 15 minutos

    private string $carpeta;

    public function __construct(?string $carpeta = null) {
        $this->carpeta = $carpeta ?? sys_get_temp_dir() . '/clinica_login';
        if (!is_dir($this->carpeta)) {
            @mkdir($this->carpeta, 0700, true);
        }
    }

    // Segundos que faltan para poder intentar de nuevo (0 = puede intentar)
    public function bloqueado(string $ip, string $username): int {
        $registro = $this->leer($ip, $username);
        if ($registro['fallos'] < self::MAX_INTENTOS) {
            return 0;
        }
        return max(0, $registro['desde'] + self::VENTANA - time());
    }

    public function fallo(string $ip, string $username): void {
        $registro = $this->leer($ip, $username);
        $registro['fallos']++;
        file_put_contents($this->archivo($ip, $username), json_encode($registro), LOCK_EX);
    }

    public function limpiar(string $ip, string $username): void {
        @unlink($this->archivo($ip, $username));
    }

    private function leer(string $ip, string $username): array {
        $archivo = $this->archivo($ip, $username);
        $registro = is_file($archivo) ? json_decode((string) file_get_contents($archivo), true) : null;
        // Si no hay registro o ya pasó la ventana, se empieza de cero
        if (!is_array($registro) || time() - (int) ($registro['desde'] ?? 0) > self::VENTANA) {
            return ['fallos' => 0, 'desde' => time()];
        }
        return ['fallos' => (int) $registro['fallos'], 'desde' => (int) $registro['desde']];
    }

    private function archivo(string $ip, string $username): string {
        return $this->carpeta . '/' . hash('sha256', $ip . '|' . mb_strtolower($username)) . '.json';
    }
}
