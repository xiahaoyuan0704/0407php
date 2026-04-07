<?php

namespace app\admin\model;

use think\Model;


class Form extends Model
{

    

    

    // 表名
    protected $name = 'form';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];
    

    


    public function admin()
    {
        return $this->belongsTo('Admin', 'admin_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function types()
    {
        return $this->belongsTo('Types', 'type_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function station()
    {
        return $this->belongsTo('Station', 'station_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }






}
