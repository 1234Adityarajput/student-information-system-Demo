<?php
require_once('../config.php');
Class Users extends DBConnection {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	public function save_users(){
		if(!isset($_POST['status']) && $this->settings->userdata('login_type') == 1){
			$_POST['status'] = 1;
		}
		extract($_POST);
		$oid = $id;
		$data = '';
		if(isset($oldpassword)){
			if(md5($oldpassword) != $this->settings->userdata('password')){
				return 4;
			}
		}
		$eusername = $this->conn->real_escape_string((string)$username);
		$eid = $this->conn->real_escape_string((string)($id ?? ''));
		$chk = $this->conn->query("SELECT * FROM `users` where username ='{$eusername}' ".($id>0? " and id!= '{$eid}' " : ""))->num_rows;
		if($chk > 0){
			return 3;
			exit;
		}
		$cols = array();
		$vals = array();
		$sets = array();
		foreach($_POST as $k => $v){
			if(in_array($k,array('firstname','middlename','lastname','username','type','status'))){
				$ev = $this->conn->real_escape_string((string)$v);
				$cols[] = "`{$k}`";
				$vals[] = "'{$ev}'";
				$sets[] = "`{$k}` = '{$ev}'";
			}
		}
		if(!empty($password)){
			$password = md5($password);
			$epw = $this->conn->real_escape_string($password);
			$cols[] = "`password`";
			$vals[] = "'{$epw}'";
			$sets[] = "`password` = '{$epw}'";
		}

		if(empty($id)){
			$qry = $this->conn->query("INSERT INTO `users` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")");
			if($qry){
				$id = $this->conn->insert_id;
				$this->settings->set_flashdata('success','User Details successfully saved.');
				$resp['status'] = 1;
			}else{
				$resp['status'] = 2;
			}

		}else{
			$sets[] = "`date_updated` = CURRENT_TIMESTAMP";
			$qry = $this->conn->query("UPDATE `users` SET " . implode(', ', $sets) . " WHERE id = '{$eid}'");
			if($qry){
				$this->settings->set_flashdata('success','User Details successfully updated.');
				if($id == $this->settings->userdata('id')){
					foreach($_POST as $k => $v){
						if($k != 'id'){
							$this->settings->set_userdata($k,$v);
						}
					}
					
				}
				$resp['status'] = 1;
			}else{
				$resp['status'] = 2;
			}
			
		}
		
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = 'uploads/avatar-'.$id.'.png';
			$dir_path =base_app. $fname;
			$upload = $_FILES['img']['tmp_name'];
			$type = mime_content_type($upload);
			$allowed = array('image/png','image/jpeg');
			if(!in_array($type,$allowed)){
				$resp['msg'].=" But Image failed to upload due to invalid file type.";
			}else{
				$new_height = 200; 
				$new_width = 200; 
		
				list($width, $height) = getimagesize($upload);
				$t_image = imagecreatetruecolor($new_width, $new_height);
				imagealphablending( $t_image, false );
				imagesavealpha( $t_image, true );
				$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
				imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
				if($gdImg){
						if(is_file($dir_path))
						unlink($dir_path);
						$uploaded_img = imagepng($t_image,$dir_path);
						imagedestroy($gdImg);
						imagedestroy($t_image);
				}else{
				$resp['msg'].=" But Image failed to upload due to unkown reason.";
				}
			}
			if(isset($uploaded_img)){
				$avatarVal = $this->conn->real_escape_string($fname . '?v=' . time());
				$eid_up = $this->conn->real_escape_string((string)$id);
				$this->conn->query("UPDATE users set `avatar` = '{$avatarVal}', `date_updated` = CURRENT_TIMESTAMP where id = '{$eid_up}' ");
				if($id == $this->settings->userdata('id')){
						$this->settings->set_userdata('avatar',$fname);
				}
			}
		}
		if(isset($resp['msg']))
		$this->settings->set_flashdata('success',$resp['msg']);
		return  $resp['status'];
	}
	public function delete_users(){
		extract($_POST);
		$avatar = $this->conn->query("SELECT avatar FROM users where id = '{$id}'")->fetch_array()['avatar'];
		$qry = $this->conn->query("DELETE FROM users where id = $id");
		if($qry){
			$avatar = explode("?",$avatar)[0];
			$this->settings->set_flashdata('success','User Details successfully deleted.');
			if(is_file(base_app.$avatar))
				unlink(base_app.$avatar);
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
		}
		return json_encode($resp);
	}
	public function save_employee(){
		if(!empty($_POST['password'])){
			$_POST['password'] = md5($_POST['password']);
		}else{
			unset($_POST['password']);
		}
		extract($_POST);
		$data = '';
		$ecode = $this->conn->real_escape_string((string)$code);
		$eid_emp = $this->conn->real_escape_string((string)($id ?? ''));
		$chk = $this->conn->query("SELECT * FROM `employee_list` where code ='{$ecode}' ".($id>0? " and id!= '{$eid_emp}' " : ""))->num_rows;
		if($chk > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = ' Employee Code already exists.';
		}else{
			$cols = array();
			$vals = array();
			$sets = array();
			foreach($_POST as $k => $v){
				if(!in_array($k,array('id'))){
					$col = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$k);
					if($col === '') continue;
					$ev = $this->conn->real_escape_string((string)$v);
					$cols[] = "`{$col}`";
					$vals[] = "'{$ev}'";
					$sets[] = "`{$col}` = '{$ev}'";
				}
			}
			if(empty($id)){
				$sql = "INSERT INTO `employee_list` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
			}else{
				$sql = "UPDATE `employee_list` SET " . implode(', ', $sets) . " where id = '{$eid_emp}' ";
			}
			$save = $this->conn->query($sql);
			if($save){
				$eid = empty($id) ? $this->conn->insert_id : $id;
				$resp['status'] = 'success';
				if(empty($id))
				$resp['msg'] = ' Employee successfully added';
				else
				$resp['msg'] = ' Employee details successfully saved';
				if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
					$fname = 'uploads/employee-'.$eid.'.png';
					$dir_path =base_app. $fname;
					$upload = $_FILES['img']['tmp_name'];
					$type = mime_content_type($upload);
					$allowed = array('image/png','image/jpeg');
					if(!in_array($type,$allowed)){
						$resp['msg'].=" But Image failed to upload due to invalid file type.";
					}else{
						$new_height = 200; 
						$new_width = 200; 
				
						list($width, $height) = getimagesize($upload);
						$t_image = imagecreatetruecolor($new_width, $new_height);
						imagealphablending( $t_image, false );
						imagesavealpha( $t_image, true );
						$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
						imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
						if($gdImg){
								if(is_file($dir_path))
								unlink($dir_path);
								$uploaded_img = imagepng($t_image,$dir_path);
								imagedestroy($gdImg);
								imagedestroy($t_image);
								if(isset($uploaded_img)){
									$avatarVal = $this->conn->real_escape_string($fname . '?v=' . time());
									$eeid = $this->conn->real_escape_string((string)$eid);
									$this->conn->query("UPDATE employee_list set `avatar` = '{$avatarVal}' where id = '{$eeid}' ");
									if($this->settings->userdata('login_type') == 2 && $id == $this->settings->userdata('id')){
											$this->settings->set_userdata('avatar',$fname);
									}
								}
						}else{
						$resp['msg'].=" But Image failed to upload due to unkown reason.";
						}
					}
				}
			}
		}
		
		if(isset($resp['msg']))
		$this->settings->set_flashdata('success',$resp['msg']);
		return  json_encode($resp);
	}
	public function delete_employee(){
		extract($_POST);
		$avatar = $this->conn->query("SELECT avatar FROM employee_list where id = '{$id}'")->fetch_array()['avatar'];
		$qry = $this->conn->query("DELETE FROM employee_list where id = $id");
		if($qry){
			$avatar = explode("?",$avatar)[0];
			$this->settings->set_flashdata('success','User Details successfully deleted.');
			if(is_file(base_app.$avatar))
				unlink(base_app.$avatar);
			$resp['status'] = 'success';
		}else{
			$resp['status'] = 'failed';
		}
		return json_encode($resp);
	}
	
}

$users = new users();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
switch ($action) {
	case 'save':
		echo $users->save_users();
	break;
	case 'delete':
		echo $users->delete_users();
	break;
	case 'save_employee':
		echo $users->save_employee();
	break;
	case 'delete_employee':
		echo $users->delete_employee();
	break;
	default:
		// echo $sysset->index();
		break;
}