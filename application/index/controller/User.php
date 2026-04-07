<?php

namespace app\index\controller;

use addons\wechat\model\WechatCaptcha;
use app\common\controller\Frontend;
use app\common\library\Ems;
use app\common\library\Sms;
use app\common\model\Attachment;
use think\Config;
use think\Cookie;
use think\Hook;
use think\Session;
use think\Validate;
use think\Db;

/**
 * 会员中心
 */
class User extends Frontend
{
    protected $layout = 'default';
    protected $noNeedLogin = ['login', 'register', 'third'];
    protected $noNeedRight = ['*'];

    public function _initialize()
    {
        parent::_initialize();
        $auth = $this->auth;

        if (!Config::get('fastadmin.usercenter')) {
            $this->error(__('User center already closed'), '/');
        }

        //监听注册登录退出的事件
        Hook::add('user_login_successed', function ($user) use ($auth) {
            $expire = input('post.keeplogin') ? 30 * 86400 : 0;
            Cookie::set('uid', $user->id, $expire);
            Cookie::set('token', $auth->getToken(), $expire);
        });
        Hook::add('user_register_successed', function ($user) use ($auth) {
            Cookie::set('uid', $user->id);
            Cookie::set('token', $auth->getToken());
        });
        Hook::add('user_delete_successed', function ($user) use ($auth) {
            Cookie::delete('uid');
            Cookie::delete('token');
        });
        Hook::add('user_logout_successed', function ($user) use ($auth) {
            Cookie::delete('uid');
            Cookie::delete('token');
        });
    }
	// user控制器内加这个方法，便于复用
	protected function getStationListByIdentity()
	{
		$currentIdentityId = $this->auth->identity_id;
		$identity = \think\Db::name('admin_identity')->where('id', $currentIdentityId)->find();
		if($identity && $identity['station_list']){
			$stationList = json_decode($identity['station_list'], true); // ["1","2",...]
			if ($stationList && count($stationList) > 0) {
				return $stationList;
			}
		}
		return [];
	}

    /**
     * 会员中心
     */
    public function index()
	{
		$stationList = $this->getStationListByIdentity();

		// 告警未处理各级别
		$where = [];
		$where1 = [];
		if ($stationList) {
			$where['station_id'] = ['in', $stationList];
			$where1['id'] = ['in', $stationList];
		}
		$startDate = date('Y-m-d 00:00:00');
		$endDate = date('Y-m-d 23:59:59');
		$deviceinfoModel = new \app\admin\model\Deviceinfo;
		$alarmStats = \app\admin\model\Alarm::where($where)->where('state','未处理')
			->field('level, COUNT(*) as count')
			->group('level')->select();
		$alarmData = [1=>0,2=>0,3=>0];
		foreach($alarmStats as $item){
			$alarmData[$item['level']] = $item['count'];
		}

		// 故障未处理各级别
		$faultStats = \app\admin\model\Fault::where($where)->where('fault_state','未处理')
			->field('level, COUNT(*) as count')
			->group('level')->select();
		$faultData = [1=>0,2=>0,3=>0,4=>0,5=>0];
		foreach($faultStats as $item){
			$faultData[$item['level']] = $item['count'];
		}
		$station_dangri = 0;
		$list = \app\admin\model\Station::where($where1)
			->order('id desc')
			->select();
		foreach($list as &$station){
			$station_dangri += $deviceinfoModel->getStationSum('日发电量', $station['id'], $startDate, $endDate);
		}
		
		$dangri = round($station_dangri,2).'kWh';
		$this->view->assign('dangri', $dangri);
		$this->view->assign('alarmData', $alarmData);
		$this->view->assign('faultData', $faultData);

		return $this->view->fetch();
	}
	
