<?php

require_once(__DIR__."/order_pricing_helpers.php");

function easyorder_payment_statuses()
{
    return array("Pending","Paid","Cancelled");
}

function easyorder_order_statuses()
{
    return array("Preparing","Ready for Pickup","Out for Delivery","Completed","Cancelled");
}

function easyorder_cash_method($method)
{
    // Cash is the canonical method for both pickup and delivery.
    return (string)$method === "Cash";
}

function easyorder_order_next_statuses($order)
{
    if(!$order || $order["payment_status"]==="Cancelled" || $order["order_status"]==="Cancelled") return array();
    if(!easyorder_cash_method($order["payment_method"]) && $order["payment_status"]!=="Paid") return array();
    $route = $order["order_delivery"]==="Yes" ? "Out for Delivery" : "Ready for Pickup";
    if($order["order_status"]==="Preparing") return array($route);
    if($order["order_status"]===$route) return array("Completed");
    return array();
}

function easyorder_can_confirm_cash($order)
{
    return $order && easyorder_cash_method($order["payment_method"])
        && $order["payment_status"]==="Pending" && $order["order_status"]!=="Cancelled";
}

function easyorder_delivery_area()
{
    return array(
        "city" => "Johor Bahru",
        "state" => "Johor",
        "postcode" => "81100",
        "locality_pattern" => '\bMount[\s-]+Austin(?=\s*(?:[,.;]|$))',
        "message" => "Delivery is available only in Mount Austin, Johor Bahru (81100). Enter a Mount Austin address or choose Pickup."
    );
}

function easyorder_delivery_area_matches($address,$city,$state,$postcode)
{
    $area = easyorder_delivery_area();
    $city = preg_replace('/\s+/'," ",trim($city));

    return $postcode===$area["postcode"]
        && strcasecmp($city,$area["city"])===0
        && strcasecmp($state,$area["state"])===0
        && preg_match('~'.$area["locality_pattern"].'~i',trim($address))===1;
}

// Card drafts store the combined street, postcode city, state string.
function easyorder_delivery_address_is_covered($address)
{
    return is_string($address)
        && preg_match('/\A(.+),\s*([0-9]{5})\s+([^,]+),\s*([^,]+)\z/s',$address,$parts)===1
        && easyorder_delivery_area_matches($parts[1],$parts[3],trim($parts[4]),$parts[2]);
}

// Bind every value, fail the whole transaction if a statement cannot execute.
function easyorder_order_query($db,$sql,$types="",$values=array())
{
    $stmt=mysqli_prepare($db,$sql);
    if(!$stmt) throw new RuntimeException("The order operation could not be prepared.");
    try
    {
        if($types!=="") mysqli_stmt_bind_param($stmt,$types,...$values);
        if(!mysqli_stmt_execute($stmt)) throw new RuntimeException("The order operation could not be completed.");
        $result=mysqli_stmt_get_result($stmt);
        $rows=array();
        if($result) while($row=mysqli_fetch_assoc($result)) $rows[]=$row;
        return array("rows"=>$rows,"affected"=>mysqli_stmt_affected_rows($stmt));
    }
    finally { mysqli_stmt_close($stmt); }
}

function easyorder_order_confirmation_queue_exists($db)
{
    $result=easyorder_order_query($db,
        "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_confirmation_queue'");
    return !empty($result["rows"]);
}

// Call within the order transaction so an order and its confirmation job commit together.
function easyorder_queue_order_confirmation($db,$order_id,$payment_status)
{
    // Installations that have not applied the queue schema still use synchronous delivery.
    if(!easyorder_order_confirmation_queue_exists($db)) return false;
    easyorder_order_query($db,
        "INSERT INTO order_confirmation_queue(order_id,payment_status) VALUES(?,?) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id)",
        "is",array($order_id,$payment_status));
    return true;
}

// Send only after the order has committed.
function easyorder_notify_new_order($db,$order_id,$customer,$payment_status)
{
    try
    {
        require_once(__DIR__."/email_helpers.php");
        $result = easyorder_order_query($db,
            "SELECT o.order_id,o.order_total,o.payment_method,o.order_delivery,o.order_address,c.customer_name,c.customer_email
             FROM orders o INNER JOIN customer c ON c.customer_id=o.order_customer
             WHERE o.order_id=? AND o.order_customer=? AND o.order_isDelete=0",
            "ii",array($order_id,$customer));
        if($result["rows"])
        {
            $order = $result["rows"][0];
            $order["payment_status"] = $payment_status;
            $items = easyorder_order_query($db,
                "SELECT item_name,item_price,item_qty,item_subtotal FROM order_items WHERE item_order=? ORDER BY item_id",
                "i",array($order_id));
            if(easyorder_send_order_confirmation_email($order,$items["rows"]))
            {
                error_log("EasyOrder confirmation email accepted by PHP mail for order #".(int)$order_id.".");
                return true;
            }
        }
    }
    catch(Throwable $error)
    {
        // Avoid logging customer data or the mail transport's credentials.
    }
    error_log("EasyOrder could not send the confirmation email for order #".(int)$order_id.".");
    return false;
}

