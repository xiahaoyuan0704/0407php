<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\admin\library\Auth;
use think\Db;

/**
 * 
 *
 * @icon fa fa-circle-o
 */
class Form extends Backend
{

    /**
     * Form模型对象
     * @var \app\admin\model\Form
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Form;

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
		
        $result = ['total' => $list->total(), 'rows' => $list->items()];
        return json($result);
    }

    /**
     * 添加
     *
     * @return string
     * @throws \think\Exception
     */
    public function add()
    {
        if (false === $this->request->isPost()) {
            $typeId = input('type_id');
            $typesModel = new \app\admin\model\Types;
            $types = $typesModel->where(['id'=>$typeId])->find();
            return $this->view->fetch($types['html']);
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
        $params = $this->preExcludeFields($params);

        if ($this->dataLimit && $this->dataLimitFieldAutoFill) {
            $params[$this->dataLimitField] = $this->auth->id;
        }
        $result = false;
        Db::startTrans();
        try {
            //是否采用模型验证
            if ($this->modelValidate) {
                $name = str_replace("\\model\\", "\\validate\\", get_class($this->model));
                $validate = is_bool($this->modelValidate) ? ($this->modelSceneValidate ? $name . '.add' : $name) : $this->modelValidate;
                $this->model->validateFailException()->validate($validate);
            }
            $result = $this->model->allowField(true)->save($params);
            Db::commit();
        } catch (ValidateException|PDOException|Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }
        if ($result === false) {
            $this->error(__('No rows were inserted'));
        }
        $this->success();
    }

    /**
     * 编辑
     *
     * @param $ids
     * @return string
     * @throws DbException
     * @throws \think\Exception
     */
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
            $typesModel = new \app\admin\model\Types;
            $types = $typesModel->where(['id'=>$row['type_id']])->find();
            $row['form_data'] = json_decode($row['form_data'],true);
			//dump($row['form_data']);exit;
            $this->view->assign('row', $row);
            return $this->view->fetch($types['html'].'_edit');
        }
        $params = $this->request->post('row/a');
        $data = $this->request->post('data/a');
        $params['form_data'] = json_encode($data,true);
        $params['station_id'] = $data['station_id'];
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



    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个基础方法、destroy/restore/recyclebin三个回收站方法
     * 因此在当前控制器中可不用编写增删改查的代码,除非需要自己控制这部分逻辑
     * 需要将application/admin/library/traits/Backend.php中对应的方法复制到当前控制器,然后进行修改
     */


}
