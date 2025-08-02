<?php

namespace App\Lib;

/**
 * Главный класс для работы с Proxmox VE API
 * 
 * Предоставляет единый интерфейс для всех компонентов Proxmox VE
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/
 * 
 * @property ProxmoxClient $client Клиент для работы с API
 * @property ProxmoxNodes $nodes Управление узлами
 * @property ProxmoxQemu $qemu Управление QEMU/KVM виртуальными машинами
 * @property ProxmoxLxc $lxc Управление LXC контейнерами
 * @property ProxmoxCluster $cluster Управление кластером
 * @property ProxmoxStorage $storage Управление хранилищем
 * @property ProxmoxPools $pools Управление пулами ресурсов
 * @property ProxmoxAccess $access Управление пользователями и правами доступа
 */
class Proxmox
{
    protected $client;
    protected $nodes;
    protected $qemu;
    protected $lxc;
    protected $cluster;
    protected $storage;
    protected $pools;
    protected $access;
    
    /**
     * Конструктор
     * 
     * @param string $host Хост Proxmox VE (например: https://proxmox.example.com:8006)
     * @param string $username Имя пользователя
     * @param string $password Пароль
     * @param string $realm Домен аутентификации (по умолчанию: pam)
     * @param bool $verifySSL Проверять SSL сертификат
     */
    public function __construct(string $host, string $username, string $password, string $realm = 'pam', bool $verifySSL = false)
    {
        $this->client = new ProxmoxClient($host, $username, $password, $realm, $verifySSL);
        $this->initializeComponents();
    }
    
    /**
     * Создать экземпляр с токеном API
     * 
     * @param string $host Хост Proxmox VE
     * @param string $username Имя пользователя
     * @param string $tokenId ID токена
     * @param string $tokenSecret Секрет токена
     * @param bool $verifySSL Проверять SSL сертификат
     * @return static
     */
    public static function withToken(string $host, string $username, string $tokenId, string $tokenSecret, bool $verifySSL = false): self
    {
        $instance = new self($host, '', '', 'pam', $verifySSL);
        $instance->client->setTokenAuth($username, $tokenId, $tokenSecret);
        return $instance;
    }
    
    /**
     * Инициализация компонентов
     */
    protected function initializeComponents(): void
    {
        $this->nodes = new ProxmoxNodes($this->client);
        $this->qemu = new ProxmoxQemu($this->client);
        $this->lxc = new ProxmoxLxc($this->client);
        $this->cluster = new ProxmoxCluster($this->client);
        $this->storage = new ProxmoxStorage($this->client);
        $this->pools = new ProxmoxPools($this->client);
        $this->access = new ProxmoxAccess($this->client);
    }
    
    /**
     * Магический метод для доступа к компонентам
     * 
     * @param string $name
     * @return mixed
     */
    public function __get(string $name)
    {
        if (property_exists($this, $name)) {
            return $this->$name;
        }
        
        throw new \InvalidArgumentException("Property {$name} does not exist");
    }
    
    /**
     * Получить версию API
     * 
     * @return array
     */
    public function getVersion(): array
    {
        return $this->client->get('/version');
    }
    
    /**
     * Получить ресурсы кластера
     * 
     * @param string $type Тип ресурса (vm, node, storage)
     * @return array
     */
    public function getResources(string $type = null): array
    {
        return $this->cluster->getClusterResources($type);
    }
    
    /**
     * Получить список всех узлов
     * 
     * @return array
     */
    public function getNodes(): array
    {
        return $this->nodes->getNodesList();
    }
    
    /**
     * Получить список всех виртуальных машин
     * 
     * @return array
     */
    public function getAllVMs(): array
    {
        $nodes = $this->getNodes();
        $allVMs = [];
        
        foreach ($nodes['data'] as $node) {
            $nodeVMs = $this->qemu->getVMsList($node['node']);
            if (isset($nodeVMs['data'])) {
                $allVMs = array_merge($allVMs, $nodeVMs['data']);
            }
        }
        
        return $allVMs;
    }
    
    /**
     * Получить список всех контейнеров
     * 
     * @return array
     */
    public function getAllContainers(): array
    {
        $nodes = $this->getNodes();
        $allContainers = [];
        
        foreach ($nodes['data'] as $node) {
            $nodeContainers = $this->lxc->getContainersList($node['node']);
            if (isset($nodeContainers['data'])) {
                $allContainers = array_merge($allContainers, $nodeContainers['data']);
            }
        }
        
        return $allContainers;
    }
    
    /**
     * Найти виртуальную машину по VMID
     * 
     * @param int $vmid ID виртуальной машины
     * @return array|null
     */
    public function findVM(int $vmid): ?array
    {
        $resources = $this->getResources('vm');
        
        foreach ($resources['data'] as $resource) {
            if ($resource['vmid'] == $vmid) {
                return $resource;
            }
        }
        
        return null;
    }
    
