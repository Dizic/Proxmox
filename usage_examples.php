<?php

/**
 * Примеры использования библиотеки Proxmox VE для Laravel
 * 
 * Этот файл содержит практические примеры использования библиотеки
 * в различных сценариях Laravel приложений
 */

// ============================================================================
// БАЗОВОЕ ИСПОЛЬЗОВАНИЕ
// ============================================================================

use App\Lib\Proxmox;
use App\Services\ProxmoxService;
use Illuminate\Support\Facades\Log;

/**
 * Пример 1: Простое подключение и получение информации
 */
function example1_basic_connection()
{
    try {
        // Подключение с паролем
        $proxmox = new Proxmox(
            'https://your-proxmox-server.com:8006',
            'root',
            'your-password',
            'pam'
        );
        
        // Или подключение с API токеном
        $proxmox = Proxmox::withToken(
            'https://your-proxmox-server.com:8006',
            'root@pam',
            'your-token-id',
            'your-token-secret'
        );
        
        // Получить версию API
        $version = $proxmox->getVersion();
        echo "Версия Proxmox VE: {$version['data']['version']}\n";
        
        // Получить статистику кластера
        $stats = $proxmox->getClusterStats();
        echo "Узлов в кластере: " . count($stats['nodes']) . "\n";
        echo "Всего ВМ: {$stats['vms']}\n";
        echo "Всего контейнеров: {$stats['containers']}\n";
        
    } catch (Exception $e) {
        Log::error('Ошибка подключения к Proxmox: ' . $e->getMessage());
    }
}

/**
 * Пример 2: Работа с виртуальными машинами
 */
function example2_vm_management()
{
    $proxmox = new Proxmox('https://pve.example.com:8006', 'root', 'password');
    
    try {
        // Получить список всех ВМ
        $vms = $proxmox->getAllVMs();
        
        foreach ($vms['data'] as $vm) {
            echo "ВМ {$vm['vmid']}: {$vm['name']} - {$vm['status']}\n";
        }
        
        // Создать новую ВМ
        $vmid = $proxmox->getNextVMID();
        $vmConfig = [
            'name' => 'test-vm',
            'memory' => 2048,
            'cores' => 2,
            'sockets' => 1,
            'ostype' => 'l26',
            'scsi0' => 'local-lvm:32',
            'ide2' => 'local:iso/ubuntu-20.04.iso,media=cdrom',
            'net0' => 'virtio,bridge=vmbr0'
        ];
        
        $result = $proxmox->createVM('pve1', $vmid, $vmConfig);
        echo "Создана ВМ с ID: {$vmid}\n";
        
        // Запустить ВМ
        $proxmox->start($vmid);
        echo "ВМ {$vmid} запущена\n";
        
        // Получить статус ВМ
        $status = $proxmox->getStatus($vmid);
        echo "Статус ВМ {$vmid}: {$status['data']['status']}\n";
        
    } catch (Exception $e) {
        Log::error('Ошибка управления ВМ: ' . $e->getMessage());
    }
}

/**
 * Пример 3: Работа с контейнерами LXC
 */
function example3_container_management()
{
    $proxmox = new Proxmox('https://pve.example.com:8006', 'root', 'password');
    
    try {
        // Создать контейнер
        $vmid = $proxmox->getNextVMID();
        $containerConfig = [
            'hostname' => 'test-container',
            'memory' => 512,
            'cores' => 1,
            'rootfs' => 'local-lvm:8',
            'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard_20.04-1_amd64.tar.gz',
            'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp'
        ];
        
        $result = $proxmox->createContainer('pve1', $vmid, $containerConfig);
        echo "Создан контейнер с ID: {$vmid}\n";
        
        // Запустить контейнер
        $proxmox->start($vmid);
        
        // Выполнить команду в контейнере
        $execResult = $proxmox->lxc->execCommand('pve1', $vmid, 'ls -la /');
        echo "Результат выполнения команды: {$execResult['data']}\n";
        
    } catch (Exception $e) {
        Log::error('Ошибка управления контейнером: ' . $e->getMessage());
    }
}

