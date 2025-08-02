<?php

namespace App\Lib;

/**
 * Класс для работы с хранилищем Proxmox VE
 * 
 * Предоставляет методы для управления хранилищем
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/storage
 */
class ProxmoxStorage
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    /**
     * Получить список хранилищ
     * 
     * @param string $type Тип хранилища
     * @param string $content Тип контента
     * @param string $target Целевой узел
     * @param bool $enabled Только включенные хранилища
     * @return array
     */
    public function getStorageList(string $type = null, string $content = null, string $target = null, bool $enabled = null): array
    {
        $params = [];
        if ($type) $params['type'] = $type;
        if ($content) $params['content'] = $content;
        if ($target) $params['target'] = $target;
        if ($enabled !== null) $params['enabled'] = $enabled ? 1 : 0;
        
        return $this->client->get('/storage', $params);
    }
    
    /**
     * Создать хранилище
     * 
     * @param array $storageConfig Конфигурация хранилища
     * @return array
     */
    public function createStorage(array $storageConfig): array
    {
        return $this->client->post('/storage', $storageConfig);
    }
    
    /**
     * Получить информацию о хранилище
     * 
     * @param string $storage ID хранилища
     * @return array
     */
    public function getStorage(string $storage): array
    {
        return $this->client->get("/storage/{$storage}");
    }
    
    /**
     * Обновить конфигурацию хранилища
     * 
     * @param string $storage ID хранилища
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateStorage(string $storage, array $config): array
    {
        return $this->client->put("/storage/{$storage}", $config);
    }
    
    /**
     * Удалить хранилище
     * 
     * @param string $storage ID хранилища
     * @return array
     */
    public function deleteStorage(string $storage): array
    {
        return $this->client->delete("/storage/{$storage}");
    }
    
    /**
     * Получить содержимое хранилища на узле
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $content Тип контента
     * @param int $vmid ID виртуальной машины
     * @return array
     */
    public function getNodeStorageContent(string $node, string $storage, string $content = null, int $vmid = null): array
    {
        $params = [];
        if ($content) $params['content'] = $content;
        if ($vmid) $params['vmid'] = $vmid;
        
        return $this->client->get("/nodes/{$node}/storage/{$storage}/content", $params);
    }
    
    /**
     * Загрузить файл в хранилище
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param array $uploadData Данные для загрузки
     * @return array
     */
    public function uploadToStorage(string $node, string $storage, array $uploadData): array
    {
        return $this->client->post("/nodes/{$node}/storage/{$storage}/upload", $uploadData);
    }
    
    /**
     * Скачать файл из хранилища
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $volume Имя тома
     * @return array
     */
    public function downloadFromStorage(string $node, string $storage, string $volume): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/download-url", ['volume' => $volume]);
    }
    
    /**
     * Получить информацию о файле в хранилище
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $volume Имя тома
     * @return array
     */
    public function getStorageFileInfo(string $node, string $storage, string $volume): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/content/{$volume}");
    }
    
    /**
     * Обновить атрибуты файла в хранилище
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $volume Имя тома
     * @param array $attributes Новые атрибуты
     * @return array
     */
    public function updateStorageFileAttributes(string $node, string $storage, string $volume, array $attributes): array
    {
        return $this->client->put("/nodes/{$node}/storage/{$storage}/content/{$volume}", $attributes);
    }
    
    /**
     * Удалить файл из хранилища
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $volume Имя тома
     * @return array
     */
    public function deleteStorageFile(string $node, string $storage, string $volume): array
    {
        return $this->client->delete("/nodes/{$node}/storage/{$storage}/content/{$volume}");
    }
    
    /**
     * Получить статус хранилища на узле
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @return array
     */
    public function getNodeStorageStatus(string $node, string $storage): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/status");
    }
    
    /**
     * Получить RRD данные хранилища
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $timeframe Временной интервал
     * @param string $cf Функция консолидации
     * @return array
     */
    public function getStorageRRDData(string $node, string $storage, string $timeframe = 'hour', string $cf = 'AVERAGE'): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/rrd", [
            'timeframe' => $timeframe,
            'cf' => $cf
        ]);
    }
    
    /**
     * Получить RRD данные хранилища в формате PNG
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $timeframe Временной интервал
     * @param string $cf Функция консолидации
     * @return array
     */
    public function getStorageRRDImage(string $node, string $storage, string $timeframe = 'hour', string $cf = 'AVERAGE'): array
    {
        return $this->client->get("/nodes/{$node}/storage/{$storage}/rrddata", [
            'timeframe' => $timeframe,
            'cf' => $cf
        ]);
    }
    
    /**
     * Создать том в хранилище
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param array $volumeConfig Конфигурация тома
     * @return array
     */
    public function createVolume(string $node, string $storage, array $volumeConfig): array
    {
        return $this->client->post("/nodes/{$node}/storage/{$storage}/content", $volumeConfig);
    }
    
    /**
     * Скопировать том
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @param string $volume Имя тома
     * @param array $copyConfig Конфигурация копирования
     * @return array
     */
    public function copyVolume(string $node, string $storage, string $volume, array $copyConfig): array
    {
        return $this->client->post("/nodes/{$node}/storage/{$storage}/content/{$volume}", $copyConfig);
    }
    
    /**
     * Получить список доступных типов хранилищ
     * 
     * @return array
     */
    public function getStorageTypes(): array
    {
        return [
            'dir' => 'Directory',
            'nfs' => 'NFS',
            'cifs' => 'CIFS/SMB',
            'glusterfs' => 'GlusterFS',
            'iscsi' => 'iSCSI',
            'lvm' => 'LVM',
            'lvmthin' => 'LVM-Thin',
            'rbd' => 'Ceph RBD',
            'cephfs' => 'CephFS',
            'zfs' => 'ZFS',
            'zfspool' => 'ZFS Pool',
            'drbd' => 'DRBD'
        ];
    }
    
    /**
     * Получить список типов контента
     * 
     * @return array
     */
    public function getContentTypes(): array
    {
        return [
            'images' => 'Disk images',
            'iso' => 'ISO images',
            'vztmpl' => 'Container templates',
            'backup' => 'Backup files',
            'rootdir' => 'Container root directories',
            'snippets' => 'Snippets'
        ];
    }
    
    /**
     * Проверить доступность хранилища
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @return bool
     */
    public function isStorageAvailable(string $node, string $storage): bool
    {
        try {
            $status = $this->getNodeStorageStatus($node, $storage);
            return isset($status['data']['active']) && $status['data']['active'] === 1;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Получить свободное место в хранилище
     * 
     * @param string $node Имя узла
     * @param string $storage ID хранилища
     * @return array
     */
    public function getStorageSpace(string $node, string $storage): array
    {
        $status = $this->getNodeStorageStatus($node, $storage);
        
        return [
            'total' => $status['data']['total'] ?? 0,
            'used' => $status['data']['used'] ?? 0,
            'avail' => $status['data']['avail'] ?? 0,
            'percentage' => $status['data']['used'] && $status['data']['total'] 
                ? round(($status['data']['used'] / $status['data']['total']) * 100, 2)
                : 0
        ];
    }
}