	public function alarm()
	{
		$level = $this->request->param('level/d', 0);
		$state = $this->request->param('state/s', '');

		$stationList = $this->getStationListByIdentity();
		$where = [];
		if ($stationList) {
			$where['alarm.station_id'] = ['in', $stationList];
		}
		if($level)  $where['level'] = $level;
		if($state !== '') $where['state'] = $state;

		// 因为你用with，下面体现关联station/device的数据而不是复杂join
		$list = \app\admin\model\Alarm::alias('a')
			->with(['device','station'])
			->where($where)
			->order('add_time desc')
			->paginate(10);

		// 可见字段控制
		foreach($list as $row){
			$row->getRelation('device')->visible(['device_name']);
			$row->getRelation('station')->visible(['name','company','user_company']);
		}

		$this->view->assign('list', $list);
		$this->view->assign('param', ['level'=>$level,'state'=>$state]);
		return $this->view->fetch();
	}
	
	public function alarm_detail()
	{
		$id = input('id');
		$item = \app\admin\model\Alarm::with(['device','station'])
			->where('alarm.id',$id)
			->find();
		if (!$item) return json(['code'=>0,'msg'=>'数据不存在']);
		// 格式化
		$data = [
			'id'         => $item['id'],
			'add_time'   => $item['add_time'],
			'end_time'   => $item['end_time'],
			'station'    => $item['station']?$item['station']['name']:'',
			'company'    => $item['station']?$item['station']['company']:'',
			'user_company'=> $item['station']?$item['station']['user_company']:'',
			'device'     => $item['device']?$item['device']['device_name']:'',
			'level'      => $item['level'],
			'state'      => $item['state'],
			'describe'   => $item['describe']?:'',
		];
		return json(['code'=>1,'data'=>$data]);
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
	
	public function fault()
	{
		$level = $this->request->param('level/d', 0);
		$state = $this->request->param('state/s', '');

		$stationList = $this->getStationListByIdentity();
		$where = [];
		if ($stationList) {
			$where['fault.station_id'] = ['in', $stationList];
		}
		if($level)  $where['level'] = $level;
		if($state !== '') $where['fault_state'] = $state;

		// 因为你用with，下面体现关联station/device的数据而不是复杂join
		$list = \app\admin\model\Fault::alias('a')
			->with(['device','station'])
			->where($where)
			->order('add_time desc')
			->paginate(10);

		// 可见字段控制
		foreach($list as $row){
			$row->getRelation('device')->visible(['device_name']);
			$row->getRelation('station')->visible(['name','company','user_company']);
		}

		$this->view->assign('list', $list);
		$this->view->assign('param', ['level'=>$level,'fault_state'=>$state]);
		return $this->view->fetch();
	}
	
	public function fault_detail()
	{
		$id = input('id');
		$item = \app\admin\model\Fault::with(['device','station'])
			->where('fault.id',$id)
			->find();
		if (!$item) return json(['code'=>0,'msg'=>'数据不存在']);
		// 格式化
		$data = [
			'id'         => $item['id'],
			'add_time'   => $item['add_time'],
			'end_time'   => $item['end_time'],
			'station'    => $item['station']?$item['station']['name']:'',
			'company'    => $item['station']?$item['station']['company']:'',
			'user_company'=> $item['station']?$item['station']['user_company']:'',
			'device'     => $item['device']?$item['device']['device_name']:'',
			'level'      => $item['level'],
			'state'      => $item['fault_state'],
			'describe'   => $item['describe']?:'',
		];
		return json(['code'=>1,'data'=>$data]);
	}
	
	
	
    // 使用Alarm模型和AdminLog模型
	public function updateFault()
	{
		$id = input('ids');
		if (!$id) {
			$this->error('缺少参数id');
		}

		$admin = $this->auth;
		$username = $admin ? $admin->username : '未知管理员';
		$now = date('Y-m-d H:i:s');

		$fault = \app\admin\model\Fault::get($id);
		$stationModel = new \app\admin\model\Station;
		$station = $stationModel::get($fault['station_id']);
		$deviceModel = new \app\admin\model\Device;
		$device = $deviceModel::get($fault['device_id']);
		if (!$fault) {
			$this->error('告警不存在');
		}
		$fault->fault_state = '已处理';
		$fault->end_time = $now;
		$fault->result = $username;
		$fault->save();

		\app\admin\model\AdminLog::create([
			'admin_id' => $admin ? $admin->id : 0,
			'username' => $username,
			'title'    => '处理故障',
			'content'  => $username . ' 处理了站点['.$station['name'].']的['.$device['device_name'].']的故障信息[' . $fault->describe . ']，处理时间：' . $now,
			'url'      => $this->request->url(),
			'ip'       => $this->request->ip(),
			'useragent'=> $this->request->header('User-Agent'),
			'createtime' => time()
		]);
		Db::commit();
		$this->success('处理成功');
	}
	
	public function power(){
		$stationList = $this->getStationListByIdentity();
		$where = [];
		if ($stationList) {
			$where['id'] = ['in', $stationList];
		}
		$pageSize = 10;
		$list = \app\admin\model\Station::where($where)
			->order('id desc')
			->paginate($pageSize);

		$deviceModel = new \app\admin\model\Device;
		$deviceinfoModel = new \app\admin\model\Deviceinfo;

		$startDate = date('Y-m-d 00:00:00');
		$endDate = date('Y-m-d 23:59:59');
		$monthStart = date('Y-m-1 00:00:00');
		foreach($list as $row){
			unset($row['svg']);
		}
		foreach ($list as &$station) {
			unset($station['svg']);
			// 状态映射
			$statusClass = [-1=>'default', 0=>'success', 1=>'warning', 2=>'danger'];
			$status = ['-1' => __('离线'), '0' => __('正常'), '1' => __('告警'), '2' => __('故障')];
			$station['status_class'] = $statusClass[$station['status']];
			$station['status_t'] = $status[$station['status']];
			// 天气，假如没有天气接口，则模拟
			$tianqi = $this->tianqi($station['longitude'],$station['latitude']);
			if($tianqi['code'] == 200){
                $station['weather'] = $tianqi['daily'][0]['textDay'];
            }else{
                $station['weather'] = "晴";
            }
			// 日发电和累计、功率
			$station_dangri = 0; $station_power = 0; $station_leiji = 0;
			$station_dangri = $deviceinfoModel->getStationSum('日发电量', $station['id'], $startDate, $endDate);
			$station_power = $deviceinfoModel->getStationSum('总视在功率', $station['id'], $startDate, $endDate);
			$station_leiji = $deviceinfoModel->getStationSum('累计发电量', $station['id'], $monthStart, $endDate);
			$station['dangri'] = round($station_dangri,2).'kWh';
			$station['power'] = round($station_power,2).'kW';
			$station['leiji'] = round($station_leiji,2).'kWh';

			// 收益
			$station['price'] = $station['electricity_price'] ? round($station_dangri*$station['electricity_price'],2).'元' : '--';
		}
		unset($station);

		$this->view->assign('list', $list);
		return $this->view->fetch();
	}
	

    public function tianqi($longitude, $latitude)
	{
		$cacheKey = 'weather_' . md5($longitude . '_' . $latitude);

		// 先尝试从缓存获取
		$data = cache($cacheKey);
		if ($data !== false && $data !== null) {
			return $data;
		}

		$base_url = "https://devapi.qweather.com/v7/weather/3d";
		$api_key = "2861caca63824ceeb0d29b54bf79c624";
		$location = $longitude . "," . $latitude;
		$params = [
			"location" => $location,
			"key" => $api_key
		];

		$request_url = $base_url . '?' . http_build_query($params);

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $request_url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_ENCODING, 'gzip');

		$response = curl_exec($ch);
		if (curl_errno($ch)) {
			// 可记录日志而不是直接echo
			$error = curl_error($ch);
		}
		curl_close($ch);

		$data = json_decode($response, true);

		// 缓存5分钟，下次同经纬度不再请求接口（生产场景可自定义失效时间）
		cache($cacheKey, $data, 18000); // 300秒=5分钟

		return $data;
	}
	
