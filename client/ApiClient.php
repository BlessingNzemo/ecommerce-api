<?php

declare(strict_types=1);

/**
 * Client HTTP simple pour l'API E-commerce
 * Utilise curl pour faire les appels API sans dépendances externes
 */
class ApiClient
{
    private string $baseUrl;
    private array $defaultHeaders;

    public function __construct(string $baseUrl = 'http://localhost/ecommerce-api/public')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->defaultHeaders = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
    }

    /**
     * Effectue un appel GET
     */
    public function get(string $endpoint, array $params = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        return $this->makeRequest('GET', $url);
    }

    /**
     * Effectue un appel POST
     */
    public function post(string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        return $this->makeRequest('POST', $url, $data);
    }

    /**
     * Effectue un appel PUT
     */
    public function put(string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        return $this->makeRequest('PUT', $url, $data);
    }

    /**
     * Effectue un appel DELETE
     */
    public function delete(string $endpoint): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        return $this->makeRequest('DELETE', $url);
    }

    /**
     * Upload un fichier
     */
    public function uploadFile(string $endpoint, string $filePath, string $fieldName = 'image'): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        
        if (!file_exists($filePath)) {
            throw new RuntimeException('Fichier non trouvé: ' . $filePath);
        }
        
        $curl = curl_init();
        
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                $fieldName => new CURLFile($filePath)
            ],
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => false, // Pour le développement local
            CURLOPT_USERAGENT => 'EcommerceAPI Client/1.0'
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        
        curl_close($curl);
        
        if ($response === false || !empty($error)) {
            throw new RuntimeException('Erreur cURL: ' . $error);
        }
        
        $decodedResponse = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Réponse JSON invalide');
        }
        
        $decodedResponse['_http_code'] = $httpCode;
        return $decodedResponse;
    }

    /**
     * Effectue une requête HTTP
     */
    private function makeRequest(string $method, string $url, array $data = []): array
    {
        $curl = curl_init();
        
        $headers = $this->defaultHeaders;
        
        $curlOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => false, // Pour le développement local
            CURLOPT_USERAGENT => 'EcommerceAPI Client/1.0'
        ];
        
        switch (strtoupper($method)) {
            case 'POST':
                $curlOptions[CURLOPT_POST] = true;
                if (!empty($data)) {
                    $curlOptions[CURLOPT_POSTFIELDS] = json_encode($data);
                }
                break;
                
            case 'PUT':
                $curlOptions[CURLOPT_CUSTOMREQUEST] = 'PUT';
                if (!empty($data)) {
                    $curlOptions[CURLOPT_POSTFIELDS] = json_encode($data);
                }
                break;
                
            case 'DELETE':
                $curlOptions[CURLOPT_CUSTOMREQUEST] = 'DELETE';
                break;
                
            case 'GET':
            default:
                // Pas de configuration spéciale pour GET
                break;
        }
        
        curl_setopt_array($curl, $curlOptions);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        
        curl_close($curl);
        
        if ($response === false || !empty($error)) {
            throw new RuntimeException('Erreur cURL: ' . $error);
        }
        
        $decodedResponse = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Réponse JSON invalide: ' . $response);
        }
        
        // Ajoute le code HTTP à la réponse
        $decodedResponse['_http_code'] = $httpCode;
        
        return $decodedResponse;
    }

    /**
     * Affiche une réponse API de manière lisible
     */
    public static function displayResponse(array $response): void
    {
        $httpCode = $response['_http_code'] ?? 0;
        unset($response['_http_code']);
        
        echo "=== RÉPONSE API (HTTP {$httpCode}) ===\n";
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
        echo str_repeat('=', 40) . "\n\n";
    }

    /**
     * Gère les erreurs d'API
     */
    public static function handleApiError(array $response): void
    {
        $httpCode = $response['_http_code'] ?? 0;
        
        if ($httpCode >= 400) {
            $errorMessage = $response['error']['message'] ?? 'Erreur inconnue';
            echo "❌ ERREUR API (HTTP {$httpCode}): {$errorMessage}\n";
            
            if (isset($response['error']['details'])) {
                echo "Détails:\n";
                foreach ($response['error']['details'] as $field => $detail) {
                    echo "  - {$field}: {$detail}\n";
                }
            }
            echo "\n";
        }
    }
}
