<?php

declare(strict_types=1);

namespace App\Services;

//La capa de datos respondió con un error inesperado
//o con un formato que no se puede leer
final class DataException extends \RuntimeException {}
