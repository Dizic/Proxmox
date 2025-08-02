# Библиотека Proxmox VE для Laravel

Полная документация по всем функциям и методам библиотеки для работы с Proxmox VE API.

## Содержание

1. [Установка и настройка](#установка-и-настройка)
2. [Базовые операции](#базовые-операции)
3. [Управление узлами (ProxmoxNodes)](#управление-узлами-proxmoxnodes)
4. [Управление виртуальными машинами (ProxmoxQemu)](#управление-виртуальными-машинами-proxmoxqemu)
5. [Управление контейнерами (ProxmoxLxc)](#управление-контейнерами-proxmoxlxc)
6. [Управление кластером (ProxmoxCluster)](#управление-кластером-proxmoxcluster)
7. [Управление хранилищами (ProxmoxStorage)](#управление-хранилищами-proxmoxstorage)
8. [Управление пулами ресурсов (ProxmoxPools)](#управление-пулами-ресурсов-proxmoxpools)
9. [Управление доступом (ProxmoxAccess)](#управление-доступом-proxmoxaccess)
10. [Примеры использования](#примеры-использования)
11. [Обработка ошибок](#обработка-ошибок)

## Установка и настройка

### Требования

- PHP 7.4+
- Laravel 8.0+
- GuzzleHttp 7.0+
- Proxmox VE 6.0+

### Установка

1. Скопируйте все файлы библиотеки в папку `app/Lib/`
2. Установите зависимости:

```bash
composer require guzzlehttp/guzzle
```

3. Создайте конфигурационный файл `config/proxmox.php`:

```php
return [
    'host' => env('PROXMOX_HOST', 'https://your-proxmox-server.com:8006'),
    'auth' => [
        'username' => env('PROXMOX_USERNAME', 'root'),
        'password' => env('PROXMOX_PASSWORD'),
        'realm' => env('PROXMOX_REALM', 'pam'),
        'token' => [
            'id' => env('PROXMOX_TOKEN_ID'),
            'secret' => env('PROXMOX_TOKEN_SECRET'),
        ],
    ],
    'ssl' => [
        'verify' => env('PROXMOX_SSL_VERIFY', false),
    ],
    'timeout' => env('PROXMOX_TIMEOUT', 30),
];
```

4. Добавьте переменные в `.env`:

```env
PROXMOX_HOST=https://your-proxmox-server.com:8006
PROXMOX_USERNAME=root
PROXMOX_PASSWORD=your-password
PROXMOX_REALM=pam
PROXMOX_SSL_VERIFY=false
```

## Базовые операции

### Инициализация

```php
use App\Lib\Proxmox;

// Аутентификация по паролю
$proxmox = new Proxmox(
    'https://pve.example.com:8006',
    'root',
    'password',
    'pam'
);

// Аутентификация по API токену
$proxmox = Proxmox::withToken(
    'https://pve.example.com:8006',
    'root@pam',
    'token-id',
    'token-secret'
);
```

### Основные методы класса Proxmox

#### `getVersion(): array`
Получить версию Proxmox VE API.

```php
$version = $proxmox->getVersion();
echo $version['data']['version'];
```

#### `getClusterResources(): array`
Получить список всех ресурсов кластера.

```php
$resources = $proxmox->getClusterResources();
```

#### `getNodes(): array`
Получить список всех узлов кластера.

```php
$nodes = $proxmox->getNodes();
```

#### `getAllVMs(): array`
Получить список всех виртуальных машин.

```php
$vms = $proxmox->getAllVMs();
```

#### `getAllContainers(): array`
Получить список всех контейнеров.

```php
$containers = $proxmox->getAllContainers();
```

#### `findVM(int $vmid): ?array`
Найти виртуальную машину или контейнер по VMID.

```php
$vm = $proxmox->findVM(100);
if ($vm) {
    echo "Найден {$vm['type']} на узле {$vm['node']}";
}
```

#### `getNextVMID(): int`
Получить следующий доступный VMID.

```php
$vmid = $proxmox->getNextVMID();
```

#### `createVM(string $node, int $vmid, array $config): array`
Создать виртуальную машину.

```php
$config = [
    'name' => 'test-vm',
    'memory' => 2048,
    'cores' => 2,
    'ostype' => 'l26',
    'scsi0' => 'local-lvm:32'
];
$result = $proxmox->createVM('pve1', 100, $config);
```

#### `createContainer(string $node, int $vmid, array $config): array`
Создать контейнер.

```php
$config = [
    'hostname' => 'test-container',
    'memory' => 512,
    'cores' => 1,
    'rootfs' => 'local-lvm:8',
    'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard.tar.gz'
];
$result = $proxmox->createContainer('pve1', 101, $config);
```

#### `start(int $vmid): array`
Запустить виртуальную машину или контейнер.

```php
$result = $proxmox->start(100);
```

#### `stop(int $vmid): array`
Остановить виртуальную машину или контейнер.

```php
$result = $proxmox->stop(100);
```

#### `reboot(int $vmid): array`
Перезагрузить виртуальную машину или контейнер.

```php
$result = $proxmox->reboot(100);
```

#### `delete(int $vmid): array`
Удалить виртуальную машину или контейнер.

```php
$result = $proxmox->delete(100);
```

#### `getStatus(int $vmid): array`
Получить статус виртуальной машины или контейнера.

```php
$status = $proxmox->getStatus(100);
echo $status['data']['status']; // running, stopped, etc.
```

#### `getConfig(int $vmid): array`
Получить конфигурацию виртуальной машины или контейнера.

```php
$config = $proxmox->getConfig(100);
```

#### `updateConfig(int $vmid, array $config): array`
Обновить конфигурацию виртуальной машины или контейнера.

```php
$config = ['memory' => 4096, 'cores' => 4];
$result = $proxmox->updateConfig(100, $config);
```

#### `getClusterStats(): array`
Получить статистику кластера.

```php
$stats = $proxmox->getClusterStats();
echo "Узлов: {$stats['nodes_count']}";
echo "ВМ: {$stats['vms']}";
echo "Контейнеров: {$stats['containers']}";
```

#### `testConnection(): bool`
Проверить подключение к Proxmox VE.

```php
if ($proxmox->testConnection()) {
    echo "Подключение успешно";
}
```

## Управление узлами (ProxmoxNodes)

Доступ через `$proxmox->nodes`.

### Информация об узлах

#### `getNodesList(): array`
Получить список всех узлов.

```php
$nodes = $proxmox->nodes->getNodesList();
```

#### `getNodeStatus(string $node): array`
Получить статус узла.

```php
$status = $proxmox->nodes->getNodeStatus('pve1');
```

#### `getNodeVersion(string $node): array`
Получить версию Proxmox на узле.

```php
$version = $proxmox->nodes->getNodeVersion('pve1');
```

#### `getNodeTime(string $node): array`
Получить время узла.

```php
$time = $proxmox->nodes->getNodeTime('pve1');
```

#### `setNodeTime(string $node, string $timezone): array`
Установить время узла.

```php
$result = $proxmox->nodes->setNodeTime('pve1', 'Europe/Moscow');
```

### Задачи узла

#### `getNodeTasks(string $node, array $params = []): array`
Получить список задач узла.

```php
$tasks = $proxmox->nodes->getNodeTasks('pve1', [
    'limit' => 50,
    'start' => 0
]);
```

#### `getTaskStatus(string $node, string $upid): array`
Получить статус задачи.

```php
$status = $proxmox->nodes->getTaskStatus('pve1', 'UPID:pve1:...');
```

#### `getTaskLog(string $node, string $upid, array $params = []): array`
Получить лог задачи.

```php
$log = $proxmox->nodes->getTaskLog('pve1', 'UPID:pve1:...', [
    'start' => 0,
    'limit' => 50
]);
```

#### `stopTask(string $node, string $upid): array`
Остановить задачу.

```php
$result = $proxmox->nodes->stopTask('pve1', 'UPID:pve1:...');
```

### Сеть узла

#### `getNodeNetwork(string $node): array`
Получить сетевую конфигурацию узла.

```php
$network = $proxmox->nodes->getNodeNetwork('pve1');
```

#### `getNetworkInterface(string $node, string $iface): array`
Получить информацию о сетевом интерфейсе.

```php
$interface = $proxmox->nodes->getNetworkInterface('pve1', 'vmbr0');
```

#### `createNetworkInterface(string $node, string $iface, array $config): array`
Создать сетевой интерфейс.

```php
$config = [
    'type' => 'bridge',
    'bridge_ports' => 'eth0',
    'autostart' => 1
];
$result = $proxmox->nodes->createNetworkInterface('pve1', 'vmbr1', $config);
```

#### `updateNetworkInterface(string $node, string $iface, array $config): array`
Обновить сетевой интерфейс.

```php
$config = ['bridge_ports' => 'eth1'];
$result = $proxmox->nodes->updateNetworkInterface('pve1', 'vmbr0', $config);
```

#### `deleteNetworkInterface(string $node, string $iface): array`
Удалить сетевой интерфейс.

```php
$result = $proxmox->nodes->deleteNetworkInterface('pve1', 'vmbr1');
```

### DNS узла

#### `getNodeDNS(string $node): array`
Получить DNS конфигурацию узла.

```php
$dns = $proxmox->nodes->getNodeDNS('pve1');
```

#### `updateNodeDNS(string $node, array $config): array`
Обновить DNS конфигурацию узла.

```php
$config = [
    'dns1' => '8.8.8.8',
    'dns2' => '8.8.4.4',
    'search' => 'example.com'
];
$result = $proxmox->nodes->updateNodeDNS('pve1', $config);
```

### Хранилища узла

#### `getNodeStorage(string $node): array`
Получить список хранилищ узла.

```php
$storage = $proxmox->nodes->getNodeStorage('pve1');
```

#### `getNodeStorageStatus(string $node, string $storage): array`
Получить статус хранилища на узле.

```php
$status = $proxmox->nodes->getNodeStorageStatus('pve1', 'local-lvm');
```

#### `getNodeStorageContent(string $node, string $storage, array $params = []): array`
Получить содержимое хранилища на узле.

```php
$content = $proxmox->nodes->getNodeStorageContent('pve1', 'local', [
    'content' => 'iso'
]);
```

### Управление узлом

#### `rebootNode(string $node): array`
Перезагрузить узел.

```php
$result = $proxmox->nodes->rebootNode('pve1');
```

#### `shutdownNode(string $node): array`
Выключить узел.

```php
$result = $proxmox->nodes->shutdownNode('pve1');
```

## Управление виртуальными машинами (ProxmoxQemu)

Доступ через `$proxmox->qemu`.

### Основные операции с ВМ

#### `getVMsList(string $node): array`
Получить список ВМ на узле.

```php
$vms = $proxmox->qemu->getVMsList('pve1');
```

#### `createVM(string $node, int $vmid, array $config): array`
Создать виртуальную машину.

```php
$config = [
    'name' => 'test-vm',
    'memory' => 2048,
    'cores' => 2,
    'sockets' => 1,
    'ostype' => 'l26',
    'scsi0' => 'local-lvm:32',
    'ide2' => 'local:iso/ubuntu-20.04.iso,media=cdrom',
    'net0' => 'virtio,bridge=vmbr0',
    'boot' => 'order=scsi0;ide2'
];
$result = $proxmox->qemu->createVM('pve1', 100, $config);
```

#### `getVMConfig(string $node, int $vmid): array`
Получить конфигурацию ВМ.

```php
$config = $proxmox->qemu->getVMConfig('pve1', 100);
```

#### `updateVMConfig(string $node, int $vmid, array $config): array`
Обновить конфигурацию ВМ.

```php
$config = [
    'memory' => 4096,
    'cores' => 4,
    'description' => 'Обновленная ВМ'
];
$result = $proxmox->qemu->updateVMConfig('pve1', 100, $config);
```

#### `deleteVM(string $node, int $vmid, bool $purge = false): array`
Удалить виртуальную машину.

```php
$result = $proxmox->qemu->deleteVM('pve1', 100, true);
```

### Управление состоянием ВМ

#### `startVM(string $node, int $vmid, array $params = []): array`
Запустить ВМ.

```php
$result = $proxmox->qemu->startVM('pve1', 100, [
    'skiplock' => 1
]);
```

#### `stopVM(string $node, int $vmid, array $params = []): array`
Остановить ВМ.

```php
$result = $proxmox->qemu->stopVM('pve1', 100, [
    'timeout' => 60
]);
```

#### `shutdownVM(string $node, int $vmid, array $params = []): array`
Выключить ВМ (graceful shutdown).

```php
$result = $proxmox->qemu->shutdownVM('pve1', 100, [
    'timeout' => 60,
    'forceStop' => 1
]);
```

#### `rebootVM(string $node, int $vmid, array $params = []): array`
Перезагрузить ВМ.

```php
$result = $proxmox->qemu->rebootVM('pve1', 100, [
    'timeout' => 60
]);
```

#### `resetVM(string $node, int $vmid): array`
Сбросить ВМ (hard reset).

```php
$result = $proxmox->qemu->resetVM('pve1', 100);
```

#### `suspendVM(string $node, int $vmid): array`
Приостановить ВМ.

```php
$result = $proxmox->qemu->suspendVM('pve1', 100);
```

#### `resumeVM(string $node, int $vmid): array`
Возобновить работу ВМ.

```php
$result = $proxmox->qemu->resumeVM('pve1', 100);
```

### Статус и мониторинг ВМ

#### `getVMStatus(string $node, int $vmid): array`
Получить статус ВМ.

```php
$status = $proxmox->qemu->getVMStatus('pve1', 100);
echo $status['data']['status']; // running, stopped, etc.
```

#### `getVMCurrentConfig(string $node, int $vmid): array`
Получить текущую конфигурацию ВМ.

```php
$config = $proxmox->qemu->getVMCurrentConfig('pve1', 100);
```

#### `getVMRRDData(string $node, int $vmid, string $timeframe = 'hour'): array`
Получить данные мониторинга ВМ.

```php
$rrd = $proxmox->qemu->getVMRRDData('pve1', 100, 'day');
```

#### `getVMRRDImage(string $node, int $vmid, string $timeframe = 'hour'): string`
Получить изображение графика мониторинга ВМ.

```php
$image = $proxmox->qemu->getVMRRDImage('pve1', 100, 'week');
```

### Снапшоты ВМ

#### `getVMSnapshots(string $node, int $vmid): array`
Получить список снапшотов ВМ.

```php
$snapshots = $proxmox->qemu->getVMSnapshots('pve1', 100);
```

#### `createSnapshot(string $node, int $vmid, string $snapname, string $description = '', bool $vmstate = false): array`
Создать снапшот ВМ.

```php
$result = $proxmox->qemu->createSnapshot(
    'pve1', 
    100, 
    'backup-2023-12-01', 
    'Снапшот перед обновлением',
    true // включить состояние памяти
);
```

#### `getSnapshotConfig(string $node, int $vmid, string $snapname): array`
Получить конфигурацию снапшота.

```php
$config = $proxmox->qemu->getSnapshotConfig('pve1', 100, 'backup-2023-12-01');
```

#### `updateSnapshotConfig(string $node, int $vmid, string $snapname, array $config): array`
Обновить конфигурацию снапшота.

```php
$config = ['description' => 'Обновленное описание'];
$result = $proxmox->qemu->updateSnapshotConfig('pve1', 100, 'backup-2023-12-01', $config);
```

#### `deleteSnapshot(string $node, int $vmid, string $snapname, bool $force = false): array`
Удалить снапшот.

```php
$result = $proxmox->qemu->deleteSnapshot('pve1', 100, 'backup-2023-12-01', true);
```

#### `rollbackSnapshot(string $node, int $vmid, string $snapname): array`
Восстановить ВМ из снапшота.

```php
$result = $proxmox->qemu->rollbackSnapshot('pve1', 100, 'backup-2023-12-01');
```

### Клонирование и миграция ВМ

#### `cloneVM(string $node, int $vmid, int $newid, array $params = []): array`
Клонировать ВМ.

```php
$result = $proxmox->qemu->cloneVM('pve1', 100, 200, [
    'name' => 'cloned-vm',
    'description' => 'Клон ВМ 100',
    'full' => 1, // полное клонирование
    'target' => 'pve2' // целевой узел
]);
```

#### `migrateVM(string $node, int $vmid, string $target, array $params = []): array`
Мигрировать ВМ на другой узел.

```php
$result = $proxmox->qemu->migrateVM('pve1', 100, 'pve2', [
    'online' => 1, // живая миграция
    'with-local-disks' => 1
]);
```

### Диски ВМ

#### `resizeVMDisk(string $node, int $vmid, string $disk, string $size): array`
Изменить размер диска ВМ.

```php
$result = $proxmox->qemu->resizeVMDisk('pve1', 100, 'scsi0', '+10G');
```

#### `moveVMDisk(string $node, int $vmid, string $disk, string $storage, array $params = []): array`
Переместить диск ВМ в другое хранилище.

```php
$result = $proxmox->qemu->moveVMDisk('pve1', 100, 'scsi0', 'local-lvm', [
    'format' => 'raw',
    'delete' => 1 // удалить исходный диск
]);
```

### Монитор ВМ

#### `sendMonitorCommand(string $node, int $vmid, string $command): array`
Отправить команду в монитор ВМ.

```php
$result = $proxmox->qemu->sendMonitorCommand('pve1', 100, 'info status');
```

### Резервное копирование ВМ

#### `backupVM(string $node, int $vmid, array $params = []): array`
Создать резервную копию ВМ.

```php
$result = $proxmox->qemu->backupVM('pve1', 100, [
    'storage' => 'backup-storage',
    'mode' => 'snapshot',
    'compress' => 'zstd',
    'notes' => 'Ежедневная резервная копия'
]);
```

## Управление контейнерами (ProxmoxLxc)

Доступ через `$proxmox->lxc`.

### Основные операции с контейнерами

#### `getContainersList(string $node): array`
Получить список контейнеров на узле.

```php
$containers = $proxmox->lxc->getContainersList('pve1');
```

#### `createContainer(string $node, int $vmid, array $config): array`
Создать контейнер.

```php
$config = [
    'hostname' => 'test-container',
    'memory' => 512,
    'cores' => 1,
    'rootfs' => 'local-lvm:8',
    'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard.tar.gz',
    'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
    'unprivileged' => 1,
    'start' => 1
];
$result = $proxmox->lxc->createContainer('pve1', 101, $config);
```

#### `getContainerConfig(string $node, int $vmid): array`
Получить конфигурацию контейнера.

```php
$config = $proxmox->lxc->getContainerConfig('pve1', 101);
```

#### `updateContainerConfig(string $node, int $vmid, array $config): array`
Обновить конфигурацию контейнера.

```php
$config = [
    'memory' => 1024,
    'cores' => 2,
    'description' => 'Обновленный контейнер'
];
$result = $proxmox->lxc->updateContainerConfig('pve1', 101, $config);
```

#### `deleteContainer(string $node, int $vmid, bool $purge = false): array`
Удалить контейнер.

```php
$result = $proxmox->lxc->deleteContainer('pve1', 101, true);
```

### Управление состоянием контейнера

#### `startContainer(string $node, int $vmid, array $params = []): array`
Запустить контейнер.

```php
$result = $proxmox->lxc->startContainer('pve1', 101, [
    'skiplock' => 1
]);
```

#### `stopContainer(string $node, int $vmid, array $params = []): array`
Остановить контейнер.

```php
$result = $proxmox->lxc->stopContainer('pve1', 101);
```

#### `shutdownContainer(string $node, int $vmid, array $params = []): array`
Выключить контейнер (graceful shutdown).

```php
$result = $proxmox->lxc->shutdownContainer('pve1', 101, [
    'timeout' => 60,
    'forceStop' => 1
]);
```

#### `rebootContainer(string $node, int $vmid, array $params = []): array`
Перезагрузить контейнер.

```php
$result = $proxmox->lxc->rebootContainer('pve1', 101);
```

#### `suspendContainer(string $node, int $vmid): array`
Приостановить контейнер.

```php
$result = $proxmox->lxc->suspendContainer('pve1', 101);
```

#### `resumeContainer(string $node, int $vmid): array`
Возобновить работу контейнера.

```php
$result = $proxmox->lxc->resumeContainer('pve1', 101);
```

### Статус и мониторинг контейнера

#### `getContainerStatus(string $node, int $vmid): array`
Получить статус контейнера.

```php
$status = $proxmox->lxc->getContainerStatus('pve1', 101);
echo $status['data']['status'];
```

#### `getContainerCurrentConfig(string $node, int $vmid): array`
Получить текущую конфигурацию контейнера.

```php
$config = $proxmox->lxc->getContainerCurrentConfig('pve1', 101);
```

#### `getContainerRRDData(string $node, int $vmid, string $timeframe = 'hour'): array`
Получить данные мониторинга контейнера.

```php
$rrd = $proxmox->lxc->getContainerRRDData('pve1', 101, 'day');
```

#### `getContainerRRDImage(string $node, int $vmid, string $timeframe = 'hour'): string`
Получить изображение графика мониторинга контейнера.

```php
$image = $proxmox->lxc->getContainerRRDImage('pve1', 101, 'week');
```

### Снапшоты контейнера

#### `getContainerSnapshots(string $node, int $vmid): array`
Получить список снапшотов контейнера.

```php
$snapshots = $proxmox->lxc->getContainerSnapshots('pve1', 101);
```

#### `createSnapshot(string $node, int $vmid, string $snapname, string $description = ''): array`
Создать снапшот контейнера.

```php
$result = $proxmox->lxc->createSnapshot(
    'pve1', 
    101, 
    'backup-2023-12-01', 
    'Снапшот перед обновлением'
);
```

#### `getSnapshotConfig(string $node, int $vmid, string $snapname): array`
Получить конфигурацию снапшота.

```php
$config = $proxmox->lxc->getSnapshotConfig('pve1', 101, 'backup-2023-12-01');
```

#### `updateSnapshotConfig(string $node, int $vmid, string $snapname, array $config): array`
Обновить конфигурацию снапшота.

```php
$config = ['description' => 'Обновленное описание'];
$result = $proxmox->lxc->updateSnapshotConfig('pve1', 101, 'backup-2023-12-01', $config);
```

#### `deleteSnapshot(string $node, int $vmid, string $snapname, bool $force = false): array`
Удалить снапшот.

```php
$result = $proxmox->lxc->deleteSnapshot('pve1', 101, 'backup-2023-12-01');
```

#### `rollbackSnapshot(string $node, int $vmid, string $snapname): array`
Восстановить контейнер из снапшота.

```php
$result = $proxmox->lxc->rollbackSnapshot('pve1', 101, 'backup-2023-12-01');
```

### Клонирование и миграция контейнера

#### `cloneContainer(string $node, int $vmid, int $newid, array $params = []): array`
Клонировать контейнер.

```php
$result = $proxmox->lxc->cloneContainer('pve1', 101, 201, [
    'hostname' => 'cloned-container',
    'description' => 'Клон контейнера 101',
    'full' => 1,
    'target' => 'pve2'
]);
```

#### `migrateContainer(string $node, int $vmid, string $target, array $params = []): array`
Мигрировать контейнер на другой узел.

```php
$result = $proxmox->lxc->migrateContainer('pve1', 101, 'pve2', [
    'online' => 1,
    'restart' => 1
]);
```

### Диски контейнера

#### `resizeContainerDisk(string $node, int $vmid, string $disk, string $size): array`
Изменить размер диска контейнера.

```php
$result = $proxmox->lxc->resizeContainerDisk('pve1', 101, 'rootfs', '+5G');
```

#### `moveContainerDisk(string $node, int $vmid, string $disk, string $storage, array $params = []): array`
Переместить диск контейнера в другое хранилище.

```php
$result = $proxmox->lxc->moveContainerDisk('pve1', 101, 'rootfs', 'local-lvm', [
    'delete' => 1
]);
```

### Файловая система контейнера

#### `getContainerFilesList(string $node, int $vmid, string $path = '/'): array`
Получить список файлов в контейнере.

```php
$files = $proxmox->lxc->getContainerFilesList('pve1', 101, '/etc');
```

#### `execCommand(string $node, int $vmid, string $command, array $params = []): array`
Выполнить команду в контейнере.

```php
$result = $proxmox->lxc->execCommand('pve1', 101, 'ls -la /', [
    'timeout' => 30
]);
```

### Шаблоны контейнеров

#### `getContainerTemplates(string $node): array`
Получить список доступных шаблонов контейнеров.

```php
$templates = $proxmox->lxc->getContainerTemplates('pve1');
```

#### `downloadContainerTemplate(string $node, string $storage, string $template): array`
Скачать шаблон контейнера.

```php
$result = $proxmox->lxc->downloadContainerTemplate(
    'pve1', 
    'local', 
    'ubuntu-20.04-standard_20.04-1_amd64.tar.gz'
);
```

### Резервное копирование контейнера

#### `backupContainer(string $node, int $vmid, array $params = []): array`
Создать резервную копию контейнера.

```php
$result = $proxmox->lxc->backupContainer('pve1', 101, [
    'storage' => 'backup-storage',
    'mode' => 'snapshot',
    'compress' => 'zstd'
]);
```

## Управление кластером (ProxmoxCluster)

Доступ через `$proxmox->cluster`.

### Информация о кластере

#### `getClusterStatus(): array`
Получить статус кластера.

```php
$status = $proxmox->cluster->getClusterStatus();
```

#### `getClusterResources(array $params = []): array`
Получить ресурсы кластера.

```php
$resources = $proxmox->cluster->getClusterResources([
    'type' => 'vm'
]);
```

#### `getClusterTasks(array $params = []): array`
Получить задачи кластера.

```php
$tasks = $proxmox->cluster->getClusterTasks([
    'limit' => 100
]);
```

#### `getClusterOptions(): array`
Получить опции кластера.

```php
$options = $proxmox->cluster->getClusterOptions();
```

#### `updateClusterOptions(array $options): array`
Обновить опции кластера.

```php
$options = [
    'keyboard' => 'en-us',
    'language' => 'en'
];
$result = $proxmox->cluster->updateClusterOptions($options);
```

### Управление узлами кластера

#### `addNode(string $node, array $params): array`
Добавить узел в кластер.

```php
$result = $proxmox->cluster->addNode('pve3', [
    'nodeid' => 3,
    'votes' => 1,
    'force' => 1
]);
```

#### `removeNode(string $node): array`
Удалить узел из кластера.

```php
$result = $proxmox->cluster->removeNode('pve3');
```

### High Availability (HA)

#### `getHAGroups(): array`
Получить список HA групп.

```php
$groups = $proxmox->cluster->getHAGroups();
```

#### `createHAGroup(string $group, array $config): array`
Создать HA группу.

```php
$config = [
    'nodes' => 'pve1:1,pve2:2',
    'restricted' => 0,
    'nofailback' => 0
];
$result = $proxmox->cluster->createHAGroup('production', $config);
```

#### `getHAGroup(string $group): array`
Получить информацию о HA группе.

```php
$group = $proxmox->cluster->getHAGroup('production');
```

#### `updateHAGroup(string $group, array $config): array`
Обновить HA группу.

```php
$config = ['nodes' => 'pve1:1,pve2:2,pve3:3'];
$result = $proxmox->cluster->updateHAGroup('production', $config);
```

#### `deleteHAGroup(string $group): array`
Удалить HA группу.

```php
$result = $proxmox->cluster->deleteHAGroup('production');
```

#### `getHAResources(): array`
Получить список HA ресурсов.

```php
$resources = $proxmox->cluster->getHAResources();
```

#### `createHAResource(string $sid, array $config): array`
Создать HA ресурс.

```php
$config = [
    'group' => 'production',
    'max_restart' => 3,
    'max_relocate' => 3,
    'state' => 'started'
];
$result = $proxmox->cluster->createHAResource('vm:100', $config);
```

#### `getHAResource(string $sid): array`
Получить информацию о HA ресурсе.

```php
$resource = $proxmox->cluster->getHAResource('vm:100');
```

#### `updateHAResource(string $sid, array $config): array`
Обновить HA ресурс.

```php
$config = ['state' => 'stopped'];
$result = $proxmox->cluster->updateHAResource('vm:100', $config);
```

#### `deleteHAResource(string $sid): array`
Удалить HA ресурс.

```php
$result = $proxmox->cluster->deleteHAResource('vm:100');
```

#### `getHAStatus(): array`
Получить статус HA.

```php
$status = $proxmox->cluster->getHAStatus();
```

### Задания резервного копирования

#### `getBackupJobs(): array`
Получить список заданий резервного копирования.

```php
$jobs = $proxmox->cluster->getBackupJobs();
```

#### `createBackupJob(string $id, array $config): array`
Создать задание резервного копирования.

```php
$config = [
    'schedule' => '0 2 * * *', // каждый день в 2:00
    'storage' => 'backup-storage',
    'vmid' => '100,101,102',
    'mode' => 'snapshot',
    'compress' => 'zstd',
    'enabled' => 1
];
$result = $proxmox->cluster->createBackupJob('daily-backup', $config);
```

#### `getBackupJob(string $id): array`
Получить информацию о задании резервного копирования.

```php
$job = $proxmox->cluster->getBackupJob('daily-backup');
```

#### `updateBackupJob(string $id, array $config): array`
Обновить задание резервного копирования.

```php
$config = ['schedule' => '0 3 * * *']; // изменить время на 3:00
$result = $proxmox->cluster->updateBackupJob('daily-backup', $config);
```

#### `deleteBackupJob(string $id): array`
Удалить задание резервного копирования.

```php
$result = $proxmox->cluster->deleteBackupJob('daily-backup');
```

### Репликация

#### `getReplicationJobs(): array`
Получить список заданий репликации.

```php
$jobs = $proxmox->cluster->getReplicationJobs();
```

#### `createReplicationJob(string $id, array $config): array`
Создать задание репликации.

```php
$config = [
    'target' => 'pve2',
    'schedule' => '*/15 * * * *', // каждые 15 минут
    'rate' => 10, // 10 MB/s
    'enabled' => 1
];
$result = $proxmox->cluster->createReplicationJob('vm-100-repl', $config);
```

#### `getReplicationJob(string $id): array`
Получить информацию о задании репликации.

```php
$job = $proxmox->cluster->getReplicationJob('vm-100-repl');
```

#### `updateReplicationJob(string $id, array $config): array`
Обновить задание репликации.

```php
$config = ['rate' => 20]; // увеличить скорость до 20 MB/s
$result = $proxmox->cluster->updateReplicationJob('vm-100-repl', $config);
```

#### `deleteReplicationJob(string $id): array`
Удалить задание репликации.

```php
$result = $proxmox->cluster->deleteReplicationJob('vm-100-repl');
```

### Логи кластера

#### `getClusterLog(array $params = []): array`
Получить логи кластера.

```php
$logs = $proxmox->cluster->getClusterLog([
    'max' => 100,
    'since' => '2023-12-01'
]);
```

## Управление хранилищами (ProxmoxStorage)

Доступ через `$proxmox->storage`.

### Основные операции с хранилищами

#### `getStorageList(): array`
Получить список всех хранилищ.

```php
$storages = $proxmox->storage->getStorageList();
```

#### `createStorage(string $storage, array $config): array`
Создать хранилище.

```php
$config = [
    'type' => 'dir',
    'path' => '/mnt/backup',
    'content' => 'backup',
    'enabled' => 1,
    'shared' => 0
];
$result = $proxmox->storage->createStorage('backup-local', $config);
```

#### `getStorage(string $storage): array`
Получить информацию о хранилище.

```php
$storage = $proxmox->storage->getStorage('local-lvm');
```

#### `updateStorage(string $storage, array $config): array`
Обновить конфигурацию хранилища.

```php
$config = [
    'content' => 'images,rootdir',
    'enabled' => 1
];
$result = $proxmox->storage->updateStorage('local-lvm', $config);
```

#### `deleteStorage(string $storage): array`
Удалить хранилище.

```php
$result = $proxmox->storage->deleteStorage('backup-local');
```

### Содержимое хранилища

#### `getStorageContent(string $node, string $storage, array $params = []): array`
Получить содержимое хранилища.

```php
$content = $proxmox->storage->getStorageContent('pve1', 'local', [
    'content' => 'iso'
]);
```

#### `uploadToStorage(string $node, string $storage, string $filename, string $content, array $params = []): array`
Загрузить файл в хранилище.

```php
$result = $proxmox->storage->uploadToStorage(
    'pve1', 
    'local', 
    'test.iso', 
    file_get_contents('/path/to/test.iso'),
    ['content' => 'iso']
);
```

#### `downloadFromStorage(string $node, string $storage, string $volid): string`
Скачать файл из хранилища.

```php
$content = $proxmox->storage->downloadFromStorage('pve1', 'local', 'local:iso/test.iso');
```

#### `getStorageContentInfo(string $node, string $storage, string $volid): array`
Получить информацию о файле в хранилище.

```php
$info = $proxmox->storage->getStorageContentInfo('pve1', 'local', 'local:iso/test.iso');
```

#### `updateStorageContentAttributes(string $node, string $storage, string $volid, array $attributes): array`
Обновить атрибуты файла в хранилище.

```php
$attributes = ['notes' => 'Обновленные заметки'];
$result = $proxmox->storage->updateStorageContentAttributes(
    'pve1', 
    'local', 
    'local:iso/test.iso', 
    $attributes
);
```

#### `deleteStorageContent(string $node, string $storage, string $volid): array`
Удалить файл из хранилища.

```php
$result = $proxmox->storage->deleteStorageContent('pve1', 'local', 'local:iso/test.iso');
```

### Статус хранилища

#### `getStorageStatus(string $node, string $storage): array`
Получить статус хранилища на узле.

```php
$status = $proxmox->storage->getStorageStatus('pve1', 'local-lvm');
echo "Свободно: {$status['data']['avail']} байт";
echo "Всего: {$status['data']['total']} байт";
```

#### `getStorageRRDData(string $node, string $storage, string $timeframe = 'hour'): array`
Получить данные мониторинга хранилища.

```php
$rrd = $proxmox->storage->getStorageRRDData('pve1', 'local-lvm', 'day');
```

#### `getStorageRRDImage(string $node, string $storage, string $timeframe = 'hour'): string`
Получить изображение графика мониторинга хранилища.

```php
$image = $proxmox->storage->getStorageRRDImage('pve1', 'local-lvm', 'week');
```

### Управление томами

#### `createVolume(string $node, string $storage, string $filename, int $size, array $params = []): array`
Создать том в хранилище.

```php
$result = $proxmox->storage->createVolume(
    'pve1', 
    'local-lvm', 
    'vm-100-disk-1', 
    32 * 1024 * 1024 * 1024, // 32GB
    ['format' => 'raw']
);
```

#### `copyVolume(string $node, string $storage, string $volid, string $target, array $params = []): array`
Скопировать том.

```php
$result = $proxmox->storage->copyVolume(
    'pve1', 
    'local-lvm', 
    'local-lvm:vm-100-disk-1', 
    'backup-storage',
    ['format' => 'qcow2']
);
```

### Вспомогательные методы

#### `getAvailableStorages(string $node, string $content = null): array`
Получить доступные хранилища для узла.

```php
$storages = $proxmox->storage->getAvailableStorages('pve1', 'images');
```

#### `getStorageTypes(): array`
Получить поддерживаемые типы хранилищ.

```php
$types = $proxmox->storage->getStorageTypes();
```

#### `getContentTypes(): array`
Получить поддерживаемые типы содержимого.

```php
$types = $proxmox->storage->getContentTypes();
```

#### `isStorageAvailable(string $node, string $storage): bool`
Проверить доступность хранилища на узле.

```php
if ($proxmox->storage->isStorageAvailable('pve1', 'local-lvm')) {
    echo "Хранилище доступно";
}
```

#### `getStorageSpace(string $node, string $storage): array`
Получить информацию о свободном месте в хранилище.

```php
$space = $proxmox->storage->getStorageSpace('pve1', 'local-lvm');
echo "Использовано: {$space['used_percentage']}%";
```

## Управление пулами ресурсов (ProxmoxPools)

Доступ через `$proxmox->pools`.

### Основные операции с пулами

#### `getPoolsList(): array`
Получить список всех пулов.

```php
$pools = $proxmox->pools->getPoolsList();
```

#### `createPool(string $poolid, array $config = []): array`
Создать пул ресурсов.

```php
$config = [
    'comment' => 'Пул для разработки'
];
$result = $proxmox->pools->createPool('development', $config);
```

#### `getPool(string $poolid): array`
Получить информацию о пуле.

```php
$pool = $proxmox->pools->getPool('development');
```

#### `updatePool(string $poolid, array $config): array`
Обновить пул.

```php
$config = [
    'comment' => 'Обновленный пул для разработки',
    'vms' => '100,101,102',
    'storage' => 'local,local-lvm'
];
$result = $proxmox->pools->updatePool('development', $config);
```

#### `deletePool(string $poolid): array`
Удалить пул.

```php
$result = $proxmox->pools->deletePool('development');
```

### Управление ресурсами пула

#### `addResourceToPool(string $poolid, string $type, string $resource): array`
Добавить ресурс в пул.

```php
// Добавить ВМ в пул
$result = $proxmox->pools->addResourceToPool('development', 'vm', '100');

// Добавить хранилище в пул
$result = $proxmox->pools->addResourceToPool('development', 'storage', 'local-lvm');
```

#### `removeResourceFromPool(string $poolid, string $type, string $resource): array`
Удалить ресурс из пула.

```php
$result = $proxmox->pools->removeResourceFromPool('development', 'vm', '100');
```

### Вспомогательные методы

#### `poolExists(string $poolid): bool`
Проверить существование пула.

```php
if ($proxmox->pools->poolExists('development')) {
    echo "Пул существует";
}
```

#### `getPoolStatistics(string $poolid): array`
Получить статистику пула.

```php
$stats = $proxmox->pools->getPoolStatistics('development');
echo "ВМ в пуле: {$stats['vms_count']}";
echo "Хранилищ в пуле: {$stats['storage_count']}";
```

#### `moveResourceBetweenPools(string $fromPool, string $toPool, string $type, string $resource): array`
Переместить ресурс между пулами.

```php
$result = $proxmox->pools->moveResourceBetweenPools(
    'development', 
    'production', 
    'vm', 
    '100'
);
```

#### `clonePool(string $sourcePool, string $targetPool, array $config = []): array`
Клонировать пул.

```php
$config = ['comment' => 'Клон пула разработки'];
$result = $proxmox->pools->clonePool('development', 'development-clone', $config);
```

## Управление доступом (ProxmoxAccess)

Доступ через `$proxmox->access`.

### Управление пользователями

#### `getUsersList(): array`
Получить список всех пользователей.

```php
$users = $proxmox->access->getUsersList();
```

#### `createUser(string $userid, array $config): array`
Создать пользователя.

```php
$config = [
    'password' => 'secure-password',
    'email' => 'user@example.com',
    'firstname' => 'John',
    'lastname' => 'Doe',
    'groups' => 'developers',
    'comment' => 'Разработчик'
];
$result = $proxmox->access->createUser('john@pve', $config);
```

#### `getUser(string $userid): array`
Получить информацию о пользователе.

```php
$user = $proxmox->access->getUser('john@pve');
```

#### `updateUser(string $userid, array $config): array`
Обновить пользователя.

```php
$config = [
    'email' => 'john.doe@example.com',
    'groups' => 'developers,admins'
];
$result = $proxmox->access->updateUser('john@pve', $config);
#### `deleteUser(string $userid): array`
Удалить пользователя.

```php
$result = $proxmox->access->deleteUser('john@pve');
```

#### `changeUserPassword(string $userid, string $password): array`
Изменить пароль пользователя.

```php
$result = $proxmox->access->changeUserPassword('john@pve', 'new-secure-password');
```

### API токены пользователей

#### `getUserTokens(string $userid): array`
Получить список API токенов пользователя.

```php
$tokens = $proxmox->access->getUserTokens('john@pve');
```

#### `createUserToken(string $userid, string $tokenid, array $config = []): array`
Создать API токен для пользователя.

```php
$config = [
    'comment' => 'Токен для автоматизации',
    'expire' => 0, // без срока действия
    'privsep' => 1 // разделение привилегий
];
$result = $proxmox->access->createUserToken('john@pve', 'automation', $config);
```

#### `getUserToken(string $userid, string $tokenid): array`
Получить информацию об API токене.

```php
$token = $proxmox->access->getUserToken('john@pve', 'automation');
```

#### `updateUserToken(string $userid, string $tokenid, array $config): array`
Обновить API токен.

```php
$config = ['comment' => 'Обновленный токен'];
$result = $proxmox->access->updateUserToken('john@pve', 'automation', $config);
```

#### `deleteUserToken(string $userid, string $tokenid): array`
Удалить API токен.

```php
$result = $proxmox->access->deleteUserToken('john@pve', 'automation');
```

### Управление группами

#### `getGroupsList(): array`
Получить список всех групп.

```php
$groups = $proxmox->access->getGroupsList();
```

#### `createGroup(string $groupid, array $config = []): array`
Создать группу.

```php
$config = ['comment' => 'Группа разработчиков'];
$result = $proxmox->access->createGroup('developers', $config);
```

#### `getGroup(string $groupid): array`
Получить информацию о группе.

```php
$group = $proxmox->access->getGroup('developers');
```

#### `updateGroup(string $groupid, array $config): array`
Обновить группу.

```php
$config = ['comment' => 'Обновленная группа разработчиков'];
$result = $proxmox->access->updateGroup('developers', $config);
```

#### `deleteGroup(string $groupid): array`
Удалить группу.

```php
$result = $proxmox->access->deleteGroup('developers');
```

### Управление ролями

#### `getRolesList(): array`
Получить список всех ролей.

```php
$roles = $proxmox->access->getRolesList();
```

#### `createRole(string $roleid, array $config = []): array`
Создать роль.

```php
$config = [
    'privs' => 'VM.Allocate,VM.Clone,VM.Config.Disk,VM.Config.Memory',
    'comment' => 'Роль для управления ВМ'
];
$result = $proxmox->access->createRole('vm-manager', $config);
```

#### `getRole(string $roleid): array`
Получить информацию о роли.

```php
$role = $proxmox->access->getRole('vm-manager');
```

#### `updateRole(string $roleid, array $config): array`
Обновить роль.

```php
$config = [
    'privs' => 'VM.Allocate,VM.Clone,VM.Config.Disk,VM.Config.Memory,VM.PowerMgmt'
];
$result = $proxmox->access->updateRole('vm-manager', $config);
```

#### `deleteRole(string $roleid): array`
Удалить роль.

```php
$result = $proxmox->access->deleteRole('vm-manager');
```

### Управление ACL (списки контроля доступа)

#### `getACL(): array`
Получить список ACL.

```php
$acl = $proxmox->access->getACL();
```

#### `updateACL(array $config): array`
Обновить ACL.

```php
$config = [
    'path' => '/vms/100',
    'users' => 'john@pve',
    'roles' => 'vm-manager',
    'propagate' => 1
];
$result = $proxmox->access->updateACL($config);
```

#### `grantAccess(string $path, string $user, string $role, bool $propagate = true): array`
Предоставить доступ пользователю.

```php
$result = $proxmox->access->grantAccess('/vms/100', 'john@pve', 'vm-manager', true);
```

#### `revokeAccess(string $path, string $user, string $role): array`
Отозвать доступ у пользователя.

```php
$result = $proxmox->access->revokeAccess('/vms/100', 'john@pve', 'vm-manager');
```

### Домены аутентификации

#### `getDomainsList(): array`
Получить список доменов аутентификации.

```php
$domains = $proxmox->access->getDomainsList();
```

#### `createDomain(string $realm, array $config): array`
Создать домен аутентификации.

```php
$config = [
    'type' => 'ldap',
    'server1' => 'ldap.example.com',
    'port' => 389,
    'base_dn' => 'dc=example,dc=com',
    'user_attr' => 'uid',
    'comment' => 'LDAP домен'
];
$result = $proxmox->access->createDomain('ldap-domain', $config);
```

#### `getDomain(string $realm): array`
Получить информацию о домене.

```php
$domain = $proxmox->access->getDomain('ldap-domain');
```

#### `updateDomain(string $realm, array $config): array`
Обновить домен аутентификации.

```php
$config = ['server1' => 'ldap2.example.com'];
$result = $proxmox->access->updateDomain('ldap-domain', $config);
```

#### `deleteDomain(string $realm): array`
Удалить домен аутентификации.

```php
$result = $proxmox->access->deleteDomain('ldap-domain');
```

#### `syncDomain(string $realm, array $params = []): array`
Синхронизировать пользователей домена.

```php
$result = $proxmox->access->syncDomain('ldap-domain', [
    'dry-run' => 0,
    'enable-new' => 1
]);
```

### Вспомогательные методы

#### `checkUserPermissions(string $userid, string $path, string $privilege): bool`
Проверить права пользователя.

```php
if ($proxmox->access->checkUserPermissions('john@pve', '/vms/100', 'VM.PowerMgmt')) {
    echo "Пользователь может управлять питанием ВМ";
}
```

#### `getCurrentUser(): array`
Получить информацию о текущем пользователе.

```php
$user = $proxmox->access->getCurrentUser();
```

#### `userExists(string $userid): bool`
Проверить существование пользователя.

```php
if ($proxmox->access->userExists('john@pve')) {
    echo "Пользователь существует";
}
```

#### `groupExists(string $groupid): bool`
Проверить существование группы.

```php
if ($proxmox->access->groupExists('developers')) {
    echo "Группа существует";
}
```

#### `roleExists(string $roleid): bool`
Проверить существование роли.

```php
if ($proxmox->access->roleExists('vm-manager')) {
    echo "Роль существует";
}
```

## Примеры использования

### Создание и настройка ВМ

```php
use App\Lib\Proxmox;

// Инициализация
$proxmox = new Proxmox('https://pve.example.com:8006', 'root', 'password', 'pam');

// Получение следующего доступного VMID
$vmid = $proxmox->getNextVMID();

// Создание ВМ
$vmConfig = [
    'name' => 'web-server-01',
    'memory' => 4096,
    'cores' => 4,
    'sockets' => 1,
    'ostype' => 'l26',
    'scsi0' => 'local-lvm:32',
    'ide2' => 'local:iso/ubuntu-20.04.iso,media=cdrom',
    'net0' => 'virtio,bridge=vmbr0',
    'boot' => 'order=scsi0;ide2',
    'description' => 'Веб-сервер для продакшена'
];

$result = $proxmox->createVM('pve1', $vmid, $vmConfig);
echo "ВМ создана с VMID: {$vmid}";

// Запуск ВМ
$proxmox->start($vmid);

// Ожидание запуска и проверка статуса
do {
    sleep(5);
    $status = $proxmox->getStatus($vmid);
} while ($status['data']['status'] !== 'running');

echo "ВМ успешно запущена";
```

### Массовое управление ВМ

```php
// Получение всех ВМ
$vms = $proxmox->getAllVMs();

// Фильтрация ВМ по тегам или имени
$webServers = array_filter($vms['data'], function($vm) {
    return strpos($vm['name'], 'web-') === 0;
});

// Создание снапшотов для всех веб-серверов
foreach ($webServers as $vm) {
    $snapName = 'backup-' . date('Y-m-d-H-i-s');
    $proxmox->qemu->createSnapshot(
        $vm['node'], 
        $vm['vmid'], 
        $snapName, 
        'Автоматический снапшот'
    );
    echo "Снапшот создан для ВМ {$vm['vmid']}: {$snapName}\n";
}
```

### Мониторинг ресурсов

```php
// Получение статистики кластера
$stats = $proxmox->getClusterStats();
echo "Узлов в кластере: {$stats['nodes_count']}\n";
echo "Всего ВМ: {$stats['vms']}\n";
echo "Всего контейнеров: {$stats['containers']}\n";

// Проверка загрузки узлов
$nodes = $proxmox->getNodes();
foreach ($nodes['data'] as $node) {
    $status = $proxmox->nodes->getNodeStatus($node['node']);
    $cpuUsage = $status['data']['cpu'] * 100;
    $memUsage = ($status['data']['memory']['used'] / $status['data']['memory']['total']) * 100;
    
    echo "Узел {$node['node']}:\n";
    echo "  CPU: {$cpuUsage}%\n";
    echo "  Память: {$memUsage}%\n";
    
    if ($cpuUsage > 80 || $memUsage > 90) {
        echo "  ⚠️ Высокая загрузка!\n";
    }
}
```

### Автоматическое развертывание из шаблона

```php
// Клонирование ВМ из шаблона
$templateVmid = 9000; // VMID шаблона
$newVmid = $proxmox->getNextVMID();

$cloneResult = $proxmox->qemu->cloneVM('pve1', $templateVmid, $newVmid, [
    'name' => 'app-server-' . date('Ymd-His'),
    'description' => 'Автоматически развернутый сервер приложений',
    'full' => 1 // полное клонирование
]);

// Настройка сети и ресурсов
$proxmox->updateConfig($newVmid, [
    'memory' => 8192,
    'cores' => 6,
    'net0' => 'virtio,bridge=vmbr0,tag=100' // VLAN 100
]);

// Запуск новой ВМ
$proxmox->start($newVmid);
echo "Новый сервер развернут с VMID: {$newVmid}";
```

### Управление контейнерами

```php
// Создание контейнера для разработки
$ctConfig = [
    'hostname' => 'dev-container-' . uniqid(),
    'memory' => 2048,
    'cores' => 2,
    'rootfs' => 'local-lvm:16',
    'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard.tar.gz',
    'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
    'unprivileged' => 1,
    'features' => 'nesting=1', // для Docker
    'start' => 1
];

$ctid = $proxmox->getNextVMID();
$proxmox->createContainer('pve1', $ctid, $ctConfig);

// Ожидание запуска контейнера
do {
    sleep(3);
    $status = $proxmox->getStatus($ctid);
} while ($status['data']['status'] !== 'running');

// Выполнение команд в контейнере
$commands = [
    'apt update',
    'apt install -y docker.io',
    'systemctl enable docker',
    'systemctl start docker'
];

foreach ($commands as $cmd) {
    $result = $proxmox->lxc->execCommand('pve1', $ctid, $cmd);
    echo "Выполнена команда: {$cmd}\n";
}
```

### Резервное копирование

```php
// Создание задания резервного копирования
$backupConfig = [
    'schedule' => '0 2 * * *', // каждый день в 2:00
    'storage' => 'backup-nfs',
    'vmid' => '100,101,102,103',
    'mode' => 'snapshot',
    'compress' => 'zstd',
    'enabled' => 1,
    'notes' => 'Ежедневное резервное копирование критических ВМ'
];

$proxmox->cluster->createBackupJob('critical-vms-daily', $backupConfig);

// Немедленное создание резервной копии
$vmsToBackup = [100, 101, 102];
foreach ($vmsToBackup as $vmid) {
    $vm = $proxmox->findVM($vmid);
    if ($vm) {
        if ($vm['type'] === 'qemu') {
            $proxmox->qemu->backupVM($vm['node'], $vmid, [
                'storage' => 'backup-nfs',
                'mode' => 'snapshot',
                'compress' => 'zstd'
            ]);
        } else {
            $proxmox->lxc->backupContainer($vm['node'], $vmid, [
                'storage' => 'backup-nfs',
                'mode' => 'snapshot',
                'compress' => 'zstd'
            ]);
        }
        echo "Резервная копия создана для {$vm['type']} {$vmid}\n";
    }
}
```

### Управление пользователями и доступом

```php
// Создание пользователя и настройка доступа
$userConfig = [
    'password' => 'secure-password-123',
    'email' => 'developer@company.com',
    'firstname' => 'John',
    'lastname' => 'Developer',
    'groups' => 'developers'
];

$proxmox->access->createUser('john@pve', $userConfig);

// Создание роли для разработчиков
$roleConfig = [
    'privs' => 'VM.Allocate,VM.Clone,VM.Config.Disk,VM.Config.Memory,VM.PowerMgmt,VM.Console',
    'comment' => 'Роль для разработчиков'
];

$proxmox->access->createRole('developer', $roleConfig);

// Предоставление доступа к определенным ВМ
$devVMs = [200, 201, 202]; // ВМ для разработки
foreach ($devVMs as $vmid) {
    $proxmox->access->grantAccess("/vms/{$vmid}", 'john@pve', 'developer', true);
}

echo "Пользователь john@pve создан с доступом к ВМ разработки";
```

## Обработка ошибок

### Базовая обработка ошибок

```php
try {
    $proxmox = new Proxmox('https://pve.example.com:8006', 'root', 'wrong-password', 'pam');
    $version = $proxmox->getVersion();
} catch (Exception $e) {
    echo "Ошибка подключения: " . $e->getMessage();
    
    // Логирование ошибки
    Log::error('Proxmox connection failed', [
        'error' => $e->getMessage(),
        'host' => 'https://pve.example.com:8006'
    ]);
}
```

### Обработка ошибок API

```php
try {
    $result = $proxmox->createVM('pve1', 100, $vmConfig);
    
    if (isset($result['errors'])) {
        foreach ($result['errors'] as $error) {
            echo "Ошибка API: {$error}\n";
        }
    }
    
} catch (GuzzleHttp\Exception\ClientException $e) {
    $response = $e->getResponse();
    $statusCode = $response->getStatusCode();
    $body = json_decode($response->getBody(), true);
    
    switch ($statusCode) {
        case 400:
            echo "Неверные параметры запроса: " . $body['errors'][0];
            break;
        case 401:
            echo "Ошибка аутентификации";
            break;
        case 403:
            echo "Недостаточно прав доступа";
            break;
        case 500:
            echo "Внутренняя ошибка сервера Proxmox";
            break;
        default:
            echo "HTTP ошибка {$statusCode}: " . $e->getMessage();
    }
    
} catch (GuzzleHttp\Exception\ConnectException $e) {
    echo "Ошибка соединения с Proxmox сервером: " . $e->getMessage();
    
} catch (Exception $e) {
    echo "Общая ошибка: " . $e->getMessage();
}
```

### Проверка статуса операций

```php
// Проверка успешности создания ВМ
$result = $proxmox->createVM('pve1', 100, $vmConfig);

if (isset($result['data'])) {
    $upid = $result['data']; // ID задачи
    
    // Ожидание завершения задачи
    do {
        sleep(2);
        $taskStatus = $proxmox->nodes->getTaskStatus('pve1', $upid);
        echo "Статус задачи: {$taskStatus['data']['status']}\n";
        
        if ($taskStatus['data']['status'] === 'stopped') {
            if ($taskStatus['data']['exitstatus'] === '0') {
                echo "ВМ успешно создана\n";
            } else {
                echo "Ошибка создания ВМ\n";
                // Получение лога ошибки
                $log = $proxmox->nodes->getTaskLog('pve1', $upid);
                foreach ($log['data'] as $line) {
                    echo $line['t'] . "\n";
                }
            }
            break;
        }
    } while ($taskStatus['data']['status'] === 'running');
}
```

### Retry механизм

```php
function executeWithRetry($proxmox, $operation, $maxRetries = 3, $delay = 5) {
    $attempt = 0;
    
    while ($attempt < $maxRetries) {
        try {
            return $operation();
            
        } catch (Exception $e) {
            $attempt++;
            
            if ($attempt >= $maxRetries) {
                throw $e;
            }
            
            echo "Попытка {$attempt} не удалась, повтор через {$delay} секунд...\n";
            sleep($delay);
        }
    }
}

// Использование
$result = executeWithRetry($proxmox, function() use ($proxmox) {
    return $proxmox->start(100);
});
```

### Валидация перед операциями

```php
// Проверка существования ВМ перед операцией
function safeVMOperation($proxmox, $vmid, $operation) {
    $vm = $proxmox->findVM($vmid);
    
    if (!$vm) {
        throw new Exception("ВМ с ID {$vmid} не найдена");
    }
    
    $status = $proxmox->getStatus($vmid);
    
    switch ($operation) {
        case 'start':
            if ($status['data']['status'] === 'running') {
                echo "ВМ {$vmid} уже запущена\n";
                return;
            }
            break;
            
        case 'stop':
            if ($status['data']['status'] === 'stopped') {
                echo "ВМ {$vmid} уже остановлена\n";
                return;
            }
            break;
    }
    
    return $proxmox->$operation($vmid);
}

// Использование
try {
    safeVMOperation($proxmox, 100, 'start');
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage();
}
```

---

## Заключение

Данная библиотека предоставляет полный набор инструментов для работы с Proxmox VE API в Laravel приложениях. Она покрывает все основные функции управления виртуализацией, включая:

- Управление виртуальными машинами и контейнерами
- Мониторинг ресурсов и производительности
- Управление хранилищами и сетью
- Резервное копирование и снапшоты
- Управление пользователями и доступом
- Кластерные операции

Библиотека разработана с учетом лучших практик Laravel и обеспечивает надежную работу с Proxmox VE API.