// ============================================================================
// ИСПОЛЬЗОВАНИЕ В LARAVEL СЕРВИСАХ
// ============================================================================

/**
 * Пример 4: Сервис для автоматического развертывания
 */
class AutoDeploymentService
{
    protected $proxmox;
    
    public function __construct(ProxmoxService $proxmoxService)
    {
        $this->proxmox = $proxmoxService->getProxmoxInstance();
    }
    
    /**
     * Развернуть веб-сервер из шаблона
     */
    public function deployWebServer(string $projectName, array $config = []): array
    {
        $vmid = $this->proxmox->getNextVMID();
        
        $defaultConfig = [
            'name' => "web-{$projectName}",
            'memory' => 4096,
            'cores' => 2,
            'sockets' => 1,
            'ostype' => 'l26',
            'scsi0' => 'local-lvm:32',
            'net0' => 'virtio,bridge=vmbr0',
            'tags' => 'web-server;production'
        ];
        
        $vmConfig = array_merge($defaultConfig, $config);
        
        // Создать ВМ
        $this->proxmox->createVM('pve1', $vmid, $vmConfig);
        
        // Запустить ВМ
        $this->proxmox->start($vmid);
        
        // Дождаться запуска
        $this->waitForVMStart($vmid);
        
        // Создать снапшот после установки
        $this->proxmox->qemu->createSnapshot(
            'pve1',
            $vmid,
            'initial-setup',
            'Снапшот после первоначальной настройки'
        );
        
        return [
            'vmid' => $vmid,
            'name' => $vmConfig['name'],
            'status' => 'deployed'
        ];
    }
    
    /**
     * Развернуть среду разработки
     */
    public function deployDevelopmentEnvironment(string $developerName): array
    {
        $containers = [];
        
        // Контейнер для веб-сервера
        $webVmid = $this->proxmox->getNextVMID();
        $webConfig = [
            'hostname' => "dev-web-{$developerName}",
            'memory' => 1024,
            'cores' => 2,
            'rootfs' => 'local-lvm:16',
            'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard_20.04-1_amd64.tar.gz',
            'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
            'tags' => 'development;web'
        ];
        
        $this->proxmox->createContainer('pve1', $webVmid, $webConfig);
        $containers['web'] = $webVmid;
        
        // Контейнер для базы данных
        $dbVmid = $this->proxmox->getNextVMID();
        $dbConfig = [
            'hostname' => "dev-db-{$developerName}",
            'memory' => 2048,
            'cores' => 1,
            'rootfs' => 'local-lvm:20',
            'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard_20.04-1_amd64.tar.gz',
            'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
            'tags' => 'development;database'
        ];
        
        $this->proxmox->createContainer('pve1', $dbVmid, $dbConfig);
        $containers['database'] = $dbVmid;
        
        // Запустить все контейнеры
        foreach ($containers as $type => $vmid) {
            $this->proxmox->start($vmid);
        }
        
        return $containers;
    }
    
    /**
     * Ожидание запуска ВМ
     */
    private function waitForVMStart(int $vmid, int $maxWaitSeconds = 300): bool
    {
        $startTime = time();
        
        while ((time() - $startTime) < $maxWaitSeconds) {
            $status = $this->proxmox->getStatus($vmid);
            
            if ($status['data']['status'] === 'running') {
                return true;
            }
            
            sleep(5);
        }
        
        return false;
    }
}

/**
 * Пример 5: Сервис мониторинга ресурсов
 */
class ResourceMonitoringService
{
    protected $proxmox;
    
    public function __construct(ProxmoxService $proxmoxService)
    {
        $this->proxmox = $proxmoxService->getProxmoxInstance();
    }
    
