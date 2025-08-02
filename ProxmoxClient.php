<?php

namespace App\Lib;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * Proxmox VE API Client для Laravel
 * 
 * Основной класс для работы с Proxmox VE API
 * Документация API: https://pve.proxmox.com/pve-docs/api-viewer/
 */
class ProxmoxClient
{
    protected $client;
    protected $baseUrl;
    protected $username;
    protected $password;
    protected $realm;
    protected $ticket;
    protected $csrfToken;
    protected $verifySSL;
    
    /**
     * Конструктор клиента Proxmox
     * 
     * @param string $host Хост Proxmox сервера
     * @param string $username Имя пользователя
     * @param string $password Пароль
     * @param string $realm Realm (по умолчанию 'pam')
     * @param int $port Порт (по умолчанию 8006)
     * @param bool $verifySSL Проверять SSL сертификат (по умолчанию false)
     */
    public function __construct(
        string $host,
        string $username,
        string $password,
        string $realm = 'pam',
        int $port = 8006,
        bool $verifySSL = false
    ) {
        $this->baseUrl = "https://{$host}:{$port}/api2/json";
        $this->username = $username;
        $this->password = $password;
        $this->realm = $realm;
        $this->verifySSL = $verifySSL;
        
        $this->client = new Client([
            'verify' => $this->verifySSL,
            'timeout' => 30,
        ]);
    }
    
    /**
     * Аутентификация в Proxmox API
     * Получает ticket и CSRF токен для дальнейших запросов
     * 
     * @return bool
     * @throws \Exception
     */
    public function authenticate(): bool
    {
        try {
            $response = $this->client->post($this->baseUrl . '/access/ticket', [
                'form_params' => [
                    'username' => $this->username . '@' . $this->realm,
                    'password' => $this->password,
                ]
            ]);
            
            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['data'])) {
                $this->ticket = $data['data']['ticket'];
                $this->csrfToken = $data['data']['CSRFPreventionToken'];
                return true;
            }
            
            throw new \Exception('Не удалось получить токен аутентификации');
            
        } catch (RequestException $e) {
            Log::error('Ошибка аутентификации Proxmox: ' . $e->getMessage());
            throw new \Exception('Ошибка аутентификации: ' . $e->getMessage());
        }
    }
    
    /**
     * Выполнение GET запроса к API
     * 
     * @param string $endpoint Эндпоинт API
     * @param array $params Параметры запроса
     * @return array
     * @throws \Exception
     */
    public function get(string $endpoint, array $params = []): array
    {
        return $this->request('GET', $endpoint, $params);
    }
    
    /**
     * Выполнение POST запроса к API
     * 
     * @param string $endpoint Эндпоинт API
     * @param array $data Данные для отправки
     * @return array
     * @throws \Exception
     */
    public function post(string $endpoint, array $data = []): array
    {
        return $this->request('POST', $endpoint, $data);
    }
    
    /**
     * Выполнение PUT запроса к API
     * 
     * @param string $endpoint Эндпоинт API
     * @param array $data Данные для отправки
     * @return array
     * @throws \Exception
     */
    public function put(string $endpoint, array $data = []): array
    {
        return $this->request('PUT', $endpoint, $data);
    }
    
    /**
     * Выполнение DELETE запроса к API
     * 
     * @param string $endpoint Эндпоинт API
     * @param array $params Параметры запроса
     * @return array
     * @throws \Exception
     */
    public function delete(string $endpoint, array $params = []): array
    {
        return $this->request('DELETE', $endpoint, $params);
    }
    
    /**
     * Универсальный метод для выполнения HTTP запросов
     * 
     * @param string $method HTTP метод
     * @param string $endpoint Эндпоинт API
     * @param array $data Данные запроса
     * @return array
     * @throws \Exception
     */
    protected function request(string $method, string $endpoint, array $data = []): array
    {
        if (!$this->ticket) {
            $this->authenticate();
        }
        
        $url = $this->baseUrl . $endpoint;
        $options = [
            'headers' => [
                'Cookie' => 'PVEAuthCookie=' . $this->ticket,
            ]
        ];
        
        // Добавляем CSRF токен для операций записи
        if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
            $options['headers']['CSRFPreventionToken'] = $this->csrfToken;
        }
        
        // Добавляем данные в зависимости от метода
        if ($method === 'GET' && !empty($data)) {
            $options['query'] = $data;
        } elseif (in_array($method, ['POST', 'PUT']) && !empty($data)) {
            $options['form_params'] = $data;
        } elseif ($method === 'DELETE' && !empty($data)) {
            $options['query'] = $data;
        }
        
        try {
            $response = $this->client->request($method, $url, $options);
            $responseData = json_decode($response->getBody()->getContents(), true);
            
            return $responseData['data'] ?? $responseData;
            
        } catch (RequestException $e) {
            $errorMessage = 'Ошибка запроса к Proxmox API: ' . $e->getMessage();
            
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                $errorData = json_decode($responseBody, true);
                
                if (isset($errorData['errors'])) {
                    $errorMessage .= ' - ' . implode(', ', $errorData['errors']);
                }
            }
            
            Log::error($errorMessage);
            throw new \Exception($errorMessage);
        }
    }
    
    /**
     * Получить информацию о версии API
     * 
     * @return array
     */
    public function getVersion(): array
    {
        return $this->get('/version');
    }
    
    /**
     * Получить список доступных ресурсов API
     * 
     * @return array
     */
    public function getResources(): array
    {
        return $this->get('/');
    }
}