// Pending checkout data stays on the server, outside the database tables.
// The PHP guard also prevents download if an HTTP server ignores .htaccess.
function easyorder_card_draft_directory($create=false)
{
    $directory=__DIR__."/Appendix/runtime/card_checkout";
    if($create && !is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory))
        throw new RuntimeException("Checkout data could not be saved. Please try again.");
    if($create && !is_file($directory."/.htaccess") && file_put_contents($directory."/.htaccess","Require all denied\n",LOCK_EX)!==strlen("Require all denied\n"))
        throw new RuntimeException("Checkout data could not be saved. Please try again.");
    return $directory;
}

function easyorder_card_draft_read($key)
{
    if(!preg_match('/^[a-f0-9]{64}$/',(string)$key)) return null;
    $path=easyorder_card_draft_directory()."/".$key.".php";
    if(!is_file($path)) return null;
    $bytes=file_get_contents($path);
    $guard="<?php http_response_code(404); exit; ?>\n";
    if($bytes===false || strncmp($bytes,$guard,strlen($guard))!==0)
        throw new RuntimeException("This payment request is temporarily unavailable.");
    $draft=json_decode(substr($bytes,strlen($guard)),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($draft) || ($draft["draft_key"] ?? null)!==$key || !isset($draft["draft_customer"],$draft["draft_data"],$draft["draft_created_at"]))
        throw new RuntimeException("This payment request is temporarily unavailable.");
    return $draft;
}

function easyorder_card_draft_load($db,$key,$customer)
{
    if(!preg_match('/^[a-f0-9]{64}$/',(string)$key)) return null;
    // This unique key is committed with the order, so a crash after COMMIT or
    // a second browser session cannot create the same order a second time.
    // The customer row serializes checkout writers. A locking lookup for a
    // missing key would gap-lock this index and deadlock unrelated customers.
    $result=easyorder_order_query($db,"SELECT order_id,order_date FROM orders WHERE order_checkout_key=? AND order_customer=?","si",array($key,$customer));
    if($result["rows"])
        return array("draft_key"=>$key,"draft_customer"=>$customer,"draft_data"=>"{}","draft_order"=>(int)$result["rows"][0]["order_id"],"draft_created_at"=>$result["rows"][0]["order_date"]);
    $draft=easyorder_card_draft_read($key);
    if(!$draft || (int)$draft["draft_customer"]!==(int)$customer) return null;
    // Only the transactionally committed order key determines completion.
    $draft["draft_order"]=null;
    return $draft;
}

function easyorder_card_draft_save($db,$customer,$data)
{
    $directory=easyorder_card_draft_directory(true);
    $draft=array("draft_key"=>bin2hex(random_bytes(32)),"draft_customer"=>(int)$customer,"draft_data"=>json_encode($data,JSON_THROW_ON_ERROR),"draft_order"=>null,"draft_created_at"=>date("Y-m-d H:i:s"));
    $bytes="<?php http_response_code(404); exit; ?>\n".json_encode($draft,JSON_THROW_ON_ERROR);
    $path=$directory."/".$draft["draft_key"].".php";
    $temporary=$directory."/.pending-".$draft["draft_key"].".php";
    $file=fopen($temporary,"xb");
    if($file===false) throw new RuntimeException("Checkout data could not be saved. Please try again.");
    try
    {
        $offset=0;$length=strlen($bytes);
        while($offset<$length)
        {
            $written=fwrite($file,substr($bytes,$offset));
            if($written===false || $written===0) throw new RuntimeException("Checkout data could not be saved. Please try again.");
            $offset+=$written;
        }
        if(!fflush($file) || (function_exists("fsync") && !fsync($file)))
            throw new RuntimeException("Checkout data could not be saved. Please try again.");
    }
    catch(Throwable $error)
    {
        fclose($file);@unlink($temporary);throw $error;
    }
    fclose($file);
    if(is_file($path) || !rename($temporary,$path))
    {
        @unlink($temporary);
        throw new RuntimeException("Checkout data could not be saved. Please try again.");
    }
    return $draft["draft_key"];
}