	public function devicePowerList()
	{
		if($this->request->isAjax()){
			$station_id = input('station_id/d', 0);
			$deviceModel = new \app\admin\model\Device;
			$deviceinfoModel = new \app\admin\model\Deviceinfo;
			$startDate = date('Y-m-d 00:00:00');
			$endDate = date('Y-m-d 23:59:59');
			$monthStart = date('Y-m-1 00:00:00');

			$devList = $deviceModel
				->where(['station_id'=>$station_id, 'device_type'=>'逆变器'])
				->select();

			$rows = [];
			foreach($devList as $dev){
				$dangri = $deviceinfoModel->getDeviceSum('日发电量', $station_id, $startDate, $endDate, $dev['id']);
				$power = $deviceinfoModel->getDeviceSum('总视在功率', $station_id, $startDate, $endDate, $dev['id']);
				$leiji = $deviceinfoModel->getDeviceSum('累计发电量', $station_id, $monthStart, $endDate, $dev['id']);
				$rows[] = [
					'device_name' => $dev['device_name'],
					'dangri' => round($dangri,2).'kWh',
					'power' => round($power,2).'kW',
					'leiji' => round($leiji,2).'kWh'
				];
			}
			return json(['code'=>1, 'rows'=>$rows]);
		}
		return json(['code'=>0, 'msg'=>'请求方式错误']);
	}
	
