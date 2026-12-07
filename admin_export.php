<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
require_once(__DIR__."/order_workflow.php");
$admin_identity = easyorder_admin_require_login(true);
require_once("order_pricing_helpers.php");

// Reuse the checkout rate so exported SST never drifts from saved order pricing.
$sst_rate_sql = number_format(EASYORDER_SST_RATE,4,".","");

// Return a plain error response instead of a partial or misleading output file.
function admin_export_fail($status,$message)
{
	http_response_code($status);
	header("Content-Type: text/plain; charset=UTF-8");
	header("X-Content-Type-Options: nosniff");
	echo $message;
	exit();
}

// Prevent spreadsheet software from interpreting exported text as a formula.
function admin_export_cell($value)
{
	$text = (string)$value;
	if(preg_match("/^[\x00-\x20]*[=+\-@]/",$text)===1)
	{
		return "'".$text;
	}
	return $text;
}

// Stream a UTF-8 CSV attachment after all rows have been loaded successfully.
function admin_export_download($filename,$headers,$rows)
{
	header("Content-Type: text/csv; charset=UTF-8");
	header('Content-Disposition: attachment; filename="'.$filename.'"');
	header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
	header("Pragma: no-cache");
	header("X-Content-Type-Options: nosniff");

	$output = fopen("php://output","w");
	if($output===false)
	{
		admin_export_fail(500,"The CSV file could not be created.");
	}

	echo "\xEF\xBB\xBF";
	fputcsv($output,$headers);
	foreach($rows as $row)
	{
		fputcsv($output,array_map("admin_export_cell",$row));
	}
	fclose($output);
	exit();
}

if(!$connect)
{
	admin_export_fail(503,"The database is temporarily unavailable.");
}
mysqli_set_charset($connect,"utf8mb4");

$dataset = strtolower(trim((string)($_GET["type"] ?? "")));
if(!in_array($dataset,array("customers","products","categories","orders","staff"),true))
{
	admin_export_fail(400,"Select a supported export type.");
}
easyorder_admin_require_permission("export.".$dataset);
$format = strtolower(trim((string)($_GET["format"] ?? "csv")));
if(!in_array($format,array("csv","pdf"),true))
{
	admin_export_fail(400,"Select a supported export format.");
}
$headers = array();
$rows = array();
$filename = "";
$pdf_title = "";
$pdf_subtitle = "";
$pdf_weights = array();
$pdf_row_limit = 5000;
$pdf_limit_sql = $format==="pdf" ? " LIMIT ".($pdf_row_limit+1) : "";

