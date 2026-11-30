<?php
namespace App\Services;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

// Cliente HTTP hacia la capa de datos (envía X-Internal-Key)
final class DataService {
    private ClientInterface $client;
    public function __construct(object $config, ?ClientInterface $client = null){
        $headers = ['Accept' => 'application/json'];
        $internalKey = $_ENV['INTERNAL_KEY'] ?? '';
        if ($internalKey !== '') {
            $headers['X-Internal-Key'] = $internalKey;
        }
         // En Render la capa de datos se apaga si no se usa
         // Mientras despierta responde con 503, así que se reintenta
     $pila = HandlerStack::create();
     $pila->push(Middleware::retry(
         fn(int $intentos, $peticion, $respuesta = null) => $intentos < 10 && $respuesta?->getStatusCode() === 503,
         fn(int $intentos) => 5000
     ));
        
        $this->client = $client ?? new Client([
            'base_uri' => rtrim($config->api_data, '/') . '/',
            'timeout' => $config->timeout,
            'connect_timeout' => $config->timeout,
            'http_errors' => false,
            'handler' => $pila,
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

    // Fotos (fuera de /api)
    public function archivo(string $ruta): ResponseInterface {
        return $this->client->request('GET', '../' . ltrim($ruta, '/'));
    }

    // Sube la foto de una mascota
    public function upload(string $path, string $field, StreamInterface $stream, string $filename): ResponseInterface {
        return $this->client->request('POST', ltrim($path, '/'),
        ['multipart' => [
            ['name' => $field, 'contents' => $stream, 'filename' => $filename]
        ]]);
    }
}
