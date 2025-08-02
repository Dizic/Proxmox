<?php

namespace App\Lib;

/**
 * Класс для работы с кластером Proxmox VE
 * 
 * Предоставляет методы для управления кластером
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/cluster
 */
class ProxmoxCluster
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    /**
     * Получить информацию о кластере
     * 
     * @return array
     */
    public function getClusterInfo(): array
    {
        return $this->client->get('/cluster');
    }
    
    /**
     * Получить статус кластера
     * 
     * @return array
     */
    public function getClusterStatus(): array
    {
        return $this->client->get('/cluster/status');
    }
    
    /**
     * Получить ресурсы кластера
     * 
     * @param string $type Тип ресурса (vm, node, storage)
     * @return array
     */
    public function getClusterResources(string $type = null): array
    {
        $params = [];
        if ($type) $params['type'] = $type;
        
        return $this->client->get('/cluster/resources', $params);
    }
    
    /**
     * Получить задачи кластера
     * 
     * @param array $params Параметры фильтрации
     * @return array
     */
    public function getClusterTasks(array $params = []): array
    {
        return $this->client->get('/cluster/tasks', $params);
    }
    
    /**
     * Получить следующий доступный VMID
     * 
     * @param int $vmid Начальный VMID (опционально)
     * @return array
     */
    public function getNextVmid(int $vmid = null): array
    {
        $params = [];
        if ($vmid) $params['vmid'] = $vmid;
        
        return $this->client->get('/cluster/nextid', $params);
    }
    
    /**
     * Получить опции кластера
     * 
     * @return array
     */
    public function getClusterOptions(): array
    {
        return $this->client->get('/cluster/options');
    }
    
    /**
     * Обновить опции кластера
     * 
     * @param array $options Новые опции
     * @return array
     */
    public function updateClusterOptions(array $options): array
    {
        return $this->client->put('/cluster/options', $options);
    }
    
    /**
     * Получить конфигурацию кластера
     * 
     * @return array
     */
    public function getClusterConfig(): array
    {
        return $this->client->get('/cluster/config');
    }
    
    /**
     * Получить список узлов кластера
     * 
     * @return array
     */
    public function getClusterNodes(): array
    {
        return $this->client->get('/cluster/config/nodes');
    }
    
    /**
     * Добавить узел в кластер
     * 
     * @param array $nodeConfig Конфигурация узла
     * @return array
     */
    public function addClusterNode(array $nodeConfig): array
    {
        return $this->client->post('/cluster/config/nodes', $nodeConfig);
    }
    
    /**
     * Удалить узел из кластера
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function removeClusterNode(string $node): array
    {
        return $this->client->delete("/cluster/config/nodes/{$node}");
    }
    
    /**
     * Получить конфигурацию Totem
     * 
     * @return array
     */
    public function getTotemConfig(): array
    {
        return $this->client->get('/cluster/config/totem');
    }
    
    /**
     * Получить список групп высокой доступности
     * 
     * @return array
     */
    public function getHAGroups(): array
    {
        return $this->client->get('/cluster/ha/groups');
    }
    
    /**
     * Создать группу высокой доступности
     * 
     * @param array $groupConfig Конфигурация группы
     * @return array
     */
    public function createHAGroup(array $groupConfig): array
    {
        return $this->client->post('/cluster/ha/groups', $groupConfig);
    }
    
    /**
     * Получить информацию о группе HA
     * 
     * @param string $group Имя группы
     * @return array
     */
    public function getHAGroup(string $group): array
    {
        return $this->client->get("/cluster/ha/groups/{$group}");
    }
    
    /**
     * Обновить группу высокой доступности
     * 
     * @param string $group Имя группы
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateHAGroup(string $group, array $config): array
    {
        return $this->client->put("/cluster/ha/groups/{$group}", $config);
    }
    
    /**
     * Удалить группу высокой доступности
     * 
     * @param string $group Имя группы
     * @return array
     */
    public function deleteHAGroup(string $group): array
    {
        return $this->client->delete("/cluster/ha/groups/{$group}");
    }
    
    /**
     * Получить список ресурсов высокой доступности
     * 
     * @param string $type Тип ресурса
     * @return array
     */
    public function getHAResources(string $type = null): array
    {
        $params = [];
        if ($type) $params['type'] = $type;
        
        return $this->client->get('/cluster/ha/resources', $params);
    }
    
    /**
     * Создать ресурс высокой доступности
     * 
     * @param array $resourceConfig Конфигурация ресурса
     * @return array
     */
    public function createHAResource(array $resourceConfig): array
    {
        return $this->client->post('/cluster/ha/resources', $resourceConfig);
    }
    
    /**
     * Получить информацию о ресурсе HA
     * 
     * @param string $sid ID ресурса
     * @return array
     */
    public function getHAResource(string $sid): array
    {
        return $this->client->get("/cluster/ha/resources/{$sid}");
    }
    
    /**
     * Обновить ресурс высокой доступности
     * 
     * @param string $sid ID ресурса
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateHAResource(string $sid, array $config): array
    {
        return $this->client->put("/cluster/ha/resources/{$sid}", $config);
    }
    
    /**
     * Удалить ресурс высокой доступности
     * 
     * @param string $sid ID ресурса
     * @return array
     */
    public function deleteHAResource(string $sid): array
    {
        return $this->client->delete("/cluster/ha/resources/{$sid}");
    }
    
    /**
     * Получить статус высокой доступности
     * 
     * @return array
     */
    public function getHAStatus(): array
    {
        return $this->client->get('/cluster/ha/status/current');
    }
    
    /**
     * Получить статус менеджера HA
     * 
     * @return array
     */
    public function getHAManagerStatus(): array
    {
        return $this->client->get('/cluster/ha/status/manager_status');
    }
    
    /**
     * Получить список заданий резервного копирования
     * 
     * @return array
     */
    public function getBackupJobs(): array
    {
        return $this->client->get('/cluster/backup');
    }
    
    /**
     * Создать задание резервного копирования
     * 
     * @param array $jobConfig Конфигурация задания
     * @return array
     */
    public function createBackupJob(array $jobConfig): array
    {
        return $this->client->post('/cluster/backup', $jobConfig);
    }
    
    /**
     * Получить информацию о задании резервного копирования
     * 
     * @param string $id ID задания
     * @return array
     */
    public function getBackupJob(string $id): array
    {
        return $this->client->get("/cluster/backup/{$id}");
    }
    
    /**
     * Обновить задание резервного копирования
     * 
     * @param string $id ID задания
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateBackupJob(string $id, array $config): array
    {
        return $this->client->put("/cluster/backup/{$id}", $config);
    }
    
    /**
     * Удалить задание резервного копирования
     * 
     * @param string $id ID задания
     * @return array
     */
    public function deleteBackupJob(string $id): array
    {
        return $this->client->delete("/cluster/backup/{$id}");
    }
    
    /**
     * Получить список правил репликации
     * 
     * @return array
     */
    public function getReplicationJobs(): array
    {
        return $this->client->get('/cluster/replication');
    }
    
    /**
     * Создать правило репликации
     * 
     * @param array $replicationConfig Конфигурация репликации
     * @return array
     */
    public function createReplicationJob(array $replicationConfig): array
    {
        return $this->client->post('/cluster/replication', $replicationConfig);
    }
    
    /**
     * Получить информацию о правиле репликации
     * 
     * @param string $id ID правила
     * @return array
     */
    public function getReplicationJob(string $id): array
    {
        return $this->client->get("/cluster/replication/{$id}");
    }
    
    /**
     * Обновить правило репликации
     * 
     * @param string $id ID правила
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateReplicationJob(string $id, array $config): array
    {
        return $this->client->put("/cluster/replication/{$id}", $config);
    }
    
    /**
     * Удалить правило репликации
     * 
     * @param string $id ID правила
     * @return array
     */
    public function deleteReplicationJob(string $id): array
    {
        return $this->client->delete("/cluster/replication/{$id}");
    }
    
    /**
     * Получить лог кластера
     * 
     * @param int $max Максимальное количество записей
     * @return array
     */
    public function getClusterLog(int $max = 50): array
    {
        return $this->client->get('/cluster/log', ['max' => $max]);
    }
}