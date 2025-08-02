<?php

namespace App\Services;

use App\Lib\Proxmox;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Пример сервиса для работы с Proxmox VE в Laravel
 * 
 * Этот класс демонстрирует как интегрировать библиотеку Proxmox
 * в Laravel приложение с кэшированием и логированием
 */
class ProxmoxService
{
    protected $proxmox;
    protected $cacheEnabled;
    protected $cacheTtl;
    protected $cachePrefix;
    
    public function __construct()
    {
        $this->initializeProxmox();
        $this->cacheEnabled = config('proxmox.cache.enabled', true);
        $this->cacheTtl = config('proxmox.cache.ttl', 300);
        $this->cachePrefix = config('proxmox.cache.prefix', 'proxmox_');
    }
    
    /**
     * Инициализация подключения к Proxmox
     */
    protected function initializeProxmox(): void
    {
        try {
            // Проверяем, используются ли токены API
            if (config('proxmox.auth.token.id') && config('proxmox.auth.token.secret')) {
                $this->proxmox = Proxmox::withToken(
                    config('proxmox.host'),
                    config('proxmox.auth.username') . '@' . config('proxmox.auth.realm'),
                    config('proxmox.auth.token.id'),
                    config('proxmox.auth.token.secret'),
                    config('proxmox.ssl.verify', false)
                );
            } else {
                // Используем аутентификацию по паролю
                $this->proxmox = new Proxmox(
                    config('proxmox.host'),
                    config('proxmox.auth.username'),
                    config('proxmox.auth.password'),
                    config('proxmox.auth.realm', 'pam'),
                    config('proxmox.ssl.verify', false)
                );
            }
            
            // Проверяем подключение
            if (!$this->proxmox->testConnection()) {
                throw new Exception('Не удалось подключиться к Proxmox VE');
            }
            
        } catch (Exception $e) {
            Log::error('Ошибка подключения к Proxmox VE: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Получить статистику кластера с кэшированием
     * 
     * @return array
     */
    public function getClusterStats(): array
    {
        return $this->cacheRemember('cluster_stats', function () {
            return $this->proxmox->getClusterStats();
        });
    }
    
    /**
     * Получить список всех узлов
     * 
     * @return array
     */
    public function getNodes(): array
    {
        return $this->cacheRemember('nodes', function () {
            return $this->proxmox->getNodes();
        });
    }
    
    /**
     * Получить список всех виртуальных машин
     * 
     * @return array
     */
    public function getAllVMs(): array
    {
        return $this->cacheRemember('all_vms', function () {
            return $this->proxmox->getAllVMs();
        }, 60); // Кэшируем на 1 минуту
    }
    
    /**
     * Получить список всех контейнеров
     * 
     * @return array
     */
    public function getAllContainers(): array
    {
        return $this->cacheRemember('all_containers', function () {
            return $this->proxmox->getAllContainers();
        }, 60);
    }
    
    /**
     * Создать виртуальную машину из шаблона
     * 
     * @param string $templateName Имя шаблона
     * @param array $overrides Переопределения конфигурации
     * @return array
     */
    public function createVMFromTemplate(string $templateName, array $overrides = []): array
    {
        $template = config("proxmox.templates.vms.{$templateName}");
        
        if (!$template) {
            throw new Exception("Шаблон {$templateName} не найден");
        }
        
        // Получаем следующий доступный VMID
        $vmid = $this->proxmox->getNextVMID();
        
        // Объединяем шаблон с переопределениями
        $config = array_merge($template, $overrides);
        
        // Применяем ограничения
        $this->applyVMLimits($config);
        
        $node = $overrides['node'] ?? config('proxmox.defaults.node');
        
        try {
            $result = $this->proxmox->createVM($node, $vmid, $config);
            
            // Очищаем кэш
            $this->clearCache(['all_vms', 'cluster_stats']);
            
            Log::info("Создана ВМ {$vmid} из шаблона {$templateName}", [
                'vmid' => $vmid,
                'template' => $templateName,
                'node' => $node
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            Log::error("Ошибка создания ВМ из шаблона {$templateName}: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Создать контейнер из шаблона
     * 
     * @param string $templateName Имя шаблона
     * @param array $overrides Переопределения конфигурации
     * @return array
     */
    public function createContainerFromTemplate(string $templateName, array $overrides = []): array
    {
        $template = config("proxmox.templates.containers.{$templateName}");
        
        if (!$template) {
            throw new Exception("Шаблон {$templateName} не найден");
        }
        
        $vmid = $this->proxmox->getNextVMID();
        $config = array_merge($template, $overrides);
        
        // Применяем ограничения
        $this->applyContainerLimits($config);
        
        $node = $overrides['node'] ?? config('proxmox.defaults.node');
        
        try {
            $result = $this->proxmox->createContainer($node, $vmid, $config);
            
            $this->clearCache(['all_containers', 'cluster_stats']);
            
            Log::info("Создан контейнер {$vmid} из шаблона {$templateName}", [
                'vmid' => $vmid,
                'template' => $templateName,
                'node' => $node
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            Log::error("Ошибка создания контейнера из шаблона {$templateName}: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Управление состоянием ресурса (ВМ или контейнер)
     * 
     * @param int $vmid ID ресурса
     * @param string $action Действие (start, stop, reboot)
     * @return array
     */
    public function manageResource(int $vmid, string $action): array
    {
        $allowedActions = ['start', 'stop', 'reboot'];
        
        if (!in_array($action, $allowedActions)) {
            throw new Exception("Недопустимое действие: {$action}");
        }
        
        try {
            $result = $this->proxmox->$action($vmid);
            
            // Очищаем кэш статуса
            $this->clearCache(["vm_status_{$vmid}", 'all_vms', 'all_containers']);
            
            Log::info("Выполнено действие {$action} для ресурса {$vmid}");
            
            return $result;
            
        } catch (Exception $e) {
            Log::error("Ошибка выполнения действия {$action} для ресурса {$vmid}: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Получить статус ресурса с кэшированием
     * 
     * @param int $vmid ID ресурса
     * @return array
     */
    public function getResourceStatus(int $vmid): array
    {
        return $this->cacheRemember("vm_status_{$vmid}", function () use ($vmid) {
            return $this->proxmox->getStatus($vmid);
        }, 30); // Кэшируем на 30 секунд
    }
    
    /**
     * Получить информацию о хранилищах
     * 
     * @return array
     */
    public function getStorageInfo(): array
    {
        return $this->cacheRemember('storage_info', function () {
            $storages = $this->proxmox->storage->getStorageList();
            $nodes = $this->getNodes();
            
            $storageInfo = [];
            
            foreach ($storages['data'] as $storage) {
                $storageData = $storage;
                $storageData['nodes_info'] = [];
                
                foreach ($nodes['data'] as $node) {
                    try {
                        $space = $this->proxmox->storage->getStorageSpace($node['node'], $storage['storage']);
                        $storageData['nodes_info'][$node['node']] = $space;
                    } catch (Exception $e) {
                        // Хранилище может быть недоступно на этом узле
                        continue;
                    }
                }
                
                $storageInfo[] = $storageData;
            }
            
            return $storageInfo;
        });
    }
    
    /**
     * Получить список доступных шаблонов
     * 
     * @return array
     */
    public function getAvailableTemplates(): array
    {
        return [
            'vms' => config('proxmox.templates.vms', []),
            'containers' => config('proxmox.templates.containers', [])
        ];
    }
    
    /**
     * Применить ограничения для ВМ
     * 
     * @param array &$config
     */
    protected function applyVMLimits(array &$config): void
    {
        $limits = config('proxmox.limits.vm', []);
        
        if (isset($limits['max_memory']) && isset($config['memory'])) {
            $config['memory'] = min($config['memory'], $limits['max_memory']);
        }
        
        if (isset($limits['max_cores']) && isset($config['cores'])) {
            $config['cores'] = min($config['cores'], $limits['max_cores']);
        }
    }
    
    /**
     * Применить ограничения для контейнеров
     * 
     * @param array &$config
     */
    protected function applyContainerLimits(array &$config): void
    {
        $limits = config('proxmox.limits.container', []);
        
        if (isset($limits['max_memory']) && isset($config['memory'])) {
            $config['memory'] = min($config['memory'], $limits['max_memory']);
        }
        
        if (isset($limits['max_cores']) && isset($config['cores'])) {
            $config['cores'] = min($config['cores'], $limits['max_cores']);
        }
    }
    
    /**
     * Кэширование с проверкой включения
     * 
     * @param string $key
     * @param callable $callback
     * @param int|null $ttl
     * @return mixed
     */
    protected function cacheRemember(string $key, callable $callback, ?int $ttl = null)
    {
        if (!$this->cacheEnabled) {
            return $callback();
        }
        
        $cacheKey = $this->cachePrefix . $key;
        $ttl = $ttl ?? $this->cacheTtl;
        
        return Cache::remember($cacheKey, $ttl, $callback);
    }
    
    /**
     * Очистить кэш
     * 
     * @param array $keys
     */
    protected function clearCache(array $keys): void
    {
        if (!$this->cacheEnabled) {
            return;
        }
        
        foreach ($keys as $key) {
            Cache::forget($this->cachePrefix . $key);
        }
    }
    
    /**
     * Получить прямой доступ к объекту Proxmox
     * 
     * @return Proxmox
     */
    public function getProxmoxInstance(): Proxmox
    {
        return $this->proxmox;
    }
    
    /**
     * Проверить подключение к Proxmox
     * 
     * @return bool
     */
    public function testConnection(): bool
    {
        try {
            return $this->proxmox->testConnection();
        } catch (Exception $e) {
            Log::error('Ошибка проверки подключения к Proxmox: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Получить детальную информацию о ресурсе
     * 
     * @param int $vmid
     * @return array
     */
    public function getResourceDetails(int $vmid): array
    {
        $resource = $this->proxmox->findVM($vmid);
        
        if (!$resource) {
            throw new Exception("Ресурс с ID {$vmid} не найден");
        }
        
        $details = [
            'basic_info' => $resource,
            'status' => $this->getResourceStatus($vmid),
            'config' => $this->proxmox->getConfig($vmid)
        ];
        
        // Добавляем специфичную информацию в зависимости от типа
        if ($resource['type'] === 'qemu') {
            $details['snapshots'] = $this->proxmox->qemu->getVMSnapshots($resource['node'], $vmid);
        } elseif ($resource['type'] === 'lxc') {
            $details['snapshots'] = $this->proxmox->lxc->getContainerSnapshots($resource['node'], $vmid);
        }
        
        return $details;
    }
    
    /**
     * Создать снапшот ресурса
     * 
     * @param int $vmid
     * @param string $snapname
     * @param string $description
     * @return array
     */
    public function createSnapshot(int $vmid, string $snapname, string $description = ''): array
    {
        $resource = $this->proxmox->findVM($vmid);
        
        if (!$resource) {
            throw new Exception("Ресурс с ID {$vmid} не найден");
        }
        
        $node = $resource['node'];
        
        try {
            if ($resource['type'] === 'qemu') {
                $result = $this->proxmox->qemu->createSnapshot($node, $vmid, $snapname, $description);
            } elseif ($resource['type'] === 'lxc') {
                $result = $this->proxmox->lxc->createSnapshot($node, $vmid, $snapname, $description);
            } else {
                throw new Exception("Неподдерживаемый тип ресурса: {$resource['type']}");
            }
            
            Log::info("Создан снапшот {$snapname} для ресурса {$vmid}");
            
            return $result;
            
        } catch (Exception $e) {
            Log::error("Ошибка создания снапшота для ресурса {$vmid}: " . $e->getMessage());
            throw $e;
        }
    }
}