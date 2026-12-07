<?php

require_once(__DIR__."/order_pricing_helpers.php");

// Send a plain-text EasyOrder email without allowing header injection.
if(!function_exists("easyorder_send_plain_email"))
{
	function easyorder_send_plain_email($recipient_email,$subject,$message)
	{
		$clean_email = str_replace(array("\r","\n"),"",trim((string)$recipient_email));
		$clean_subject = trim(str_replace(array("\r","\n")," ",(string)$subject));
		if(!filter_var($clean_email,FILTER_VALIDATE_EMAIL) || $clean_subject==="")
		{
			return false;
		}

		$headers = array(
			"MIME-Version: 1.0",
			"Content-Type: text/plain; charset=UTF-8",
			"From: EasyOrder <easyorder.noreply@gmail.com>",
			"Reply-To: easyorder.noreply@gmail.com",
			"X-Mailer: PHP/".phpversion()
		);

		// Email delivery is optional in local XAMPP; failure must never undo a saved account.
		return @mail($clean_email,$clean_subject,(string)$message,implode("\r\n",$headers));
	}
}

if(!function_exists("easyorder_send_welcome_email"))
{
	function easyorder_send_welcome_email($recipient_email,$account_name,$account_type="Customer")
	{
		$clean_name = trim(str_replace(array("\r","\n")," ",(string)$account_name));
		$clean_type = strtolower(trim((string)$account_type))==="administrator" ? "administrator" : "customer";
		$subject = "Welcome to EasyOrder";
		$message = "Hello ".$clean_name.",\r\n\r\n";
		$message .= "Your EasyOrder ".$clean_type." account has been created successfully.\r\n";
		$message .= $clean_type==="administrator"
			? "You can now sign in through the EasyOrder administrator login page.\r\n"
			: "You can now sign in, browse the menu and place your first order.\r\n";
		$message .= "\r\nFor your security, this email does not include your password.\r\n\r\n";
		$message .= "Regards,\r\nEasyOrder Support Team\r\n\r\n";
		$message .= "This is an automated email. Please do not reply.";

		return easyorder_send_plain_email($recipient_email,$subject,$message);
	}
}

function easyorder_send_order_confirmation_email($order,$items)
{
	$method = (string)$order["payment_method"];
	$status = (string)$order["payment_status"];
	$pending_cash = $method==="Cash" && $status==="Pending";
	$paid = in_array($method,array("Credit Card","Wallet"),true) && $status==="Paid";
	if((!$pending_cash && !$paid) || !$items)
	{
		return false;
	}

	$order_id = (int)$order["order_id"];
	$customer = trim(str_replace(array("\r","\n")," ",(string)$order["customer_name"]));
	$delivery = $order["order_delivery"]==="Yes";
	$money = static fn($amount) => "RM ".number_format((float)$amount,2);
	$subject = "EasyOrder Order Confirmation #".$order_id;
	$lines = array(
		"Dear ".($customer!=="" ? $customer : "Customer").",",
		"",
		"Thank you for placing your order with EasyOrder.",
		"",
		$pending_cash
			? "Your order has been received. Cash payment is due ".($delivery ? "on delivery." : "upon collection.")
			: "Your order is confirmed and your payment has been received.",
		"",
		"Order Number: #".$order_id,
		"Payment Method: ".$method,
		"Payment Status: ".$status,
		"Fulfilment Method: ".($delivery ? "Delivery" : "Pickup"),
		$delivery ? "Delivery Address: ".$order["order_address"] : "Pickup Location: EasyOrder pickup counter",
		"",
		"Order Items:"
	);

	foreach($items as $item)
	{
		$name = trim(str_replace(array("\r","\n")," ",(string)$item["item_name"]));
		$lines[] = $name;
		$lines[] = "  Quantity: ".(int)$item["item_qty"]."   Unit Price: ".$money($item["item_price"])."   Line Total: ".$money($item["item_subtotal"]);
	}

	$pricing = easyorder_order_pricing(array_sum(array_column($items,"item_subtotal")),$order["order_delivery"]);
	$lines[] = "";
	$lines[] = "Subtotal: ".$money($pricing["subtotal"]);
	$lines[] = "SST (".(EASYORDER_SST_RATE*100)."%): ".$money($pricing["sst"]);
	$lines[] = "Delivery Fee: ".$money($pricing["delivery_fee"]);
	$lines[] = "Total Amount: ".$money($order["order_total"]);
	$lines[] = "";
	$lines[] = "Kind regards,";
	$lines[] = "EasyOrder Customer Support";

	return easyorder_send_plain_email($order["customer_email"],$subject,implode("\r\n",$lines));
}

?>