    /**
     * Найти контейнер по VMID
     * 
     * @param int $vmid ID контейнера
     * @return array|null
     */
    public function findContainer(int $vmid): ?array
    {
        return $this->findVM($vmid); // Контейнеры также имеют VMID
    }
    
    /**
     * Получить следующий доступный VMID
     * 
     * @param int $startVmid Начальный VMID
     * @return int
     */
    public function getNextVMID(int $startVmid = 100): int
    {
        $result = $this->cluster->getNextVmid($startVmid);
        return $result['data'] ?? $startVmid;
    }
    
    /**
     * Создать виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param array $config Конфигурация ВМ
     * @return array
     */
    public function createVM(string $node, int $vmid, array $config): array
    {
        return $this->qemu->createVM($node, $vmid, $config);
    }
    
    /**
     * Создать контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param array $config Конфигурация контейнера
     * @return array
     */
    public function createContainer(string $node, int $vmid, array $config): array
    {
        return $this->lxc->createContainer($node, $vmid, $config);
    }
    
    /**
     * Запустить виртуальную машину или контейнер
     * 
     * @param int $vmid ID машины/контейнера
     * @return array
     */
    public function start(int $vmid): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->startVM($node, $vmid);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->startContainer($node, $vmid);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Остановить виртуальную машину или контейнер
     * 
     * @param int $vmid ID машины/контейнера
     * @return array
     */
    public function stop(int $vmid): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->stopVM($node, $vmid);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->stopContainer($node, $vmid);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Перезагрузить виртуальную машину или контейнер
     * 
     * @param int $vmid ID машины/контейнера
     * @return array
     */
    public function reboot(int $vmid): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->rebootVM($node, $vmid);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->rebootContainer($node, $vmid);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Удалить виртуальную машину или контейнер
     * 
     * @param int $vmid ID машины/контейнера
     * @param bool $purge Полное удаление
     * @return array
     */
    public function delete(int $vmid, bool $purge = false): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->deleteVM($node, $vmid, $purge);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->deleteContainer($node, $vmid, $purge);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Получить статус виртуальной машины или контейнера
     * 
     * @param int $vmid ID машины/контейнера
     * @return array
     */
    public function getStatus(int $vmid): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->getVMStatus($node, $vmid);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->getContainerStatus($node, $vmid);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Получить конфигурацию виртуальной машины или контейнера
     * 
     * @param int $vmid ID машины/контейнера
     * @return array
     */
    public function getConfig(int $vmid): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->getVMConfig($node, $vmid);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->getContainerConfig($node, $vmid);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Обновить конфигурацию виртуальной машины или контейнера
     * 
     * @param int $vmid ID машины/контейнера
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateConfig(int $vmid, array $config): array
    {
        $resource = $this->findVM($vmid);
        if (!$resource) {
            throw new \Exception("VM/Container with ID {$vmid} not found");
        }
        
        $node = $resource['node'];
        
        if ($resource['type'] === 'qemu') {
            return $this->qemu->updateVMConfig($node, $vmid, $config);
        } elseif ($resource['type'] === 'lxc') {
            return $this->lxc->updateContainerConfig($node, $vmid, $config);
        }
        
        throw new \Exception("Unknown resource type: {$resource['type']}");
    }
    
    /**
     * Получить статистику кластера
     * 
     * @return array
     */
    public function getClusterStats(): array
    {
        $resources = $this->getResources();
        $stats = [
            'nodes' => 0,
            'vms' => 0,
            'containers' => 0,
            'storage' => 0,
            'running_vms' => 0,
            'stopped_vms' => 0,
            'total_memory' => 0,
            'used_memory' => 0,
            'total_disk' => 0,
            'used_disk' => 0
        ];
        
        foreach ($resources['data'] as $resource) {
            switch ($resource['type']) {
                case 'node':
                    $stats['nodes']++;
                    if (isset($resource['mem'])) {
                        $stats['total_memory'] += $resource['maxmem'] ?? 0;
                        $stats['used_memory'] += $resource['mem'] ?? 0;
                    }
                    if (isset($resource['disk'])) {
                        $stats['total_disk'] += $resource['maxdisk'] ?? 0;
                        $stats['used_disk'] += $resource['disk'] ?? 0;
                    }
                    break;
                    
                case 'qemu':
                    $stats['vms']++;
                    if ($resource['status'] === 'running') {
                        $stats['running_vms']++;
                    } else {
                        $stats['stopped_vms']++;
                    }
                    break;
                    
                case 'lxc':
                    $stats['containers']++;
                    if ($resource['status'] === 'running') {
                        $stats['running_vms']++;
                    } else {
                        $stats['stopped_vms']++;
                    }
                    break;
                    
                case 'storage':
                    $stats['storage']++;
                    break;
            }
        }
        
        return $stats;
    }
    
    /**
     * Проверить подключение к Proxmox VE
     * 
     * @return bool
     */
    public function testConnection(): bool
    {
        try {
            $this->getVersion();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}