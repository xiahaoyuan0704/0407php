<?php

namespace app\admin\model;

use think\Model;


class Point extends Model
{

    

    

    // 表名
    protected $name = 'point';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];
	public function getTypeList()
    {
        return ['3' => __('遥信'), '13' => __('遥测'), '15' => __('遥脉')];
    }

    



    public function station()
    {
        return $this->belongsTo('Station', 'site_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }





}
