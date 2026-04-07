<?php

namespace app\admin\model;

use think\Model;


class Alarm extends Model
{

    

    

    // 表名
    protected $name = 'alarm';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];
    

    







    public function device()
    {
        return $this->belongsTo('Device', 'device_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }


    public function station()
    {
        return $this->belongsTo('Station', 'station_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
