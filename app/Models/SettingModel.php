<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table         = 'settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['setting_group', 'setting_key', 'setting_value', 'value_type', 'description', 'updated_at'];

    public function getAllAssoc(): array
    {
        $rows = $this->findAll();
        $out  = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public function setValue(string $key, ?string $value, string $group = 'general', string $type = 'text', ?string $description = null): void
    {
        $existing = $this->where('setting_key', $key)->first();
        $data     = [
            'setting_group' => $group,
            'setting_key'   => $key,
            'setting_value' => $value,
            'value_type'    => $type,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];
        if ($description !== null) {
            $data['description'] = $description;
        }
        if ($existing) {
            $this->update($existing['id'], $data);
        } else {
            $this->insert($data);
        }
    }
}
