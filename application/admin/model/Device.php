<?php

namespace app\admin\model;

use think\Model;


class Device extends Model
{

    

    

    // 表名
    protected $name = 'device';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];
    

    public function getStatusList()
    {
        return ['0' => __('正常'), '1' => __('告警'), '2' => __('异常'), '3' => __('断连')];
    }


    public function station()
    {
        return $this->belongsTo('Station', 'station_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
