<?php

require_once(__DIR__."/dataconnection.php");

// Call again inside the resource's save lock: viewing a form never reserves an ID.
function easyorder_admin_next_id($connect,$resource)
{
	$resources = array("product"=>"P","category"=>"C","staff"=>"S","reward"=>"R");
	if(!isset($resources[$resource])) throw new InvalidArgumentException("Unsupported record type.");
	$column = $resource."_id";
	$prefix = $resources[$resource];
	$result = mysqli_query($connect,"SELECT ".$column." FROM ".$resource);
	if(!$result) throw new RuntimeException("The next record ID could not be loaded. Please try again.");
	$maximum = 0;
	while($row = mysqli_fetch_assoc($result))
	{
		if(preg_match("/^".$prefix."([0-9]+)$/iD",(string)$row[$column],$match)===1)
			$maximum = max($maximum,(int)$match[1]);
	}
	mysqli_free_result($result);
	if($maximum>=9999) throw new RuntimeException("No more ".$resource." IDs are available.");
	return $prefix.str_pad((string)($maximum+1),3,"0",STR_PAD_LEFT);
}

// Roles are read from staff on every request; session display values never grant access.
function easyorder_admin_valid_role($role)
{
	return is_string($role) && in_array($role,array("Super Admin","Admin"),true);
}

function easyorder_admin_forget_identity()
{
	unset($_SESSION["admin_id"],$_SESSION["admin_name"],$_SESSION["admin_role"]);
	unset($GLOBALS["easyorder_admin_identity"]);
}

function easyorder_admin_deny($status=403,$message="You do not have permission to access this resource.")
{
	http_response_code($status);
	header("Content-Type: text/plain; charset=UTF-8");
	header("Cache-Control: no-store");
	header("X-Content-Type-Options: nosniff");
	echo $message;
	exit();
}

function easyorder_admin_require_login($refresh=false)
{
	global $connect;
	if(!$refresh && isset($GLOBALS["easyorder_admin_identity"])) return $GLOBALS["easyorder_admin_identity"];
	$id = $_SESSION["admin_id"] ?? null;
	if(!is_string($id) || $id==="")
	{
		easyorder_admin_forget_identity();
		header("Location: admin_login.php",true,303);
		exit();
	}
	try
	{
		$stmt = mysqli_prepare($connect,"SELECT staff_id,staff_name,staff_role,staff_isDelete FROM staff WHERE staff_id=? LIMIT 1");
		if(!$stmt) throw new RuntimeException("Identity query unavailable.");
		mysqli_stmt_bind_param($stmt,"s",$id);
		if(!mysqli_stmt_execute($stmt)) throw new RuntimeException("Identity query failed.");
		$result = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_assoc($result) ?: null;
		mysqli_stmt_close($stmt);
	}
	catch(Throwable $error)
	{
		unset($GLOBALS["easyorder_admin_identity"]);
		error_log("EasyOrder administrator identity check unavailable.");
		easyorder_admin_deny(503,"Administrator access is temporarily unavailable. Please try again.");
	}
	if(!$row || (int)$row["staff_isDelete"]!==0)
	{
		easyorder_admin_forget_identity();
		header("Location: admin_login.php",true,303);
		exit();
	}
	if(!easyorder_admin_valid_role($row["staff_role"]))
	{
		error_log("EasyOrder rejected unsupported staff role for staff_id=".preg_replace('/[^A-Za-z0-9_-]/','',(string)$row["staff_id"]));
		easyorder_admin_forget_identity();
		easyorder_admin_deny();
	}
	$_SESSION["admin_id"] = (string)$row["staff_id"];
	$_SESSION["admin_name"] = (string)$row["staff_name"];
	$_SESSION["admin_role"] = (string)$row["staff_role"];
	$GLOBALS["easyorder_admin_identity"] = $row;
	header("Cache-Control: no-store");
	return $row;
}

function easyorder_admin_can($permission)
{
	$identity = $GLOBALS["easyorder_admin_identity"] ?? null;
	if(!$identity || !easyorder_admin_valid_role($identity["staff_role"] ?? null)) return false;
	$shared = array("dashboard","orders","customers","profile","password","export.orders","export.customers");
	$restricted = array("products","categories","rewards","staff","reports","export.products","export.categories","export.staff");
	return in_array($permission,$shared,true) || ($identity["staff_role"]==="Super Admin" && in_array($permission,$restricted,true));
}

function easyorder_admin_require_permission($permission)
{
	easyorder_admin_require_login();
	if(!easyorder_admin_can($permission)) easyorder_admin_deny();
}

function easyorder_admin_require_super_admin()
{
	easyorder_admin_require_permission("staff");
}

