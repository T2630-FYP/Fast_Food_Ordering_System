<?php

// Run this script periodically with the same PHP mail configuration as the website.
if(PHP_SAPI!=="cli" && PHP_SAPI!=="cli-win")
{
    http_response_code(404);
    exit;
}

require_once(__DIR__."/dataconnection.php");
require_once(__DIR__."/order_workflow.php");

if(!$connect) exit(1);
if(!easyorder_order_confirmation_queue_exists($connect)) exit;

$only_order=$argv[1] ?? null;
if($only_order!==null && (!ctype_digit($only_order) || (int)$only_order<1)) exit(2);

$lock_name=mysqli_query($connect,"SELECT CONCAT(DATABASE(),':order_confirmation_queue') AS lock_name")->fetch_assoc()["lock_name"];
$lock=easyorder_order_query($connect,"SELECT GET_LOCK(?,0) AS acquired","s",array($lock_name));
if((int)$lock["rows"][0]["acquired"]!==1) exit;

try
{
    $order_filter=$only_order===null ? "" : " AND q.order_id=?";
    $jobs=easyorder_order_query($connect,
        "SELECT q.order_id,q.payment_status,q.attempts,o.order_customer
         FROM order_confirmation_queue q JOIN orders o ON o.order_id=q.order_id
         WHERE q.state='Pending' AND q.available_at<=NOW()".$order_filter."
         ORDER BY q.available_at,q.order_id LIMIT 10",
        $only_order===null ? "" : "i",$only_order===null ? array() : array((int)$only_order));

    foreach($jobs["rows"] as $job)
    {
        $order=(int)$job["order_id"];
        // A crash while sending leaves the job visible for review rather than resending it blindly.
        $claim=easyorder_order_query($connect,
            "UPDATE order_confirmation_queue SET state='Sending',attempts=attempts+1 WHERE order_id=? AND state='Pending'",
            "i",array($order));
        if($claim["affected"]!==1) continue;

        $sent=easyorder_notify_new_order($connect,$order,(int)$job["order_customer"],$job["payment_status"]);
        $state=$sent ? "Sent" : ((int)$job["attempts"]+1>=3 ? "Failed" : "Pending");
        easyorder_order_query($connect,
            "UPDATE order_confirmation_queue SET state=?,available_at=DATE_ADD(NOW(),INTERVAL 1 MINUTE) WHERE order_id=?",
            "si",array($state,$order));
    }
}
catch(Throwable $error)
{
    error_log("EasyOrder order confirmation worker could not finish.");
    exit(1);
}
finally
{
    easyorder_order_query($connect,"SELECT RELEASE_LOCK(?)","s",array($lock_name));
}
