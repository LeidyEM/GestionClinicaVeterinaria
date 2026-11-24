<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class DuenoValidator {

    // $conUsuario = true cuando el cliente se registra solo: entonces el usuario y la contraseña son obligatorios.
    public function __construct(private bool $conUsuario = false) {}

    private function reglas(): array {
        return [
            'nombre_completo' => [
                'regla' => v::stringType()->notBlank()->length(v::between(6,150))->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}){1,4}$/u'),
                'mensaje' => 'El nombre es obligatorio y debe tener entre 6 y 150 caracteres, solo letras y espacios (nombre y apellido).',
            ],
            'tipo_identificacion' => [
                'regla' => fn ($valor) => in_array($valor, Formatos::TIPOS_IDENTIFICACION, true),
                'mensaje' => 'El tipo de identificación debe ser NACIONAL o DIMEX.',
                'opcional' => true,
            ],
            'cedula' => [
                'regla' => v::stringType()->notBlank()->regex(Formatos::CEDULA),
                'mensaje' => Formatos::MENSAJE_CEDULA,
            ],
            'telefono' => [
                'regla' => v::stringType()->regex('/^[2-9][0-9]{3}-[0-9]{4}$/')->length(v::equals(9)),
                'mensaje' => 'El teléfono debe tener el formato ####-#### incluyendo el guión.',
                'opcional' => true,
            ],
            'correo' => [
                'regla' => v::stringType()->notBlank()->length(v::between(5,120))->email(),
                'mensaje' => 'El correo debe ser válido y tener máximo 120 caracteres.',
                'opcional' => true,
            ],
            'direccion' => [
                'regla' => v::stringType()->length(v::between(1,255)),
                'mensaje' => 'La dirección debe tener máximo 255 caracteres.',
                'opcional' => true,
            ],
            'username' => [
                'regla' => v::stringType()->notBlank()->length(v::between(8,16))->regex('/^[a-z0-9]{8,16}$/'),
                'mensaje' => 'El username debe tener entre 8 y 16 caracteres y solo letras minúsculas y números, sin espacios.',
                'opcional' => !$this->conUsuario,
            ],
            'password' => [
                'regla' => v::stringType()->notBlank()->length(v::between(8,64))->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/'),
                'mensaje' => 'La contraseña debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).',
                'opcional' => !$this->conUsuario,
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

        // Si se indica el tipo de identificación (o se crea el dueño), la cédula debe cumplir el formato de ese tipo.
        // Sin tipo se toma como cédula NACIONAL.
        if (!isset($errores['cedula']) && !isset($errores['tipo_identificacion'])
            && is_string($data['cedula'] ?? null)
            && (!$parcial || array_key_exists('tipo_identificacion', $data))) {
            $error = Formatos::errorIdentificacion((string) ($data['tipo_identificacion'] ?? 'NACIONAL'), $data['cedula']);
            if ($error !== null) {
                $errores['cedula'] = $error;
            }
        }

        // El usuario y la contraseña van juntos: no se puede enviar uno sin el otro.
        $hayUsuario = !empty($data['username']);
        $hayPassword = !empty($data['password']);
        if(!$parcial && $hayUsuario !== $hayPassword){
            $errores[$hayUsuario ? 'password' : 'username'] = 'Debe enviar el usuario y la contraseña juntos.';
        }

        return $errores;
    }
}
