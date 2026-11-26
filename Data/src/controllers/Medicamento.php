<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Marca;
use App\Models\Medicamento as MedicamentoModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

// Inventario de medicamentos. El stock solo cambia con una entrada (compra al proveedor)
// o cuando se entrega un medicamento en una cita (CitaMedicamento).
class Medicamento {

    public const PRESENTACIONES = ['Tableta', 'Tableta masticable', 'Cápsula', 'Jarabe', 'Suspensión oral',
        'Inyectable', 'Pipeta', 'Gotas', 'Crema', 'Shampoo', 'Collar'];

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $row = $this->consulta()->where('medicamentos.id', $args['id'])->first();

            if ($row === null) {
                return $this->json($response, ['error' => 'Medicamento no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $row->toArray()], 200);
        }

        $query = $this->filtros($this->consulta(), $request->getQueryParams());
        $rows = $query->orderBy('medicamentos.nombre')->orderBy('medicamentos.contenido')->get()->toArray();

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

        $query = $this->filtros($this->consulta(), $request->getQueryParams());
        $total = (clone $query)->count('medicamentos.id');

        $rows = $query
            ->orderBy('medicamentos.nombre')
            ->orderBy('medicamentos.contenido')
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
        $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        [$values, $errors] = $this->valores($data, false);

        // Existencias iniciales (opcional); después solo se suman con una entrada
        $stock = $data['stock'] ?? 0;
        if (filter_var($stock, FILTER_VALIDATE_INT) === false || (int) $stock < 0) {
            $errors['stock'] = 'Debe ser un número entero mayor o igual a 0.';
        }
        $values['stock'] = (int) $stock;

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $values['marca_id'] = $this->marcaId($values['marca']);
            unset($values['marca']);
            $row = MedicamentoModel::create($values);
        } catch (QueryException $exception) {
            return $this->errorBd($response, $exception);
        }

        return $this->json($response, ['data' => $this->consulta()->where('medicamentos.id', $row->id)->first()?->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $row = MedicamentoModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Medicamento no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (array_key_exists('stock', $data)) {
            return $this->json($response,
                ['errors' => ['stock' => 'Las existencias se cambian con una entrada de inventario, no al editar.']], 422);
        }

        [$values, $errors] = $this->valores($data, true);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        if ($values === []) {
            return $this->json($response, ['error' => 'No se recibió ningún campo para actualizar.'], 422);
        }

        try {
            if (array_key_exists('marca', $values)) {
                $values['marca_id'] = $this->marcaId($values['marca']);
                unset($values['marca']);
            }
            $row->fill($values)->save();
        } catch (QueryException $exception) {
            return $this->errorBd($response, $exception);
        }

        return $this->json($response, ['data' => $this->consulta()->where('medicamentos.id', $row->id)->first()?->toArray()], 200);
    }

    // Entrada de inventario: suma unidades al stock (compra al proveedor)
    public function entrada(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $row = MedicamentoModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Medicamento no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $cantidad = filter_var(is_array($data) ? ($data['cantidad'] ?? null) : null, FILTER_VALIDATE_INT);
        if ($cantidad === false || $cantidad === null || $cantidad < 1 || $cantidad > 10000) {
            return $this->json($response, ['errors' => ['cantidad' => 'Debe ser un número entero entre 1 y 10000.']], 422);
        }

        // Se suma en la base para no perder unidades si dos personas registran a la vez
        $eloquent->table('medicamentos')->where('id', $row->id)->increment('stock', $cantidad);

        return $this->json($response, [
            'message' => "Se agregaron {$cantidad} unidades.",
            'data' => $this->consulta()->where('medicamentos.id', $row->id)->first()?->toArray(),
        ], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $row = MedicamentoModel::find($args['id']);

        if ($row === null) {
            return $this->json($response, ['error' => 'Medicamento no encontrado.'], 404);
        }

        // Si ya se recetó o se vendió, se conserva para el historial: se desactiva en lugar de eliminarlo
        if ($eloquent->table('cita_medicamentos')->where('medicamento_id', $row->id)->exists()
            || $eloquent->table('venta_detalles')->where('medicamento_id', $row->id)->exists()) {
            return $this->json($response,
                ['error' => 'No se puede eliminar el medicamento porque ya se recetó o se vendió. Desactívelo en su lugar.'], 409);
        }

        $row->delete();

        return $this->json($response, ['message' => 'Medicamento eliminado exitosamente'], 200);
    }

    // Marcas registradas (para sugerir al escribir la marca)
    public function marcas(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $rows = Marca::query()->orderBy('nombre')->get()->toArray();

        return $this->json($response, ['data' => $rows], 200);
    }

    // Medicamento con el nombre de su marca y si está por debajo del mínimo
    private function consulta() {
        return MedicamentoModel::query()
            ->select([
                'medicamentos.id', 'medicamentos.nombre', 'medicamentos.marca_id', 'marcas.nombre as marca',
                'medicamentos.presentacion', 'medicamentos.contenido', 'medicamentos.precio',
                'medicamentos.stock', 'medicamentos.stock_minimo', 'medicamentos.activo',
                'medicamentos.venta_libre',
            ])
            ->selectRaw('(medicamentos.stock <= medicamentos.stock_minimo) AS stock_bajo')
            ->join('marcas', 'medicamentos.marca_id', '=', 'marcas.id');
    }

    private function filtros($query, array $params) {
        $nombre = trim((string) ($params['nombre'] ?? ''));
        if ($nombre !== '') {
            $query->where('medicamentos.nombre', 'like', "%{$nombre}%");
        }

        $marca = trim((string) ($params['marca'] ?? ''));
        if ($marca !== '') {
            $query->where('marcas.nombre', 'like', "%{$marca}%");
        }

        $activo = (($params['activo'] ?? '') === '' ? null
            : filter_var($params['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($activo !== null) {
            $query->where('medicamentos.activo', $activo);
        }

        // Catálogo de la tienda en línea: solo productos de venta libre
        $libre = (($params['venta_libre'] ?? '') === '' ? null
            : filter_var($params['venta_libre'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($libre !== null) {
            $query->where('medicamentos.venta_libre', $libre);
        }

        $conStock = (($params['con_stock'] ?? '') === '' ? null
            : filter_var($params['con_stock'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($conStock === true) {
            $query->where('medicamentos.stock', '>', 0);
        }

        $bajo = (($params['stock_bajo'] ?? '') === '' ? null
            : filter_var($params['stock_bajo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        if ($bajo === true) {
            $query->whereColumn('medicamentos.stock', '<=', 'medicamentos.stock_minimo');
        }

        return $query;
    }

    // Valida los campos editables. Con $parcial solo revisa los que vengan en el cuerpo.
    private function valores(array $data, bool $parcial): array {
        $values = [];
        $errors = [];

        $textos = ['nombre' => 100, 'marca' => 80, 'contenido' => 60];
        foreach ($textos as $campo => $max) {
            if ($parcial && !array_key_exists($campo, $data)) {
                continue;
            }
            $valor = trim((string) ($data[$campo] ?? ''));
            if ($valor === '' || mb_strlen($valor) > $max) {
                $errors[$campo] = "Es obligatorio y debe tener máximo {$max} caracteres.";
            }
            $values[$campo] = $valor;
        }

        if (!$parcial || array_key_exists('presentacion', $data)) {
            $presentacion = (string) ($data['presentacion'] ?? '');
            if (!in_array($presentacion, self::PRESENTACIONES, true)) {
                $errors['presentacion'] = 'Debe ser una de: ' . implode(', ', self::PRESENTACIONES) . '.';
            }
            $values['presentacion'] = $presentacion;
        }

        if (!$parcial || array_key_exists('precio', $data)) {
            $precio = $data['precio'] ?? null;
            if (!is_numeric($precio) || (float) $precio < 0 || (float) $precio > 99999999.99) {
                $errors['precio'] = 'Debe ser un número entre 0 y 99999999.99.';
            } else {
                $values['precio'] = round((float) $precio, 2);
            }
        }

        if (!$parcial || array_key_exists('stock_minimo', $data)) {
            $minimo = $data['stock_minimo'] ?? 5;
            if (filter_var($minimo, FILTER_VALIDATE_INT) === false || (int) $minimo < 0) {
                $errors['stock_minimo'] = 'Debe ser un número entero mayor o igual a 0.';
            }
            $values['stock_minimo'] = (int) $minimo;
        }

        foreach (['activo', 'venta_libre'] as $campo) {
            if (array_key_exists($campo, $data)) {
                $valor = filter_var($data[$campo], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($valor === null) {
                    $errors[$campo] = 'Debe ser verdadero o falso.';
                }
                $values[$campo] = $valor;
            }
        }

        return [$values, $errors];
    }

    // Busca la marca por nombre; si no existe la crea (así queda una sola fila por marca)
    private function marcaId(string $nombre): int {
        return (int) Marca::query()->firstOrCreate(['nombre' => $nombre])->id;
    }

    private function errorBd(Response $response, QueryException $exception): Response {
        $code = (int) ($exception->errorInfo[1] ?? 0);

        if ($code === 1062) {
            return $this->json($response,
                ['error' => 'Ya existe un medicamento con ese nombre, marca, presentación y contenido.'], 409);
        }
        if ($code === 1452) {
            return $this->json($response, ['error' => 'Uno de los registros referenciados no existe.'], 422);
        }
        if ($code === 3819) {
            return $this->json($response, ['error' => 'Alguno de los valores no cumple las restricciones de la base de datos.'], 422);
        }

        throw $exception;
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode($payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