// Creation, status changes, editing and permanent removal share this lock.
// The lock also serializes inserts when all three Admin places were vacant.
function easyorder_admin_staff_transaction($connect,$operation)
{
	$lock = mysqli_query($connect,"SELECT GET_LOCK('easyorder.staff.roles.v3',10) AS acquired");
	$locked = $lock ? mysqli_fetch_assoc($lock) : null;
	if((int)($locked["acquired"] ?? 0)!==1) throw new RuntimeException("Staff accounts are busy. Please try again.");
	$transaction = false;
	try
	{
		if(!mysqli_begin_transaction($connect)) throw new RuntimeException("Staff accounts could not be locked.");
		$transaction = true;
		$result = mysqli_query($connect,"SELECT staff_id,staff_role,staff_isDelete FROM staff ORDER BY staff_id FOR UPDATE");
		if(!$result) throw new RuntimeException("Staff accounts could not be checked.");
		$context = array("rows"=>array(),"active_super_admins"=>0,"active_admins"=>0);
		while($row = mysqli_fetch_assoc($result))
		{
			if(!easyorder_admin_valid_role($row["staff_role"])) throw new RuntimeException("Staff role migration must be completed first.");
			$context["rows"][(string)$row["staff_id"]] = $row;
			if((int)$row["staff_isDelete"]===0)
			{
				if($row["staff_role"]==="Super Admin") $context["active_super_admins"]++;
				else $context["active_admins"]++;
			}
		}
		$actor = $context["rows"][(string)($_SESSION["admin_id"] ?? "")] ?? null;
		if(!$actor || (int)$actor["staff_isDelete"]!==0 || $actor["staff_role"]!=="Super Admin") throw new RuntimeException("Only a current Super Admin can change staff accounts.");
		if($context["active_super_admins"]!==1 || $context["active_admins"]>3) throw new RuntimeException("Staff account limits need to be reviewed before making changes.");
		$value = $operation($context);
		if(!mysqli_commit($connect)) throw new RuntimeException("The staff change could not be saved.");
		$transaction = false;
		return $value;
	}
	catch(Throwable $error)
	{
		if($transaction) mysqli_rollback($connect);
		throw $error;
	}
	finally
	{
		mysqli_query($connect,"SELECT RELEASE_LOCK('easyorder.staff.roles.v3')");
	}
}

// Keep account mutations bound to a locked record and fail closed on SQL errors.
function easyorder_admin_account_query($connect,$sql,$types="",$values=array())
{
	$stmt = mysqli_prepare($connect,$sql);
	if(!$stmt) throw new RuntimeException("The account operation could not be prepared.");
	try
	{
		if($types!=="") mysqli_stmt_bind_param($stmt,$types,...$values);
		if(!mysqli_stmt_execute($stmt)) throw new RuntimeException("The account operation could not be completed.");
		$result = mysqli_stmt_get_result($stmt);
		$rows = array();
		if($result) while($row = mysqli_fetch_assoc($result)) $rows[] = $row;
		return array("rows"=>$rows,"affected"=>mysqli_stmt_affected_rows($stmt));
	}
	finally { mysqli_stmt_close($stmt); }
}

function easyorder_admin_customer_transaction($connect,$customer_id,$operation)
{
	if(!mysqli_begin_transaction($connect)) throw new RuntimeException("The customer could not be locked.");
	try
	{
		$result = easyorder_admin_account_query($connect,"SELECT * FROM customer WHERE customer_id=? FOR UPDATE","i",array($customer_id));
		if(!$result["rows"]) throw new RuntimeException("The selected customer is unavailable.");
		$value = $operation($result["rows"][0]);
		if(!mysqli_commit($connect)) throw new RuntimeException("The customer change could not be saved.");
		return $value;
	}
	catch(Throwable $error) { mysqli_rollback($connect); throw $error; }
}

// A permanent Remove never cascades through business/history data. Call only
// inside the customer transaction or the existing serialized staff transaction.
function easyorder_admin_assert_account_removable($connect,$resource,$id)
{
	if(!in_array($resource,array("customer","staff"),true)) throw new RuntimeException("Invalid account type.");
	$key = $resource."_id";
	$record = easyorder_admin_account_query($connect,"SELECT * FROM `".$resource."` WHERE `".$key."`=? FOR UPDATE","s",array((string)$id));
	if(!$record["rows"]) throw new RuntimeException("The selected account is unavailable.");
	$record = $record["rows"][0];
	$refusal = "This account has related records or a remaining balance. Use Inactive instead of Remove.";
	if($resource==="customer")
	{
		if((int)$record["customer_points"]!==0) throw new RuntimeException($refusal);
		require_once(__DIR__."/order_workflow.php");
		if(easyorder_card_draft_customer_has_pending($connect,$id)) throw new RuntimeException($refusal);
		$references = array(
			array("orders","order_customer",$id),
			array("wallets","wallet_customer",$id),
			array("redemption","redeem_customer",$id),
			array("cart","cart_customer",$id),
			array("password_reset","customer_id",$id),
			array("contact_msg","msg_email",$record["customer_email"])
		);
		foreach($references as $reference)
		{
			$found = easyorder_admin_account_query($connect,"SELECT 1 AS found FROM `".$reference[0]."` WHERE `".$reference[1]."`=? LIMIT 1","s",array((string)$reference[2]));
			if($found["rows"]) throw new RuntimeException($refusal);
		}
	}
	// Also catch every declared reference, including audit tables or references
	// by an email/alternate key; do not assume an ON DELETE CASCADE is harmless.
	$foreign = easyorder_admin_account_query($connect,
		"SELECT TABLE_SCHEMA,TABLE_NAME,COLUMN_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME=? AND REFERENCED_COLUMN_NAME IS NOT NULL",
		"s",array($resource));
	foreach($foreign["rows"] as $reference)
	{
		foreach(array("TABLE_SCHEMA","TABLE_NAME","COLUMN_NAME","REFERENCED_COLUMN_NAME") as $part)
			if(!preg_match('/^[A-Za-z0-9_]+$/',(string)$reference[$part])) throw new RuntimeException("Account references could not be verified. Use Inactive instead.");
		$column = $reference["REFERENCED_COLUMN_NAME"];
		if(!array_key_exists($column,$record)) throw new RuntimeException("Account references could not be verified. Use Inactive instead.");
		$found = easyorder_admin_account_query($connect,
			"SELECT 1 AS found FROM `".$reference["TABLE_SCHEMA"]."`.`".$reference["TABLE_NAME"]."` WHERE `".$reference["COLUMN_NAME"]."`=? LIMIT 1",
			"s",array($record[$column]));
		if($found["rows"]) throw new RuntimeException($refusal);
	}
}