	public function video(){
		$accessToken = $this->gettoken();
		$this->view->assign('accessToken', $accessToken);
		return $this->view->fetch();
	}
	

    public function gettoken(){
        // 萤石开放平台的 AppKey
        $appKey = Db::name('config')->where(['name'=>'AppKey'])->find()['value'];
        // 萤石开放平台的 AppSecret
        $appSecret = Db::name('config')->where(['name'=>'AppSecret'])->find()['value'];
        // 缓存文件路径
        $accessToken = session('access_token');

        // 检查缓存是否存在且未过期
        if ($accessToken) {
            $accessToken = $accessToken;
        } else {
            // 获取 accessToken 的接口地址
            $url = 'https://open.ys7.com/api/lapp/token/get';

            // 请求参数
            $params = [
                'appKey' => $appKey,
                'appSecret' => $appSecret
            ];

            // 初始化 cURL 会话
            $ch = curl_init();

            // 设置 cURL 选项
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

            // 执行 cURL 会话
            $response = curl_exec($ch);

            // 检查是否有错误
            if (curl_errno($ch)) {
                echo 'Curl error: '. curl_error($ch);
            } else {
                // 解析 JSON 响应
                $data = json_decode($response, true);
                if ($data && $data['code'] == 200) {
                    $accessToken = $data['data']['accessToken'];
                    session('access_token',$accessToken);
                } else {
                    echo '获取 accessToken 失败，错误信息: '. ($data? $data['msg'] : '未知错误');
                }
            }

            // 关闭 cURL 会话
            curl_close($ch);
        }
        return $accessToken;
    }
	
	public function workorder(){
		return $this->view->fetch(); // 渲染workorder_select_type.html
	}
	
	public function workorderlist()
    {
		$this->model = new \app\admin\model\Form;
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        $ids = input('ids');
        if (false === $this->request->isAjax()) {
            $this->assignconfig('ids',$ids);
            return $this->view->fetch();
        }
        $where1 = [];
        if($ids){
            $where1['type_id'] = $ids;
        }
        //如果发送的来源是 Selectpage，则转发到 Selectpage
        if ($this->request->request('keyField')) {
            return $this->selectpage();
        }
			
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
        [$where, $sort, $order, $offset, $limit] = $this->buildparams();
        $list = $this->model
            ->with('admin,types,station')
            ->where($where1)
            ->where($where)
            ->order($sort, $order)
            ->paginate($limit);
			
		foreach ($list as $row) {
			$row->getRelation('station')->visible(['name']);
		}
        $result = ['total' => $list->total(), 'rows' => $list->items()];
        return json($result);
    }
	
	

