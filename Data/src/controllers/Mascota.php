<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Mascota as MascotaModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Mascota {

    private const PHOTO_DIR = __DIR__ . '/../../public/uploads/mascotas';
    private const PHOTO_MAX_BYTES = 5 * 1024 * 1024;
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = MascotaModel::query()
            ->select([
                'mascotas.id', 'mascotas.dueno_id', 'duenos.nombre_completo as dueno',
                'mascotas.raza_id', 'razas.nombre as raza',
                'especies.id as especie_id', 'especies.nombre as especie',
                'mascotas.nombre', 'mascotas.sexo', 'mascotas.fecha_nacimiento',
                'mascotas.color', 'mascotas.peso_kg', 'mascotas.foto',
            ])
            ->join('duenos', 'mascotas.dueno_id', '=', 'duenos.id')
            ->join('razas', 'mascotas.raza_id', '=', 'razas.id')
            ->join('especies', 'razas.especie_id', '=', 'especies.id')
                ->where('mascotas.id', $args['id'])
                ->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Mascota no encontrada.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $params = $request->getQueryParams();
        $query = MascotaModel::query()
            ->select([
                'mascotas.id', 'mascotas.dueno_id', 'duenos.nombre_completo as dueno',
                'mascotas.raza_id', 'razas.nombre as raza',
                'especies.id as especie_id', 'especies.nombre as especie',
                'mascotas.nombre', 'mascotas.sexo', 'mascotas.fecha_nacimiento',
                'mascotas.color', 'mascotas.peso_kg', 'mascotas.foto',
            ])
            ->join('duenos', 'mascotas.dueno_id', '=', 'duenos.id')
            ->join('razas', 'mascotas.raza_id', '=', 'razas.id')
            ->join('especies', 'razas.especie_id', '=', 'especies.id');

        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('mascotas.nombre', 'like', "%{$nombre}%");
        }

        $dueno_id = trim((string) ($params['dueno_id'] ?? ''));
        if ($dueno_id !== '') {
            $query->where('mascotas.dueno_id', $dueno_id);
        }

        $raza_id = trim((string) ($params['raza_id'] ?? ''));
        if ($raza_id !== '') {
            $query->where('mascotas.raza_id', $raza_id);
        }

        $especie_id = trim((string) ($params['especie_id'] ?? ''));
        if ($especie_id !== '') {
            $query->where('especies.id', $especie_id);
        }

        $query->orderBy('mascotas.nombre', 'asc');
        $rows = $query->get()->toArray();

        return $this->json($response, ['data' => $rows], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response,
                ['error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.'],
                422);
        }

        $params = $request->getQueryParams();
        $query = MascotaModel::query()
            ->select([
                'mascotas.id', 'mascotas.dueno_id', 'duenos.nombre_completo as dueno',
                'mascotas.raza_id', 'razas.nombre as raza',
                'especies.id as especie_id', 'especies.nombre as especie',
                'mascotas.nombre', 'mascotas.sexo', 'mascotas.fecha_nacimiento',
                'mascotas.color', 'mascotas.peso_kg', 'mascotas.foto',
            ])
            ->join('duenos', 'mascotas.dueno_id', '=', 'duenos.id')
            ->join('razas', 'mascotas.raza_id', '=', 'razas.id')
            ->join('especies', 'razas.especie_id', '=', 'especies.id');

        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('mascotas.nombre', 'like', "%{$nombre}%");
        }

        $dueno_id = trim((string) ($params['dueno_id'] ?? ''));
        if ($dueno_id !== '') {
            $query->where('mascotas.dueno_id', $dueno_id);
        }

        $raza_id = trim((string) ($params['raza_id'] ?? ''));
        if ($raza_id !== '') {
            $query->where('mascotas.raza_id', $raza_id);
        }

        $especie_id = trim((string) ($params['especie_id'] ?? ''));
        if ($especie_id !== '') {
            $query->where('especies.id', $especie_id);
        }

        $total = (clone $query)->count('mascotas.id');

        $query->orderBy('mascotas.nombre', 'asc');
        $rows = $query
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $rows,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }

    public function create(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];
        $dueno_id = filter_var($data['dueno_id'] ?? null, FILTER_VALIDATE_INT);
        if ($dueno_id === false || $dueno_id === null || $dueno_id < 1) {
            $errors['dueno_id'] = 'Debe ser un entero positivo.';
        }
        $values['dueno_id'] = $dueno_id;

        $raza_id = filter_var($data['raza_id'] ?? null, FILTER_VALIDATE_INT);
        if ($raza_id === false || $raza_id === null || $raza_id < 1) {
            $errors['raza_id'] = 'Debe ser un entero positivo.';
        }
        $values['raza_id'] = $raza_id;

        $nombre = trim((string) ($data['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 80) {
            $errors['nombre'] = 'Es obligatorio y debe tener máximo 80 caracteres.';
        }
        $values['nombre'] = $nombre;

        $sexo = $data['sexo'] ?? null;
        if (!in_array($sexo, ['Macho', 'Hembra'], true)) {
            $errors['sexo'] = 'Debe ser uno de: Macho, Hembra.';
        }
        $values['sexo'] = $sexo;

        $fecha_nacimiento = isset($data['fecha_nacimiento']) ? trim((string) $data['fecha_nacimiento']) : null;
        if ($fecha_nacimiento === '') {
            $fecha_nacimiento = null;
        }
        if ($fecha_nacimiento !== null) {
            $fecha_nacimiento_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_nacimiento);
            if ($fecha_nacimiento_dt === false || $fecha_nacimiento_dt->format('Y-m-d') !== $fecha_nacimiento) {
                $errors['fecha_nacimiento'] = 'Debe tener el formato Y-m-d.';
            }
        }
        $values['fecha_nacimiento'] = $fecha_nacimiento;

        $color = isset($data['color']) ? trim((string) $data['color']) : null;
        if ($color === '') {
            $color = null;
        }
        if ($color !== null && (mb_strlen($color) > 60)) {
            $errors['color'] = 'Debe tener máximo 60 caracteres.';
        }
        $values['color'] = $color;

        $peso_kg = isset($data['peso_kg']) && $data['peso_kg'] !== '' ? $data['peso_kg'] : null;
        if ($peso_kg !== null && (!is_numeric($peso_kg) || (float) $peso_kg < 0)) {
            $errors['peso_kg'] = 'Debe ser un número mayor o igual a 0.';
        } elseif ($peso_kg !== null) {
            $peso_kg = round((float) $peso_kg, 2);
        }
        $values['peso_kg'] = $peso_kg;
        if ($errors === []) {
            $merged = $values;
            $ignoreId = null;
            if (!empty($merged['fecha_nacimiento']) && $merged['fecha_nacimiento'] > date('Y-m-d')) {
                $errors['fecha_nacimiento'] = 'No puede ser una fecha futura.';
            }
            if (isset($merged['peso_kg']) && (float) $merged['peso_kg'] > 999.99) {
                $errors['peso_kg'] = 'Debe ser menor o igual a 999.99.';
            }
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row = MascotaModel::create($values);
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                return $this->json($response, ['error' => 'Ya existe un registro con esos datos.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }
            if ($code === 3819) {
                return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $row->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $row = MascotaModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Mascota no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $values = [];

        if (array_key_exists('dueno_id', $data)) {
            $dueno_id = filter_var($data['dueno_id'] ?? null, FILTER_VALIDATE_INT);
            if ($dueno_id === false || $dueno_id === null || $dueno_id < 1) {
                $errors['dueno_id'] = 'Debe ser un entero positivo.';
            }
            $values['dueno_id'] = $dueno_id;
        }

        if (array_key_exists('raza_id', $data)) {
            $raza_id = filter_var($data['raza_id'] ?? null, FILTER_VALIDATE_INT);
            if ($raza_id === false || $raza_id === null || $raza_id < 1) {
                $errors['raza_id'] = 'Debe ser un entero positivo.';
            }
            $values['raza_id'] = $raza_id;
        }

        if (array_key_exists('nombre', $data)) {
            $nombre = trim((string) ($data['nombre'] ?? ''));
            if ($nombre === '' || mb_strlen($nombre) > 80) {
                $errors['nombre'] = 'Es obligatorio y debe tener máximo 80 caracteres.';
            }
            $values['nombre'] = $nombre;
        }

        if (array_key_exists('sexo', $data)) {
            $sexo = $data['sexo'] ?? null;
            if (!in_array($sexo, ['Macho', 'Hembra'], true)) {
                $errors['sexo'] = 'Debe ser uno de: Macho, Hembra.';
            }
            $values['sexo'] = $sexo;
        }

        if (array_key_exists('fecha_nacimiento', $data)) {
            $fecha_nacimiento = isset($data['fecha_nacimiento']) ? trim((string) $data['fecha_nacimiento']) : null;
            if ($fecha_nacimiento === '') {
                $fecha_nacimiento = null;
            }
            if ($fecha_nacimiento !== null) {
                $fecha_nacimiento_dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_nacimiento);
                if ($fecha_nacimiento_dt === false || $fecha_nacimiento_dt->format('Y-m-d') !== $fecha_nacimiento) {
                    $errors['fecha_nacimiento'] = 'Debe tener el formato Y-m-d.';
                }
            }
            $values['fecha_nacimiento'] = $fecha_nacimiento;
        }

        if (array_key_exists('color', $data)) {
            $color = isset($data['color']) ? trim((string) $data['color']) : null;
            if ($color === '') {
                $color = null;
            }
            if ($color !== null && (mb_strlen($color) > 60)) {
                $errors['color'] = 'Debe tener máximo 60 caracteres.';
            }
            $values['color'] = $color;
        }

        if (array_key_exists('peso_kg', $data)) {
            $peso_kg = isset($data['peso_kg']) && $data['peso_kg'] !== '' ? $data['peso_kg'] : null;
            if ($peso_kg !== null && (!is_numeric($peso_kg) || (float) $peso_kg < 0)) {
                $errors['peso_kg'] = 'Debe ser un número mayor o igual a 0.';
            } elseif ($peso_kg !== null) {
                $peso_kg = round((float) $peso_kg, 2);
            }
            $values['peso_kg'] = $peso_kg;
        }
        if ($errors === []) {
            $merged = array_merge($row->getAttributes(), $values);
            $ignoreId = $row->id;
            if (!empty($merged['fecha_nacimiento']) && $merged['fecha_nacimiento'] > date('Y-m-d')) {
                $errors['fecha_nacimiento'] = 'No puede ser una fecha futura.';
            }
            if (isset($merged['peso_kg']) && (float) $merged['peso_kg'] > 999.99) {
                $errors['peso_kg'] = 'Debe ser menor o igual a 999.99.';
            }
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $row->fill($values)->save();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                return $this->json($response, ['error' => 'Ya existe un registro con esos datos.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }
            if ($code === 3819) {
                return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $row->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $row = MascotaModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Mascota no encontrada.'], 404);
        }

        // Una mascota con citas no se elimina: queda su historial clínico.
        if ($eloquent->table('citas')->where('mascota_id', $row->id)->exists()) {
            return $this->json($response,
                ['error' => 'No se puede eliminar la mascota porque tiene citas registradas.'], 409);
        }

        try {
            $row->delete();
        } catch (QueryException $exception) {
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $message = (string) ($exception->errorInfo[2] ?? '');

            if ($code === 1062) {
                return $this->json($response, ['error' => 'Ya existe un registro con esos datos.'], 409);
            }
            if ($code === 1451) {
                return $this->json($response, ['error' => 'No se puede eliminar porque tiene registros relacionados.'], 409);
            }
            if ($code === 1452) {
                return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
            }
            if ($code === 3819) {
                return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
            }

            throw $exception;
        }

        foreach (glob(self::PHOTO_DIR . '/' . (int) $args['id'] . '.*') ?: [] as $file) {
            @unlink($file);
        }

        return $this->json($response, ['message' => 'Mascota eliminada exitosamente'], 200);
    }

    /** Guarda la foto de la mascota (multipart/form-data, campo "foto"; jpg, png o webp, máx. 5 MB). */
    public function uploadPhoto(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $mascota = MascotaModel::find($args['id']);

        if ($mascota === null) {
            return $this->json($response, ['error' => 'Mascota no encontrada.'], 404);
        }

        $file = $request->getUploadedFiles()['foto'] ?? null;
        if ($file === null || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json($response, ['errors' => ['foto' => 'Debe enviar un archivo en el campo "foto".']], 422);
        }
        if ($file->getSize() > self::PHOTO_MAX_BYTES) {
            return $this->json($response, ['errors' => ['foto' => 'La imagen no puede superar los 5 MB.']], 422);
        }

        // El tipo se determina por el contenido real del archivo, no por lo que declara el cliente.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer((string) $file->getStream());
        if (!isset(self::PHOTO_TYPES[$mime])) {
            return $this->json($response, ['errors' => ['foto' => 'Solo se permiten imágenes jpg, png o webp.']], 422);
        }

        if (!is_dir(self::PHOTO_DIR)) {
            mkdir(self::PHOTO_DIR, 0775, true);
        }
        foreach (glob(self::PHOTO_DIR . '/' . $mascota->id . '.*') ?: [] as $old) {
            @unlink($old);
        }
        $name = $mascota->id . '.' . self::PHOTO_TYPES[$mime];
        $file->moveTo(self::PHOTO_DIR . '/' . $name);

        $mascota->foto = 'uploads/mascotas/' . $name;
        $mascota->save();

        return $this->json($response, ['data' => ['id' => (int) $mascota->id, 'foto' => $mascota->foto]], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
