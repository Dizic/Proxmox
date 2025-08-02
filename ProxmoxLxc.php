<?php

namespace App\Lib;

/**
 * Класс для работы с LXC контейнерами в Proxmox VE
 * 
 * Предоставляет методы для управления LXC контейнерами
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/nodes/{node}/lxc
 */
class ProxmoxLxc
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    /**
     * Получить список LXC контейнеров на узле
     * 
     * @param string $node Имя узла
     * @return array
     */
    public function getContainers(string $node): array
    {
        return $this->client->get("/nodes/{$node}/lxc");
    }
    
    /**
     * Создать новый LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param array $config Конфигурация контейнера
     * @return array
     */
    public function createContainer(string $node, int $vmid, array $config): array
    {
        $config['vmid'] = $vmid;
        return $this->client->post("/nodes/{$node}/lxc", $config);
    }
    
    /**
     * Получить конфигурацию LXC контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param bool $current Текущая конфигурация
     * @param string $snapshot Имя снапшота
     * @return array
     */
    public function getContainerConfig(string $node, int $vmid, bool $current = false, string $snapshot = null): array
    {
        $params = [];
        if ($current) $params['current'] = 1;
        if ($snapshot) $params['snapshot'] = $snapshot;
        
        return $this->client->get("/nodes/{$node}/lxc/{$vmid}/config", $params);
    }
    
    /**
     * Обновить конфигурацию LXC контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateContainerConfig(string $node, int $vmid, array $config): array
    {
        return $this->client->put("/nodes/{$node}/lxc/{$vmid}/config", $config);
    }
    
    /**
     * Удалить LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param bool $purge Полное удаление
     * @param bool $force Принудительное удаление
     * @return array
     */
    public function deleteContainer(string $node, int $vmid, bool $purge = false, bool $force = false): array
    {
        $params = [];
        if ($purge) $params['purge'] = 1;
        if ($force) $params['force'] = 1;
        
        return $this->client->delete("/nodes/{$node}/lxc/{$vmid}", $params);
    }
    
    /**
     * Получить статус LXC контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @return array
     */
    public function getContainerStatus(string $node, int $vmid): array
    {
        return $this->client->get("/nodes/{$node}/lxc/{$vmid}/status/current");
    }
    
    /**
     * Запустить LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param bool $skiplock Пропустить блокировку
     * @param bool $debug Режим отладки
     * @return array
     */
    public function startContainer(string $node, int $vmid, bool $skiplock = false, bool $debug = false): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        if ($debug) $params['debug'] = 1;
        
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/start", $params);
    }
    
    /**
     * Остановить LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function stopContainer(string $node, int $vmid, bool $skiplock = false): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/stop", $params);
    }
    
    /**
     * Выключить LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param bool $forceStop Принудительная остановка
     * @param int $timeout Таймаут в секундах
     * @return array
     */
    public function shutdownContainer(string $node, int $vmid, bool $forceStop = false, int $timeout = null): array
    {
        $params = [];
        if ($forceStop) $params['forceStop'] = 1;
        if ($timeout !== null) $params['timeout'] = $timeout;
        
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/shutdown", $params);
    }
    
    /**
     * Перезагрузить LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param int $timeout Таймаут в секундах
     * @return array
     */
    public function rebootContainer(string $node, int $vmid, int $timeout = null): array
    {
        $params = [];
        if ($timeout !== null) $params['timeout'] = $timeout;
        
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/reboot", $params);
    }
    
    /**
     * Приостановить LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @return array
     */
    public function suspendContainer(string $node, int $vmid): array
    {
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/suspend");
    }
    
    /**
     * Возобновить работу LXC контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @return array
     */
    public function resumeContainer(string $node, int $vmid): array
    {
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/resume");
    }
    
    /**
     * Клонировать LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID исходного контейнера
     * @param int $newid ID нового контейнера
     * @param array $options Опции клонирования
     * @return array
     */
    public function cloneContainer(string $node, int $vmid, int $newid, array $options = []): array
    {
        $options['newid'] = $newid;
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/clone", $options);
    }
    
    /**
     * Мигрировать LXC контейнер
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $target Целевой узел
     * @param array $options Опции миграции
     * @return array
     */
    public function migrateContainer(string $node, int $vmid, string $target, array $options = []): array
    {
        $options['target'] = $target;
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/migrate", $options);
    }
    
    /**
     * Получить список снапшотов контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @return array
     */
    public function getContainerSnapshots(string $node, int $vmid): array
    {
        return $this->client->get("/nodes/{$node}/lxc/{$vmid}/snapshot");
    }
    
    /**
     * Создать снапшот контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $snapname Имя снапшота
     * @param array $options Опции снапшота
     * @return array
     */
    public function createContainerSnapshot(string $node, int $vmid, string $snapname, array $options = []): array
    {
        $options['snapname'] = $snapname;
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/snapshot", $options);
    }
    
    /**
     * Получить информацию о снапшоте контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $snapname Имя снапшота
     * @return array
     */
    public function getContainerSnapshot(string $node, int $vmid, string $snapname): array
    {
        return $this->client->get("/nodes/{$node}/lxc/{$vmid}/snapshot/{$snapname}");
    }
    
    /**
     * Удалить снапшот контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $snapname Имя снапшота
     * @param bool $force Принудительное удаление
     * @return array
     */
    public function deleteContainerSnapshot(string $node, int $vmid, string $snapname, bool $force = false): array
    {
        $params = [];
        if ($force) $params['force'] = 1;
        
        return $this->client->delete("/nodes/{$node}/lxc/{$vmid}/snapshot/{$snapname}", $params);
    }
    
    /**
     * Откатиться к снапшоту контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $snapname Имя снапшота
     * @return array
     */
    public function rollbackContainerSnapshot(string $node, int $vmid, string $snapname): array
    {
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/snapshot/{$snapname}/rollback");
    }
    
    /**
     * Изменить размер диска контейнера
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $disk Имя диска
     * @param string $size Новый размер
     * @return array
     */
    public function resizeContainerDisk(string $node, int $vmid, string $disk, string $size): array
    {
        return $this->client->put("/nodes/{$node}/lxc/{$vmid}/resize", [
            'disk' => $disk,
            'size' => $size
        ]);
    }
    
    /**
     * Получить список файлов в контейнере
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $filepath Путь к файлу/директории
     * @return array
     */
    public function getContainerFileSystem(string $node, int $vmid, string $filepath = '/'): array
    {
        return $this->client->get("/nodes/{$node}/lxc/{$vmid}/filesystem", [
            'filepath' => $filepath
        ]);
    }
    
    /**
     * Выполнить команду в контейнере
     * 
     * @param string $node Имя узла
     * @param int $vmid ID контейнера
     * @param string $command Команда для выполнения
     * @return array
     */
    public function execContainerCommand(string $node, int $vmid, string $command): array
    {
        return $this->client->post("/nodes/{$node}/lxc/{$vmid}/status/exec", [
            'command' => $command
        ]);
    }
    
    /**
     * Получить шаблоны контейнеров
     * 
     * @param string $node Имя узла
     * @param string $storage Имя хранилища
     * @return array
     */
    public function getContainerTemplates(string $node, string $storage = 'local'): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/content", [
            'content' => 'vztmpl'
        ]);
    }
    
    /**
     * Скачать шаблон контейнера
     * 
     * @param string $node Имя узла
     * @param string $storage Имя хранилища
     * @param string $template URL или имя шаблона
     * @return array
     */
    public function downloadContainerTemplate(string $node, string $storage, string $template): array
    {
        return $this->client->post("/nodes/{$node}/storage/{$storage}/download-url", [
            'content' => 'vztmpl',
            'url' => $template
        ]);
    }
}