    /**
     * 添加
     *
     * @return string
     * @throws \think\Exception
     */
    public function workorderlist_add()
    {
        if (false === $this->request->isPost()) {
            $typeId = input('type_id');
            $typesModel = new \app\admin\model\Types;
            $types = $typesModel->where(['id'=>$typeId])->find();
            return $this->view->fetch('form/'.$types['html']);
        }
        $params = $this->request->post('row/a');
        $data = $this->request->post('data/a');
        $typeId = input('type_id');
        $params['form_data'] = json_encode($data,true);
        $params['type_id'] = $typeId;
        $params['submit_time'] = $data['log_date'];
        $params['station_id'] = $data['station_id'];
        $auth = Auth::instance();
        $params['admin_id'] = $auth->isLogin() ? $auth->id : 0;
        if (empty($params)) {
            $this->error(__('Parameter %s can not be empty', ''));
        }

        if ($this->dataLimit && $this->dataLimitFieldAutoFill) {
            $params[$this->dataLimitField] = $this->auth->id;
        }
        $result = false;
        Db::startTrans();
        try {
            $result = $this->model->allowField(true)->save($params);
            Db::commit();
        } catch (ValidateException|PDOException|Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }
        if ($result === false) {
            $this->error(__('No rows were inserted'));
        }
        $this->success('提交成功！');
    }

    /**
     * 编辑
     *
     * @param $ids
     * @return string
     * @throws DbException
     * @throws \think\Exception
     */
    public function workorderlist_edit($ids = null)
    {
		$this->model = new \app\admin\model\Form;
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $adminIds = $this->getDataLimitAdminIds();
        if (is_array($adminIds) && !in_array($row[$this->dataLimitField], $adminIds)) {
            $this->error(__('You have no permission'));
        }
        if (false === $this->request->isPost()) {
            $typesModel = new \app\admin\model\Types;
            $types = $typesModel->where(['id'=>$row['type_id']])->find();
            $row['form_data'] = json_decode($row['form_data'],true);
			//dump($row['form_data']);exit;
            $this->view->assign('row', $row);
            return $this->view->fetch('form/'.$types['html'].'_edit');
        }
        $params = $this->request->post('row/a');
        $data = $this->request->post('data/a');
        $params['form_data'] = json_encode($data,true);
        $params['station_id'] = $data['station_id'];
        if (empty($params)) {
            $this->error(__('Parameter %s can not be empty', ''));
        }
        $result = false;
        Db::startTrans();
        try {
            $result = $row->allowField(true)->save($params);
            Db::commit();
        } catch (ValidateException|PDOException|Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }
        if (false === $result) {
            $this->error(__('No rows were updated'));
        }
        $this->success('提交成功！');
    }
	
	
    public function station()
    {
		$this->model = new \app\admin\model\Station;
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        if (false === $this->request->isAjax()) {
			return $this->view->fetch();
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
				$where1['id'] = ['in', $stationList];
			}
		}
		
