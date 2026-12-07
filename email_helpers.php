<?php

require_once(__DIR__."/order_pricing_helpers.php");

// Use the configured PHP mail transport for all EasyOrder messages.
if(!function_exists("easyorder_send_email"))
{
	function easyorder_send_email($recipient_email,$subject,$message,$content_type)
	{
		$clean_email = str_replace(array("\r","\n"),"",trim((string)$recipient_email));
		$clean_subject = trim(str_replace(array("\r","\n")," ",(string)$subject));
		if(!filter_var($clean_email,FILTER_VALIDATE_EMAIL) || $clean_subject==="")
		{
			return false;
		}

		$headers = array(
			"MIME-Version: 1.0",
			"Content-Type: ".$content_type,
			"From: EasyOrder <easyorder.noreply@gmail.com>",
			"Reply-To: easyorder.noreply@gmail.com",
			"X-Mailer: PHP/".phpversion()
		);

		return @mail($clean_email,$clean_subject,(string)$message,implode("\r\n",$headers));
	}
}

if(!function_exists("easyorder_send_plain_email"))
{
	function easyorder_send_plain_email($recipient_email,$subject,$message)
	{
		return easyorder_send_email($recipient_email,$subject,$message,"text/plain; charset=UTF-8");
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
	$escape = static fn($text) => htmlspecialchars($text,ENT_QUOTES | ENT_SUBSTITUTE,"UTF-8");
	$greeting = "Hi ".($customer!=="" ? $customer : "there").",";
	$intro = "Thank you for your order! Your order has been successfully placed.";
	$order_number = "Order Number: #".$order_id;
	$closing = array("We hope you enjoy your meal!","Best regards,","EasyOrder Team");
	$lines = array($greeting,"",$intro,"",$order_number,"","Order Summary");
	$table = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%">';
	$divider = '<div style="border-top:1px solid #e0e0e0;margin:12px 0"></div>';
	$row = static function($label,$value,$emphasis=false) use($escape)
	{
		$weight = $emphasis ? "font-weight:bold;" : "";
		return '<tr><td style="padding:4px 12px 4px 0;'.$weight.'">'.$escape($label).'</td>'
			.'<td align="right" style="padding:4px 0;white-space:nowrap;'.$weight.'">'.$escape($value).'</td></tr>';
	};
	$html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
		.'<body style="margin:0"><div style="box-sizing:border-box;max-width:640px;padding:12px;color:#161616;background-color:#fff;font-size:17px;line-height:1.35;font-family:Arial,sans-serif">'
		.'<p style="margin:0 0 8px">'.$escape($greeting).'</p>'
		.'<p style="margin:0 0 8px">'.$escape($intro).'</p>'
		.'<p style="margin:0"><strong>'.$escape($order_number).'</strong></p>'.$divider
		.'<h2 style="margin:0 0 4px;font-size:17px">Order Summary</h2>'.$table;

	foreach($items as $item)
	{
		$name = trim(str_replace(array("\r","\n")," ",(string)$item["item_name"]));
		$label = $name." × ".(int)$item["item_qty"];
		$amount = $money($item["item_subtotal"]);
		$lines[] = $label." — ".$amount;
		$html .= $row($label,$amount);
	}

	$pricing = easyorder_order_pricing(array_sum(array_column($items,"item_subtotal")),$order["order_delivery"]);
	$totals = array("Subtotal"=>$pricing["subtotal"],"SST (".(EASYORDER_SST_RATE*100)."%)"=>$pricing["sst"]);
	if($delivery)
	{
		$totals["Delivery Fee"] = $pricing["delivery_fee"];
	}
	$total_label = $pending_cash ? "Total Amount Due" : "Total Amount Paid";
	$totals[$total_label] = $order["order_total"];
	$lines[] = "";
	$html .= '</table>'.$divider.$table;
	foreach($totals as $label=>$amount)
	{
		$lines[] = $label.": ".$money($amount);
		$html .= $row($label,$money($amount),$label===$total_label);
	}
	$html .= '</table>'.$divider;
	foreach($closing as $line)
	{
		$lines[] = "";
		$lines[] = $line;
	}
	$html .= '<p style="margin:0 0 8px">'.$escape($closing[0]).'</p>'
		.'<p style="margin:0">'.$escape($closing[1]).'<br>'.$escape($closing[2]).'</p>';
	$html .= '</div></body></html>';

	$boundary = "easyorder-".bin2hex(random_bytes(16));
	$message = "--".$boundary."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
		.chunk_split(base64_encode(implode("\r\n",$lines)),76,"\r\n")
		."--".$boundary."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
		.chunk_split(base64_encode($html),76,"\r\n")
		."--".$boundary."--\r\n";
	return easyorder_send_email($order["customer_email"],"Your Order #".$order_id." Is Confirmed!",$message,
		'multipart/alternative; boundary="'.$boundary.'"');
}

?>
