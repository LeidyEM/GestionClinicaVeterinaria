<?php

declare(strict_types=1);

namespace App\Validators;

// Formatos que se repiten en varios validadores (dueños, veterinarios y personal).
// La cédula sigue el formato de CitasMedicas: solo números, sin guiones.
//  - Cédula física: 9 dígitos y no empieza con 0 (ej. 701230456).
//  - DIMEX (personas extranjeras): 11 o 12 dígitos y no empieza con 0.
final class Formatos {
    public const CEDULA = '/^(?:[1-9][0-9]{8}|[1-9][0-9]{10,11})$/';
    public const MENSAJE_CEDULA = 'La cédula es obligatoria: 9 dígitos sin guiones (ej. 701230456) o DIMEX de 11 a 12 dígitos.';
}