    /**
     * Получить метрики использования ресурсов
     */
    public function getResourceMetrics(): array
    {
        $nodes = $this->proxmox->getNodes();
        $metrics = [];
        
        foreach ($nodes['data'] as $node) {
            $nodeStatus = $this->proxmox->nodes->getNodeStatus($node['node']);
            
            $metrics[$node['node']] = [
                'cpu_usage' => round($nodeStatus['data']['cpu'] * 100, 2),
                'memory_usage' => round(($nodeStatus['data']['memory']['used'] / $nodeStatus['data']['memory']['total']) * 100, 2),
                'disk_usage' => round(($nodeStatus['data']['rootfs']['used'] / $nodeStatus['data']['rootfs']['total']) * 100, 2),
                'uptime' => $nodeStatus['data']['uptime'],
                'load_average' => $nodeStatus['data']['loadavg']
            ];
        }
        
        return $metrics;
    }
    
    /**
     * Проверить ресурсы, требующие внимания
     */
    public function checkResourceAlerts(): array
    {
        $alerts = [];
        $metrics = $this->getResourceMetrics();
        
        foreach ($metrics as $node => $nodeMetrics) {
            // Проверка загрузки CPU
            if ($nodeMetrics['cpu_usage'] > 90) {
                $alerts[] = [
                    'type' => 'cpu_high',
                    'node' => $node,
                    'value' => $nodeMetrics['cpu_usage'],
                    'message' => "Высокая загрузка CPU на узле {$node}: {$nodeMetrics['cpu_usage']}%"
                ];
            }
            
            // Проверка использования памяти
            if ($nodeMetrics['memory_usage'] > 85) {
                $alerts[] = [
                    'type' => 'memory_high',
                    'node' => $node,
                    'value' => $nodeMetrics['memory_usage'],
                    'message' => "Высокое использование памяти на узле {$node}: {$nodeMetrics['memory_usage']}%"
                ];
            }
            
            // Проверка использования диска
            if ($nodeMetrics['disk_usage'] > 80) {
                $alerts[] = [
                    'type' => 'disk_high',
                    'node' => $node,
                    'value' => $nodeMetrics['disk_usage'],
                    'message' => "Высокое использование диска на узле {$node}: {$nodeMetrics['disk_usage']}%"
                ];
            }
        }
        
        return $alerts;
    }
}

// ============================================================================
// ИСПОЛЬЗОВАНИЕ В ARTISAN КОМАНДАХ
// ============================================================================

/**
 * Пример 6: Artisan команда для резервного копирования
 */
use Illuminate\Console\Command;

class BackupVMsCommand extends Command
{
    protected $signature = 'proxmox:backup {--node=} {--vmid=} {--storage=backup}';
    protected $description = 'Создать резервные копии виртуальных машин';
    
