<?php

namespace App\Lib;

/**
 * Класс для работы с виртуальными машинами QEMU/KVM в Proxmox VE
 * 
 * Предоставляет методы для управления виртуальными машинами
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/nodes/{node}/qemu
 */
class ProxmoxQemu
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    /**
     * Получить список виртуальных машин на узле
     * 
     * @param string $node Имя узла
     * @param bool $full Полная информация
     * @return array
     */
    public function getVMs(string $node, bool $full = false): array
    {
        $params = $full ? ['full' => 1] : [];
        return $this->client->get("/nodes/{$node}/qemu", $params);
    }
    
    /**
     * Создать новую виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param array $config Конфигурация ВМ
     * @return array
     */
    public function createVM(string $node, int $vmid, array $config): array
    {
        $config['vmid'] = $vmid;
        return $this->client->post("/nodes/{$node}/qemu", $config);
    }
    
    /**
     * Получить конфигурацию виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $current Текущая конфигурация
     * @param bool $snapshot Конфигурация снапшота
     * @return array
     */
    public function getVMConfig(string $node, int $vmid, bool $current = false, bool $snapshot = false): array
    {
        $params = [];
        if ($current) $params['current'] = 1;
        if ($snapshot) $params['snapshot'] = 1;
        
        return $this->client->get("/nodes/{$node}/qemu/{$vmid}/config", $params);
    }
    
    /**
     * Обновить конфигурацию виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateVMConfig(string $node, int $vmid, array $config): array
    {
        return $this->client->put("/nodes/{$node}/qemu/{$vmid}/config", $config);
    }
    
    /**
     * Удалить виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $purge Полное удаление
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function deleteVM(string $node, int $vmid, bool $purge = false, bool $skiplock = false): array
    {
        $params = [];
        if ($purge) $params['purge'] = 1;
        if ($skiplock) $params['skiplock'] = 1;
        
        return $this->client->delete("/nodes/{$node}/qemu/{$vmid}", $params);
    }
    
    /**
     * Получить статус виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @return array
     */
    public function getVMStatus(string $node, int $vmid): array
    {
        return $this->client->get("/nodes/{$node}/qemu/{$vmid}/status/current");
    }
    
    /**
     * Запустить виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param array $options Дополнительные опции
     * @return array
     */
    public function startVM(string $node, int $vmid, array $options = []): array
    {
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/start", $options);
    }
    
    /**
     * Остановить виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $skiplock Пропустить блокировку
     * @param int $timeout Таймаут в секундах
     * @return array
     */
    public function stopVM(string $node, int $vmid, bool $skiplock = false, int $timeout = null): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        if ($timeout !== null) $params['timeout'] = $timeout;
        
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/stop", $params);
    }
    
    /**
     * Перезагрузить виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $skiplock Пропустить блокировку
     * @param int $timeout Таймаут в секундах
     * @return array
     */
    public function rebootVM(string $node, int $vmid, bool $skiplock = false, int $timeout = null): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        if ($timeout !== null) $params['timeout'] = $timeout;
        
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/reboot", $params);
    }
    
    /**
     * Приостановить виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function suspendVM(string $node, int $vmid, bool $skiplock = false): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/suspend", $params);
    }
    
    /**
     * Возобновить работу виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function resumeVM(string $node, int $vmid, bool $skiplock = false): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/resume", $params);
    }
    
    /**
     * Сбросить виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function resetVM(string $node, int $vmid, bool $skiplock = false): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/reset", $params);
    }
    
    /**
     * Выключить виртуальную машину принудительно
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function shutdownVM(string $node, int $vmid, bool $skiplock = false, int $timeout = null): array
    {
        $params = [];
        if ($skiplock) $params['skiplock'] = 1;
        if ($timeout !== null) $params['timeout'] = $timeout;
        
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/status/shutdown", $params);
    }
    
    /**
     * Клонировать виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID исходной ВМ
     * @param int $newid ID новой ВМ
     * @param array $options Опции клонирования
     * @return array
     */
    public function cloneVM(string $node, int $vmid, int $newid, array $options = []): array
    {
        $options['newid'] = $newid;
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/clone", $options);
    }
    
    /**
     * Мигрировать виртуальную машину
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $target Целевой узел
     * @param array $options Опции миграции
     * @return array
     */
    public function migrateVM(string $node, int $vmid, string $target, array $options = []): array
    {
        $options['target'] = $target;
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/migrate", $options);
    }
    
    /**
     * Получить список снапшотов виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @return array
     */
    public function getVMSnapshots(string $node, int $vmid): array
    {
        return $this->client->get("/nodes/{$node}/qemu/{$vmid}/snapshot");
    }
    
    /**
     * Создать снапшот виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $snapname Имя снапшота
     * @param array $options Опции снапшота
     * @return array
     */
    public function createVMSnapshot(string $node, int $vmid, string $snapname, array $options = []): array
    {
        $options['snapname'] = $snapname;
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/snapshot", $options);
    }
    
    /**
     * Получить информацию о снапшоте
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $snapname Имя снапшота
     * @return array
     */
    public function getVMSnapshot(string $node, int $vmid, string $snapname): array
    {
        return $this->client->get("/nodes/{$node}/qemu/{$vmid}/snapshot/{$snapname}");
    }
    
    /**
     * Удалить снапшот виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $snapname Имя снапшота
     * @param bool $force Принудительное удаление
     * @return array
     */
    public function deleteVMSnapshot(string $node, int $vmid, string $snapname, bool $force = false): array
    {
        $params = [];
        if ($force) $params['force'] = 1;
        
        return $this->client->delete("/nodes/{$node}/qemu/{$vmid}/snapshot/{$snapname}", $params);
    }
    
    /**
     * Откатиться к снапшоту
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $snapname Имя снапшота
     * @return array
     */
    public function rollbackVMSnapshot(string $node, int $vmid, string $snapname): array
    {
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/snapshot/{$snapname}/rollback");
    }
    
    /**
     * Изменить размер диска виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $disk Имя диска
     * @param string $size Новый размер
     * @param bool $skiplock Пропустить блокировку
     * @return array
     */
    public function resizeVMDisk(string $node, int $vmid, string $disk, string $size, bool $skiplock = false): array
    {
        $params = [
            'disk' => $disk,
            'size' => $size
        ];
        
        if ($skiplock) $params['skiplock'] = 1;
        
        return $this->client->put("/nodes/{$node}/qemu/{$vmid}/resize", $params);
    }
    
    /**
     * Получить монитор виртуальной машины
     * 
     * @param string $node Имя узла
     * @param int $vmid ID виртуальной машины
     * @param string $command Команда монитора
     * @return array
     */
    public function getVMMonitor(string $node, int $vmid, string $command): array
    {
        return $this->client->post("/nodes/{$node}/qemu/{$vmid}/monitor", [
            'command' => $command
        ]);
    }
}