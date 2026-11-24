<?php
declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\AgendaService;
use App\Services\DataService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

// Prueba la regla de "cualquier veterinario = Medicina General" sin levantar la capa de datos:
// el DataService recibe un cliente HTTP falso que responde según la ruta pedida.
final class AgendaServiceTest extends TestCase
{
    private string $fecha;

    protected function setUp(): void
    {
        // Un lunes futuro: la clínica abre y no hay feriados en los datos falsos
        $this->fecha = (new \DateTimeImmutable('next monday'))->format('Y-m-d');
    }

    public function testCualquierVeterinarioAsignaMedicinaGeneral(): void
    {
        $agenda = $this->agenda([]);

        $resultado = $agenda->asignarVeterinario("{$this->fecha} 09:00:00", 10);

        // El 3 es el de Medicina General; antes se elegía el de menor id (dermatología)
        self::assertSame(3, $resultado['veterinario_id']);
        self::assertNull($resultado['motivo']);
    }

    public function testSiMedicinaGeneralEstaOcupadoNoAsignaUnEspecialista(): void
    {
        $agenda = $this->agenda([
            ['id' => 50, 'fecha_hora' => "{$this->fecha} 09:00:00", 'veterinario_id' => 3, 'mascota_id' => 99],
        ]);

        $resultado = $agenda->asignarVeterinario("{$this->fecha} 09:00:00", 10);

        self::assertNull($resultado['veterinario_id']);
        self::assertStringContainsString('Medicina General', (string) $resultado['motivo']);
    }

    public function testUnaRemisionBuscaEnLaEspecialidadIndicada(): void
    {
        $agenda = $this->agenda([]);

        $resultado = $agenda->asignarVeterinario("{$this->fecha} 09:00:00", 10, null, 'Dermatología');

        self::assertSame(1, $resultado['veterinario_id']);
    }

    public function testDisponibilidadFiltraPorEspecialidad(): void
    {
        $agenda = $this->agenda([]);

        $disponibilidad = $agenda->disponibilidad($this->fecha, null, null, null, 'Medicina General');

        self::assertCount(1, $disponibilidad['veterinarios']);
        self::assertSame(3, $disponibilidad['veterinarios'][0]['veterinario_id']);
        self::assertContains('09:00', $disponibilidad['horas']);
    }

    public function testDisponibilidadSinEspecialidadIncluyeATodos(): void
    {
        $agenda = $this->agenda([]);

        $disponibilidad = $agenda->disponibilidad($this->fecha, null, null);

        self::assertCount(3, $disponibilidad['veterinarios']);
    }

    // AgendaService con una capa de datos falsa
    private function agenda(array $citasDelDia): AgendaService
    {
        $veterinarios = [
            ['id' => 1, 'nombre_completo' => 'Sofía Chaves', 'especialidad' => 'Dermatología', 'activo' => 1],
            ['id' => 2, 'nombre_completo' => 'Andrés Vargas', 'especialidad' => 'Cirugía', 'activo' => 1],
            ['id' => 3, 'nombre_completo' => 'Daniela Mora', 'especialidad' => 'Medicina General', 'activo' => 1],
        ];
        $bloque = [['hora_inicio' => '08:00:00', 'hora_fin' => '12:00:00']];

        $handler = function (RequestInterface $request) use ($veterinarios, $bloque, $citasDelDia) {
            $ruta = $request->getUri()->getPath();
            $data = match (true) {
                str_ends_with($ruta, '/feriados') => [],
                str_ends_with($ruta, '/horarios-atencion') => $bloque,
                str_ends_with($ruta, '/horarios-veterinario') => $bloque,
                str_ends_with($ruta, '/ausencias-veterinario') => [],
                str_contains($ruta, '/citas/agenda/') => $citasDelDia,
                str_contains($ruta, '/veterinarios/filter/') => $veterinarios,
                default => null,
            };
            if ($data === null) {
                return new FulfilledPromise(new Response(404, [], '{"error":"no existe"}'));
            }
            return new FulfilledPromise(new Response(200, ['Content-Type' => 'application/json'],
                json_encode(['data' => $data])));
        };

        $cliente = new Client([
            'base_uri' => 'http://datos.prueba/api/',
            'handler' => HandlerStack::create($handler),
            'http_errors' => false,
        ]);
        $config = (object) ['api_data' => 'http://datos.prueba/api', 'timeout' => 1.0];

        return new AgendaService(new DataService($config, $cliente));
    }
}