// Called only for this request's unpublished checkout when its transaction fails.
function easyorder_card_draft_abort($key,$customer)
{
    $draft=easyorder_card_draft_read($key);
    if(!$draft || (int)$draft["draft_customer"]!==(int)$customer) return;
    $path=easyorder_card_draft_directory()."/".$key.".php";
    if(!@unlink($path) && is_file($path)) error_log("EasyOrder could not clean up an unsuccessful checkout.");
}

function easyorder_card_draft_customer_has_pending($db,$customer)
{
    $directory=easyorder_card_draft_directory();
    if(!is_dir($directory)) return false;
    $paths=glob($directory."/*.php");
    if($paths===false) throw new RuntimeException("Checkout references could not be verified. Use Inactive instead.");
    foreach($paths as $path)
    {
        $key=basename($path,".php");
        $draft=easyorder_card_draft_read($key);
        if($draft && (int)$draft["draft_customer"]===(int)$customer)
        {
            $current=easyorder_card_draft_load($db,$key,$customer);
            if($current && !$current["draft_order"]) return true;
        }
    }
    return false;
}

// The draft is internal data. It has no formal payment or fulfilment status.
// Only a confirmed card payment or an explicit cancellation creates its order.
function easyorder_card_draft_finish($db,$key,$customer,$cancel)
{
    if(!mysqli_begin_transaction($db)) throw new RuntimeException("The order transaction could not be started.");
    $email_queued=false;
    try
    {
        // All cart/order writers lock the customer first, including different tabs.
        $identity=easyorder_order_query($db,"SELECT customer_id FROM customer WHERE customer_id=? AND customer_isDelete=0 FOR UPDATE","i",array($customer));
        if(!$identity["rows"]) throw new RuntimeException("This customer account is no longer active.");
        $draft=easyorder_card_draft_load($db,$key,$customer);
        if(!$draft) throw new RuntimeException("This payment request is unavailable.");
        if($draft["draft_order"])
        {
            // A duplicate or racing request returns the existing final outcome.
            $found=easyorder_order_query($db,"SELECT order_id,payment_status FROM orders WHERE order_id=? AND order_customer=? FOR UPDATE","ii",array((int)$draft["draft_order"],$customer));
            if(!$found["rows"]) throw new RuntimeException("The saved order is unavailable.");
            mysqli_commit($db);
            return $found["rows"][0];
        }
        $data=json_decode($draft["draft_data"],true,512,JSON_THROW_ON_ERROR);
        $products=$data["products"];
        $rewards=$data["rewards"];
        $delivery=$data["delivery"];
        $address=$data["address"];
        if(!$cancel && $delivery==="Yes" && !easyorder_delivery_address_is_covered($address))
        {
            throw new RuntimeException(easyorder_delivery_area()["message"]);
        }
        $subtotal=0.00;
        foreach($products as $item) $subtotal+=(float)$item["product_price"]*(int)$item["cart_qty"];
        $pricing=easyorder_order_pricing($subtotal,$delivery);
        $total=$pricing["total"];
        $points=$cancel ? 0 : easyorder_food_reward_points($pricing["subtotal"]);

        if(!$cancel)
        {
            // A changed cart requires a fresh checkout, never a partial or stale debit.
            $cart=easyorder_order_query($db,"SELECT cart_product,cart_qty FROM cart WHERE cart_customer=? ORDER BY cart_product FOR UPDATE","i",array($customer));
            $actual=array();foreach($cart["rows"] as $item)$actual[$item["cart_product"]]=(int)$item["cart_qty"];
            $expected=array();foreach($products as $id=>$item)$expected[$id]=(int)$item["cart_qty"];
            ksort($actual);ksort($expected);
            if($actual!==$expected) throw new RuntimeException("Your cart changed. Return to checkout before paying.");
            $reserved=easyorder_order_query($db,"SELECT redeem_id,redeem_reward,redeem_product FROM redemption WHERE redeem_customer=? AND redeem_status='Cart' ORDER BY redeem_id FOR UPDATE","i",array($customer));
            if(array_column($reserved["rows"],"redeem_id")!=array_column($rewards,"redeem_id")) throw new RuntimeException("Your reward cart changed. Return to checkout before paying.");
            foreach($reserved["rows"] as $i=>$item)
                if($item["redeem_product"]!==$rewards[$i]["redeem_product"] || $item["redeem_reward"]!==$rewards[$i]["redeem_reward"])
                    throw new RuntimeException("A reward item changed. Return to checkout before paying.");
            foreach($products as $id=>$item)
            {
                $current=easyorder_order_query($db,"SELECT product_price,product_stock,product_status FROM product WHERE product_id=? FOR UPDATE","s",array($id));
                $product=$current["rows"][0] ?? null;
                if(!$product || $product["product_status"]!=="Active" || (int)$product["product_stock"]<(int)$item["cart_qty"] || easyorder_money($product["product_price"])!==easyorder_money($item["product_price"]))
                    throw new RuntimeException("An item changed or is out of stock. Return to checkout before paying.");
            }
            foreach($rewards as $item)
            {
                $product=easyorder_order_query($db,"SELECT product_id FROM product WHERE product_id=? FOR UPDATE","s",array($item["redeem_product"]));
                if(!$product["rows"]) throw new RuntimeException("A reward item is no longer available. Return to checkout.");
            }
        }

        $payment_status=$cancel ? "Cancelled" : "Paid";
        $status=$cancel ? "Cancelled" : "Preparing";
        $date=date("Y-m-d H:i:s");
        easyorder_order_query($db,"INSERT INTO orders(order_customer,order_date,order_total,payment_method,payment_status,order_delivery,order_address,order_points_earned,order_status,order_checkout_key) VALUES(?,?,?,'Credit Card',?,?,?,?,?,?)","isdsssiss",array($customer,$date,$total,$payment_status,$delivery,$address,$points,$status,$key));
        $order_id=(int)mysqli_insert_id($db);
        $reference=$cancel ? null : "EO-".date("YmdHis")."-".$order_id."-".strtoupper(bin2hex(random_bytes(4)));
        $paid_at=$cancel ? null : $date;
        easyorder_order_query($db,"INSERT INTO payments(payment_order,payment_reference,payment_method,payment_amount,payment_status,payment_paid_at) VALUES(?,?,'Credit Card',?,?,?)","isdss",array($order_id,$reference,$total,$payment_status,$paid_at));
        foreach($products as $id=>$item)
        {
            $qty=(int)$item["cart_qty"];$price=(float)$item["product_price"];$line=easyorder_money($price*$qty);
            easyorder_order_query($db,"INSERT INTO order_items(item_order,item_product,item_name,item_category,item_price,item_qty,item_subtotal) VALUES(?,?,?,?,?,?,?)","isssdid",array($order_id,$id,$item["product_name"],$item["product_category"],$price,$qty,$line));
            if(!$cancel)
            {
                $stock=easyorder_order_query($db,"UPDATE product SET product_stock=product_stock-? WHERE product_id=? AND product_stock>=?","isi",array($qty,$id,$qty));
                if($stock["affected"]!==1) throw new RuntimeException("The available stock changed. Please try checkout again.");
            }
        }
        foreach($rewards as $item)
        {
            easyorder_order_query($db,"INSERT INTO order_items(item_order,item_product,item_name,item_category,item_price,item_qty,item_subtotal) VALUES(?,?,?,?,0,1,0)","isss",array($order_id,$item["redeem_product"],$item["redeem_reward"],$item["product_category"]));
            if(!$cancel)
            {
                $redeemed=easyorder_order_query($db,"UPDATE redemption SET redeem_status='Completed' WHERE redeem_id=? AND redeem_customer=? AND redeem_status='Cart'","ii",array((int)$item["redeem_id"],$customer));
                if($redeemed["affected"]!==1) throw new RuntimeException("The reward reservation changed. Please return to checkout.");
            }
        }
        if(!$cancel)
        {
            easyorder_order_query($db,"UPDATE customer SET customer_points=customer_points+? WHERE customer_id=?","ii",array($points,$customer));
            easyorder_order_query($db,"DELETE FROM cart WHERE cart_customer=?","i",array($customer));
            $email_queued=easyorder_queue_order_confirmation($db,$order_id,$payment_status);
        }
        if(!mysqli_commit($db))
        {
            throw new RuntimeException("The order could not be saved. Please try again.");
        }
    }
    catch(Throwable $error)
    {
        mysqli_rollback($db);
        throw $error;
    }
    if(!$cancel && !$email_queued)
    {
        easyorder_notify_new_order($db,$order_id,$customer,$payment_status);
    }
    return array("order_id"=>$order_id,"payment_status"=>$payment_status);
}
