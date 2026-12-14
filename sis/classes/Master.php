<?php
require_once('../config.php');
Class Master extends DBConnection {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	function capture_err(){
		if(!$this->conn->error)
			return false;
		else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
			return json_encode($resp);
			exit;
		}
	}
	private function build_insert_sql($table, $fields, $exclude = array('id')){
		$cols = array();
		$vals = array();
		foreach($fields as $k => $v){
			if(!in_array($k, $exclude)){
				$col = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$k);
				if($col === '') continue;
				$escaped = $this->conn->real_escape_string((string)$v);
				$cols[] = "`{$col}`";
				$vals[] = "'{$escaped}'";
			}
		}
		return "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
	}
	private function build_update_sql($table, $fields, $id, $exclude = array('id')){
		$sets = array();
		foreach($fields as $k => $v){
			if(!in_array($k, $exclude)){
				$col = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$k);
				if($col === '') continue;
				$escaped = $this->conn->real_escape_string((string)$v);
				$sets[] = "`{$col}`='{$escaped}'";
			}
		}
		$sets[] = "`date_updated`=CURRENT_TIMESTAMP";
		$eid = $this->conn->real_escape_string((string)$id);
		return "UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE id = '{$eid}'";
	}
	function save_department(){
		extract($_POST);
		if(empty($id)){
			$sql = $this->build_insert_sql('department_list', $_POST);
		}else{
			$sql = $this->build_update_sql('department_list', $_POST, $id);
		}
		$ename = $this->conn->real_escape_string((string)$name);
		$eid = $this->conn->real_escape_string((string)($id ?? ''));
		$check = $this->conn->query("SELECT * FROM `department_list` where `name` = '{$ename}' ".(is_numeric($id) && $id > 0 ? " and id != '{$eid}'" : "")." ")->num_rows;
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Department Name already exists.';
			
		}else{
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Department has successfully added.";
				else
					$resp['msg'] = "Department details has been updated successfully.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_department(){
		extract($_POST);
		$eid = $this->conn->real_escape_string((string)$id);
		$del = $this->conn->query("UPDATE `department_list` set delete_flag = 1, date_updated = CURRENT_TIMESTAMP where id = '{$eid}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Department has been deleted successfully.");
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function save_course(){
		extract($_POST);
		if(empty($id)){
			$sql = $this->build_insert_sql('course_list', $_POST);
		}else{
			$sql = $this->build_update_sql('course_list', $_POST, $id);
		}
		$ename = $this->conn->real_escape_string((string)$name);
		$edept = $this->conn->real_escape_string((string)$department_id);
		$eid = $this->conn->real_escape_string((string)($id ?? ''));
		$check = $this->conn->query("SELECT * FROM `course_list` where `name` = '{$ename}' and `department_id` = '{$edept}' ".(is_numeric($id) && $id > 0 ? " and id != '{$eid}'" : "")." ")->num_rows;
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = ' Course Name already exists on the selected Department.';
			
		}else{
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = " Course has successfully added.";
				else
					$resp['msg'] = " Course details has been updated successfully.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_course(){
		extract($_POST);
		$eid = $this->conn->real_escape_string((string)$id);
		$del = $this->conn->query("UPDATE `course_list` set delete_flag = 1, date_updated = CURRENT_TIMESTAMP where id = '{$eid}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Course has been deleted successfully.");
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function save_student(){
		extract($_POST);
		if(empty($id)){
			$sql = $this->build_insert_sql('student_list', $_POST);
		}else{
			$sql = $this->build_update_sql('student_list', $_POST, $id);
		}
		$eroll = $this->conn->real_escape_string((string)$roll);
		$eid = $this->conn->real_escape_string((string)($id ?? ''));
		$check = $this->conn->query("SELECT * FROM `student_list` where roll = '{$eroll}' ".(!empty($id) ? " and id != '{$eid}' " : "")." ")->num_rows;
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occured.";
		}else{
			$save = $this->conn->query($sql);
			if($save){
				$sid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['sid'] = $sid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg']= " Student Information successfully saved.";
				else
					$resp['msg']= " Student Information successfully updated.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_student(){
		extract($_POST);
		$eid = $this->conn->real_escape_string((string)$id);
		$this->conn->query("DELETE FROM `academic_history` where student_id = '{$eid}'");
		$del = $this->conn->query("DELETE FROM `student_list` where id = '{$eid}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Student has been deleted successfully.");
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function save_academic(){
		extract($_POST);
		if(empty($id)){
			$sql = $this->build_insert_sql('academic_history', $_POST);
		}else{
			$sql = $this->build_update_sql('academic_history', $_POST, $id);
		}
		$save = $this->conn->query($sql);
		if($save){
			$resp['status'] = 'success';
			if(empty($id))
				$resp['msg'] = " Academic has successfully added.";
			else
				$resp['msg'] = " Academic details has been updated successfully.";
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occured.";
			$resp['err'] = $this->conn->error."[{$sql}]";
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_academic(){
		extract($_POST);
		$eid = $this->conn->real_escape_string((string)$id);
		$get = $this->conn->query("SELECT * FROM `academic_history` where id = '{$eid}'");
		if($get && $get->num_rows > 0){
			$res = $get->fetch_array();
		}
		$del = $this->conn->query("DELETE FROM `academic_history` where id = '{$eid}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Academic has been deleted successfully.");
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function update_student_status(){
		extract($_POST);
		$estatus = $this->conn->real_escape_string((string)$status);
		$eid = $this->conn->real_escape_string((string)$id);
		$update = $this->conn->query("UPDATE `student_list` set status = '{$estatus}', date_updated = CURRENT_TIMESTAMP where id = '{$eid}'");
		if($update){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Student's Status has been updated successfully.");
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$sysset = new SystemSettings();
switch ($action) {
	case 'save_department':
		echo $Master->save_department();
	break;
	case 'delete_department':
		echo $Master->delete_department();
	break;
	case 'save_course':
		echo $Master->save_course();
	break;
	case 'delete_course':
		echo $Master->delete_course();
	break;
	case 'save_student':
		echo $Master->save_student();
	break;
	case 'delete_student':
		echo $Master->delete_student();
	break;
	case 'save_academic':
		echo $Master->save_academic();
	break;
	case 'delete_academic':
		echo $Master->delete_academic();
	break;
	case 'update_student_status':
		echo $Master->update_student_status();
	break;
	default:
		// echo $sysset->index();
		break;
}
