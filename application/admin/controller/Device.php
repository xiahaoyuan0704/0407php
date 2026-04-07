<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\admin\model\Deviceinfo;
use think\Db;

/**
 * 
 *
 * @icon fa fa-circle-o
 */
class Device extends Backend
{

    /**
     * Device模型对象
     * @var \app\admin\model\Device
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Device;

    }



    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个基础方法、destroy/restore/recyclebin三个回收站方法
     * 因此在当前控制器中可不用编写增删改查的代码,除非需要自己控制这部分逻辑
     * 需要将application/admin/library/traits/Backend.php中对应的方法复制到当前控制器,然后进行修改
     */


    /**
     * 查看
     */
    public function index()
    {
        //当前是否为关联查询
        $this->relationSearch = true;
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            //如果发送的来源是Selectpage，则转发到Selectpage
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
			
			$where1 = [];
			// 例如，先查出当前用户的identity_id
			$currentIdentityId = $this->auth->identity_id; // 或者你自己的用户身份字段

			// 查身份组
			$identity = Db::name('admin_identity')->where('id', $currentIdentityId)->find();
			if($identity){
				$stationList = json_decode($identity['station_list'], true); // 变成数组["1","2","3"]
				// 生成where条件
				if ($stationList && count($stationList) > 0) {
					$where1['station.id'] = ['in', $stationList];
				}
			}
			
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();

            $list = $this->model
                    ->with(['station'])
					->where($where1)
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);

            foreach ($list as $row) {
                $row['rated_voltage'] = $row['rated_voltage']?$row['rated_voltage'].$row['rated_voltage_unit']:$row['rated_voltage'];
                $row['rated_power'] = $row['rated_power']?$row['rated_power'].$row['rated_power_unit']:$row['rated_power'];
                $row['rated_electric_current'] = $row['rated_electric_current']?$row['rated_electric_current'].$row['rated_electric_current_unit']:$row['rated_electric_current'];
                $row->getRelation('station')->visible(['name','company','user_company']);
            }

            $result = array("total" => $list->total(), "rows" => $list->items());

            return json($result);
        }
        return $this->view->fetch();
    }

    /**
     * 查看
     */
    public function list()
    {
        //当前是否为关联查询
        $this->relationSearch = true;
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            //如果发送的来源是Selectpage，则转发到Selectpage
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            $ids = input('ids');
            $where1 = [];
            if($ids != null){
                $where1['station_id'] = $ids;
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();


            $list = $this->model
                    ->with(['station'])
                    ->where($where)
                    ->where($where1)
                    ->order($sort, $order)
                    ->paginate($limit);

            $deviceinfoModel = new \app\admin\model\Deviceinfo;
            

            $statusList = $this->model->getStatusList();
            foreach ($list as $row) {
                $row['status'] = $statusList[$row['status']];
				$rideviceinfo = $deviceinfoModel
					->alias('d') 
					->where(['d.name'=>'日发电量','d.device_id'=>$row['id']])
					->join('point p', 'd.point_id = p.id')  
					->where('d.point_id','>','0')
					->find();

                if($rideviceinfo){
					$dangriinfo = Db::name('iec_data')->where(['point_id'=>$rideviceinfo['point_id'],'typeid'=>$rideviceinfo['type'],'site_id'=>$rideviceinfo['site_id']])->order('record_time DESC')->find();
                    $dangri = $dangriinfo['value'];
					$row['dangri'] = $dangri.'kWh';
                }else{
                    $dangri = null;;
                }
				
				$gonglvdeviceinfo = $deviceinfoModel
					->alias('d') 
					->where(['d.name'=>'总视在功率','d.device_id'=>$row['id']])
					->join('point p', 'd.point_id = p.id')  
					->where('d.point_id','>','0')
					->find();
                if($gonglvdeviceinfo){
					$gonglvinfo = Db::name('iec_data')->where(['point_id'=>$gonglvdeviceinfo['point_id'],'typeid'=>$gonglvdeviceinfo['type'],'site_id'=>$gonglvdeviceinfo['site_id']])->order('record_time DESC')->find();
                    $gonglv = $gonglvinfo['value'];
					$row['gonglv'] = $gonglv.'kWh';
                }else{
                    $gonglv = null;;
                }
				
				$leijideviceinfo = $deviceinfoModel
					->alias('d') 
					->where(['d.name'=>'累计发电量','d.device_id'=>$row['id']])
					->join('point p', 'd.point_id = p.id')  
					->where('d.point_id','>','0')
					->find();
                if($leijideviceinfo){
					$leijiinfo = Db::name('iec_data')->where(['point_id'=>$leijideviceinfo['point_id'],'typeid'=>$leijideviceinfo['type'],'site_id'=>$leijideviceinfo['site_id']])->order('record_time DESC')->find();
                    $leiji = $leijiinfo['value'];
					$row['leiji'] = $leiji.'kWh';
                }else{
                    $leiji = null;;
                }
                $row['rated_voltage'] = $row['rated_voltage']?$row['rated_voltage'].$row['rated_voltage_unit']:$row['rated_voltage'];
                $row['rated_power'] = $row['rated_power']?$row['rated_power'].$row['rated_power_unit']:$row['rated_power'];
                $row['rated_electric_current'] = $row['rated_electric_current']?$row['rated_electric_current'].$row['rated_electric_current_unit']:$row['rated_electric_current'];
                $row->getRelation('station')->visible(['name','company','user_company']);
            }

            $result = array("total" => $list->total(), "rows" => $list->items());

            return json($result);
        }
        return $this->view->fetch();
    }

    /**
     * 编辑
     *
     * @param $ids
     * @return string
     * @throws DbException
     * @throws \think\Exception
     */
    public function config($ids = null)
    {
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $adminIds = $this->getDataLimitAdminIds();
        if (is_array($adminIds) && !in_array($row[$this->dataLimitField], $adminIds)) {
            $this->error(__('You have no permission'));
        }
        if (false === $this->request->isPost()) {
            if(!$row['config']){
                $row['config'] = '
                {"key":"日发电量","value":""},
                {"key":"月发电量","value":""},
                {"key":"年发电量","value":""},
                {"key":"累计发电量","value":""}]
                ';
            }
            $this->view->assign('row', $row);
            return $this->view->fetch();
        }
        $params = $this->request->post('row/a');
        if (empty($params)) {
            $this->error(__('Parameter %s can not be empty', ''));
        }
        $params = $this->preExcludeFields($params);
        $result = false;
        Db::startTrans();
        try {
            //是否采用模型验证
            if ($this->modelValidate) {
                $name = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                $validate = is_bool($this->modelValidate) ? ($this->modelSceneValidate ? $name . '.edit' : $name) : $this->modelValidate;
                $row->validateFailException()->validate($validate);
            }
            $result = $row->allowField(true)->save($params);
            Db::commit();
        } catch (ValidateException|PDOException|Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }
        if (false === $result) {
            $this->error(__('No rows were updated'));
        }
        $this->success();
    }

}
