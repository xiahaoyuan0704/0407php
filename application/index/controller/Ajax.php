<?php

namespace app\index\controller;

use app\common\controller\Frontend;
use think\Lang;
use think\Response;
use think\Db;

/**
 * Ajax异步请求接口
 * @internal
 */
class Ajax extends Frontend
{

    protected $noNeedLogin = ['lang', 'upload'];
    protected $noNeedRight = ['*'];
    protected $layout = '';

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
        $this->loadlang($controllername);
        //强制输出JSON Object
        return jsonp(Lang::get(), 200, $header, ['json_encode_param' => JSON_FORCE_OBJECT | JSON_UNESCAPED_UNICODE]);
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

    /**
     * 上传文件
     */
    public function upload()
    {
        return action('api/common/upload');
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
	
	public function video_list()
	{
		$stationModel = new \app\admin\model\Station;
		$stationList = $this->getStationListByIdentity();
		$where = [];
		if ($stationList) {
			$where['id'] = ['in', $stationList];
		}
		$stations = $stationModel->where($where)->select();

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

}
