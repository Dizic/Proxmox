# Proxmox VE API Library для Laravel

Полнофункциональная библиотека для работы с Proxmox VE API в Laravel приложениях.

## Возможности

- ✅ Полная поддержка Proxmox VE API
- ✅ Управление узлами кластера
- ✅ Управление QEMU/KVM виртуальными машинами
- ✅ Управление LXC контейнерами
- ✅ Управление кластером
- ✅ Управление хранилищем
- ✅ Управление пулами ресурсов
- ✅ Управление пользователями и правами доступа
- ✅ Аутентификация по паролю и токенам API
- ✅ Подробная документация всех методов

## Установка

1. Скопируйте файлы библиотеки в папку `app/Lib/`
2. Установите зависимость GuzzleHttp (если еще не установлена):

```bash
composer require guzzlehttp/guzzle
```

## Быстрый старт

### Подключение с паролем

```php
use App\Lib\Proxmox;

// Создание экземпляра с аутентификацией по паролю
$proxmox = new Proxmox(
    'https://your-proxmox-server:8006',
    'username',
    'password',
    'pam' // домен аутентификации
);

// Проверка подключения
if ($proxmox->testConnection()) {
    echo "Подключение успешно!";
}
```

### Подключение с API токеном

```php
use App\Lib\Proxmox;

// Создание экземпляра с API токеном
$proxmox = Proxmox::withToken(
    'https://your-proxmox-server:8006',
    'username@pam',
    'token-id',
    'token-secret'
);
```

## Основные операции

### Получение информации о кластере

```php
// Получить версию API
$version = $proxmox->getVersion();

// Получить список узлов
$nodes = $proxmox->getNodes();

// Получить статистику кластера
$stats = $proxmox->getClusterStats();

// Получить все ресурсы
$resources = $proxmox->getResources();
```

### Работа с виртуальными машинами

```php
// Получить список всех ВМ
$vms = $proxmox->getAllVMs();

// Найти ВМ по ID
$vm = $proxmox->findVM(100);

// Получить следующий доступный VMID
$nextId = $proxmox->getNextVMID();

// Создать новую ВМ
$result = $proxmox->createVM('node1', 101, [
    'memory' => 2048,
    'cores' => 2,
    'net0' => 'virtio,bridge=vmbr0',
    'scsi0' => 'local-lvm:32'
]);

// Управление состоянием ВМ
$proxmox->start(101);
$proxmox->stop(101);
$proxmox->reboot(101);

// Получить статус ВМ
$status = $proxmox->getStatus(101);

// Получить конфигурацию ВМ
$config = $proxmox->getConfig(101);

// Обновить конфигурацию ВМ
$proxmox->updateConfig(101, ['memory' => 4096]);

// Удалить ВМ
$proxmox->delete(101);
```

### Работа с контейнерами

```php
// Получить список всех контейнеров
$containers = $proxmox->getAllContainers();

// Создать новый контейнер
$result = $proxmox->createContainer('node1', 102, [
    'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard_20.04-1_amd64.tar.gz',
    'memory' => 1024,
    'cores' => 1,
    'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
    'rootfs' => 'local-lvm:8'
]);

// Управление состоянием (аналогично ВМ)
$proxmox->start(102);
$proxmox->stop(102);
$proxmox->reboot(102);
```

## Компоненты библиотеки

### ProxmoxNodes - Управление узлами

```php
// Получить список узлов
$nodes = $proxmox->nodes->getNodesList();

// Получить информацию об узле
$nodeInfo = $proxmox->nodes->getNodeInfo('node1');

// Получить статус узла
$status = $proxmox->nodes->getNodeStatus('node1');

// Перезагрузить узел
$proxmox->nodes->rebootNode('node1');

// Получить задачи узла
$tasks = $proxmox->nodes->getNodeTasks('node1');
```

### ProxmoxQemu - Управление QEMU/KVM ВМ

```php
// Получить список ВМ на узле
$vms = $proxmox->qemu->getVMsList('node1');

// Создать ВМ
$proxmox->qemu->createVM('node1', 100, $config);

// Клонировать ВМ
$proxmox->qemu->cloneVM('node1', 100, 101, ['name' => 'cloned-vm']);

// Создать снапшот
$proxmox->qemu->createSnapshot('node1', 100, 'snapshot1');

// Мигрировать ВМ
$proxmox->qemu->migrateVM('node1', 100, 'node2');

// Изменить размер диска
$proxmox->qemu->resizeDisk('node1', 100, 'scsi0', '+10G');
```

### ProxmoxLxc - Управление LXC контейнерами

```php
// Получить список контейнеров на узле
$containers = $proxmox->lxc->getContainersList('node1');

// Создать контейнер
$proxmox->lxc->createContainer('node1', 100, $config);

// Клонировать контейнер
$proxmox->lxc->cloneContainer('node1', 100, 101);

// Выполнить команду в контейнере
$result = $proxmox->lxc->execCommand('node1', 100, 'ls -la');

// Получить файлы контейнера
$files = $proxmox->lxc->getContainerFiles('node1', 100, '/');
```

