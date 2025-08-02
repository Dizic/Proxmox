<?php

namespace App\Lib;

/**
 * Класс для работы с узлами Proxmox VE
 * 
 * Предоставляет методы для управления узлами кластера
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/nodes
 */
class ProxmoxNodes
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    /**
     * Получить список всех узлов кластера
     * 
     * @return array
     */
    public function getNodes(): array
    {
        return $this->client->get('/nodes');
    }
    
    /**
     * Получить информацию о конкретном узле
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNode(string $node): array
    {
        return $this->client->get("/nodes/{$node}");
    }
    
    /**
     * Получить статус узла
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNodeStatus(string $node): array
    {
        return $this->client->get("/nodes/{$node}/status");
    }
    
    /**
     * Получить информацию о версии узла
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNodeVersion(string $node): array
    {
        return $this->client->get("/nodes/{$node}/version");
    }
    
    /**
     * Получить информацию о времени узла
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNodeTime(string $node): array
    {
        return $this->client->get("/nodes/{$node}/time");
    }
    
    /**
     * Установить время узла
     * 
     * @param string $node Имя узла
     * @param string $timezone Часовой пояс
     * @return array
     */
    public function setNodeTime(string $node, string $timezone): array
    {
        return $this->client->put("/nodes/{$node}/time", [
            'timezone' => $timezone
        ]);
    }
    
    /**
     * Получить список задач узла
     * 
     * @param string $node Имя узла
     * @param array $params Параметры фильтрации
     * @return array
     */
    public function getNodeTasks(string $node, array $params = []): array
    {
        return $this->client->get("/nodes/{$node}/tasks", $params);
    }
    
    /**
     * Получить информацию о конкретной задаче
     * 
     * @param string $node Имя узла
     * @param string $upid UPID задачи
     * @return array
     */
    public function getNodeTask(string $node, string $upid): array
    {
        return $this->client->get("/nodes/{$node}/tasks/{$upid}");
    }
    
    /**
     * Получить статус задачи
     * 
     * @param string $node Имя узла
     * @param string $upid UPID задачи
     * @return array
     */
    public function getNodeTaskStatus(string $node, string $upid): array
    {
        return $this->client->get("/nodes/{$node}/tasks/{$upid}/status");
    }
    
    /**
     * Получить лог задачи
     * 
     * @param string $node Имя узла
     * @param string $upid UPID задачи
     * @param array $params Параметры (start, limit)
     * @return array
     */
    public function getNodeTaskLog(string $node, string $upid, array $params = []): array
    {
        return $this->client->get("/nodes/{$node}/tasks/{$upid}/log", $params);
    }
    
    /**
     * Остановить задачу
     * 
     * @param string $node Имя узла
     * @param string $upid UPID задачи
     * @return array
     */
    public function stopNodeTask(string $node, string $upid): array
    {
        return $this->client->delete("/nodes/{$node}/tasks/{$upid}");
    }
    
    /**
     * Получить информацию о сети узла
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNodeNetwork(string $node): array
    {
        return $this->client->get("/nodes/{$node}/network");
    }
    
    /**
     * Создать сетевой интерфейс
     * 
     * @param string $node Имя узла
     * @param array $config Конфигурация интерфейса
     * @return array
     */
    public function createNodeNetworkInterface(string $node, array $config): array
    {
        return $this->client->post("/nodes/{$node}/network", $config);
    }
    
    /**
     * Получить конфигурацию сетевого интерфейса
     * 
     * @param string $node Имя узла
     * @param string $iface Имя интерфейса
     * @return array
     */
    public function getNodeNetworkInterface(string $node, string $iface): array
    {
        return $this->client->get("/nodes/{$node}/network/{$iface}");
    }
    
    /**
     * Обновить конфигурацию сетевого интерфейса
     * 
     * @param string $node Имя узла
     * @param string $iface Имя интерфейса
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateNodeNetworkInterface(string $node, string $iface, array $config): array
    {
        return $this->client->put("/nodes/{$node}/network/{$iface}", $config);
    }
    
    /**
     * Удалить сетевой интерфейс
     * 
     * @param string $node Имя узла
     * @param string $iface Имя интерфейса
     * @return array
     */
    public function deleteNodeNetworkInterface(string $node, string $iface): array
    {
        return $this->client->delete("/nodes/{$node}/network/{$iface}");
    }
    
    /**
     * Применить изменения сетевой конфигурации
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function reloadNodeNetwork(string $node): array
    {
        return $this->client->put("/nodes/{$node}/network");
    }
    
    /**
     * Получить информацию о DNS узла
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNodeDns(string $node): array
    {
        return $this->client->get("/nodes/{$node}/dns");
    }
    
    /**
     * Обновить настройки DNS узла
     * 
     * @param string $node Имя узла
     * @param array $config Конфигурация DNS
     * @return array
     */
    public function updateNodeDns(string $node, array $config): array
    {
        return $this->client->put("/nodes/{$node}/dns", $config);
    }
    
    /**
     * Перезагрузить узел
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function rebootNode(string $node): array
    {
        return $this->client->post("/nodes/{$node}/status", [
            'command' => 'reboot'
        ]);
    }
    
    /**
     * Выключить узел
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function shutdownNode(string $node): array
    {
        return $this->client->post("/nodes/{$node}/status", [
            'command' => 'shutdown'
        ]);
    }
    
    /**
     * Получить информацию о хранилищах узла
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getNodeStorage(string $node): array
    {
        return $this->client->get("/nodes/{$node}/storage");
    }
    
    /**
     * Получить информацию о конкретном хранилище узла
     * 
     * @param string $node Имя узла
     * @param string $storage Имя хранилища
     * @return array
     */
    public function getNodeStorageInfo(string $node, string $storage): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}");
    }
    
    /**
     * Получить содержимое хранилища
     * 
     * @param string $node Имя узла
     * @param string $storage Имя хранилища
     * @param array $params Параметры фильтрации
     * @return array
     */
    public function getNodeStorageContent(string $node, string $storage, array $params = []): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/content", $params);
    }
}