		// 额外参数处理
        $xinxiModel = new \app\admin\model\Xinxi;
        [$where, $sort, $order, $offset, $limit] = $this->buildparams();
        $list = $this->model
            ->where($where1)
            ->where($where)
            ->order($sort, $order)
            ->paginate($limit);
		foreach($list as $row){
			unset($row['svg']);
		}
        $result = ['total' => $list->total(), 'rows' => $list->items()];
        return json($result);
    }

    /**
     * 注册会员
     */
    public function register()
    {
        $url = $this->request->request('url', '', 'trim');
        if ($this->auth->id) {
            $this->success(__('You\'ve logged in, do not login again'), $url ? $url : url('user/index'));
        }
        if ($this->request->isPost()) {
            $username = $this->request->post('username');
            $password = $this->request->post('password');
            $email = $this->request->post('email');
            $mobile = $this->request->post('mobile', '');
            $captcha = $this->request->post('captcha');
            $token = $this->request->post('__token__');
            $rule = [
                'username'  => 'require|length:3,30',
                'password'  => 'require|length:6,30',
                'email'     => 'require|email',
                'mobile'    => 'regex:/^1\d{10}$/',
                '__token__' => 'require|token',
            ];

            $msg = [
                'username.require' => 'Username can not be empty',
                'username.length'  => 'Username must be 3 to 30 characters',
                'password.require' => 'Password can not be empty',
                'password.length'  => 'Password must be 6 to 30 characters',
                'email'            => 'Email is incorrect',
                'mobile'           => 'Mobile is incorrect',
            ];
            $data = [
                'username'  => $username,
                'password'  => $password,
                'email'     => $email,
                'mobile'    => $mobile,
                '__token__' => $token,
            ];
            //验证码
            $captchaResult = true;
            $captchaType = config("fastadmin.user_register_captcha");
            if ($captchaType) {
                if ($captchaType == 'mobile') {
                    $captchaResult = Sms::check($mobile, $captcha, 'register');
                } elseif ($captchaType == 'email') {
                    $captchaResult = Ems::check($email, $captcha, 'register');
                } elseif ($captchaType == 'wechat') {
                    $captchaResult = WechatCaptcha::check($captcha, 'register');
                } elseif ($captchaType == 'text') {
                    $captchaResult = \think\Validate::is($captcha, 'captcha');
                }
            }
            if (!$captchaResult) {
                $this->error(__('Captcha is incorrect'));
            }
            $validate = new Validate($rule, $msg);
            $result = $validate->check($data);
            if (!$result) {
                $this->error(__($validate->getError()), null, ['token' => $this->request->token()]);
            }
            if ($this->auth->register($username, $password, $email, $mobile)) {
                $this->success(__('Sign up successful'), $url ? $url : url('user/index'));
            } else {
                $this->error($this->auth->getError(), null, ['token' => $this->request->token()]);
            }
        }
        //判断来源
        $referer = $this->request->server('HTTP_REFERER');
        if (!$url && (strtolower(parse_url($referer, PHP_URL_HOST)) == strtolower($this->request->host()))
            && !preg_match("/(user\/login|user\/register|user\/logout)/i", $referer)) {
            $url = $referer;
        }
        $this->view->assign('captchaType', config('fastadmin.user_register_captcha'));
        $this->view->assign('url', $url);
        $this->view->assign('title', __('Register'));
        return $this->view->fetch();
    }

    /**
     * 会员登录
     */
    public function login()
    {
        $url = $this->request->request('url', '', 'trim');
        if ($this->auth->id) {
            $this->success(__('You\'ve logged in, do not login again'), $url ? $url : url('user/index'));
        }
        if ($this->request->isPost()) {
            $account = $this->request->post('account');
            $password = $this->request->post('password');
            $keeplogin = (int)$this->request->post('keeplogin');
            $token = $this->request->post('__token__');
            $rule = [
                'account'   => 'require|length:3,50',
                'password'  => 'require|length:6,30',
                '__token__' => 'require|token',
            ];

            $msg = [
                'account.require'  => 'Account can not be empty',
                'account.length'   => 'Account must be 3 to 50 characters',
                'password.require' => 'Password can not be empty',
                'password.length'  => 'Password must be 6 to 30 characters',
            ];
            $data = [
                'account'   => $account,
                'password'  => $password,
                '__token__' => $token,
            ];
            $validate = new Validate($rule, $msg);
            $result = $validate->check($data);
            if (!$result) {
                $this->error(__($validate->getError()), null, ['token' => $this->request->token()]);
                return false;
            }
            if ($this->auth->login($account, $password)) {
                $this->success(__('Logged in successful'), $url ? $url : url('user/index'));
            } else {
                $this->error($this->auth->getError(), null, ['token' => $this->request->token()]);
            }
        }
        //判断来源
        $referer = $this->request->server('HTTP_REFERER');
        if (!$url && (strtolower(parse_url($referer, PHP_URL_HOST)) == strtolower($this->request->host()))
            && !preg_match("/(user\/login|user\/register|user\/logout)/i", $referer)) {
            $url = $referer;
        }
        $this->view->assign('url', $url);
        $this->view->assign('title', __('Login'));
        return $this->view->fetch();
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        if ($this->request->isPost()) {
            $this->token();
            //退出本站
            $this->auth->logout();
            $this->success(__('Logout successful'), url('user/index'));
        }
        $html = "<form id='logout_submit' name='logout_submit' action='' method='post'>" . token() . "<input type='submit' value='ok' style='display:none;'></form>";
        $html .= "<script>document.forms['logout_submit'].submit();</script>";

        return $html;
    }

    /**
     * 个人信息
     */
    public function profile()
    {
        $this->view->assign('title', __('Profile'));
        return $this->view->fetch();
    }

    /**
     * 修改密码
     */
    public function changepwd()
    {
        if ($this->request->isPost()) {
            $oldpassword = $this->request->post("oldpassword");
            $newpassword = $this->request->post("newpassword");
            $renewpassword = $this->request->post("renewpassword");
            $token = $this->request->post('__token__');
            $rule = [
                'oldpassword'   => 'require|regex:\S{6,30}',
                'newpassword'   => 'require|regex:\S{6,30}',
                'renewpassword' => 'require|regex:\S{6,30}|confirm:newpassword',
                '__token__'     => 'token',
            ];

            $msg = [
                'renewpassword.confirm' => __('Password and confirm password don\'t match')
            ];
            $data = [
                'oldpassword'   => $oldpassword,
                'newpassword'   => $newpassword,
                'renewpassword' => $renewpassword,
                '__token__'     => $token,
            ];
            $field = [
                'oldpassword'   => __('Old password'),
                'newpassword'   => __('New password'),
                'renewpassword' => __('Renew password')
            ];
            $validate = new Validate($rule, $msg, $field);
            $result = $validate->check($data);
            if (!$result) {
                $this->error(__($validate->getError()), null, ['token' => $this->request->token()]);
                return false;
            }

            $ret = $this->auth->changepwd($newpassword, $oldpassword);
            if ($ret) {
                $this->success(__('Reset password successful'), url('user/login'));
            } else {
                $this->error($this->auth->getError(), null, ['token' => $this->request->token()]);
            }
        }
        $this->view->assign('title', __('Change password'));
        return $this->view->fetch();
    }

    public function attachment()
    {
        //设置过滤方法
        $this->request->filter(['strip_tags']);
        if ($this->request->isAjax()) {
            $mimetypeQuery = [];
            $where = [];
            $filter = $this->request->request('filter');
            $filterArr = (array)json_decode($filter, true);
            if (isset($filterArr['mimetype']) && preg_match("/(\/|\,|\*)/", $filterArr['mimetype'])) {
                $this->request->get(['filter' => json_encode(array_diff_key($filterArr, ['mimetype' => '']))]);
                $mimetypeQuery = function ($query) use ($filterArr) {
                    $mimetypeArr = array_filter(explode(',', $filterArr['mimetype']));
                    foreach ($mimetypeArr as $index => $item) {
                        $query->whereOr('mimetype', 'like', '%' . str_replace("/*", "/", $item) . '%');
                    }
                };
            } elseif (isset($filterArr['mimetype'])) {
                $where['mimetype'] = ['like', '%' . $filterArr['mimetype'] . '%'];
            }

            if (isset($filterArr['filename'])) {
                $where['filename'] = ['like', '%' . $filterArr['filename'] . '%'];
            }

            if (isset($filterArr['createtime'])) {
                $timeArr = explode(' - ', $filterArr['createtime']);
                $where['createtime'] = ['between', [strtotime($timeArr[0]), strtotime($timeArr[1])]];
            }
            $search = $this->request->get('search');
            if ($search) {
                $where['filename'] = ['like', '%' . $search . '%'];
            }

            $model = new Attachment();
            $offset = $this->request->get("offset", 0);
            $limit = $this->request->get("limit", 0);
            $total = $model
                ->where($where)
                ->where($mimetypeQuery)
                ->where('user_id', $this->auth->id)
                ->order("id", "DESC")
                ->count();

            $list = $model
                ->where($where)
                ->where($mimetypeQuery)
                ->where('user_id', $this->auth->id)
                ->order("id", "DESC")
                ->limit($offset, $limit)
                ->select();
            $cdnurl = preg_replace("/\/(\w+)\.php$/i", '', $this->request->root());
            foreach ($list as $k => &$v) {
                $v['fullurl'] = ($v['storage'] == 'local' ? $cdnurl : $this->view->config['upload']['cdnurl']) . $v['url'];
            }
            unset($v);
            $result = array("total" => $total, "rows" => $list);

            return json($result);
        }
        $mimetype = $this->request->get('mimetype', '');
        $mimetype = substr($mimetype, -1) === '/' ? $mimetype . '*' : $mimetype;
        $this->view->assign('mimetype', $mimetype);
        $this->view->assign("mimetypeList", \app\common\model\Attachment::getMimetypeList());
        return $this->view->fetch();
    }
}
