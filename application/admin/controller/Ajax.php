<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\common\exception\UploadException;
use app\common\library\Upload;
use app\common\library\Sms as Smslib;
use think\txsms;
use fast\Random;
use think\addons\Service;
use think\Cache;
use think\Config;
use think\Db;
use think\Lang;
use think\Response;
use think\Validate;

/**
 * Ajax异步请求接口
 * @internal
 */
class Ajax extends Backend
{

    protected $noNeedLogin = ['shuju'];
    protected $noNeedRight = [''];
    protected $layout = '';

    public function _initialize()
    {
        parent::_initialize();

        //设置过滤方法
        $this->request->filter(['trim', 'strip_tags', 'htmlspecialchars']);
    }

    /**
     * 加载语言包
     */
    public function lang()
    {

        $header = ['Content-Type' => 'application/javascript'];
        if (!config('app_debug')) {
            $offset = 30 * 60 * 60 * 24; // 缓存一个月
            $header['Cache-Control'] = 'public';
            $header['Pragma'] = 'cache';
            $header['Expires'] = gmdate("D, d M Y H:i:s", time() + $offset) . " GMT";
        }

        $controllername = input("controllername");
        //默认只加载了控制器对应的语言名，你还根据控制器名来加载额外的语言包
        $this->loadlang($controllername);
        return jsonp(Lang::get(), 200, $header, ['json_encode_param' => JSON_FORCE_OBJECT | JSON_UNESCAPED_UNICODE]);
    }

    /**
     * 上传文件
     */
    public function upload()
    {
        Config::set('default_return_type', 'json');
        //必须设定cdnurl为空,否则cdnurl函数计算错误
        Config::set('upload.cdnurl', '');
        $chunkid = $this->request->post("chunkid");
        if ($chunkid) {
            if (!Config::get('upload.chunking')) {
                $this->error(__('Chunk file disabled'));
            }
            $action = $this->request->post("action");
            $chunkindex = $this->request->post("chunkindex/d");
            $chunkcount = $this->request->post("chunkcount/d");
            $filename = $this->request->post("filename");
            $method = $this->request->method(true);
            if ($action == 'merge') {
                $attachment = null;
                //合并分片文件
                try {
                    $upload = new Upload();
                    $attachment = $upload->merge($chunkid, $chunkcount, $filename);
                } catch (UploadException $e) {
                    $this->error($e->getMessage());
                }
                $this->success(__('Uploaded successful'), '', ['url' => $attachment->url, 'fullurl' => cdnurl($attachment->url, true)]);
            } elseif ($method == 'clean') {
                //删除冗余的分片文件
                try {
                    $upload = new Upload();
                    $upload->clean($chunkid);
                } catch (UploadException $e) {
                    $this->error($e->getMessage());
                }
                $this->success();
            } else {
                //上传分片文件
                //默认普通上传文件
                $file = $this->request->file('file');
                try {
                    $upload = new Upload($file);
                    $upload->chunk($chunkid, $chunkindex, $chunkcount);
                } catch (UploadException $e) {
                    $this->error($e->getMessage());
                }
                $this->success();
            }
        } else {
            $attachment = null;
            //默认普通上传文件
            $file = $this->request->file('file');
            try {
                $upload = new Upload($file);
                $attachment = $upload->upload();
            } catch (UploadException $e) {
                $this->error($e->getMessage());
            }

            $this->success(__('Uploaded successful'), '', ['url' => $attachment->url, 'fullurl' => cdnurl($attachment->url, true)]);
        }
    }

    /**
     * 通用排序
     */
    public function weigh()
    {
        //排序的数组
        $ids = $this->request->post("ids");
        //拖动的记录ID
        $changeid = $this->request->post("changeid");
        //操作字段
        $field = $this->request->post("field");
        //操作的数据表
        $table = $this->request->post("table");
        if (!Validate::is($table, "alphaDash")) {
            $this->error();
        }
        //主键
        $pk = $this->request->post("pk");
        //排序的方式
        $orderway = strtolower($this->request->post("orderway", ""));
        $orderway = $orderway == 'asc' ? 'ASC' : 'DESC';
        $sour = $weighdata = [];
        $ids = explode(',', $ids);
        $prikey = $pk && preg_match("/^[a-z0-9\-_]+$/i", $pk) ? $pk : (Db::name($table)->getPk() ?: 'id');
        $pid = $this->request->post("pid", "");
        //限制更新的字段
        $field = in_array($field, ['weigh']) ? $field : 'weigh';

        // 如果设定了pid的值,此时只匹配满足条件的ID,其它忽略
        if ($pid !== '') {
            $hasids = [];
            $list = Db::name($table)->where($prikey, 'in', $ids)->where('pid', 'in', $pid)->field("{$prikey},pid")->select();
            foreach ($list as $k => $v) {
                $hasids[] = $v[$prikey];
            }
            $ids = array_values(array_intersect($ids, $hasids));
        }

        $list = Db::name($table)->field("$prikey,$field")->where($prikey, 'in', $ids)->order($field, $orderway)->select();
        foreach ($list as $k => $v) {
            $sour[] = $v[$prikey];
            $weighdata[$v[$prikey]] = $v[$field];
        }
        $position = array_search($changeid, $ids);
        $desc_id = isset($sour[$position]) ? $sour[$position] : end($sour);    //移动到目标的ID值,取出所处改变前位置的值
        $sour_id = $changeid;
        $weighids = array();
        $temp = array_values(array_diff_assoc($ids, $sour));
        foreach ($temp as $m => $n) {
            if ($n == $sour_id) {
                $offset = $desc_id;
            } else {
                if ($sour_id == $temp[0]) {
                    $offset = isset($temp[$m + 1]) ? $temp[$m + 1] : $sour_id;
                } else {
                    $offset = isset($temp[$m - 1]) ? $temp[$m - 1] : $sour_id;
                }
            }
            if (!isset($weighdata[$offset])) {
                continue;
            }
            $weighids[$n] = $weighdata[$offset];
            Db::name($table)->where($prikey, $n)->update([$field => $weighdata[$offset]]);
        }
        $this->success();
    }

