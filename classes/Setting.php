<?php
class Setting {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // 获取所有设置
    public function getAllSettings() {
        $this->db->query('SELECT setting_key, setting_value FROM settings');
        
        $settings = $this->db->resultSet();
        $result = [];
        
        foreach($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }
        
        return $result;
    }
    
    // 获取单个设置
    public function getSetting($key) {
        $this->db->query('SELECT setting_value FROM settings WHERE setting_key = :key');
        $this->db->bind(':key', $key);
        
        $result = $this->db->single();
        
        return $result ? $result['setting_value'] : null;
    }
    
    // 更新设置
    public function updateSetting($key, $value) {
        $this->db->query('UPDATE settings SET setting_value = :value WHERE setting_key = :key');
        $this->db->bind(':value', $value);
        $this->db->bind(':key', $key);
        
        return $this->db->execute();
    }
    
    // 批量更新设置
    public function updateSettings($settings) {
        $success = true;
        
        foreach($settings as $key => $value) {
            $result = $this->updateSetting($key, $value);
            if(!$result) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    // 添加域名过滤
    public function addDomainFilter($domain) {
        // 检查域名是否已存在
        $this->db->query('SELECT id FROM domain_filters WHERE domain = :domain');
        $this->db->bind(':domain', $domain);
        
        $this->db->execute();
        
        if($this->db->rowCount() > 0) {
            // 如果已存在，更新状态
            $this->db->query('UPDATE domain_filters SET is_blocked = 1 WHERE domain = :domain');
            $this->db->bind(':domain', $domain);
            
            return $this->db->execute();
        } else {
            // 如果不存在，添加新记录
            $this->db->query('INSERT INTO domain_filters (domain, is_blocked) VALUES (:domain, 1)');
            $this->db->bind(':domain', $domain);
            
            return $this->db->execute();
        }
    }
    
    // 移除域名过滤
    public function removeDomainFilter($domain) {
        $this->db->query('UPDATE domain_filters SET is_blocked = 0 WHERE domain = :domain');
        $this->db->bind(':domain', $domain);
        
        return $this->db->execute();
    }
    
    // 获取所有被过滤的域名
    public function getBlockedDomains() {
        $this->db->query('SELECT domain FROM domain_filters WHERE is_blocked = 1');
        
        $domains = $this->db->resultSet();
        $result = [];
        
        foreach($domains as $domain) {
            $result[] = $domain['domain'];
        }
        
        return $result;
    }
}