<?php

namespace app\admin\model;

use think\Model;


class Station extends Model
{

    

    

    // 表名
    protected $name = 'station';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [
        'status_text',
        'operation_time_text'
    ];
    

    
    public function getStatusList()
    {
        return ['-1' => __('离线'), '0' => __('正常'), '1' => __('告警'), '2' => __('故障')];
    }


    public function getStatusTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['status']) ? $data['status'] : '');
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }


    public function getOperationTimeTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['operation_time']) ? $data['operation_time'] : '');
        return is_numeric($value) ? date("Y-m-d", $value) : $value;
    }

    protected function setOperationTimeAttr($value)
    {
        return $value === '' ? null : ($value && !is_numeric($value) ? strtotime($value) : $value);
    }


}
