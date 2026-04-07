<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use think\Db;

/**
 * 
 *
 * @icon fa fa-circle-o
 */
class Type extends Backend
{

    /**
     * Type模型对象
     * @var \app\admin\model\Type
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Type;

    }

    /**
     * 查看
     *
     * @return string|Json
     * @throws \think\Exception
     * @throws DbException
     */
    public function set()
    {
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        $stationId = input('ids');
        if (false === $this->request->isAjax()) {
            $this->assignconfig('station_id',$stationId);
            return $this->view->fetch();
        }
        //如果发送的来源是 Selectpage，则转发到 Selectpage
        if ($this->request->request('keyField')) {
            return $this->selectpage();
        }
        $stationId = input('station_id');
        [$where, $sort, $order, $offset, $limit] = $this->buildparams();
        $xinxiModel = new \app\admin\model\Xinxi;
        $list = $this->model
            ->where($where)
            ->order($sort, $order)
            ->paginate($limit);
        foreach ($list as $key => $value) {
            $xinxi = $xinxiModel->where(['name'=>$value['id'],'station_id'=>$stationId])->find();
            if($xinxi){
                $list[$key]['statustype'] = 1;
                $list[$key]['xinxi_id'] = $xinxi['id'];
            }else{
                $list[$key]['statustype'] = 0;
                $list[$key]['xinxi_id'] = 0;
            }
        }
        $result = ['total' => $list->total(), 'rows' => $list->items()];
        return json($result);
    }



    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个基础方法、destroy/restore/recyclebin三个回收站方法
     * 因此在当前控制器中可不用编写增删改查的代码,除非需要自己控制这部分逻辑
     * 需要将application/admin/library/traits/Backend.php中对应的方法复制到当前控制器,然后进行修改
     */


}
