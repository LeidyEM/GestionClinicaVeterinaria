<?php

declare(strict_types=1);

namespace App\Services;

final class AgendaService {

    public const DURACION_MINUTOS = 30;

    public function __construct(private DataService $data) {}

    //Lectura de la capa Data

    //Devuelve el campo "data" de una respuesta de lista
    private function lista(string $path, array $query = []): array {
        $upstream = $this->data->get($path, $query);
        $body = json_decode((string) $upstream->getBody(), true);

        if ($upstream->getStatusCode() !== 200 || !is_array($body)) {
            throw new DataException("La capa de datos respondió {$upstream->getStatusCode()} en {$path}.");
        }
        return is_array($body['data'] ?? null) ? $body['data'] : [];
    }

    //Devuelve un registro por su ruta, o null si no existe
    private function uno(string $path): ?array {
        $upstream = $this->data->get($path);
        if ($upstream->getStatusCode() === 404) {
            return null;
        }
        $body = json_decode((string) $upstream->getBody(), true);
        if ($upstream->getStatusCode() !== 200 || !is_array($body)) {
            throw new DataException("La capa de datos respondió {$upstream->getStatusCode()} en {$path}.");
        }
        return is_array($body['data'] ?? null) ? $body['data'] : null;
    }

    //Citas programadas de un día, sin la cita que se está reprogramando
    private function agenda(string $fecha, ?int $excluirCitaId): array {
        $citas = $this->lista('citas/agenda/' . rawurlencode($fecha));
        return array_values(array_filter($citas, fn($c) => $excluirCitaId === null || (int) $c['id'] !== $excluirCitaId));
    }

    //Utilidades de tiempo
    private static function minutos(string $hora): int {
        [$h, $m] = explode(':', $hora);
        return ((int) $h) * 60 + (int) $m;
    }

    private static function hora(int $minutos): string {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }

    //Espacios de 30 minutos que caben dentro de los bloques de la clínica y del veterinario a la vez
    private function espacios(array $bloquesClinica, array $bloquesVeterinario): array {
        $horas = [];

        foreach ($bloquesClinica as [$cInicio, $cFin]) {
            foreach ($bloquesVeterinario as $bloque) {
                $inicio = max(self::minutos($cInicio), self::minutos($bloque['hora_inicio']));
                $fin = min(self::minutos($cFin), self::minutos($bloque['hora_fin']));
                //los espacios siempre inician en punto o y media
                $inicio = (int) (ceil($inicio / self::DURACION_MINUTOS) * self::DURACION_MINUTOS);

                for ($t = $inicio; $t + self::DURACION_MINUTOS <= $fin; $t += self::DURACION_MINUTOS) {
                    $horas[$t] = self::hora($t);
                }
            }
        }

        ksort($horas);
        return array_values($horas);
    }

    //Reglas del día
    public function dia(string $fecha): array {
        $diaSemana = (int) date('N', strtotime($fecha));

        if ($diaSemana === 7) {
            return ['abierto' => false, 'motivo' => 'La clínica no atiende los domingos.', 'dia_semana' => 7, 'bloques' => []];
        }

        foreach ($this->lista('feriados', ['fecha' => $fecha]) as $feriado) {
            if (!empty($feriado['clinica_cierra'])) {
                return [
                    'abierto' => false,
                    'motivo' => 'La clínica cierra por feriado: ' . $feriado['nombre'] . '.',
                    'dia_semana' => $diaSemana,
                    'bloques' => [],
                ];
            }
        }

        $bloques = array_map(
            fn($b) => [$b['hora_inicio'], $b['hora_fin']],
            $this->lista('horarios-atencion', ['dia_semana' => $diaSemana])
        );
        if ($bloques === []) {
            return ['abierto' => false, 'motivo' => 'La clínica no tiene horario de atención ese día.', 'dia_semana' => $diaSemana, 'bloques' => []];
        }

        return ['abierto' => true, 'motivo' => null, 'dia_semana' => $diaSemana, 'bloques' => $bloques];
    }

    private function ausente(int $veterinarioId, string $fecha): bool {
        return $this->lista('ausencias-veterinario', ['veterinario_id' => $veterinarioId, 'fecha' => $fecha]) !== [];
    }

