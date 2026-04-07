<?php

namespace app\admin\model;

use think\Model;


class Sheet extends Model
{

    

    

    // 表名
    protected $name = 'sheet';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [
        'use_electricity_time_text'
    ];
    

    



    public function getUseElectricityTimeTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['use_electricity_time']) ? $data['use_electricity_time'] : '');
        return is_numeric($value) ? date("Y-m-d H:i:s", $value) : $value;
    }

    protected function setUseElectricityTimeAttr($value)
    {
        return $value === '' ? null : ($value && !is_numeric($value) ? strtotime($value) : $value);
    }


    public function station()
    {
        return $this->belongsTo('Station', 'station_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