    public function handle(ProxmoxService $proxmoxService)
    {
        $proxmox = $proxmoxService->getProxmoxInstance();
        
        $node = $this->option('node');
        $vmid = $this->option('vmid');
        $storage = $this->option('storage');
        
        try {
            if ($vmid) {
                // Резервное копирование конкретной ВМ
                $this->backupSingleVM($proxmox, $vmid, $storage);
            } else {
                // Резервное копирование всех ВМ
                $vms = $proxmox->getAllVMs();
                
                foreach ($vms['data'] as $vm) {
                    if (!$node || $vm['node'] === $node) {
                        $this->backupSingleVM($proxmox, $vm['vmid'], $storage);
                    }
                }
            }
            
            $this->info('Резервное копирование завершено успешно');
            
        } catch (Exception $e) {
            $this->error('Ошибка резервного копирования: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
    
    private function backupSingleVM($proxmox, int $vmid, string $storage)
    {
        $resource = $proxmox->findVM($vmid);
        
        if (!$resource) {
            $this->warn("Ресурс {$vmid} не найден");
            return;
        }
        
        $this->info("Создание резервной копии {$resource['type']} {$vmid}...");
        
        $backupConfig = [
            'storage' => $storage,
            'mode' => 'snapshot',
            'compress' => 'zstd'
        ];
        
        if ($resource['type'] === 'qemu') {
            $result = $proxmox->qemu->backupVM($resource['node'], $vmid, $backupConfig);
        } elseif ($resource['type'] === 'lxc') {
            $result = $proxmox->lxc->backupContainer($resource['node'], $vmid, $backupConfig);
        }
        
        $this->info("Резервная копия {$vmid} создана");
    }
}

/**
 * Пример 7: Команда для очистки старых снапшотов
 */
class CleanupSnapshotsCommand extends Command
{
    protected $signature = 'proxmox:cleanup-snapshots {--days=7}';
    protected $description = 'Удалить старые снапшоты';
    
    public function handle(ProxmoxService $proxmoxService)
    {
        $proxmox = $proxmoxService->getProxmoxInstance();
        $daysOld = (int) $this->option('days');
        $cutoffDate = now()->subDays($daysOld);
        
        $this->info("Удаление снапшотов старше {$daysOld} дней...");
        
        try {
            $vms = $proxmox->getAllVMs();
            $deletedCount = 0;
            
            foreach ($vms['data'] as $vm) {
                if ($vm['type'] === 'qemu') {
                    $snapshots = $proxmox->qemu->getVMSnapshots($vm['node'], $vm['vmid']);
                } elseif ($vm['type'] === 'lxc') {
                    $snapshots = $proxmox->lxc->getContainerSnapshots($vm['node'], $vm['vmid']);
                } else {
                    continue;
                }
                
                foreach ($snapshots['data'] as $snapshot) {
                    $snapshotDate = \Carbon\Carbon::createFromTimestamp($snapshot['snaptime']);
                    
                    if ($snapshotDate->lt($cutoffDate)) {
                        $this->info("Удаление снапшота {$snapshot['name']} для {$vm['type']} {$vm['vmid']}");
                        
                        if ($vm['type'] === 'qemu') {
                            $proxmox->qemu->deleteSnapshot($vm['node'], $vm['vmid'], $snapshot['name']);
                        } else {
                            $proxmox->lxc->deleteSnapshot($vm['node'], $vm['vmid'], $snapshot['name']);
                        }
                        
                        $deletedCount++;
                    }
                }
            }
            
            $this->info("Удалено снапшотов: {$deletedCount}");
            
        } catch (Exception $e) {
            $this->error('Ошибка очистки снапшотов: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}

// ============================================================================
// ИСПОЛЬЗОВАНИЕ В ЗАДАЧАХ (JOBS)
// ============================================================================

/**
 * Пример 8: Job для автоматического масштабирования
 */
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AutoScaleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    protected $applicationName;
    protected $metrics;
    
    public function __construct(string $applicationName, array $metrics)
    {
        $this->applicationName = $applicationName;
        $this->metrics = $metrics;
    }
    
    public function handle(ProxmoxService $proxmoxService)
    {
        $proxmox = $proxmoxService->getProxmoxInstance();
        
        // Найти ВМ приложения
        $vms = $proxmox->getAllVMs();
        $appVMs = array_filter($vms['data'], function($vm) {
            return strpos($vm['name'], $this->applicationName) !== false;
        });
        
        $currentCount = count($appVMs);
        $targetCount = $this->calculateTargetCount($this->metrics);
        
        if ($targetCount > $currentCount) {
            // Масштабирование вверх
            $this->scaleUp($proxmox, $targetCount - $currentCount);
        } elseif ($targetCount < $currentCount) {
            // Масштабирование вниз
            $this->scaleDown($proxmox, $appVMs, $currentCount - $targetCount);
        }
    }
    
    private function calculateTargetCount(array $metrics): int
    {
        $cpuUsage = $metrics['cpu_usage'] ?? 0;
        $memoryUsage = $metrics['memory_usage'] ?? 0;
        
        // Простая логика масштабирования
        if ($cpuUsage > 80 || $memoryUsage > 80) {
            return min(10, ceil($cpuUsage / 50)); // Максимум 10 инстансов
        } elseif ($cpuUsage < 30 && $memoryUsage < 30) {
            return max(1, floor($cpuUsage / 30)); // Минимум 1 инстанс
        }
        
        return count($this->getCurrentInstances());
    }
    
    private function scaleUp($proxmox, int $count)
    {
        for ($i = 0; $i < $count; $i++) {
            $vmid = $proxmox->getNextVMID();
            
            // Клонировать базовую ВМ
            $baseVMID = $this->getBaseVMID();
            $proxmox->qemu->cloneVM('pve1', $baseVMID, $vmid, [
                'name' => "{$this->applicationName}-{$vmid}",
                'full' => false
            ]);
            
            // Запустить новую ВМ
            $proxmox->start($vmid);
            
            Log::info("Создана новая ВМ {$vmid} для приложения {$this->applicationName}");
        }
    }
    
    private function scaleDown($proxmox, array $vms, int $count)
    {
        // Сортировать по времени создания (удалять самые новые)
        usort($vms, function($a, $b) {
            return $b['vmid'] <=> $a['vmid'];
        });
        
        for ($i = 0; $i < $count && $i < count($vms); $i++) {
            $vm = $vms[$i];
            
            // Остановить и удалить ВМ
            $proxmox->stop($vm['vmid']);
            $proxmox->delete($vm['vmid']);
            
            Log::info("Удалена ВМ {$vm['vmid']} для приложения {$this->applicationName}");
        }
    }
    
    private function getBaseVMID(): int
    {
        // Возвращает ID базовой ВМ для клонирования
        return config("proxmox.base_vms.{$this->applicationName}", 100);
    }
    
    private function getCurrentInstances(): array
    {
        // Получить текущие инстансы приложения
        return [];
    }
}

/**
 * Пример 9: Использование в Event Listeners
 */
use Illuminate\Events\Dispatcher;

class ProxmoxEventListener
{
    protected $proxmoxService;
    
    public function __construct(ProxmoxService $proxmoxService)
    {
        $this->proxmoxService = $proxmoxService;
    }
    
    /**
     * Обработчик события создания пользователя
     */
    public function handleUserCreated($event)
    {
        $user = $event->user;
        
        // Создать персональную среду разработки для нового пользователя
        if ($user->hasRole('developer')) {
            $deploymentService = new AutoDeploymentService($this->proxmoxService);
            $containers = $deploymentService->deployDevelopmentEnvironment($user->username);
            
            // Сохранить информацию о созданных ресурсах
            $user->proxmox_resources = json_encode($containers);
            $user->save();
            
            Log::info("Создана среда разработки для пользователя {$user->username}", $containers);
        }
    }
    
    /**
     * Обработчик события удаления пользователя
     */
    public function handleUserDeleted($event)
    {
        $user = $event->user;
        
        if ($user->proxmox_resources) {
            $resources = json_decode($user->proxmox_resources, true);
            $proxmox = $this->proxmoxService->getProxmoxInstance();
            
            // Удалить все ресурсы пользователя
            foreach ($resources as $type => $vmid) {
                try {
                    $proxmox->stop($vmid);
                    $proxmox->delete($vmid);
                    Log::info("Удален ресурс {$vmid} ({$type}) пользователя {$user->username}");
                } catch (Exception $e) {
                    Log::error("Ошибка удаления ресурса {$vmid}: " . $e->getMessage());
                }
            }
        }
    }
}

// Регистрация обработчиков событий
// В EventServiceProvider:
/*
protected $listen = [
    'App\Events\UserCreated' => [
        'App\Listeners\ProxmoxEventListener@handleUserCreated',
    ],
    'App\Events\UserDeleted' => [
        'App\Listeners\ProxmoxEventListener@handleUserDeleted',
    ],
];
*/