### ProxmoxCluster - Управление кластером

```php
// Получить информацию о кластере
$clusterInfo = $proxmox->cluster->getClusterInfo();

// Получить статус кластера
$status = $proxmox->cluster->getClusterStatus();

// Получить задачи кластера
$tasks = $proxmox->cluster->getClusterTasks();

// Управление высокой доступностью
$haGroups = $proxmox->cluster->getHAGroups();
$haResources = $proxmox->cluster->getHAResources();

// Управление резервным копированием
$backupJobs = $proxmox->cluster->getBackupJobs();
$proxmox->cluster->createBackupJob($jobConfig);
```

### ProxmoxStorage - Управление хранилищем

```php
// Получить список хранилищ
$storages = $proxmox->storage->getStorageList();

// Создать хранилище
$proxmox->storage->createStorage($storageConfig);

// Получить содержимое хранилища
$content = $proxmox->storage->getNodeStorageContent('node1', 'local-lvm');

// Загрузить файл в хранилище
$proxmox->storage->uploadToStorage('node1', 'local', $uploadData);

// Получить статистику использования
$space = $proxmox->storage->getStorageSpace('node1', 'local-lvm');
```

### ProxmoxPools - Управление пулами ресурсов

```php
// Получить список пулов
$pools = $proxmox->pools->getPoolsList();

// Создать пул
$proxmox->pools->createPool('production', 'Production VMs');

// Добавить ВМ в пул
$proxmox->pools->addVmToPool('production', 100);

// Получить статистику пула
$stats = $proxmox->pools->getPoolStats('production');

// Переместить ресурсы между пулами
$proxmox->pools->moveResourcesBetweenPools('dev', 'production', ['vms' => [100, 101]]);
```

### ProxmoxAccess - Управление пользователями и правами

```php
// Получить список пользователей
$users = $proxmox->access->getUsers();

// Создать пользователя
$proxmox->access->createUser([
    'userid' => 'newuser@pam',
    'password' => 'password123',
    'groups' => 'admin'
]);

// Управление ролями
$roles = $proxmox->access->getRoles();
$proxmox->access->createRole(['roleid' => 'custom-role', 'privs' => 'VM.Audit,VM.Console']);

// Управление правами доступа
$proxmox->access->grantAccess('/vms/100', 'user@pam', 'PVEVMUser');
$proxmox->access->revokeAccess('/vms/100', 'user@pam', 'PVEVMUser');

// Создать API токен
$token = $proxmox->access->createUserToken('user@pam', 'mytoken');
```

## Обработка ошибок

```php
try {
    $result = $proxmox->start(100);
    echo "ВМ запущена успешно";
} catch (\Exception $e) {
    echo "Ошибка: " . $e->getMessage();
}
```

## Конфигурация SSL

По умолчанию проверка SSL сертификатов отключена. Для включения:

```php
$proxmox = new Proxmox(
    'https://your-proxmox-server:8006',
    'username',
    'password',
    'pam',
    true // включить проверку SSL
);
```

## Примеры использования в Laravel

### Создание сервиса

```php
// app/Services/ProxmoxService.php
namespace App\Services;

use App\Lib\Proxmox;

class ProxmoxService
{
    protected $proxmox;
    
    public function __construct()
    {
        $this->proxmox = new Proxmox(
            config('proxmox.host'),
            config('proxmox.username'),
            config('proxmox.password'),
            config('proxmox.realm', 'pam')
        );
    }
    
    public function getClusterStats()
    {
        return $this->proxmox->getClusterStats();
    }
    
    public function createVM($node, $vmid, $config)
    {
        return $this->proxmox->createVM($node, $vmid, $config);
    }
}
```

### Использование в контроллере

```php
// app/Http/Controllers/ProxmoxController.php
namespace App\Http\Controllers;

use App\Services\ProxmoxService;
use Illuminate\Http\Request;

class ProxmoxController extends Controller
{
    protected $proxmoxService;
    
    public function __construct(ProxmoxService $proxmoxService)
    {
        $this->proxmoxService = $proxmoxService;
    }
    
    public function dashboard()
    {
        $stats = $this->proxmoxService->getClusterStats();
        return view('proxmox.dashboard', compact('stats'));
    }
    
    public function createVM(Request $request)
    {
        $result = $this->proxmoxService->createVM(
            $request->node,
            $request->vmid,
            $request->config
        );
        
        return response()->json($result);
    }
}
```

### Конфигурация

```php
// config/proxmox.php
return [
    'host' => env('PROXMOX_HOST', 'https://proxmox.local:8006'),
    'username' => env('PROXMOX_USERNAME', 'root'),
    'password' => env('PROXMOX_PASSWORD'),
    'realm' => env('PROXMOX_REALM', 'pam'),
    'verify_ssl' => env('PROXMOX_VERIFY_SSL', false),
];
```

## Документация API

Полная документация Proxmox VE API доступна по адресу:
https://pve.proxmox.com/pve-docs/api-viewer/

## Лицензия

Эта библиотека предоставляется "как есть" для использования в ваших проектах.