    /** Horas (HH:MM) en que el veterinario trabaja ese día, sin considerar citas ya tomadas. */
    private function horasDeTrabajo(int $veterinarioId, array $dia): array {
        $bloques = $this->lista('horarios-veterinario', [
            'veterinario_id' => $veterinarioId,
            'dia_semana' => $dia['dia_semana'],
        ]);
        return $this->espacios($dia['bloques'], $bloques);
    }

    //Validación de una fecha y hora
    public function validarFechaHora(string $fechaHora): ?string {
        $momento = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fechaHora);
        if ($momento === false || $momento->format('Y-m-d H:i:s') !== $fechaHora) {
            return 'La fecha y hora deben tener el formato Y-m-d H:i:s.';
        }
        if ((int) $momento->format('i') % self::DURACION_MINUTOS !== 0 || (int) $momento->format('s') !== 0) {
            return 'Las citas duran 30 minutos y inician en punto o y media.';
        }
        if ($momento <= new \DateTimeImmutable('now')) {
            return 'La fecha y hora de la cita deben ser futuras.';
        }
        return null;
    }

    
    //Valida todas las reglas 
    public function validar(string $fechaHora, int $veterinarioId, int $mascotaId, ?int $excluirCitaId = null): ?string {
        $motivo = $this->validarFechaHora($fechaHora);
        if ($motivo !== null) {
            return $motivo;
        }

        $fecha = substr($fechaHora, 0, 10);
        $hora = substr($fechaHora, 11, 5);

        $dia = $this->dia($fecha);
        if (!$dia['abierto']) {
            return $dia['motivo'];
        }

        $veterinario = $this->uno('veterinarios/' . $veterinarioId);
        if ($veterinario === null) {
            return 'El veterinario indicado no existe.';
        }
        if (empty($veterinario['activo'])) {
            return 'El veterinario está desactivado.';
        }
        if ($this->ausente($veterinarioId, $fecha)) {
            return 'El veterinario está ausente ese día.';
        }
        if (!in_array($hora, $this->horasDeTrabajo($veterinarioId, $dia), true)) {
            return 'El veterinario no atiende a esa hora.';
        }

        foreach ($this->agenda($fecha, $excluirCitaId) as $cita) {
            if ((int) $cita['veterinario_id'] === $veterinarioId && substr((string) $cita['fecha_hora'], 11, 5) === $hora) {
                return 'El veterinario ya tiene una cita programada a esa hora.';
            }
            if ((int) $cita['mascota_id'] === $mascotaId && substr((string) $cita['fecha_hora'], 11, 5) === $hora) {
                return 'La mascota ya tiene una cita programada a esa hora.';
            }
        }

        return null;
    }

    //Horas disponibles
    // Si no se indica veterinario se revisan todos los activos; con $especialidad solo los de esa especialidad
    // (por ejemplo Medicina General cuando el cliente elige "cualquier veterinario").
    public function disponibilidad(string $fecha, ?int $veterinarioId, ?int $mascotaId, ?int $excluirCitaId = null,
                                   ?string $especialidad = null): array {
        $resultado = ['fecha' => $fecha, 'abierto' => false, 'motivo' => null, 'horas' => [], 'veterinarios' => [], 'citas_mascota' => []];

        if ($fecha < date('Y-m-d')) {
            $resultado['motivo'] = 'No se puede agendar en una fecha pasada.';
            return $resultado;
        }

        $dia = $this->dia($fecha);
        $resultado['abierto'] = $dia['abierto'];
        $resultado['motivo'] = $dia['motivo'];
        if (!$dia['abierto']) {
            return $resultado;
        }

        $agenda = $this->agenda($fecha, $excluirCitaId);

        // Horas en que la mascota ya tiene cita ese día: no se ofrecen (no puede estar en dos citas a la vez)
        $horasMascota = [];
        if ($mascotaId !== null) {
            foreach ($agenda as $cita) {
                if ((int) $cita['mascota_id'] === $mascotaId) {
                    $horasMascota[] = substr((string) $cita['fecha_hora'], 11, 5);
                }
            }
        }
        sort($horasMascota);
        $resultado['citas_mascota'] = $horasMascota;

        if ($veterinarioId !== null) {
            $uno = $this->uno('veterinarios/' . $veterinarioId);
            $veterinarios = $uno === null ? [] : [$uno];
        } else {
            $veterinarios = $this->lista('veterinarios/filter/0/100', ['activo' => 'true']);
            if ($especialidad !== null) {
                $veterinarios = array_values(array_filter($veterinarios,
                    fn($v) => Especialidades::igual($v['especialidad'] ?? null, $especialidad)));
            }
        }

        $ahora = new \DateTimeImmutable('now');
        $union = [];

        foreach ($veterinarios as $veterinario) {
            $id = (int) $veterinario['id'];
            if (empty($veterinario['activo']) || $this->ausente($id, $fecha)) {
                continue;
            }

            $ocupadas = [];
            foreach ($agenda as $cita) {
                if ((int) $cita['veterinario_id'] === $id) {
                    $ocupadas[] = substr((string) $cita['fecha_hora'], 11, 5);
                }
            }

            $horas = [];
            foreach ($this->horasDeTrabajo($id, $dia) as $hora) {
                $momento = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $fecha . ' ' . $hora);
                if ($momento > $ahora && !in_array($hora, $ocupadas, true) && !in_array($hora, $horasMascota, true)) {
                    $horas[] = $hora;
                }
            }

            $resultado['veterinarios'][] = [
                'veterinario_id' => $id,
                'veterinario' => $veterinario['nombre_completo'],
                'especialidad' => $veterinario['especialidad'] ?? null,
                'horas' => $horas,
            ];
            foreach ($horas as $hora) {
                $union[$hora] = true;
            }
        }

        $horas = array_keys($union);
        sort($horas);
        $resultado['horas'] = $horas;

        return $resultado;
    }

    //Asigna un veterinario disponible a una cita, o devuelve null si no hay ninguno.
    //Cuando el cliente no elige veterinario, la cita es una consulta general: solo se busca entre los
    //veterinarios de Medicina General. Si luego hace falta un especialista, el médico general remite la mascota.
    public function asignarVeterinario(string $fechaHora, int $mascotaId, ?int $excluirCitaId = null,
                                       string $especialidad = Especialidades::MEDICINA_GENERAL): array {
        $motivo = $this->validarFechaHora($fechaHora);
        if ($motivo !== null) {
            return ['veterinario_id' => null, 'motivo' => $motivo];
        }

        $fecha = substr($fechaHora, 0, 10);
        $hora = substr($fechaHora, 11, 5);

        $disponibilidad = $this->disponibilidad($fecha, null, $mascotaId, $excluirCitaId, $especialidad);
        if ($disponibilidad['motivo'] !== null) {
            return ['veterinario_id' => null, 'motivo' => $disponibilidad['motivo']];
        }
        if (in_array($hora, $disponibilidad['citas_mascota'], true)) {
            return ['veterinario_id' => null, 'motivo' => 'La mascota ya tiene una cita programada a esa hora.'];
        }

        $citasPorVeterinario = [];
        foreach ($this->agenda($fecha, $excluirCitaId) as $cita) {
            $id = (int) $cita['veterinario_id'];
            $citasPorVeterinario[$id] = ($citasPorVeterinario[$id] ?? 0) + 1;
        }

        $elegido = null;
        foreach ($disponibilidad['veterinarios'] as $veterinario) {
            if (!in_array($hora, $veterinario['horas'], true)) {
                continue;
            }
            $id = $veterinario['veterinario_id'];
            $carga = $citasPorVeterinario[$id] ?? 0;
            if ($elegido === null || $carga < $elegido['carga'] || ($carga === $elegido['carga'] && $id < $elegido['id'])) {
                $elegido = ['id' => $id, 'carga' => $carga];
            }
        }

        return $elegido === null
            ? ['veterinario_id' => null, 'motivo' => "No hay veterinarios de {$especialidad} disponibles a esa hora."]
            : ['veterinario_id' => $elegido['id'], 'motivo' => null];
    }
    
}
