<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use think\Db;

/**
 * 
 *
 * @icon fa fa-circle-o
 */
class Alarm extends Backend
{

    /**
     * Alarm模型对象
     * @var \app\admin\model\Alarm
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Alarm;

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
            $ids = input('ids');
            $where1 = [];
            if($ids != null){
                $where1['device.station_id'] = $ids;
            }
			
			if($where1 == []){
				// 例如，先查出当前用户的identity_id
				$currentIdentityId = $this->auth->identity_id; // 或者你自己的用户身份字段

				// 查身份组
				$identity = Db::name('admin_identity')->where('id', $currentIdentityId)->find();
				if($identity){
					$stationList = json_decode($identity['station_list'], true); // 变成数组["1","2","3"]
					// 生成where条件
					if ($stationList && count($stationList) > 0) {
						$where1['device.station_id'] = ['in', $stationList];
					}
				}
			}
			
			
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();

            $list = $this->model
                    ->with(['device','station'])
                    ->where($where)
                    ->where($where1)
                    ->order($sort, $order)
                    ->paginate($limit);

            foreach ($list as $row) {
                
                $row->getRelation('device')->visible(['device_name']);
				$row->getRelation('station')->visible(['name','company','user_company']);
            }

            $result = array("total" => $list->total(), "rows" => $list->items());

            return json($result);
        }
        return $this->view->fetch();
    }
	
    // 使用Alarm模型和AdminLog模型
	public function updateAlarm()
	{
		$id = input('ids');
		if (!$id) {
			$this->error('缺少参数id');
		}

		$admin = $this->auth;
		$username = $admin ? $admin->username : '未知管理员';
		$now = date('Y-m-d H:i:s');

		$alarm = \app\admin\model\Alarm::get($id);
		$stationModel = new \app\admin\model\Station;
		$station = $stationModel::get($alarm['station_id']);
		$deviceModel = new \app\admin\model\Device;
		$device = $deviceModel::get($alarm['device_id']);
		if (!$alarm) {
			$this->error('告警不存在');
		}
		$alarm->state = '已处理';
		$alarm->end_time = $now;
		$alarm->result = $username;
		$alarm->save();

		\app\admin\model\AdminLog::create([
			'admin_id' => $admin ? $admin->id : 0,
			'username' => $username,
			'title'    => '处理告警',
			'content'  => $username . ' 处理了站点['.$station['name'].']的['.$device['device_name'].']的告警信息[' . $alarm->describe . ']，处理时间：' . $now,
			'url'      => $this->request->url(),
			'ip'       => $this->request->ip(),
			'useragent'=> $this->request->header('User-Agent'),
			'createtime' => time()
		]);
		Db::commit();
		$this->success('处理成功');
	}

}
