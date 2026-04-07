<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use think\Db;

/**
 * 
 *
 * @icon fa fa-circle-o
 */
class Station extends Backend
{

    /**
     * Station模型对象
     * @var \app\admin\model\Station
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Station;
        $this->view->assign("statusList", $this->model->getStatusList());
    }

    /**
     * 查看
     *
     * @return string|Json
     * @throws \think\Exception
     * @throws DbException
     */
    public function index()
    {
		// 1. 全部先set为在线
		Db::name('station')->where('status', '<>', 0)->update(['status' => 0]);
		$deadline = date('Y-m-d H:i:s', time() - 60);
		$onlineIds = Db::name('iec_data')
			->where('record_time', '>=', $deadline)
			->distinct(true)
			->column('site_id');  // 近10秒有数据的站点

		$offlineIds = Db::name('station')
			->whereNotIn('id', $onlineIds)
			->column('id');

		if ($offlineIds) {
			Db::name('station')->whereIn('id', $offlineIds)->update(['status' => -1]);
		}

		// 4. 告警站点（没被标为离线和故障的）
		$alarmIds = Db::name('alarm')->where('state', '未处理')->distinct(true)->column('station_id');
		if ($alarmIds) {
			Db::name('station')->whereIn('id', $alarmIds)
			  ->whereNotIn('status', [-1, 2])
			  ->update(['status' => 1]);
		}
		
		// 3. 故障站点（没被标为离线的）
		$faultIds = Db::name('fault')->where('fault_state', '未处理')->distinct(true)->column('station_id');
		if ($faultIds) {
			Db::name('station')->whereIn('id', $faultIds)
			  ->where('status', '<>', -1)
			  ->update(['status' => 2]);
		}
		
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

        //如果发送的来源是 Selectpage，则转发到 Selectpage
        if ($this->request->request('keyField')) {
			$this->whereStationList = $where1; // 增加权限条件
			return $this->selectpage1($where1);
        }
        $deviceModel = new \app\admin\model\Device;
        $deviceinfoModel = new \app\admin\model\Deviceinfo;

        $yueStartDate = date('Y-m-1 00:00:00');
        $startDate = date('Y-m-d 00:00:00');
        // 如果是今天，结束时间为当前时间；否则为当天的 23:59:59
        $endDate = date('Y-m-d 23:59:59');
        $statusList = $this->model->getStatusList();
        foreach ($list as $key => $value) {

            $list[$key]['status'] = $statusList[$value['status']];
            $devicelist = $deviceModel->where(['station_id'=>$value['id'],'device_type'=>'逆变器'])->select();
            $station_dangri = 0; // 站点当日发电量
            $station_leiji = 0; // 站点累计发电量
            $station_xiaolv = 0; // 站点当前效率
            $station_price = 0; // 站点当日收益
            $rated_power = 0;
            foreach ($devicelist as $k => $v) {
                $rated_power+=$v['rated_power'];
            }
            $dangriinfo = $deviceinfoModel->getStationSum('日发电量',$value['id'],$startDate,$endDate);
            if($dangriinfo){
                $station_dangri += $dangriinfo; // 累加当日发电量
                $station_price += $dangriinfo*$value['electricity_price'];
            }

            $leijiinfo = $deviceinfoModel->getStationSum('累计发电量',$value['id'],$yueStartDate,$endDate);
            if($leijiinfo){
                $station_leiji += $leijiinfo; // 累加累计发电量
            }

            $gonglvinfo = $deviceinfoModel->getStationSum('总视在功率',$value['id'],$startDate,$endDate);
            if($gonglvinfo){
                $station_xiaolv += $gonglvinfo; // 累加累计发电量
            }
            $list[$key]['daily_power_generation'] = $station_dangri.'kWh';
            $list[$key]['station_price'] = ($station_price/10000).'万元';
            $list[$key]['accumulated_power_generation'] = $station_leiji.'kWh';
            $list[$key]['power_generation'] = $station_xiaolv.'kW';
            $list[$key]['rated_power_generation'] = $rated_power.'kW';
            $data['rated_power_generation'] = $rated_power;
            $this->model->where(['id'=>$value['id']])->update($data);
            
            $alarmModel = new \app\admin\model\Alarm;
            $faultModel = new \app\admin\model\Fault;
            // 获取 Alarm 模型最后一条记录的 add_time 时间
            $lastAlarm = $alarmModel->where(['station_id'=>$value['id']])->order('add_time', 'desc')->find();
            $lastAlarmTime = $lastAlarm ? strtotime($lastAlarm->add_time) : 0;

            // 获取 Fault 模型最后一条记录的 add_time 时间
            $lastFault = $faultModel->where(['station_id'=>$value['id']])->order('add_time', 'desc')->find();
            $lastFaultTime = $lastFault ? strtotime($lastFault->add_time) : 0;

            // 获取当前时间戳
            $currentTime = time();

            // 计算 Alarm 模型最后一条记录到当前时间的天数
            $alarmDays = $lastAlarmTime > 0? floor(($currentTime - $lastAlarmTime) / (60 * 60 * 24)) : 0;

            // 计算 Fault 模型最后一条记录到当前时间的天数
            $faultDays = $lastFaultTime > 0? floor(($currentTime - $lastFaultTime) / (60 * 60 * 24)) : 0;

            if($alarmDays >= $faultDays){
                $list[$key]['tian'] = $faultDays.'天';
            }else{
                $list[$key]['tian'] = $alarmDays.'天';
            }
			
            $tianqi = $this->tianqi($value['longitude'],$value['latitude']);
            if($tianqi['code'] == 200){
                $list[$key]['tianqi'] = $tianqi['daily'][0]['textDay'];
            }else{
                $list[$key]['tianqi'] = "晴";
            }


        }
        $result = ['total' => $list->total(), 'rows' => $list->items()];
        return json($result);
    }
    public function list()
    {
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
    
    public function convertMoneyUnit($whValue) {
        $units = ['元', '万元'];
        $index = 0;
        while ($whValue >= 10000 && $index < count($units) - 1) {
            $whValue /= 10000;
            $index++;
        }
        // 保留两位小数
        $formattedValue = number_format($whValue, 2, '.', '');
        return [
            'value' => $formattedValue,
            'unit' => $units[$index]
        ];
    }
    
    public function convertElectricityUnit($whValue) {
        $units = ['kWh', 'MWh', 'GWh'];
        $index = 0;
        while ($whValue >= 1000 && $index < count($units) - 1) {
            $whValue /= 1000;
            $index++;
        }
        // 保留两位小数
        $formattedValue = number_format($whValue, 2, '.', '');
        return [
            'value' => $formattedValue,
            'unit' => $units[$index]
        ];
    }
    
    public function convertElectriUnit($whValue) {
        $units = ['kW', 'MW', 'GW'];
        $index = 0;
        while ($whValue >= 1000 && $index < count($units) - 1) {
            $whValue /= 1000;
            $index++;
        }
        // 保留两位小数
        $formattedValue = number_format($whValue, 2, '.', '');
        return [
            'value' => $formattedValue,
            'unit' => $units[$index]
        ];
    }

    
    public function convertCoalUnit($whValue) {
        $config = Db::name('config')->where(['name'=>'coal'])->find()['value'];
        $whValue*=$config;
        $units = ['Kg', 'T', 'Kt', 'Mt'];
        $index = 0;
        while ($whValue >= 1000 && $index < count($units) - 1) {
            $whValue /= 1000;
            $index++;
        }
        // 保留两位小数
        $formattedValue = number_format($whValue, 2, '.', '');
        return [
            'value' => $formattedValue,
            'unit' => $units[$index]
        ];
    }
    
    public function convertCarbonUnit($whValue) {
        $config = Db::name('config')->where(['name'=>'carbon'])->find()['value'];
        $whValue*=$config;
        $units = ['Kg', 'T', 'Kt', 'Mt'];
        $index = 0;
        while ($whValue >= 1000 && $index < count($units) - 1) {
            $whValue /= 1000;
            $index++;
        }
        // 保留两位小数
        $formattedValue = number_format($whValue, 2, '.', '');
        return [
            'value' => $formattedValue,
            'unit' => $units[$index]
        ];
    }
    
    public function convertTreeUnit($whValue) {
        $config = Db::name('config')->where(['name'=>'tree'])->find()['value'];
        $whValue*=$config;
        // 保留两位小数
        $formattedValue = number_format($whValue, 2, '.', '');
        return [
            'value' => $formattedValue,
            'unit' => '棵'
        ];
    }

    public function zhuan($dw,$xinxi){
        $totalDailyGeneration = 0;
        if($xinxi){
            $latestRecord = Db::name('iec104')
                ->where(['devcode' => $dw, 'typeid' => $xinxi['type'], 'cot' => 20])
                ->order('id DESC')
                ->find();
            if ($latestRecord) {
                // 获取最新记录的时间
                $latestTime = strtotime($latestRecord['receivetime']);
                // 计算五分钟之前的时间戳
                $fiveMinutesAgo = $latestTime - 1 * 60;

                // 将时间戳转换为日期时间格式字符串（假设数据库中时间字段是 datetime 类型）
                $fiveMinutesAgoStr = date('Y-m-d H:i:s', $fiveMinutesAgo);

                // 根据五分钟之前的时间获取数据
                $dailyIndices = explode(',', $xinxi['ids']);
                $dailyIndices = array_map('intval', $dailyIndices);
                $ieclist = Db::name('iec104')
                    ->where(['devcode' => $dw, 'typeid' => $xinxi['type'], 'cot' => 20])
                    ->where('receivetime', '>=', $fiveMinutesAgoStr)
                    ->order('id DESC')
                    ->select();
                // 对获取到的数据再次倒排
                $ieclist = array_reverse($ieclist);
                $result = $this->jiexi($ieclist);
                if($result){
                    // 遍历日发电量数据的索引
                    foreach ($dailyIndices as $index) {
                        $totalDailyGeneration += $result[$index]['value'];
                    }
                }  
            }
        }
        return $totalDailyGeneration;
    }

    public function jiexi($ieclist){
        $result = [];
        foreach ($ieclist as $k => $v) {
            // 使用分号分割字符串，得到每个键值对
            $pairs = explode(';', rtrim($v['infobody'], ';'));
            foreach ($pairs as $pair) {
                // 使用冒号分割键值对
                list($k1, $v1) = explode(':', $pair);
                // 将值转换为浮点数
                $floatValue = floatval($v1);
                $res = [];
                $res['key'] = $k1;
                $res['value'] = $floatValue;
                // 将键值对添加到结果数组中
                $result[] = $res;
            }
        }
        return $result;
    }

    /**
     * 查看
     *
     * @return string|Json
     * @throws \think\Exception
     * @throws DbException
     */
    public function large()
    {
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        if (false === $this->request->isAjax()) {
            $list10 = [];
			$where1 = [];
			// 查身份组
			$currentIdentityId = $this->auth->identity_id;
			$identity = Db::name('admin_identity')->where('id', $currentIdentityId)->find();
			if($identity){
				$stationList = json_decode($identity['station_list'], true); // 变成数组["1","2","3"]
				// 生成where条件
				if ($stationList && count($stationList) > 0) {
					$where1['id'] = ['in', $stationList];
				}
			}
            $stationModel = new \app\admin\model\Station;
			$station = $stationModel->where($where1)->select();
			$list10 = [];

			foreach ($station as $key => $value) {
				$list = $this->postList($value['device_serial']);
				if ($list && $list['code'] == 200 && !empty($list['data'])) {
					// 找出cameraId和station的sp相等的数据
					$matched = null;
					foreach ($list['data'] as $cam) {
						if ($cam['channelNo'] == $value['sp']) {
							$matched = $cam;
							break;
						}
					}
					if ($matched) {
						$list10[] = $matched;
					}
				}
			}
            
            
            [$where, $sort, $order, $offset, $limit] = $this->buildparams();
            $list = $this->model
                ->where($where)
                ->order($sort, $order)
                ->paginate($limit);
            $result = ['total' => $list->total(), 'rows' => $list->items()];
            $this->view->assign('result', $result);
            
            $accessToken = $this->gettoken();
            $this->view->assign('accessToken', $accessToken);
            $this->view->assign('list', $list10);
            return $this->view->fetch();
        }
        //如果发送的来源是 Selectpage，则转发到 Selectpage
        if ($this->request->request('keyField')) {
            return $this->selectpage();
        }
        [$where, $sort, $order, $offset, $limit] = $this->buildparams();
        $list = $this->model
            ->where($where)
            ->order($sort, $order)
            ->paginate($limit);
        $result = ['total' => $list->total(), 'rows' => $list->items()];
        return json($result);
    }

    public function postList($device_serial)
	{
		// 先查缓存（键建议唯一，含device_serial）
		$cacheKey = 'ys7_cam_list_' . $device_serial;
		$data = cache($cacheKey);
		if ($data) {
			return $data;
		}

		// 没缓存才请求
		$accessToken = $this->gettoken();
		$url = 'https://open.ys7.com/api/lapp/device/camera/list';
		$params = [
			'accessToken' => $accessToken,
			'deviceSerial' => $device_serial
		];
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

		$response = curl_exec($ch);
		if (curl_errno($ch)) {
			echo 'Curl error: '. curl_error($ch);
			$data = null;
		} else {
			$data = json_decode($response, true);
		}
		curl_close($ch);

		// 缓存1小时
		if ($data) cache($cacheKey, $data, 3600);

		return $data;
	}

    public function postTime(){
        $accessToken = $this->gettoken();
        $url = 'https://open.ys7.com/api/lapp/video/by/time';

        // 请求参数
        $params = [
            'accessToken' => $accessToken,
            'deviceSerial' => 'FA6813668'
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
        }

        // 关闭 cURL 会话
        curl_close($ch);
        return $data;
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

    /**
     * 查看
     *
     * @return string|Json
     * @throws \think\Exception
     * @throws DbException
     */
    public function site()
    {
        $ids = input('ids');
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $adminIds = $this->getDataLimitAdminIds();
        if (is_array($adminIds) && !in_array($row[$this->dataLimitField], $adminIds)) {
            $this->error(__('You have no permission'));
        }
        if (false === $this->request->isPost()) {
            $data = $this->tianqi($row['longitude'],$row['latitude']);
            // 创建 DateTime 对象并解析输入的日期时间字符串
            $date = new \DateTime($data['updateTime']);
            // 将日期时间格式化为指定的输出格式
            $data['updateTime'] = $date->format('Y/m/d H:i');

            $deviceModel = new \app\admin\model\Device;
            $nibian = $deviceModel->where(['device_type'=>'逆变器','station_id'=>$row['id']])->count();
            $gaoya = $deviceModel->where(['device_type'=>'高压柜','station_id'=>$row['id']])->count();
            $qixiangyi = $deviceModel->where(['device_type'=>'气象仪','station_id'=>$row['id']])->count();
            $this->view->assign('nibian', $nibian);
            $this->view->assign('gaoya', $gaoya);
            $this->view->assign('qixiangyi', $qixiangyi);

            $alarmModel = new \app\admin\model\Alarm;
            // 未处理数量
            $unhandledCount = $alarmModel->where(['station_id'=>$ids])->where('state', '未处理')->count();
            // 已恢复数量
            $recoveredCount = $alarmModel->where(['station_id'=>$ids])->where('state', '已处理')->count();
            // 当日告警数量
            $startOfDay = date('Y-m-d 00:00:00');
            $endOfDay = date('Y-m-d 23:59:59');
            $todayAlarmCount = $alarmModel->where(['station_id'=>$ids])->where('add_time', 'between', [$startOfDay, $endOfDay])->count();
            // 当月告警数量
            $startOfMonth = date('Y-m-01 00:00:00');
            $endOfMonth = date('Y-m-t 23:59:59');
            $monthAlarmCount = $alarmModel->where(['station_id'=>$ids])->where('add_time', 'between', [$startOfMonth, $endOfMonth])->count();

            $this->view->assign([
                'unhandled_count' => $unhandledCount,
                'recovered_count' => $recoveredCount,
                'today_alarm_count' => $todayAlarmCount,
                'month_alarm_count' => $monthAlarmCount
            ]);
			
			$faultModel = new \app\admin\model\Fault;
            // 未处理数量
            $faulunhandledCount = $faultModel->where(['station_id'=>$ids])->where('fault_state', '未处理')->count();
            // 已恢复数量
            $faulrecoveredCount = $faultModel->where(['station_id'=>$ids])->where('fault_state', '已处理')->count();
            // 当日告警数量
            $faultodayAlarmCount = $faultModel->where(['station_id'=>$ids])->where('add_time', 'between', [$startOfDay, $endOfDay])->count();
            // 当月告警数量
            $faulmonthAlarmCount = $faultModel->where(['station_id'=>$ids])->where('add_time', 'between', [$startOfMonth, $endOfMonth])->count();

            $this->view->assign([
                'fault_unhandled_count' => $faulunhandledCount,
                'fault_recovered_count' => $faulrecoveredCount,
                'fault_today_alarm_count' => $faultodayAlarmCount,
                'fault_month_alarm_count' => $faulmonthAlarmCount
            ]);
            $this->view->assign('data', $data);
            $this->view->assign('row', $row);
            $this->assignconfig('ids',$ids);

            $stationModel = new \app\admin\model\Station;
            $station = $stationModel->where(['id'=>$ids])->find();
            $accessToken = session('access_token');
            $this->assignconfig('access_token',$accessToken);
            $this->assignconfig('device_serial',$station['device_serial']);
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

    public function videoall(){
        $accessToken = $this->gettoken();
		$this->assignconfig('access_token',$accessToken);
        return $this->view->fetch();
    }
	
	// 控制器里新增方法
	public function statistics()
	{
		$deviceModel = new \app\admin\model\Device;
		$deviceinfoModel = new \app\admin\model\Deviceinfo;

		$station_dangri = 0;
		$station_leiji = 0;
		$station_xiaolv = 0;
		$station_price = 0;
		$station_leijiprice = 0;
		$station_fanxiang = 0;
		$station_fandangri = 0;


		$yueStartDate = date('Y-m-1 00:00:00');
		$startDate = date('Y-m-d 00:00:00');
		$endDate = date('Y-m-d 23:59:59');
		//昨日
		$zstartDate = date('Y-m-d 00:00:00', strtotime('-1 day'));
		$zendDate = date('Y-m-d 23:59:59', strtotime('-1 day'));

		$where1 = [];
		// 例如，先查出当前用户的identity_id
		$currentIdentityId = $this->auth->identity_id; // 或者你自己的用户身份字段

		// 查身份组
		$identity = Db::name('admin_identity')->where('id', $currentIdentityId)->find();
		if($identity){
			$stationList = json_decode($identity['station_list'], true); // 变成数组["1","2","3"]
			if ($stationList && count($stationList) > 0) {
				$where1['id'] = ['in', $stationList];
			}
		}
		
		$stationList = $this->model->where($where1)->select();   // 或其它业务筛选

		foreach ($stationList as $station) {
			$dangriinfo = $deviceinfoModel->getStationSum('日发电量', $station['id'], $startDate, $endDate);
			if($dangriinfo){
				$station_dangri += $dangriinfo;
				$station_price += $dangriinfo * $station['electricity_price'];
			}
			$leijiinfo = $deviceinfoModel->getStationSum('累计发电量', $station['id'], $yueStartDate, $endDate);
			if($leijiinfo){
				$station_leiji += $leijiinfo;
				$station_leijiprice += $leijiinfo * $station['electricity_price'];
			}
			$xiaolvinfo = $deviceinfoModel->getStationSum('总视在功率', $station['id'], $startDate, $endDate);
			if($xiaolvinfo){
				$station_xiaolv += $xiaolvinfo;
			}
			$fanxianginfo = $deviceinfoModel->getStationSum('反向有功总电能', $station['id'], $startDate, $endDate);
			if($fanxianginfo){
				$station_fanxiang += $fanxianginfo;
			}
			$zfanxianginfo = $deviceinfoModel->getStationSum('反向有功总电能', $station['id'], $zstartDate, $zendDate);
			if($zfanxianginfo){
				$station_fandangri += $zfanxianginfo;
			}
		}
		$station_fandangri = $station_fanxiang-$station_fandangri;
		if($station_fandangri < 0){
			$station_fandangri = 0;
		}

		$gonglv = $this->convertElectriUnit($station_xiaolv);
		$dangri = $this->convertElectricityUnit($station_dangri);
		$dangrishouyi = $this->convertMoneyUnit($station_price);
		$leiji = $this->convertElectricityUnit($station_leiji);
		$leijishouyi = $this->convertMoneyUnit($station_leijiprice);
		$tanpai = $this->convertCarbonUnit($station_leiji);
		$dengxiao = $this->convertTreeUnit($station_leiji);
		$jieyue = $this->convertCoalUnit($station_leiji);
		$fanxiang = $this->convertElectricityUnit($station_fanxiang*$station['using_price']);
		$fanxiangshouyi = $this->convertMoneyUnit($station_fanxiang*$station['using_price']);
		$zuorifanxiang = $this->convertElectricityUnit($station_fandangri*$station['using_price']);
		$zuorifanxiangshouyi = $this->convertMoneyUnit($station_fandangri*$station['using_price']);

		return json([
			'gonglv'          => $gonglv,
			'dangri'          => $dangri,
			'dangrishouyi'    => $dangrishouyi,
			'leiji'           => $leiji,
			'leijishouyi'     => $leijishouyi,
			'tanpai'          => $tanpai,
			'dengxiao'        => $dengxiao,
			'jieyue'          => $jieyue,
			'fanxiang'        => $fanxiang,
			'fanxiangshouyi'  => $fanxiangshouyi,
			'dangrifanxiang'   => $zuorifanxiang,
			'dangrifanxiangshouyi'  => $zuorifanxiangshouyi,
		]);
	}

	// app/admin/controller/Station.php
	public function getAccountNumber()
	{
		$station_id = $this->request->get("station_id/d");
		$row = \app\admin\model\Station::get($station_id);
		$startDate = date('Y-m-d 00:00:00');
		$endDate = date('Y-m-d 23:59:59');
		$deviceinfoModel = new \app\admin\model\Deviceinfo;
		$peak = $deviceinfoModel->getStationSum('正向有功峰', $station_id, $startDate, $endDate);
		$flat = $deviceinfoModel->getStationSum('正向有功平', $station_id, $startDate, $endDate);
		$valley = $deviceinfoModel->getStationSum('正向有功谷', $station_id, $startDate, $endDate);
		$assemble = $deviceinfoModel->getStationSum('正向有功总电能', $station_id, $startDate, $endDate);
		
		$fanpeak = $deviceinfoModel->getStationSum('反向有功尖', $station_id, $startDate, $endDate);
		$fanflat = $deviceinfoModel->getStationSum('反向有功峰', $station_id, $startDate, $endDate);
		$fanvalley = $deviceinfoModel->getStationSum('反向有功平', $station_id, $startDate, $endDate);
		$fanassemble = $deviceinfoModel->getStationSum('反向有功总电能', $station_id, $startDate, $endDate);
		
		$data['z_peak'] = $peak;
		$data['z_flat'] = $flat;
		$data['z_valley'] = $valley;
		$data['z_assemble'] = $assemble;
		$data['f_peak'] = $fanpeak;
		$data['f_flat'] = $fanflat;
		$data['f_valley'] = $fanvalley;
		$data['f_assemble'] = $fanassemble;
		if ($row) {
			return json(["code"=>1, "data"=>$data, "account_number"=>$row['account_number']]);
		} else {
			return json(["code"=>0, "msg"=>"无此站点"]);
		}
	}
	
	public function edit($ids = null)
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
			$this->view->assign('row', $row);
			return $this->view->fetch();
		}

		$params = $this->request->post('row/a');

		// 获取新id和旧id
		$newId = $params['id'];
		$oldId = $params['old_id'] ?? $ids;

		unset($params['id'], $params['old_id']); // 防止模型 save 时还做主键更改

		Db::startTrans();
		try {
			// 如果 id 变了，先执行手写 SQL
			if ($newId != $oldId) {
				Db::name($this->model->getTable())->where('id', $oldId)->update(['id' => $newId]);
			}
			// 再更新其它字段（非id）
			if (!empty($params)) {
				Db::name($this->model->getTable())->where('id', $newId)->update($params);
			}
			Db::commit();
		} catch (\Exception $e) {
			Db::rollback();
			$this->error($e->getMessage());
		}
		$this->success();
	}


    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个基础方法、destroy/restore/recyclebin三个回收站方法
     * 因此在当前控制器中可不用编写增删改查的代码,除非需要自己控制这部分逻辑
     * 需要将application/admin/library/traits/Backend.php中对应的方法复制到当前控制器,然后进行修改
     */


}
