<?php
namespace App\Services;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Cliente HTTP hacia la capa de DATOS.
 *
 * Igual que en CitasMedicas: si existe INTERNAL_KEY se envía en la cabecera X-Internal-Key.
 * La capa de datos rechaza (403) cualquier petición que no la traiga, así solo la capa de
 * negocio puede usarla aunque el hosting le dé una URL pública.
 * El segundo parámetro permite pasar otro cliente en las pruebas unitarias.
 */
final class DataService {
    private ClientInterface $client;
    public function __construct(object $config, ?ClientInterface $client = null){
        $headers = ['Accept' => 'application/json'];
        $internalKey = $_ENV['INTERNAL_KEY'] ?? '';
        if ($internalKey !== '') {
            $headers['X-Internal-Key'] = $internalKey;
        }

        $this->client = $client ?? new Client([
            'base_uri' => rtrim($config->api_data, '/') . '/',
            'timeout' => $config->timeout,
            'connect_timeout' => $config->timeout,
            'http_errors' => false,
            'headers' => $headers
        ]);
    }

    public function get(string $path, array $query = []): ResponseInterface {
        return $this->client->request('GET', ltrim($path, '/'),
        ['query' => $query]);
    }

    public function filter(string $path, array $query = []): ResponseInterface {
        return $this->client->request('GET', ltrim($path, '/'),
        ['query' => $query]);
    }

    public function post(string $path, string $body): ResponseInterface {
        return $this->client->request('POST', ltrim($path, '/'),
        ['body' => $body, 
        'headers' => [
            'Content-Type' => 'application/json'
        ]
        ]);
    }
    
    public function put(string $path, string $body): ResponseInterface {
        return $this->client->request('PUT', ltrim($path, '/'),
        ['body' => $body, 
        'headers' => [
            'Content-Type' => 'application/json'
        ]
        ]);
    }

    public function delete(string $path): ResponseInterface {
        return $this->client->request('DELETE', ltrim($path,'/'));
    }

    // Archivo estático de la capa de datos (fotos de mascotas): "uploads/..." está fuera de /api
    public function archivo(string $ruta): ResponseInterface {
        return $this->client->request('GET', '../' . ltrim($ruta, '/'));
    }

    // Envía un archivo a la capa de datos como una foto de una mascota
    public function upload(string $path, string $field, StreamInterface $stream, string $filename): ResponseInterface {
        return $this->client->request('POST', ltrim($path, '/'),
        ['multipart' => [
            ['name' => $field, 'contents' => $stream, 'filename' => $filename]
        ]]);
    }
}