if($dataset==="customers")
{
	$customer_states = array("Johor","Kedah","Kelantan","Melaka","Negeri Sembilan","Pahang","Perak","Perlis","Pulau Pinang","Sabah","Sarawak","Selangor","Terengganu","Kuala Lumpur","Labuan","Putrajaya");
	$search = trim((string)($_GET["search"] ?? ""));
	$state_filter = trim((string)($_GET["state"] ?? ""));
	$status_filter = trim((string)($_GET["status"] ?? ""));
	if(!in_array($status_filter,array("","Active","Inactive"),true)) $status_filter = "";
	if($state_filter!=="" && !in_array($state_filter,$customer_states,true))
	{
		$state_filter = "";
	}
	$like_search = "%".$search."%";

	// Match the Customer page search and state filter without exporting passwords.
	$stmt = mysqli_prepare($connect,
		"SELECT customer_id,customer_name,customer_email,customer_phone,customer_state,customer_joindate,customer_isDelete
		 FROM customer
		 WHERE (?='' OR CAST(customer_id AS CHAR) LIKE ? OR customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?)
		 AND (?='' OR customer_state=?)
		 AND (?='' OR customer_isDelete=CASE WHEN ?='Active' THEN 0 ELSE 1 END)
		 ORDER BY customer_id DESC".$pdf_limit_sql);
	if(!$stmt)
	{
		admin_export_fail(500,"The customer export could not be prepared.");
	}
	mysqli_stmt_bind_param($stmt,"sssssssss",$search,$like_search,$like_search,$like_search,$like_search,$state_filter,$state_filter,$status_filter,$status_filter);
	if(!mysqli_stmt_execute($stmt))
	{
		mysqli_stmt_close($stmt);
		admin_export_fail(500,"The customer export could not be loaded.");
	}
	$result = mysqli_stmt_get_result($stmt);
	while($row = mysqli_fetch_assoc($result))
	{
		$rows[] = array($row["customer_id"],$row["customer_name"],$row["customer_email"],$row["customer_phone"],$row["customer_state"],$row["customer_joindate"],(int)$row["customer_isDelete"]===0 ? "Active" : "Inactive");
	}
	if($format==="pdf" && count($rows)>$pdf_row_limit)
	{
		admin_export_fail(413,"Refine the Customer filters before downloading a PDF.");
	}
	mysqli_stmt_close($stmt);
	$headers = array("Customer ID","Name","Email","Phone","State","Join Date","Status");
	$filename = "easyorder-customers-".date("Ymd-His").".csv";
	$pdf_title = "Customer List";
	$pdf_subtitle = "Filters: Search ".($search!=="" ? $search : "All")." | State ".($state_filter!=="" ? $state_filter : "All states")." | Status ".($status_filter!=="" ? $status_filter : "All");
	$pdf_weights = array(0.8,1.4,1.8,1.2,1.1,1.0,0.8);
}
else if($dataset==="products")
{
	$search = trim((string)($_GET["search"] ?? ""));
	$category_filter = trim((string)($_GET["category"] ?? ""));
	$status_filter = trim((string)($_GET["status"] ?? ""));
	$stock_filter = trim((string)($_GET["stock"] ?? ""));
	if(!in_array($status_filter,array("","Active","Inactive","Out of Stock"),true))
	{
		$status_filter = "";
	}
	if(!in_array($stock_filter,array("","in_stock","out_of_stock"),true))
	{
		$stock_filter = "";
	}

	$like_search = "%".$search."%";
	$stmt = mysqli_prepare($connect,
		"SELECT product_id,product_name,product_desc,product_image,product_category,product_price,product_stock,product_status
		 FROM product
		 WHERE (?='' OR product_id LIKE ? OR product_name LIKE ? OR product_desc LIKE ?)
		 AND (?='' OR product_category=?)
		 AND (?='' OR product_status=?)
		 AND (?='' OR (?='in_stock' AND product_stock>0) OR (?='out_of_stock' AND product_stock<=0))
		 ORDER BY display_order,product_id".$pdf_limit_sql);
	if(!$stmt)
	{
		admin_export_fail(500,"The product export could not be prepared.");
	}
	mysqli_stmt_bind_param($stmt,"sssssssssss",$search,$like_search,$like_search,$like_search,$category_filter,$category_filter,$status_filter,$status_filter,$stock_filter,$stock_filter,$stock_filter);
	if(!mysqli_stmt_execute($stmt))
	{
		mysqli_stmt_close($stmt);
		admin_export_fail(500,"The product export could not be loaded.");
	}
	$result = mysqli_stmt_get_result($stmt);
	$catalog_rows = mysqli_fetch_all($result,MYSQLI_ASSOC);
	foreach($catalog_rows as $row)
	{
		$rows[] = array($row["product_id"],$row["product_name"],$row["product_desc"],$row["product_category"],number_format((float)$row["product_price"],2,".",""),$row["product_stock"],$row["product_status"],$row["product_image"]);
	}
	if($format==="pdf" && count($rows)>$pdf_row_limit)
	{
		admin_export_fail(413,"Refine the Product filters before downloading a PDF.");
	}
	mysqli_stmt_close($stmt);
	$headers = array("Product ID","Name","Description","Category","Price (RM)","Stock","Status","Image Path");
	$filename = "easyorder-products-".date("Ymd-His").".csv";
	$pdf_title = "Product List";
	$pdf_subtitle = "Filters: Search ".($search!=="" ? $search : "All")." | Category ".($category_filter!=="" ? $category_filter : "All")." | Status ".($status_filter!=="" ? $status_filter : "All")." | Stock ".($stock_filter!=="" ? str_replace("_"," ",$stock_filter) : "All");
	$pdf_weights = array(0.8,1.4,2.4,1.1,0.9,0.7,1.0);
}
else if($dataset==="categories")
{
	$search = trim((string)($_GET["search"] ?? ""));
	$status_filter = trim((string)($_GET["status"] ?? ""));
	if(!in_array($status_filter,array("","Active","Inactive"),true)) $status_filter = "";
	$like_search = "%".$search."%";

	// Match the Category page, including categories with no linked products.
	$stmt = mysqli_prepare($connect,
		"SELECT c.category_id,c.category_name,c.category_status,COUNT(p.product_id) AS product_count
		 FROM category c
		 LEFT JOIN product p ON p.product_category=c.category_name
		 WHERE (?='' OR c.category_id LIKE ? OR c.category_name LIKE ?)
		 AND (?='' OR c.category_status=?)
		 GROUP BY c.category_id,c.category_name,c.category_status,c.display_order
		 ORDER BY c.display_order,c.category_id".$pdf_limit_sql);
	if(!$stmt) admin_export_fail(500,"The category export could not be prepared.");
	mysqli_stmt_bind_param($stmt,"sssss",$search,$like_search,$like_search,$status_filter,$status_filter);
	if(!mysqli_stmt_execute($stmt))
	{
		mysqli_stmt_close($stmt);
		admin_export_fail(500,"The category export could not be loaded.");
	}
	$result = mysqli_stmt_get_result($stmt);
	$catalog_rows = mysqli_fetch_all($result,MYSQLI_ASSOC);
	foreach($catalog_rows as $row)
	{
		$rows[] = array($row["category_id"],$row["category_name"],(int)$row["product_count"],$row["category_status"]);
	}
	mysqli_stmt_close($stmt);
	if($format==="pdf" && count($rows)>$pdf_row_limit)
	{
		admin_export_fail(413,"Refine the Category filters before downloading a PDF.");
	}
	$headers = array("Category ID","Name","Products","Status");
	$filename = "easyorder-categories-".date("Ymd-His").".csv";
	$pdf_title = "Category List";
	$pdf_subtitle = "Filters: Search ".($search!=="" ? $search : "All")." | Status ".($status_filter!=="" ? $status_filter : "All");
	$pdf_weights = array(0.9,2.3,0.8,1.0);
}
else if($dataset==="orders")
{
	$payment_options = easyorder_payment_statuses();
	$status_options = easyorder_order_statuses();
	$delivery_options = array("Yes","No");
	$search = trim((string)($_GET["search"] ?? ""));
	$payment_filter = (string)($_GET["payment_status"] ?? "");
	$status_filter = (string)($_GET["order_status"] ?? "");
	$delivery_filter = (string)($_GET["delivery"] ?? "");
	$payment_filter = in_array($payment_filter,$payment_options,true) ? $payment_filter : "";
	$status_filter = in_array($status_filter,$status_options,true) ? $status_filter : "";
	$delivery_filter = in_array($delivery_filter,$delivery_options,true) ? $delivery_filter : "";
	$search_like = "%".$search."%";

	// Export the same active order rows and effective payment status as the list page.
	$stmt = mysqli_prepare($connect,
		"SELECT o.order_id,m.customer_name,m.customer_email,o.order_date,o.order_delivery,o.payment_method,
		        (SELECT ROUND(COALESCE(SUM(oi.item_subtotal),0)*".$sst_rate_sql.",2) FROM order_items oi WHERE oi.item_order=o.order_id) AS order_sst,
		        o.order_total,
		        COALESCE(p.payment_status,o.payment_status) AS display_payment_status,o.order_status
		 FROM orders o
		 INNER JOIN customer m ON m.customer_id=o.order_customer
		 LEFT JOIN payments p ON p.payment_order=o.order_id
		 WHERE o.order_isDelete=0
		 AND (?='' OR CAST(o.order_id AS CHAR) LIKE ? OR m.customer_name LIKE ? OR m.customer_email LIKE ?)
		 AND (?='' OR LOWER(COALESCE(p.payment_status,o.payment_status))=LOWER(?))
		 AND (?='' OR LOWER(o.order_status)=LOWER(?))
		 AND (?='' OR o.order_delivery=?)
		 ORDER BY o.order_date DESC,o.order_id DESC".$pdf_limit_sql);
	if(!$stmt)
	{
		admin_export_fail(500,"The order export could not be prepared.");
	}
	mysqli_stmt_bind_param($stmt,"ssssssssss",$search,$search_like,$search_like,$search_like,$payment_filter,$payment_filter,$status_filter,$status_filter,$delivery_filter,$delivery_filter);
	if(!mysqli_stmt_execute($stmt))
	{
		mysqli_stmt_close($stmt);
		admin_export_fail(500,"The order export could not be loaded.");
	}
	$result = mysqli_stmt_get_result($stmt);
	while($row = mysqli_fetch_assoc($result))
	{
		$rows[] = array($row["order_id"],$row["customer_name"],$row["customer_email"],$row["order_date"],$row["order_delivery"]==="Yes" ? "Delivery" : "Pickup",$row["payment_method"],number_format((float)$row["order_sst"],2,".",""),number_format((float)$row["order_total"],2,".",""),$row["display_payment_status"],$row["order_status"]);
	}
	if($format==="pdf" && count($rows)>$pdf_row_limit)
	{
		admin_export_fail(413,"Refine the Order filters before downloading a PDF.");
	}
	mysqli_stmt_close($stmt);
	$headers = array("Order ID","Customer","Customer Email","Order Date & Time","Fulfilment","Payment Method","SST 6% (RM)","Final Total (RM)","Payment Status","Order Status");
	$filename = "easyorder-orders-".date("Ymd-His").".csv";
	$pdf_title = "Order List";
	$pdf_subtitle = "Filters: Search ".($search!=="" ? $search : "All")." | Payment ".($payment_filter!=="" ? $payment_filter : "All")." | Order ".($status_filter!=="" ? $status_filter : "All")." | Fulfilment ".($delivery_filter==="Yes" ? "Delivery" : ($delivery_filter==="No" ? "Pickup" : "All"));
	$pdf_weights = array(0.6,1.2,1.7,1.3,0.8,1.1,0.8,0.9,1.0,1.0);
}
else
{
	$staff_roles = array("Super Admin","Admin");

	$search = trim((string)($_GET["search"] ?? ""));
	$role_filter = trim((string)($_GET["role"] ?? ""));
	$status_filter = trim((string)($_GET["status"] ?? ""));
	if(!in_array($status_filter,array("","Active","Inactive"),true)) $status_filter = "";
	if($role_filter!=="" && !in_array($role_filter,$staff_roles,true))
	{
		$role_filter = "";
	}
	$like_search = "%".$search."%";

	// Password fields are intentionally excluded from the administrator export.
	$stmt = mysqli_prepare($connect,
		"SELECT staff_id,staff_name,staff_role,staff_email,staff_phone,staff_isDelete
		 FROM staff
		 WHERE (?='' OR staff_id LIKE ? OR staff_name LIKE ? OR staff_role LIKE ? OR staff_email LIKE ? OR staff_phone LIKE ?)
		 AND (?='' OR staff_role=?)
		 AND (?='' OR staff_isDelete=CASE WHEN ?='Active' THEN 0 ELSE 1 END)
		 ORDER BY staff_name".$pdf_limit_sql);
	if(!$stmt)
	{
		admin_export_fail(500,"The staff export could not be prepared.");
	}
	mysqli_stmt_bind_param($stmt,"ssssssssss",$search,$like_search,$like_search,$like_search,$like_search,$like_search,$role_filter,$role_filter,$status_filter,$status_filter);
	if(!mysqli_stmt_execute($stmt))
	{
		mysqli_stmt_close($stmt);
		admin_export_fail(500,"The staff export could not be loaded.");
	}
	$result = mysqli_stmt_get_result($stmt);
	while($row = mysqli_fetch_assoc($result))
	{
		$rows[] = array($row["staff_id"],$row["staff_name"],$row["staff_role"],$row["staff_email"],$row["staff_phone"],(int)$row["staff_isDelete"]===0 ? "Active" : "Inactive");
	}
	if($format==="pdf" && count($rows)>$pdf_row_limit)
	{
		admin_export_fail(413,"Refine the Staff filters before downloading a PDF.");
	}
	mysqli_stmt_close($stmt);
	$headers = array("Staff ID","Name","Role","Email","Phone","Status");
	$filename = "easyorder-staff-".date("Ymd-His").".csv";
	$pdf_title = "Staff List";
	$pdf_subtitle = "Filters: Search ".($search!=="" ? $search : "All")." | Role ".($role_filter!=="" ? $role_filter : "All roles")." | Status ".($status_filter!=="" ? $status_filter : "All");
	$pdf_weights = array(0.8,1.5,1.1,1.9,1.1,0.8);
}

// PDF list output reuses the exact prepared data and filters used by CSV.
if($format==="pdf")
{
	require_once("pdf_document.php");
	if($dataset==="products")
	{
		// The screen image path is useful in CSV but not in a text-only PDF list.
		$headers = array_slice($headers,0,7);
		$rows = array_map(function($row)
		{
			return array_slice($row,0,7);
		},$rows);
	}
	easyorder_pdf_table_download("easyorder-".$dataset.".pdf",$pdf_title,$pdf_subtitle,$headers,$rows,$pdf_weights);
}

admin_export_download($filename,$headers,$rows);
