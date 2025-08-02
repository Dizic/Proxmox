<?php

namespace App\Lib;

/**
 * Класс для работы с пулами Proxmox VE
 * 
 * Предоставляет методы для управления пулами ресурсов
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/pools
 */
class ProxmoxPools
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    /**
     * Получить список пулов
     * 
     * @return array
     */
    public function getPoolsList(): array
    {
        return $this->client->get('/pools');
    }
    
    /**
     * Создать пул
     * 
     * @param string $poolid ID пула
     * @param string $comment Комментарий (опционально)
     * @return array
     */
    public function createPool(string $poolid, string $comment = null): array
    {
        $params = ['poolid' => $poolid];
        if ($comment) $params['comment'] = $comment;
        
        return $this->client->post('/pools', $params);
    }
    
    /**
     * Получить информацию о пуле
     * 
     * @param string $poolid ID пула
     * @param string $type Тип ресурсов (vm, storage)
     * @return array
     */
    public function getPool(string $poolid, string $type = null): array
    {
        $params = [];
        if ($type) $params['type'] = $type;
        
        return $this->client->get("/pools/{$poolid}", $params);
    }
    
    /**
     * Обновить пул
     * 
     * @param string $poolid ID пула
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updatePool(string $poolid, array $config): array
    {
        return $this->client->put("/pools/{$poolid}", $config);
    }
    
    /**
     * Удалить пул
     * 
     * @param string $poolid ID пула
     * @return array
     */
    public function deletePool(string $poolid): array
    {
        return $this->client->delete("/pools/{$poolid}");
    }
    
    /**
     * Добавить ресурсы в пул
     * 
     * @param string $poolid ID пула
     * @param array $resources Список ресурсов для добавления
     * @return array
     */
    public function addResourcesToPool(string $poolid, array $resources): array
    {
        $params = [];
        
        if (isset($resources['vms'])) {
            $params['vms'] = implode(',', $resources['vms']);
        }
        
        if (isset($resources['storage'])) {
            $params['storage'] = implode(',', $resources['storage']);
        }
        
        return $this->client->put("/pools/{$poolid}", $params);
    }
    
    /**
     * Удалить ресурсы из пула
     * 
     * @param string $poolid ID пула
     * @param array $resources Список ресурсов для удаления
     * @return array
     */
    public function removeResourcesFromPool(string $poolid, array $resources): array
    {
        $params = ['delete' => 1];
        
        if (isset($resources['vms'])) {
            $params['vms'] = implode(',', $resources['vms']);
        }
        
        if (isset($resources['storage'])) {
            $params['storage'] = implode(',', $resources['storage']);
        }
        
        return $this->client->put("/pools/{$poolid}", $params);
    }
    
    /**
     * Добавить виртуальную машину в пул
     * 
     * @param string $poolid ID пула
     * @param int $vmid ID виртуальной машины
     * @return array
     */
    public function addVmToPool(string $poolid, int $vmid): array
    {
        return $this->addResourcesToPool($poolid, ['vms' => [$vmid]]);
    }
    
    /**
     * Удалить виртуальную машину из пула
     * 
     * @param string $poolid ID пула
     * @param int $vmid ID виртуальной машины
     * @return array
     */
    public function removeVmFromPool(string $poolid, int $vmid): array
    {
        return $this->removeResourcesFromPool($poolid, ['vms' => [$vmid]]);
    }
    
    /**
     * Добавить хранилище в пул
     * 
     * @param string $poolid ID пула
     * @param string $storage ID хранилища
     * @return array
     */
    public function addStorageToPool(string $poolid, string $storage): array
    {
        return $this->addResourcesToPool($poolid, ['storage' => [$storage]]);
    }
    
    /**
     * Удалить хранилище из пула
     * 
     * @param string $poolid ID пула
     * @param string $storage ID хранилища
     * @return array
     */
    public function removeStorageFromPool(string $poolid, string $storage): array
    {
        return $this->removeResourcesFromPool($poolid, ['storage' => [$storage]]);
    }
    
    /**
     * Получить виртуальные машины в пуле
     * 
     * @param string $poolid ID пула
     * @return array
     */
    public function getPoolVms(string $poolid): array
    {
        $pool = $this->getPool($poolid, 'vm');
        return $pool['data']['members'] ?? [];
    }
    
    /**
     * Получить хранилища в пуле
     * 
     * @param string $poolid ID пула
     * @return array
     */
    public function getPoolStorage(string $poolid): array
    {
        $pool = $this->getPool($poolid, 'storage');
        return $pool['data']['members'] ?? [];
    }
    
    /**
     * Получить все ресурсы пула
     * 
     * @param string $poolid ID пула
     * @return array
     */
    public function getPoolResources(string $poolid): array
    {
        $pool = $this->getPool($poolid);
        
        $resources = [
            'vms' => [],
            'storage' => []
        ];
        
        if (isset($pool['data']['members'])) {
            foreach ($pool['data']['members'] as $member) {
                if ($member['type'] === 'qemu' || $member['type'] === 'lxc') {
                    $resources['vms'][] = $member;
                } elseif ($member['type'] === 'storage') {
                    $resources['storage'][] = $member;
                }
            }
        }
        
        return $resources;
    }
    
    /**
     * Проверить существование пула
     * 
     * @param string $poolid ID пула
     * @return bool
     */
    public function poolExists(string $poolid): bool
    {
        try {
            $this->getPool($poolid);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Получить статистику пула
     * 
     * @param string $poolid ID пула
     * @return array
     */
    public function getPoolStats(string $poolid): array
    {
        $resources = $this->getPoolResources($poolid);
        
        $stats = [
            'total_vms' => count($resources['vms']),
            'total_storage' => count($resources['storage']),
            'running_vms' => 0,
            'stopped_vms' => 0,
            'total_memory' => 0,
            'total_disk' => 0
        ];
        
        foreach ($resources['vms'] as $vm) {
            if (isset($vm['status'])) {
                if ($vm['status'] === 'running') {
                    $stats['running_vms']++;
                } else {
                    $stats['stopped_vms']++;
                }
            }
            
            if (isset($vm['mem'])) {
                $stats['total_memory'] += $vm['mem'];
            }
            
            if (isset($vm['disk'])) {
                $stats['total_disk'] += $vm['disk'];
            }
        }
        
        return $stats;
    }
    
    /**
     * Переместить ресурсы между пулами
     * 
     * @param string $fromPoolid Исходный пул
     * @param string $toPoolid Целевой пул
     * @param array $resources Ресурсы для перемещения
     * @return array
     */
    public function moveResourcesBetweenPools(string $fromPoolid, string $toPoolid, array $resources): array
    {
        $results = [];
        
        // Удаляем из исходного пула
        try {
            $results['remove'] = $this->removeResourcesFromPool($fromPoolid, $resources);
        } catch (\Exception $e) {
            throw new \Exception("Failed to remove resources from pool {$fromPoolid}: " . $e->getMessage());
        }
        
        // Добавляем в целевой пул
        try {
            $results['add'] = $this->addResourcesToPool($toPoolid, $resources);
        } catch (\Exception $e) {
            // Если не удалось добавить, пытаемся вернуть обратно
            $this->addResourcesToPool($fromPoolid, $resources);
            throw new \Exception("Failed to add resources to pool {$toPoolid}: " . $e->getMessage());
        }
        
        return $results;
    }
    
    /**
     * Клонировать пул
     * 
     * @param string $sourcePoolid Исходный пул
     * @param string $targetPoolid Новый пул
     * @param string $comment Комментарий для нового пула
     * @param bool $copyResources Копировать ресурсы
     * @return array
     */
    public function clonePool(string $sourcePoolid, string $targetPoolid, string $comment = null, bool $copyResources = false): array
    {
        // Создаем новый пул
        $result = $this->createPool($targetPoolid, $comment);
        
        if ($copyResources) {
            // Получаем ресурсы исходного пула
            $resources = $this->getPoolResources($sourcePoolid);
            
            // Добавляем ресурсы в новый пул
            if (!empty($resources['vms']) || !empty($resources['storage'])) {
                $this->addResourcesToPool($targetPoolid, [
                    'vms' => array_column($resources['vms'], 'vmid'),
                    'storage' => array_column($resources['storage'], 'storage')
                ]);
            }
        }
        
        return $result;
    }
}