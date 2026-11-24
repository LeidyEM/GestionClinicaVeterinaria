<?php

declare(strict_types=1);

namespace App\Validators;

use App\Services\Especialidades;
use Respect\Validation\ValidatorBuilder as v;

final class VeterinarioValidator {

    private function reglas(): array {
        return [
            'nombre_completo' => [
                'regla' => v::stringType()->notBlank()->length(v::between(6,150))->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}){1,4}$/u'),
                'mensaje' => 'El nombre es obligatorio y debe tener entre 6 y 150 caracteres, solo letras y espacios (nombre y apellido).',
            ],
            'cedula' => [
                'regla' => v::stringType()->notBlank()->regex(Formatos::CEDULA),
                'mensaje' => Formatos::MENSAJE_CEDULA,
            ],
            'especialidad' => [
                'regla' => fn($valor) => is_string($valor) && Especialidades::existe($valor),
                'mensaje' => 'La especialidad es obligatoria y debe ser una de: ' . implode(', ', Especialidades::TODAS) . '.',
            ],
            'telefono' => [
                'regla' => v::stringType()->regex('/^[2-9][0-9]{3}-[0-9]{4}$/')->length(v::equals(9)),
                'mensaje' => 'El teléfono debe tener el formato ####-#### incluyendo el guión.',
                'opcional' => true,
            ],
            'correo' => [
                'regla' => v::stringType()->notBlank()->length(v::between(5,120))->email(),
                'mensaje' => 'El correo debe ser válido y tener máximo 120 caracteres.',
            ],
            'username' => [
                'regla' => v::stringType()->notBlank()->length(v::between(8,16))->regex('/^[a-z0-9]{8,16}$/'),
                'mensaje' => 'El username debe tener entre 8 y 16 caracteres y solo letras minúsculas y números, sin espacios.',
            ],
            'password' => [
                'regla' => v::stringType()->notBlank()->length(v::between(8,64))->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/'),
                'mensaje' => 'La contraseña debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).',
            ],
        ];
    }

    private function cumple(mixed $regla, mixed $valor): bool {
        if ($regla instanceof \Closure) {
            return (bool) $regla($valor);
        }
        return !$regla->validate($valor)->hasFailed();
    }

    // $parcial = true (PUT): solo se validan los campos que vengan en el cuerpo.
    public function validate(array $data, bool $parcial = false): array {
        $errores = [];

        foreach($this->reglas() as $campo => $config){
            if($parcial && !array_key_exists($campo, $data)){
                continue;
            }
            $valor = $data[$campo] ?? null;
            if(($config['opcional'] ?? false) && ($valor === null || $valor === '')){
                continue;
            }
            if(!$this->cumple($config['regla'], $valor)){
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }
}