    /**
     * 清空系统缓存
     */
    public function wipecache()
    {
        try {
            $type = $this->request->request("type");
            switch ($type) {
                case 'all':
                    // no break
                case 'content':
                    //内容缓存
                    rmdirs(CACHE_PATH, false);
                    Cache::clear();
                    if ($type == 'content') {
                        break;
                    }
                case 'template':
                    // 模板缓存
                    rmdirs(TEMP_PATH, false);
                    if ($type == 'template') {
                        break;
                    }
                case 'addons':
                    // 插件缓存
                    Service::refresh();
                    if ($type == 'addons') {
                        break;
                    }
                case 'browser':
                    // 浏览器缓存
                    // 只有生产环境下才修改
                    if (!config('app_debug')) {
                        $version = config('site.version');
                        $newversion = preg_replace_callback("/(.*)\.([0-9]+)\$/", function ($match) {
                            return $match[1] . '.' . ($match[2] + 1);
                        }, $version);
                        if ($newversion && $newversion != $version) {
                            Db::startTrans();
                            try {
                                \app\common\model\Config::where('name', 'version')->update(['value' => $newversion]);
                                \app\common\model\Config::refreshFile();
                                Db::commit();
                            } catch (\Exception $e) {
                                Db::rollback();
                                exception($e->getMessage());
                            }
                        }
                    }
                    if ($type == 'browser') {
                        break;
                    }
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        \think\Hook::listen("wipecache_after");
        $this->success();
    }

    /**
     * 读取分类数据,联动列表
     */
    public function category()
    {
        $type = $this->request->get('type', '');
        $pid = $this->request->get('pid', '');
        $where = ['status' => 'normal'];
        $categorylist = null;
        if ($pid || $pid === '0') {
            $where['pid'] = $pid;
        }
        if ($type) {
            $where['type'] = $type;
        }

        $categorylist = Db::name('category')->where($where)->field('id as value,name')->order('weigh desc,id desc')->select();

        $this->success('', '', $categorylist);
    }

    /**
     * 读取省市区数据,联动列表
     */
    public function area()
    {
        $params = $this->request->get("row/a");
        if (!empty($params)) {
            $province = isset($params['province']) ? $params['province'] : '';
            $city = isset($params['city']) ? $params['city'] : '';
        } else {
            $province = $this->request->get('province', '');
            $city = $this->request->get('city', '');
        }
        $where = ['pid' => 0, 'level' => 1];
        $provincelist = null;
        if ($province !== '') {
            $where['pid'] = $province;
            $where['level'] = 2;
            if ($city !== '') {
                $where['pid'] = $city;
                $where['level'] = 3;
            }
        }
        $provincelist = Db::name('area')->where($where)->field('id as value,name')->select();
        $this->success('', '', $provincelist);
    }

    /**
     * 生成后缀图标
     */
    public function icon()
    {
        $suffix = $this->request->request("suffix");
        $suffix = $suffix ? $suffix : "FILE";
        $data = build_suffix_image($suffix);
        $header = ['Content-Type' => 'image/svg+xml'];
        $offset = 30 * 60 * 60 * 24; // 缓存一个月
        $header['Cache-Control'] = 'public';
        $header['Pragma'] = 'cache';
        $header['Expires'] = gmdate("D, d M Y H:i:s", time() + $offset) . " GMT";
        $response = Response::create($data, '', 200, $header);
        return $response;
    }

    public function getlargexinfo(){
        $stationModel = new \app\admin\model\Station;
        $xinxiModel = new \app\admin\model\Xinxi;
        $year = input('year');
		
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
        $station = $stationModel->where($where1)->select();

        $deviceModel = new \app\admin\model\Device;
        // 1. 批量获取所有站点ID
		$stationIds = array_column($station, 'id');

		// 2. 批量获取三种指标的数据
		$metrics = [
			'累计发电量',
			'反向有功总电能',
			'正向有功总电能'
		];

		$metricsData = [];
		$deviceinfoModel = new \app\admin\model\Deviceinfo;

        $yueStartDate = date('Y-m-1 00:00:00');
        $startDate = date('Y-m-d 00:00:00');
        // 如果是今天，结束时间为当前时间；否则为当天的 23:59:59
        $endDate = date('Y-m-d 23:59:59');

		foreach ($metrics as $metric) {
			// 自定义的批量查询方法（后面会提供实现）
			$metricsData[$metric] = $deviceinfoModel->getBatchStationSum(
				$metric,
				$stationIds,
				$yueStartDate,
				$endDate
			);
		}

		// 3. 初始化变量
		$station_leiji = 0;
		$station_leijiprice = 0;
		$price_shangwang = 0;
		$station_shangwang = 0;
		$station_zong = 0;
		$price_zong = 0;
		$tableName = [];
		$tableData = [];
		$shangwangData = [];
		$ziyongData = [];
		$tableDataPrice = [];
		$shangwangDataPrice = [];
		$ziyongPrice = [];

		// 4. 使用批量数据进行处理
		foreach ($station as $key => $value) {
			$sid = $value['id'];
			$tableName[] = $value['name'];
			
			// 从批量结果中获取数据
			$leijiinfo = $metricsData['正向有功总电能'][$sid] ?? 0;
			$shangwanginfo = $metricsData['反向有功总电能'][$sid] ?? 0;
			$allinfo = $metricsData['正向有功总电能'][$sid] ?? 0;

			// 计算指标值
			$station_leiji1 = $leijiinfo;
			$station_leiji += $leijiinfo;
			$station_leijiprice1 = $leijiinfo * $value['electricity_price'];
			$station_leijiprice += $station_leijiprice1;
			
			$station_shangwang1 = $shangwanginfo;
			$station_shangwang += $shangwanginfo;
			$price_shangwang1 = $shangwanginfo * $value['electricity_price'];
			$price_shangwang += $price_shangwang1;
			
			$station_zong1 = $allinfo;
			$station_zong += $allinfo;
			$price_zong1 = $allinfo * $value['electricity_price'];
			$price_zong += $price_zong1;
			
			// 准备图表数据
			$tableData[] = number_format($leijiinfo, 0, '.', '');
			$shangwangData[] = $shangwanginfo;
			$ziyongData[] = $allinfo - $shangwanginfo;
			$tableDataPrice[] = $station_leijiprice1;
			$shangwangDataPrice[] = $price_shangwang1;
			$ziyongPrice[] = $price_zong1 - $price_shangwang1;
		}


        //总发电量
        $zongfa = $this->convertElectricityUnit($station_leiji);
        //总收益
        $zongshou = $this->convertMoneyUnit($station_leijiprice);
        //上网电量
        $shangwang = $this->convertElectricityUnit($station_shangwang);
        //自用电量
        $ziyong = $this->convertElectricityUnit($station_zong-$station_shangwang);
        //减排
        $rijian = $this->convertCarbonUnit($station_leiji);
        //植树
        $zhishu = $this->convertTreeUnit($station_leiji);
		
		$shierMonths = [];
		for ($i = 1; $i < 13; $i++) {
			$shierMonths[] = sprintf("%s-%02d", $year, $i);
		}
		$monthRanges = [];
		foreach ($shierMonths as $month) {
			$monthRanges[$month] = [
				'start' => date('Y-m-01 00:00:00', strtotime($month)),
				'end'   => date('Y-m-t 23:59:59', strtotime($month))
			];
		}

		// 准备所有站点的ID列表
		$stationIds = array_column($station, 'id');

		// 一次性获取所有月份和站点的三种指标数据
		$allMetricsData = [];
		$metrics = ['累计发电量', '反向有功总电能', '正向有功总电能'];

		// 按月份批量查询数据
		foreach ($shierMonths as $month) {
			foreach ($metrics as $metric) {
				$allMetricsData[$month][$metric] = $deviceinfoModel->getBatchStationSum(
					$metric,
					$stationIds,
					$monthRanges[$month]['start'],
					$monthRanges[$month]['end']
				);
			}
		}

		$monthDeviceinfo = [];
		$monthlyLastIncome = [];
		$monthlyLastGeneration = [];

		foreach ($shierMonths as $month) {
			$shier_station_leiji = 0;
			$shier_station_leijifanxiang = 0;
			$shier_price_shangwang = 0;
			
			// 使用预查询的数据
			foreach ($station as $stationInfo) {
				$sid = $stationInfo['id'];
				
				$leijiinfo = $allMetricsData[$month]['正向有功总电能'][$sid] ?? 0;
				$shangwanginfo = $allMetricsData[$month]['反向有功总电能'][$sid] ?? 0;
				$allinfo = $allMetricsData[$month]['正向有功总电能'][$sid] ?? 0;
				
				$shier_station_leiji += $leijiinfo;
				$shier_station_leijifanxiang += $shangwanginfo;
				$shier_price_shangwang += $allinfo;
			}
			
			$monthDeviceinfo[$month] = $shier_station_leiji;
			$monthlyLastIncome[$month] = $shier_station_leijifanxiang;
			$monthlyLastGeneration[$month] = $shier_price_shangwang - $shier_station_leijifanxiang;
		}

		$months = [];
		foreach ($shierMonths as $date) {
			$parts = explode('-', $date);
			$months[] = $parts[1];
		}

        

        //告警统计
        $alarmModel = new \app\admin\model\Alarm;
        // 存储过去六个月的月份信息
        $sixMonths = [];
        $currentMonth = date('Y-m');
        for ($i = 0; $i < 6; $i++) {
            $sixMonths[] = date('Y-m', strtotime("-$i months", strtotime($currentMonth)));
        }
        $sixMonths = array_reverse($sixMonths);

        // 存储过去六个月告警统计信息
        $sixyiban = [];
        $sixjinji = [];
        $sixyanzheng = [];
        foreach ($sixMonths as $month) {
            $sixyiban[$month] = 0;
            $sixjinji[$month] = 0;
            $sixyanzheng[$month] = 0;
        }
        foreach ($sixMonths as $month) {
            $startDate = date('Y-m-01 00:00:00', strtotime($month));
            $endDate = date('Y-m-t 23:59:59', strtotime($month));

            $alarm1 = $alarmModel
                ->where(['level'=>'1'])
                ->where('add_time', 'between', [$startDate, $endDate])  
                ->count();
            $alarm2 = $alarmModel
                ->where(['level'=>'2'])
                ->where('add_time', 'between', [$startDate, $endDate])  
                ->count();
            $alarm3 = $alarmModel
                ->where(['level'=>'3'])
                ->where('add_time', 'between', [$startDate, $endDate])  
                ->count();
            $sixyiban[$month] = $alarm1;
            $sixjinji[$month] = $alarm2;
            $sixyanzheng[$month] = $alarm3;
        }

        $data['company_name'] = '光伏电站智慧管控平台';
        $data['kpi'] = [
            "p_total_station"=> $zongfa['value'],
            "p_total_station_unit"=> $zongfa['unit'],
            "p_total_station_price"=> $zongshou['value'],
            "p_total_station_price_unit"=> $zongshou['unit'],
            "p_total_station_shangwang"=> $shangwang['value'],
            "p_total_station_shangwang_unit"=> $shangwang['unit'],
            "p_total_station_ziyong"=> $ziyong['value'],
            "p_total_station_ziyong_unit"=> $ziyong['unit'],
			
            "p_total_station_tan"=> $rijian['value'],
            "p_total_station_tan_unit"=> $rijian['unit'],
            "p_total_station_tree"=> $zhishu['value'],
            "p_total_station_tree_unit"=> $zhishu['unit'],
        ];

        $data['p_trend'] = [
            "p_name"=> $tableName,
            "p_income"=> array_values(array_map(function ($gen) {
                return round($gen,2);
            }, $tableData)),
            "p_shangwang"=> array_values(array_map(function ($gen) {
                return round($gen,2);
            }, $shangwangData)),
            "p_ziyong"=> array_values(array_map(function ($gen) {
                return round($gen,2);
            }, $ziyongData)),
            "p_power"=> array_values(array_map(function ($gen) {
                return round($gen/10000,2);
            }, $tableDataPrice)),
            "p_shangwang_power"=> array_values(array_map(function ($gen) {
                return round($gen/10000,2);
            }, $shangwangDataPrice)),
            "p_ziyong_power"=> array_values(array_map(function ($gen) {
                return round($gen/10000,2);
            }, $ziyongPrice)),
        ];

        // 过去十二个月每个月最后一个数据的发电量和收益
        $data['shier_months_last_data'] = [
            "months" => $months,
            "month_ziyong" => array_values(array_map(function ($gen) {
                return round($gen,2);
            }, $monthlyLastGeneration)),
            "month_shangwang" => array_values(array_map(function ($power) {
                return round($power,2);
            }, $monthlyLastIncome)),
            "month_yue" => array_values(array_map(function ($power) {
                return round($power,2);
            }, $monthDeviceinfo)),
        ];

        //告警统计
        $data['alarm_trend'] = [
            "months" => $sixMonths,
            "alarm_level_1" => array_values(array_map(function ($gen) {
                return $gen;
            }, $sixyiban)),
            "alarm_level_2" => array_values(array_map(function ($gen) {
                return $gen;
            }, $sixjinji)),
            "alarm_level_3" => array_values(array_map(function ($gen) {
                return $gen;
            }, $sixyanzheng)),
        ];

        //实时告警
        $data['alarm'] = [
            [
                'value' => $alarmModel->where(['level'=>'1','state'=>'未处理'])->count(),
                'name' => '一般'
            ],
            [
                'value' =>  $alarmModel->where(['level'=>'2','state'=>'未处理'])->count(),
                'name' => '紧急'
            ],
            [
                'value' => $alarmModel->where(['level'=>'3','state'=>'未处理'])->count(),
                'name' => '严重'
            ]
        ];
		
		$tianqi = $this->tianqi('117.227117','31.82038');

        //实时告警
        $data['tianqi'] = $tianqi['daily'][0];

        $data['status'] = [];

        // 定义状态列表
        $statusList = $stationModel->getStatusList();

        // 初始化状态计数数组
        $statusCount = array_fill_keys(array_keys($statusList), 0);

        // 统计每个状态的数量
        foreach ($station as $item) {
            $status = $item['status'];
            if (array_key_exists($status, $statusCount)) {
                $statusCount[$status]++;
            }
        }

        // 将统计结果存储到 $data['status'] 中
        foreach ($statusCount as $status => $count) {
            $data['status'][$statusList[$status]] = $count;
        }
        $data['status']['总数'] = count($station);
        $this->success('获取成功', '', $data);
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
	
    public function getsiteinfo(){
		$day = input('day'); // 例如 '2025-05-27'
        // 记录开始时间
        $start_time = microtime(true);
        $stationId = input('station_id');
        $xinxiModel = new \app\admin\model\Xinxi;
        $stationModel = new \app\admin\model\Station;
        $deviceinfoModel = new \app\admin\model\Deviceinfo;

        $station = $stationModel->where(['id'=>$stationId])->find();
        $yueStartDate = date('Y-m-01 00:00:00', strtotime($day));
        $startDate = $day . ' 00:00:00';
        // 如果是今天，结束时间为当前时间；否则为当天的 23:59:59
        $endDate = $day . ' 23:59:59';

        //日发电总量
        $riGeneration = $deviceinfoModel->getStationSum('日发电量',$station['id'],$startDate,$endDate);
        $rifa = $this->convertElectricityUnit($riGeneration);
        $rishou = $this->convertMoneyUnit($riGeneration*$station['electricity_price']);

        //月发电总量
        $yueGeneration = $deviceinfoModel->getStationSum('月发电量',$station['id'],$yueStartDate,$endDate);
        $yuefa = $this->convertElectricityUnit($yueGeneration);
        $yueshou = $this->convertMoneyUnit($yueGeneration*$station['electricity_price']);

        //累计发电量
        $zongGeneration = $deviceinfoModel->getStationSum('累计发电量',$station['id'],$yueStartDate,$endDate);
        $zongfa = $this->convertElectricityUnit($zongGeneration);
        $zongshou = $this->convertMoneyUnit($zongGeneration*$station['electricity_price']);

		// 所有设备ID
		$deviceIds = \app\admin\model\Device::whereIn('station_id', $station['id'])->column('id');

		// 查全部 deviceinfo 点
		$deviceinfos = \app\admin\model\Deviceinfo::whereIn('device_id', $deviceIds)
			->where('name', '月发电量')
			->where('point_id', '>', 0)
			->field('device_id, name, point_id')
			->select();

		// point_id → name
		$pointNameMap = [];
		foreach($deviceinfos as $di) {
			$pointNameMap[$di['point_id']] = $di['name'];
		}
		// 全部相关点的ID
		$pointIdList = array_column($deviceinfos, 'point_id');

		// 查点详情，获取 type
		$points = \app\admin\model\Point::whereIn('id', $pointIdList)
			->field('id, point_id, type, site_id')
			->select();

		// 生成所有相关点信息（site_id, point_id, type, name）方便后续查找归类
		$pointInfo = [];
		foreach ($points as $p) { // $p['id'] 就是deviceinfo point_id
			$name = isset($pointNameMap[$p['id']]) ? $pointNameMap[$p['id']] : '';
			if (!$name) continue;
			$pointInfo[] = [
				'site_id'   => $p['site_id'],
				'iec_point_id' => $p['point_id'],
				'typeid'    => $p['type'],
				'name'      => $name,
			];
		}
		
        $year = date('Y', strtotime($day));

		// 生成指定年份的1-12月
		$shierMonths = [];
		for ($i = 1; $i <= 12; $i++) {
			$shierMonths[] = sprintf("%s-%02d", $year, $i);
		}

		$monthRanges = [];
		foreach ($shierMonths as $month) {
			$monthRanges[$month] = [
				'start' => date('Y-m-01 00:00:00', strtotime($month)),
				'end'   => date('Y-m-t 23:59:59', strtotime($month))
			];
		}

		// 组装点
		$allPoints = [];
		foreach ($pointInfo as $p) {
			if ($p['name'] === '月发电量') {
				$allPoints[] = [
					'site_id' => $p['site_id'],
					'point_id' => $p['iec_point_id'],
					'typeid'   => $p['typeid'],
				];
			}
		}

		$monthlyData = [];

		// 按点、按月遍历
		foreach ($allPoints as $point) {
			foreach ($monthRanges as $ym => $range) {
				$sql = "
					SELECT value, record_time 
					FROM iec_data
					WHERE site_id = {$point['site_id']} 
					  AND point_id = {$point['point_id']}
					  AND typeid = {$point['typeid']}
					  AND record_time BETWEEN '{$range['start']}' AND '{$range['end']}'
					ORDER BY record_time DESC
					LIMIT 1
				";
				$row = Db::query($sql);
				if ($row && isset($row[0]['value'])) {
					$monthlyData[$ym][] = floatval($row[0]['value']);
				} else {
					// 没找到数据可以补0
					$monthlyData[$ym][] = 0;
				}
			}
		}

		
		// step2: 按月统计年度总发电量
		$yearGeneration = 0;
		foreach ($shierMonths as $month) {
			if (!empty($monthlyData[$month])) {
				$yearGeneration += array_sum($monthlyData[$month]);
			}
		}

		// 4. 出口（单位换算/收益）
		$nianfa = $this->convertElectricityUnit($yearGeneration);
		$nianshou = $this->convertMoneyUnit($yearGeneration * $station['electricity_price']);

        //实时功率
        $shiGeneration = $deviceinfoModel->getStationSum('总视在功率',$station['id'],$startDate,$endDate);
        // 记录结束时间
        $end_time = microtime(true);
        // 计算耗时（毫秒）
        $elapsed_time = ($end_time - $start_time) * 1000;

        // echo " 耗时：" . $elapsed_time . " 毫秒";exit;

        //等效植树、节约标准煤，减少碳排放
        //节煤
        $rijie = $this->convertCoalUnit($zongGeneration);
        //减排
        $rijian = $this->convertCarbonUnit($zongGeneration);
        //植树
        $zhishu = $this->convertTreeUnit($zongGeneration);

        $data['ri'] = [
            "ri_total_station"=> $rifa['value'],
            "ri_total_station_unit"=> $rifa['unit'],
            "ri_total_station_price"=> $rishou['value'],
            "ri_total_station_price_unit"=> $rishou['unit']
        ];
        $data['yue'] = [
            "yue_total_station"=> $yuefa['value'],
            "yue_total_station_unit"=> $yuefa['unit'],
            "yue_total_station_price"=> $yueshou['value'],
            "yue_total_station_price_unit"=> $yueshou['unit']
        ];
        $data['nian'] = [
            "nian_total_station"=> $nianfa['value'],
            "nian_total_station_unit"=> $nianfa['unit'],
            "nian_total_station_price"=> $nianshou['value'],
            "nian_total_station_price_unit"=> $nianshou['unit']
        ];
        $data['zong'] = [
            "zong_total_station"=> $zongfa['value'],
            "zong_total_station_unit"=> $zongfa['unit'],
            "zong_total_station_price"=> $zongshou['value'],
            "zong_total_station_price_unit"=> $zongshou['unit']
        ];
        $data['gl'] = [
            "ss_gl"=> number_format($shiGeneration, 2, '.', ''),
            "ss_gl_unit"=> 'Kw',
            "rijie_total_station"=> $rijie['value'],
            "rijie_total_station_unit"=> $rijie['unit'],
            "rijian_total_station"=> $rijian['value'],
            "rijian_total_station_unit"=> $rijian['unit'],
            "rijian_total_station_price"=> $zhishu['value'],
            "rijiang_total_station_price_unit"=> $zhishu['unit']
        ];
		
		
		// 已有的
		$startDate = $day . ' 00:00:00';
		$endDate = $day . ' 23:59:59';

		$zday = date('Y-m-d', strtotime($day . ' -1 day'));
		$zstartDate = $zday . ' 00:00:00';
		$zendDate = $zday . ' 23:59:59';

		// 上个月
		$lastMonthStart = date('Y-m-01 00:00:00', strtotime($day . ' -1 month'));
		$lastMonthEnd = date('Y-m-t 23:59:59', strtotime($day . ' -1 month'));
		// 解释：Y-m-01是月初，Y-m-t是该月最后一天

		// 去年
		$lastYearStart = date('Y-01-01 00:00:00', strtotime($day . ' -1 year'));
		$lastYearEnd = date('Y-12-31 23:59:59', strtotime($day . ' -1 year'));
		// 解释：01-01是年初，12-31是年末
        $fanxianginfo = $deviceinfoModel->getStationSum('反向有功总电能',$station['id'],$startDate,$endDate);
        $zuofanxianginfo = $deviceinfoModel->getStationSum('反向有功总电能',$station['id'],$zstartDate,$zendDate);
        $yuefanxianginfo = $deviceinfoModel->getStationSum('反向有功总电能',$station['id'],$lastMonthStart,$lastMonthEnd);
        $nianfanxianginfo = $deviceinfoModel->getStationSum('反向有功总电能',$station['id'],$lastYearStart,$lastYearEnd);
		
        $riyong = $this->convertElectricityUnit($fanxianginfo-$zuofanxianginfo);
        $riyongshou = $this->convertMoneyUnit(($fanxianginfo-$zuofanxianginfo)*$station['using_price']);
		$data['yongri'] = [
            "ri_total_station"=> $riyong['value'],
            "ri_total_station_unit"=> $riyong['unit'],
            "ri_total_station_price"=> $riyongshou['value'],
            "ri_total_station_price_unit"=> $riyongshou['unit']
        ];
		
        $yueyong = $this->convertElectricityUnit($fanxianginfo-$yuefanxianginfo);
        $yueyongshou = $this->convertMoneyUnit(($fanxianginfo-$yuefanxianginfo)*$station['using_price']);
        $data['yongyue'] = [
            "yue_total_station"=> $yueyong['value'],
            "yue_total_station_unit"=> $yueyong['unit'],
            "yue_total_station_price"=> $yueyongshou['value'],
            "yue_total_station_price_unit"=> $yueyongshou['unit']
        ];
		
        $nianyong = $this->convertElectricityUnit($fanxianginfo-$nianfanxianginfo);
        $nianyongshou = $this->convertMoneyUnit(($fanxianginfo-$nianfanxianginfo)*$station['using_price']);
        $data['yongnian'] = [
            "nian_total_station"=> $nianyong['value'],
            "nian_total_station_unit"=> $nianyong['unit'],
            "nian_total_station_price"=> $nianyongshou['value'],
            "nian_total_station_price_unit"=> $nianyongshou['unit']
        ];
        $zongyong = $this->convertElectricityUnit($fanxianginfo);
        $zongyongshou = $this->convertMoneyUnit($fanxianginfo*$station['using_price']);
        $data['yongzong'] = [
            "zong_total_station"=> $zongyong['value'],
            "zong_total_station_unit"=> $zongyong['unit'],
            "zong_total_station_price"=> $zongyongshou['value'],
            "zong_total_station_price_unit"=> $zongyongshou['unit']
        ];

        $this->success('获取成功','',$data);
    }

    public function getAlarm(){
        $stationId = input('station_id');
        $alarmModel = new \app\admin\model\Alarm;
        //实时告警
        $data['alarm'] = [
            [
                'value' => $alarmModel->where(['level'=>'1','station_id'=>$stationId])->count(),
                'name' => '一般'
            ],
            [
                'value' =>  $alarmModel->where(['level'=>'2','station_id'=>$stationId])->count(),
                'name' => '紧急'
            ],
            [
                'value' => $alarmModel->where(['level'=>'3','station_id'=>$stationId])->count(),
                'name' => '严重'
            ]
        ];
        $zstartDate = date('Y-m-d 00:00:00', strtotime('-1 day'));
        $zendDate = date('Y-m-d 23:59:59', strtotime('-1 day'));

        $startDate = date('Y-m-d 00:00:00');
        $endDate = date('Y-m-d 23:59:59');
        $zuotian = $alarmModel
            ->where(['station_id'=>$stationId])
            ->where('add_time', 'between', [$zstartDate, $zendDate])
            ->count();
        $jintian = $alarmModel
            ->where(['station_id'=>$stationId])
            ->where('add_time', 'between', [$startDate, $endDate])
            ->count();
        $data['tian'][] = $zuotian;
        $data['tian'][] = $jintian;

        $alarm = $alarmModel
            ->with(['device'])
            ->where(['device.station_id'=>$stationId])
            ->limit(0,10)
            ->select();

        $data['alarmlist'] = $alarm;
        $this->success('获取成功','',$data);
    }
    public function zhuan($dw,$xinxi){
        $totalDailyGeneration = 0;
        if($xinxi){
            $latestRecord = Db::name('js104')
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
                $ieclist = Db::name('js104')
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
	
    public function getgonglvDataByInterval()
    {
        $stationId = input('station_id');
        $time = input('time');
        $date = input('date');
		
		$startDate = strtotime($date);
		$intervalType = 'day';
		$endDate = ($date === date('Y-m-d')) ? time() : strtotime($date . ' 23:59:59');

        $stationModel = new \app\admin\model\Station;
        $station = $stationModel->where(['id' => $stationId])->find();

        $xinxiModel = new \app\admin\model\Xinxi;

        // 初始化时间间隔数组和结果数组
        $timeIntervals = [];
        $time = [];
        $value = [];

        $deviceinfoModel = new \app\admin\model\Deviceinfo;
	
		// 查询所有数据（确认返回结构包含 device_id、record_time、value）：
		$data = $deviceinfoModel->getDayStation15MinSum(
			'总视在功率',
			$station['id'],
			date('Y-m-d H:i:s', $startDate),
			date('Y-m-d H:i:s', $endDate)
		);
		
		// 目标从$startDate到$endDate，每15分钟一格
		$time1 = [];
		$value1 = [];

		$t = $startDate;
		$lastValue = 0; // 如果找不到前一个点，默认0

		// 提取原数据的时间点数组，方便查找
		$data_keys = array_keys($data);

		while ($t <= $endDate) {
			$target_time = date('Y-m-d H:i', $t); // 比如: 2025-06-05 08:00

			// 查找距离目标点<=目标点最近的原数据
			$found = false;
			for ($i = count($data_keys) - 1; $i >= 0; $i--) {
				if ($data_keys[$i] <= $target_time) {
					$lastValue = $data[$data_keys[$i]]; // 最近且不超过的数据
					$found = true;
					break;
				}
			}
			// 没找到时为0
			if (!$found) {
				$lastValue = 0;
			}

			$time1[] = $target_time;
			$value1[] = round($lastValue, 2);

			// 跳到下一个15分钟点
			$t = strtotime('+15 minutes', $t);
		}
		$gonglv = [
			'time' => $time1,
			'value' => $value1
		];
		
        return json(['code'=>1,'gonglv'=>$gonglv]);
    }
	
    public function getPowerDataByInterval()
    {
        $stationId = input('station_id');
        $time = input('time');
        $date = input('date');

        // 处理自定义日期参数
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $startDate = strtotime($date);
            $intervalType = 'day';
            // 如果是今天，结束时间为当前时间；否则为当天的 23:59:59
            $endDate = ($date === date('Y-m-d')) ? time() : strtotime($date . ' 23:59:59');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $date)) {
            $startDate = strtotime($date . '-01');
            $intervalType = 'month';
            // 如果是本月，结束时间为当前时间；否则为该月的最后一天 23:59:59
            $endDate = ($date === date('Y-m')) ? time() : strtotime(date('Y-m-t 23:59:59', $startDate));
        } elseif (preg_match('/^\d{4}$/', $date)) {
            $startDate = strtotime($date . '-01-01');
            $intervalType = 'year';
            // 如果是今年，结束时间为当前时间；否则为该年的最后一天 23:59:59
            $endDate = ($date === date('Y')) ? time() : strtotime($date . '-12-31 23:59:59');
        } else {
            // 如果没有传入有效的日期参数，默认统计今天
            $startDate = strtotime(date('Y-m-d 00:00:00'));
            $endDate = time();
            $intervalType = 'day';
        }
        // dump(date('Y-m-d H:i:s',$startDate));dump(date('Y-m-d H:i:s',$endDate));exit;

        $stationModel = new \app\admin\model\Station;
        $station = $stationModel->where(['id' => $stationId])->find();

        $xinxiModel = new \app\admin\model\Xinxi;

        // 初始化时间间隔数组和结果数组
        $timeIntervals = [];
        $time = [];
        $value = [];

        $deviceinfoModel = new \app\admin\model\Deviceinfo;
	
		
        switch ($intervalType) {
            case 'day':

				// 查询所有数据（确认返回结构包含 device_id、record_time、value）：
				$data = $deviceinfoModel->getDayStationList(
					'日发电量',
					$station['id'],
					date('Y-m-d H:i:s', $startDate),
					date('Y-m-d H:i:s', $endDate)
				);
				ksort($data);
				// 目标从$startDate到$endDate，每15分钟一格
				$time = [];
				$value = [];

				$t = $startDate;
				$lastValue = 0; // 如果找不到前一个点，默认0

				// 提取原数据的时间点数组，方便查找
				$data_keys = array_keys($data);

				while ($t <= $endDate) {
					$target_time = date('Y-m-d H:i', $t); // 比如: 2025-06-05 08:00

					// 查找距离目标点<=目标点最近的原数据
					$found = false;
					for ($i = count($data_keys) - 1; $i >= 0; $i--) {
						if ($data_keys[$i] <= $target_time) {
							$lastValue = $data[$data_keys[$i]]; // 最近且不超过的数据
							$found = true;
							break;
						}
					}
					// 没找到时为0
					if (!$found) {
						$lastValue = 0;
					}

					$time[] = $target_time;
					$value[] = $lastValue;

					// 跳到下一个15分钟点
					$t = strtotime('+15 minutes', $t);
				}
				
				unset($time[0]);
				unset($value[0]);

				$time = array_values($time);
				$value = array_values($value);
				
				$fava = end($value);
				$faTitle = '日发电量';
				$shouTitle = '日收益';
				$manTitle = '日满发小时数';
                break;
            case 'month':

                $data = $deviceinfoModel->getMonthStationList('日发电量',$station['id'],date('Y-m-d H:i:s', $startDate), date('Y-m-d H:i:s', $endDate));
				
				// 3. 输出
				$time = [];
				$value = [];
				for ($t = $startDate; $t <= $endDate; $t = strtotime('+1 day', $t)) {
					$day = date('Y-m-d', $t);
					$time[] = $day;
					$power = isset($data[$day]) ? $data[$day] : 0; // 没有则为0
					$value[] = $power;
				}
				
				$fava = array_sum($value);
				$faTitle = '月发电量';
				$shouTitle = '月收益';
				$manTitle = '月满发小时数';
                break;
            case 'year':

                $data = $deviceinfoModel->getYearStationList('月发电量',$station['id'],date('Y-m-d H:i:s', $startDate), date('Y-m-d H:i:s', $endDate));
				// 3. 输出
				$time = [];
				$value = [];
				for ($t = $startDate; $t <= $endDate; $t = strtotime('+1 month', $t)) {
					$day = date('Y-m', $t);
					$time[] = $day;
					$power = isset($data[$day]) ? $data[$day] : 0; // 没有则为0
					$value[] = $power;
				}
				
				$fava = array_sum($value);
				$faTitle = '年发电量';
				$shouTitle = '年收益';
				$manTitle = '年满发小时数';
                break;
        }
        $shou = $this->convertMoneyUnit($fava*$station['electricity_price']);
		

        $result = [
            'time' => $time,
            'value' => $value
        ];
		foreach ($result['value'] as &$row) {
			$row = round($row, 2);
		}
        $result1 = [];
        foreach ($time as $k => $v) {
            $data = [];
            $data['time'] = $v;
            $data['value'] = round($value[$k], 2);
            $result1[] = $data;
        }
        return json([
			'code'=>1,
			'data'=>$result,
			'rows'=>$result1,
			
			'fa' => [
				'value' => round($fava, 2),      // 计算后的总发电量
				'unit'  => 'kWh',       // kWh/MWh/GWh...
				'title' => $faTitle,      // 日发电量/ 月发电量/ 年发电量
			],
			'shou' => [
				'value' => round($shou['value'], 2),
				'unit'  => $shou['unit'],     // 元/万元/...
				'title' => $shouTitle,    // 日收益/ 月收益/ 年收益
			],
			'man' => [
				'value' => round($fava/$station['rated_power_generation'], 2),
				'unit'  => 'h',      // h
				'title' => $manTitle,     // 日满发小时数/ 月满发小时数/ 年满发小时数
			],
		]);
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
        $units = ['棵', '千棵'];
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

    public function list(){
        $ids = input('ids');
		$newList = [];
        $stationModel = new \app\admin\model\Station;
        $station = $stationModel->where(['id'=>$ids])->find();
        if($station['device_serial']){
            $list = $this->postList($station['device_serial']);
            $newList = [];
            foreach ($list['data'] as $key => $value) {
                if($value['status'] != -1){
                    $newList[]=$value;
                }
            } 
        }
        
        return json(['code'=>1,'rows'=>$newList]);
    }
	
	public function video_list()
	{
		$stationModel = new \app\admin\model\Station;
		$stations = $stationModel->select();

		$rows = [];

		foreach ($stations as $station) {
			// 父节点：每个站点
			$rows[] = [
				'id' => $station['id'],
				'pid' => 99,
				'channelName' => $station['name'],
				'device_serial' => $station['device_serial'],
				'haschild' => 1,
			];
			if($station['device_serial']){
				// 子节点：各通道
				$list = $this->postList($station['device_serial']);
				if($list['code'] == 50000){
					$list['data'] = [];
				}
			}else{
				$list['data'] = [];
			}
			foreach ($list['data'] as $v) {
				if ($v['status'] != -1) {
					$rows[] = [
						'id' => $station['id'] . '_' . $v['channelNo'],
						'pid' => $station['id'],
						'channelNo' => $v['channelNo'],
						'channelName' => $v['channelName'],
						'status' => $v['status'],
						'device_serial' => $station['device_serial'],
						'haschild' => 0,
					];
				}
			}
		}

		return json(['code' => 1, 'rows' => $rows]);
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
	
	public function shuju()
	{
		$start_time = microtime(true);

		Db::startTrans();
		try {
			// ① 批量查询待处理数据
			$iec104 = Db::name('js104')
				->where(['is_in' => 0])
				->order('id ASC')
				->limit(0, 1000)
				->select();

			// ② 查询所有点的is_realtime属性，组建映射
			$pointRows = Db::name('point')
				->field('point_id,type,site_id,is_realtime')
				->select();

			$pointMap = [];
			foreach ($pointRows as $row) {
				$ukey = "{$row['point_id']}-{$row['type']}-{$row['site_id']}";
				$pointMap[$ukey] = $row['is_realtime'];
			}

			$insertData = [];           // 历史数据待插入
			$updateRealtimeRows = [];   // 实时数据待插入
			$updatedIds = [];           // 已处理的js104表ID
			$num = 0;

			// ③ 分析待处理行，分流两类数据
			foreach ($iec104 as $row) {
				if ($row['infobody']) {
					$pairs = explode(';', rtrim($row['infobody'], ';'));
					foreach ($pairs as $pair) {
						list($k1, $v1) = explode(':', $pair);

						// 判断数值是否有效
						if (is_numeric($v1) && strlen(ltrim($v1, '-')) <= 20) {
							$ukey = "{$k1}-{$row['typeid']}-{$row['devcode']}";
							$isRealtime = isset($pointMap[$ukey]) ? intval($pointMap[$ukey]) : 1;

							$one = [
								'point_id'     => $k1,
								'value'        => $v1,
								'record_time'  => $row['receivetime'],
								'typeid'       => $row['typeid'],
								'site_id'      => $row['devcode'],
							];
							

							if ($isRealtime == 0) {
								$insertData[] = $one; // 历史数据批量插入
								$num++;
							} else {
								// 实时：只保留最新的（这里每个点只留一条，如果点的数据在本批有多条，以最后一条为准）
								$updateRealtimeRows[$ukey] = $one;
							}
							
							if($row['devcode'] == 5){
								$ukey = "{$k1}-{$row['typeid']}-9";
								$isRealtime = isset($pointMap[$ukey]) ? intval($pointMap[$ukey]) : 1;
								$one = [
									'point_id'     => $k1,
									'value'        => $v1,
									'record_time'  => $row['receivetime'],
									'typeid'       => $row['typeid'],
									'site_id'      => 9,
								];
								

								if ($isRealtime == 0) {
									$insertData[] = $one; // 历史数据批量插入
									$num++;
								} else {
									$updateRealtimeRows[$ukey] = $one;
								}
							}
						}
					}
					$updatedIds[] = $row['id'];
				} else {
					$updatedIds[] = $row['id'];
				}
			}

			// 如有报警、故障判断（可选）
			$this->setalarm($updateRealtimeRows);
			$this->setfault($updateRealtimeRows);

			// ④ 先批量插入历史点（分块）
			if (!empty($insertData)) {
				foreach (array_chunk($insertData, 500) as $chunk) {
					Db::name('iec_data')->insertAll($chunk);
				}
			}

			// ⑤ 实时点处理：使用临时表法
			if (!empty($updateRealtimeRows)) {
				$realRows = array_values($updateRealtimeRows);
				
				// 5.1 创建内存临时表
				Db::execute("
					CREATE TEMPORARY TABLE tmp_realtime (
						site_id     INT         NOT NULL,
						point_id    VARCHAR(64) NOT NULL,
						typeid      INT         NOT NULL,
						value       VARCHAR(32) NOT NULL,
						record_time DATETIME    NOT NULL,
						PRIMARY KEY (site_id, point_id, typeid)
					) ENGINE = MEMORY
				");
				
				// 5.2 批量插入到临时表（分块）
				$chunkSize = 500; // 每批500条
				$chunks = array_chunk($realRows, $chunkSize);
				foreach ($chunks as $chunk) {
					Db::name('tmp_realtime')->insertAll($chunk);
				}
				
				// 5.3 使用JOIN删除主表中的旧数据
				Db::execute("
					DELETE d 
					FROM iec_data d
					JOIN tmp_realtime t 
					  ON d.site_id = t.site_id 
					 AND d.point_id = t.point_id 
					 AND d.typeid = t.typeid
				");
				
				// 5.4 从临时表插入新数据到主表
				Db::execute("
					INSERT INTO iec_data (site_id, point_id, typeid, value, record_time)
					SELECT site_id, point_id, typeid, value, record_time 
					FROM tmp_realtime
				");
				
				// 可选：显式删除临时表（自动在会话结束时也会删除）
				Db::execute("DROP TEMPORARY TABLE IF EXISTS tmp_realtime");
			}

			// ⑥ 清理已处理源数据（分块）
			if (!empty($updatedIds)) {
				foreach (array_chunk($updatedIds, 500) as $chunk) {
					Db::name('js104')->whereIn('id', $chunk)->update(['is_in'=>1]);
				}
			}

			Db::commit();

			$end_time = microtime(true);
			$elapsed_time = round(($end_time - $start_time) * 1000, 2);

			$result = sprintf(
				"完成写入任务！历史数据：%d 条，实时点数据：%d 条。耗时：%.2f 毫秒",
				$num,
				count($updateRealtimeRows),
				$elapsed_time
			);
			
			
        
			// 判断是否在命令行环境或 User-Agent 为 curl
			$userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
			if (php_sapi_name() === 'cli' || strpos($userAgent, 'curl') !== false) {
				echo date('Y-m-d H:i:s',time()).$result . PHP_EOL;
			} else {
				echo $result;
				echo '<script>setTimeout(function(){window.location.href = window.location.href;}, 500);</script>';
			}
			
		} catch (\Exception $e) {
			Db::rollback();
			echo "操作失败：" . $e->getMessage();
		}
	}

    public function setalarm($info) {
		// 告警统计
		$alarmModel = new \app\admin\model\Alarm;
		$deviceinfoModel = new \app\admin\model\Deviceinfo;

		// 只拿 category=3(告警)的数据（有级别）
		$deviceinfo = $deviceinfoModel
			->alias('d')
			->join('point p', 'd.point_id = p.id')
			->where('d.category', 3)
			->field('d.*, p.*')
			->select();

		// 建立 point_id-level-site_id 的映射
		$deviceMap = [];
		foreach ($deviceinfo as $value) {
			$deviceMap[$value['point_id'].'_'.$value['level'].'_'.$value['site_id']] = $value;
		}
		
		foreach ($info as $v) {
			// $v 需要有 point_id、typeid(对应level)、site_id、value、record_time
			$key = $v['point_id'].'_'.$v['typeid'].'_'.$v['site_id'];
			if (!isset($deviceMap[$key])) {
				continue;
			}
			$value = $deviceMap[$key];

			if ($v['value'] == "2") {
				// 查有没有未处理
				$exists = $alarmModel->where([
					'point_id' => $v['point_id'],
					'state' => '未处理'
				])->find();
				if ($exists) continue;
				// 没有未处理的，可以插入
				$data = [
					'device_id'  => $value['device_id'],
					'station_id' => $value['site_id'],
					'level'      => $value['level'],         // 用数字
					'describe'   => $value['name'],
					'point_id'   => $value['point_id'],
					'state'      => '未处理',
					'end_time'   => '',
					'fault'      => '否',
					'result'     => '',
					'add_time'   => $v['record_time'],
				];
				$alarmModel->insert($data);
				$stationModel = new \app\admin\model\Station;
				$station = $stationModel->where(['id'=>$value['site_id']])->find();
				if($station['phone']){
					$this->sendSmsToSiteManager($station['phone']);
				}
				
			}

			if ($v['value'] == "1") {
				$alarmModel->where([
					'device_id'  => $value['device_id'],
					'point_id'   => $value['point_id'],
					'state'    => '未处理'
				])->update([
					'state'    => '已处理',
					'end_time' => date('Y-m-d H:i:s')
				]);
			}
		}
	}

    public function setfault($info) {
		$faultModel = new \app\admin\model\Fault;
		$deviceinfoModel = new \app\admin\model\Deviceinfo;

		// 只拿 category=4(故障)的数据（有级别）
		$deviceinfo = $deviceinfoModel
			->alias('d')
			->join('point p', 'd.point_id = p.id')
			->where('d.category', 4)
			->field('d.*, p.*')
			->select();

		// 建立 point_id-level-site_id 的映射
		$deviceMap = [];
		foreach ($deviceinfo as $value) {
			$deviceMap[$value['point_id'].'_'.$value['level'].'_'.$value['site_id']] = $value;
		}

		foreach ($info as $v) {
			$key = $v['point_id'].'_'.$v['typeid'].'_'.$v['site_id'];
			if (!isset($deviceMap[$key])) { continue; }
			$value = $deviceMap[$key];

			if ($v['value'] == "2") {
				$exists = $faultModel->where([
					'point_id' => $v['point_id'],
					'fault_state' => '未处理'
				])->find();
				if ($exists) continue;

				$data = [
					'device_id'  => $value['device_id'],
					'station_id' => $value['site_id'],
					'level'      => $value['level'],      // 用数字
					'describe'   => $value['name'],
					'point_id'   => $value['point_id'],
					'fault_state'=> '未处理',
					'end_time'   => '',
					'result'     => '',
					'add_time'   => $v['record_time'],
				];
				$faultModel->insert($data);
				$stationModel = new \app\admin\model\Station;
				$station = $stationModel->where(['id'=>$value['site_id']])->find();
				if($station['phone']){
					$this->sendSmsToSiteManager($station['phone']);
				}
				
			}
			if ($v['value'] == "1") {
				$faultModel->where([
					'device_id'=> $value['device_id'],
					'point_id' => $value['point_id'],
					'fault_state' => '未处理'
				])->update([
					'fault_state' => '已处理',
					'end_time' => date('Y-m-d H:i:s')
				]);
			}
		}
	}
	
	public function sendSmsToSiteManager($mobile){
		$ret = Smslib::notice($mobile, '光伏告警信息', 'notice');
	}

    public function getData()
    {
        $stationModel = new \app\admin\model\Station;
        $deviceinfoModel = new \app\admin\model\Deviceinfo;
        $deviceiModel = new \app\admin\model\Device;

        $stationId = input('station_id');
        $startDate = date('Y-m-d 00:00:00');
        $endDate = date('Y-m-d 23:59:59');
        $station = $stationModel->where(['id'=>$stationId])->find();

        $groupA = [];
        $groupB = [];
        $groupC = [];
        $groupD = [];
        $groupE = [];
        $groupF = [];
        $groupG = [];
        $groupH = [];
        $groupI = [];
        $groupJ = [];
        $deviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_type'=>'逆变器'])->order('id ASC')->select();
        foreach ($deviceList as $key => $value) {
            $rideviceinfo = $deviceinfoModel
                ->alias('d') 
                ->where(['d.name'=>'日发电量','d.device_id'=>$value['id']])
                ->join('point p', 'd.point_id = p.id')  
                ->where('d.point_id','>','0')
                ->find();
			if($rideviceinfo){
				$dataA = Db::name('iec_data')->where(['point_id'=>$rideviceinfo['point_id'],'typeid'=>$rideviceinfo['type'],'site_id'=>$rideviceinfo['site_id']])->order('record_time DESC')->find();

				$groupA[] = $dataA['value'];
			}else{
				$groupA[] = 0;
			}
			$gldeviceinfo = $deviceinfoModel
				->alias('d') 
				->where(['d.name'=>'总视在功率','d.device_id'=>$value['id']])
				->join('point p', 'd.point_id = p.id')  
				->where('d.point_id','>','0')
				->find();
			if($gldeviceinfo){
				$dataB = Db::name('iec_data')->where(['point_id'=>$gldeviceinfo['point_id'],'typeid'=>$gldeviceinfo['type'],'site_id'=>$gldeviceinfo['site_id']])->order('record_time DESC')->find();
				$groupB[] = $dataB['value'];	
			}else{
				$groupB[] = 0;
			}
        }
        $device_huanjing = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'环境监测'])->order('id DESC')->find();
        if($device_huanjing){
            $wheredata = ['环境温度','温度1（背板温度）','环境湿度','气压','风向','风速'];
            $hjdeviceinfo = $deviceinfoModel
                ->alias('d') 
                ->join('point p', 'd.point_id = p.id')  
                ->where(['d.device_id'=>$device_huanjing['id']])
                ->where('d.point_id','>','0')
                ->where('p.type','=','13')
                ->whereIn('name', $wheredata)
                ->order('d.id DESC')
                ->select();

            // 建立 name => deviceinfo 的映射
            $nameMap = [];
            foreach ($hjdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }

            // 按照 $wheredata 顺序取数据
            foreach ($wheredata as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataC = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
                    $groupC[] = isset($dataC['value']) ? $dataC['value'] : null;
                } else {
                    // 没查到补null
                    $groupC[] = null;
                }
            }
        }
        

        $ddeviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'2#集电线路'])->order('id DESC')->find();
        $wheredatad = ['Ua','Ub','Uc','Ia','Ib','Ic','P','Q','cos'];
        if($ddeviceList){
            $djdeviceinfo = $deviceinfoModel
                    ->alias('d') 
                    ->join('point p', 'd.point_id = p.id')  
                    ->where(['d.device_id'=>$ddeviceList['id']])
                    ->where('d.point_id','>','0')
					->where('p.type','=','13')
                    ->whereIn('name', $wheredatad)
                    ->order('d.id ASC')
                    ->select();
            // 创建name => deviceinfo的映射
            $nameMap = [];
            foreach ($djdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }
            // 按wheredatad顺序取数据
            foreach ($wheredatad as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataD = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
					if($name == 'Ua' || $name == 'Ub'|| $name == 'Uc'){
						$dataD['value']*=1.732;
						$dataD['value'] = round($dataD['value'], 2);
					}
                    $groupD[] = isset($dataD['value']) ? $dataD['value'] : null;
                } else {
                    $groupD[] = null;
                }
            }
        }

        $edeviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'1#集电线路'])->order('id DESC')->find();
			$ejdeviceinfo = $deviceinfoModel
                ->alias('d') 
                ->join('point p', 'd.point_id = p.id')  
                ->where(['d.device_id'=>$edeviceList['id']])
                ->where('d.point_id','>','0')
                ->where('p.type','=','13')
                ->whereIn('name', $wheredatad)
                ->order('d.id ASC')
                ->select();
            // 创建name => deviceinfo的映射
            $nameMap = [];
            foreach ($ejdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }
        if($ejdeviceinfo){
            // 按wheredatad顺序取数据
            foreach ($wheredatad as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataE = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
					if($name == 'Ua' || $name == 'Ub'|| $name == 'Uc'){
						$dataE['value']*=1.732;
						$dataE['value'] = round($dataE['value'], 2);
					}
                    $groupE[] = isset($dataE['value']) ? $dataE['value'] : null;
                } else {
                    $groupE[] = null;
                }
            }
        }

        $fdeviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'并网柜'])->order('id DESC')->find();
        
        if($fdeviceList){
			$fjdeviceinfo = $deviceinfoModel
                ->alias('d') 
                ->join('point p', 'd.point_id = p.id')  
                ->where(['d.device_id'=>$fdeviceList['id']])
                ->where('d.point_id','>','0')
                ->where('p.type','=','13')
                ->whereIn('name', $wheredatad)
                ->order('d.id ASC')
                ->select();
            // 创建name => deviceinfo的映射
            $nameMap = [];
            foreach ($fjdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }
            // 按wheredatad顺序取数据
            foreach ($wheredatad as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataF = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
					if($name == 'Ua' || $name == 'Ub'|| $name == 'Uc'){
						$dataF['value']*=1.732;
						$dataF['value'] = round($dataF['value'], 2);
					}
                    $groupF[] = isset($dataF['value']) ? $dataF['value'] : null;
                } else {
                    $groupF[] = null;
                }
            }
        }

        $gdeviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'并网接入柜'])->order('id DESC')->find();
        
        if($gdeviceList){
			$gjdeviceinfo = $deviceinfoModel
                ->alias('d') 
                ->join('point p', 'd.point_id = p.id')  
                ->where(['d.device_id'=>$gdeviceList['id']])
                ->where('d.point_id','>','0')
                ->where('p.type','=','13')
                ->whereIn('name', $wheredatad)
                ->order('d.id ASC')
                ->select();
            // 创建name => deviceinfo的映射
            $nameMap = [];
            foreach ($gjdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }
            // 按wheredatad顺序取数据
            foreach ($wheredatad as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataG = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
					if($name == 'Ua' || $name == 'Ub'|| $name == 'Uc'){
						$dataG['value']*=1.732;
						$dataG['value'] = round($dataG['value'], 2);
					}
                    $groupG[] = isset($dataG['value']) ? $dataG['value'] : null;
                } else {
                    $groupG[] = null;
                }
            }
        }

        $hdeviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'站用变仪表'])->order('id DESC')->find();
        
        if($hdeviceList){
			$hjdeviceinfo = $deviceinfoModel
                ->alias('d') 
                ->join('point p', 'd.point_id = p.id')  
                ->where(['d.device_id'=>$hdeviceList['id']])
                ->where('d.point_id','>','0')
                ->where('p.type','=','13')
                ->whereIn('name', $wheredatad)
                ->order('d.id ASC')
                ->select();
            // 创建name => deviceinfo的映射
            $nameMap = [];
            foreach ($hjdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }
            // 按wheredatad顺序取数据
            foreach ($wheredatad as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataH = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
					if($name == 'Ua' || $name == 'Ub'|| $name == 'Uc'){
						$dataH['value']*=1.732;
						$dataH['value'] = round($dataH['value'], 2);
					}
                    $groupH[] = isset($dataH['value']) ? $dataH['value'] : null;
                } else {
                    $groupH[] = null;
                }
            }
        }

        $ideviceList = $deviceiModel->where(['station_id'=>$station['id'],'device_name'=>'SVG柜'])->order('id DESC')->find();
        
        if($ideviceList){
			$ijdeviceinfo = $deviceinfoModel
                ->alias('d') 
                ->join('point p', 'd.point_id = p.id')  
                ->where(['d.device_id'=>$ideviceList['id']])
                ->where('d.point_id','>','0')
                ->where('p.type','=','13')
                ->whereIn('name', $wheredatad)
                ->order('d.id ASC')
                ->select();
            // 创建name => deviceinfo的映射
            $nameMap = [];
            foreach ($ijdeviceinfo as $value) {
                $nameMap[$value['name']] = $value;
            }
            // 按wheredatad顺序取数据
            foreach ($wheredatad as $name) {
                if (isset($nameMap[$name])) {
                    $value = $nameMap[$name];
                    $dataI = Db::name('iec_data')->where([
                        'point_id'=>$value['point_id'],
                        'typeid'=>$value['type'],
                        'site_id'=>$value['site_id']
                    ])->order('record_time DESC')->find();
					if($name == 'Ua' || $name == 'Ub'|| $name == 'Uc'){
						$dataI['value']*=1.732;
						$dataI['value'] = round($dataI['value'], 2);
					}
                    $groupI[] = isset($dataI['value']) ? $dataI['value'] : null;
                } else {
                    $groupI[] = null;
                }
            }
        }

        // 组合成最终数据
        $data = [
            'A' => $groupA,
            'B' => $groupB,
            'C' => $groupC,
            'D' => $groupD,
            'E' => $groupE,
            'F' => $groupF,
            'G' => $groupG,
            'H' => $groupH,
            'I' => $groupI,
        ];

        return json($data);
    }

}
