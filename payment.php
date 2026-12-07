<?php
// Only logged-in customers can access the simulated card payment page.
session_start();
if(!isset($_SESSION["customer_id"]))
{
	require_once(__DIR__."/customer_auth_helpers.php");
	easyorder_redirect_customer_to_login();
}

include("dataconnection.php");
require_once(__DIR__."/customer_navigation.php");
require_once(__DIR__."/order_workflow.php");

$mid = (int)$_SESSION["customer_id"];
$order_id = (int)($_POST["order_id"] ?? $_GET["order_id"] ?? 0);
$draft_key = (string)($_POST["draft"] ?? $_GET["draft"] ?? "");
$is_open_draft = false;
$payment_token_key = $draft_key!=="" ? "draft:".$draft_key : $order_id;
$payment_error = "";
$cardholder = "";

// Escape dynamic values before displaying them in the HTML page.
function payment_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"ISO-8859-1");
}

// Final orders are read-only here; draft finalization locks its own transaction.
function payment_load_order($connect,$order_id,$customer_id)
{
	$sql = "SELECT o.order_id,o.order_date,o.order_total,o.payment_method,o.payment_status,o.order_status,"
		."p.payment_id,p.payment_reference,p.payment_method AS saved_payment_method,"
		."p.payment_amount,p.payment_status AS saved_payment_status,p.payment_paid_at "
		."FROM orders o LEFT JOIN payments p ON p.payment_order=o.order_id "
		."WHERE o.order_id=? AND o.order_customer=? AND o.order_isDelete=0 LIMIT 1";

	$stmt = mysqli_prepare($connect,$sql);
	if(!$stmt)
	{
		throw new Exception("The payment request could not be loaded.");
	}
	mysqli_stmt_bind_param($stmt,"ii",$order_id,$customer_id);
	if(!mysqli_stmt_execute($stmt))
	{
		mysqli_stmt_close($stmt);
		throw new Exception("The payment request could not be loaded.");
	}
	$result = mysqli_stmt_get_result($stmt);
	$order = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);

	return $order ?: null;
}

// Load the requested order before deciding which payment state to display.
$order = null;
try
{
    if($draft_key!=="")
    {
        $draft=easyorder_card_draft_load($connect,$draft_key,$mid);
        if($draft && $draft["draft_order"])
        {
            $order_id=(int)$draft["draft_order"];
            $order=payment_load_order($connect,$order_id,$mid);
        }
        else if($draft)
        {
            $draft_data=json_decode($draft["draft_data"],true,512,JSON_THROW_ON_ERROR);
            $subtotal=0.00;
            foreach($draft_data["products"] as $item)$subtotal+=(float)$item["product_price"]*(int)$item["cart_qty"];
            $pricing=easyorder_order_pricing($subtotal,$draft_data["delivery"]);
            $order=array("order_id"=>0,"order_date"=>$draft["draft_created_at"],"order_total"=>$pricing["total"],"payment_method"=>"Credit Card","payment_status"=>null,"order_status"=>null,"saved_payment_status"=>null,"payment_reference"=>null,"payment_paid_at"=>null);
            $is_open_draft=true;
        }
    }
    else if($order_id>0) $order=payment_load_order($connect,$order_id,$mid);
}
catch(Throwable $error)
{
    $payment_error="The payment request is temporarily unavailable. Please try again.";
}

// Only an internal, owner-bound card draft accepts payment or cancellation.
if(!$order)
{
    http_response_code(404);
}
else if($_SERVER["REQUEST_METHOD"]==="POST" && $is_open_draft)
{
    $submitted_token=(string)($_POST["payment_token"] ?? "");
    $stored_token=(string)($_SESSION["payment_tokens"][$payment_token_key] ?? "");
    if($submitted_token==="" || $stored_token==="" || !hash_equals($stored_token,$submitted_token))
    {
        $payment_error="This payment request was already submitted or has expired. Please refresh the page and try again.";
    }
    else if(isset($_POST["cancel_payment"]))
    {
        try
        {
            $finished=easyorder_card_draft_finish($connect,$draft_key,$mid,true);
            unset($_SESSION["payment_tokens"][$payment_token_key]);
            header("location:order_details.php?order_id=".(int)$finished["order_id"]);
            exit();
        }
        catch(Throwable $error)
        {
            $payment_error="The cancellation could not be completed. Please try again.";
        }
    }
    else if(isset($_POST["pay_now"]))
    {
		$cardholder = trim((string)($_POST["cardholder"] ?? ""));
		$card_number = preg_replace("/\D/","",(string)($_POST["card_number"] ?? ""));
		$expiry = trim((string)($_POST["expiry"] ?? ""));
		$cvv = trim((string)($_POST["cvv"] ?? ""));

		// Repeat every important format check on the server, even though the
		// browser also provides basic required-field validation.
		if(!preg_match("/^[A-Za-z][A-Za-z .'-]{1,59}$/",$cardholder))
		{
			$payment_error = "Please enter the cardholder name shown on the card.";
		}
		else if(strlen($card_number)<13 || strlen($card_number)>19)
		{
			$payment_error = "Please enter a valid card number.";
		}
		else if(!preg_match("/^(0[1-9]|1[0-2])\/(\d{2})$/",$expiry,$expiry_parts))
		{
			$payment_error = "Please enter a valid expiry date in MM/YY format.";
		}
		else
		{
			$expiry_year = 2000+(int)$expiry_parts[2];
			$expiry_month = (int)$expiry_parts[1];
			$current_year = (int)date("Y");
			$current_month = (int)date("n");
			if($expiry_year<$current_year || ($expiry_year===$current_year && $expiry_month<$current_month))
			{
				$payment_error = "This card has expired. Please use another card.";
			}
			else if(!preg_match("/^\d{3,4}$/",$cvv))
			{
				$payment_error = "Please enter a valid 3 or 4-digit CVV.";
			}
			else if($card_number==="4000000000000002")
			{
				$payment_error = "The simulated payment was declined. Please check your card details and try again.";
			}
		}

        if($payment_error==="")
        {
            try
            {
                $finished=easyorder_card_draft_finish($connect,$draft_key,$mid,false);
                unset($_SESSION["payment_tokens"][$payment_token_key]);
                header("location:payment.php?order_id=".(int)$finished["order_id"]);
                exit();
            }
            catch(Throwable $error)
            {
                $payment_error=$error instanceof mysqli_sql_exception
                    ? "Payment could not be completed. Please try again."
                    : $error->getMessage();
            }
        }
    }
}

// Reload the authoritative database values after validation or payment handling.
if($order && !$is_open_draft)
{
	try
	{
		$order = payment_load_order($connect,$order_id,$mid);
	}
	catch(Throwable $error)
	{
		$order = null;
		$payment_error = "The payment request is temporarily unavailable. Please try again.";
	}
}

// Select one clear page state: success, payable, or unavailable.
$payment_success = $order && $order["payment_method"]==="Credit Card" && $order["payment_status"]==="Paid" && $order["saved_payment_status"]==="Paid" && !empty($order["payment_reference"]) && !empty($order["payment_paid_at"]);
$payment_available = $is_open_draft;

if($payment_available)
{
	// Keep a separate one-time token for each pending order in this session.
	if(!isset($_SESSION["payment_tokens"]) || !is_array($_SESSION["payment_tokens"]))
	{
		$_SESSION["payment_tokens"] = array();
	}
	if(!isset($_SESSION["payment_tokens"][$payment_token_key]))
	{
		$_SESSION["payment_tokens"][$payment_token_key] = bin2hex(random_bytes(32));
	}
	$payment_token = $_SESSION["payment_tokens"][$payment_token_key];
}
?>

<!DOCTYPE html>
<html lang="en">

<head><!-- Simulated credit and debit card payment page -->
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Card Payment</title>
<link rel="stylesheet" href="public.css?v=20261104-order-status1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@600&amp;display=swap">
</head>

<body>

<?php easyorder_render_customer_header(); ?>

<div id="navbar" class="customer-site-navbar"><!-- Customer navigation links -->
<?php easyorder_render_customer_navigation_links(isset($_SESSION["customer_id"])); ?>
</div>

<main id="main"><!-- Main card payment content -->

<?php if($payment_success) { ?>

<section class="payment-success-card" aria-labelledby="payment-success-title"><!-- Successful payment receipt -->
<div class="payment-success-icon" aria-hidden="true">&#10003;</div>
<p class="checkout-step-label">PAYMENT COMPLETE</p>
<h2 id="payment-success-title">Payment Successful</h2>
<p class="payment-success-intro">Your card payment has been confirmed and linked to your EasyOrder order.</p>

<dl class="payment-result-list">
<div><dt>Order ID</dt><dd>#<?php echo (int)$order["order_id"]; ?></dd></div>
<div><dt>Amount</dt><dd>RM <?php echo number_format((float)$order["payment_amount"],2); ?></dd></div>
<div><dt>Payment Method</dt><dd><?php echo payment_html($order["saved_payment_method"]); ?></dd></div>
<div><dt>Payment Status</dt><dd><span class="payment-status-badge payment-status-paid">Paid</span></dd></div>
<div><dt>Transaction Reference</dt><dd class="payment-reference"><?php echo payment_html($order["payment_reference"]); ?></dd></div>
<div><dt>Paid At</dt><dd><?php echo payment_html(date("d M Y, h:i A",strtotime($order["payment_paid_at"]))); ?></dd></div>
</dl>

<div class="payment-success-actions">
<a class="payment-primary-link" href="order_details.php?order_id=<?php echo (int)$order["order_id"]; ?>">View Order Details</a>
<a class="payment-secondary-link" href="order_history.php">View Order History</a>
</div>
</section>

<?php } else if($payment_available) { ?>

<div class="checkout-page-heading payment-page-heading"><!-- Payment page heading and history link -->
<div>
<h2 class="section-title">Card Payment</h2>
<p class="intro"><?php if($is_open_draft) { ?>Complete the card payment for your order.<?php } else { ?>Complete the simulated payment for Order #<?php echo (int)$order["order_id"]; ?>.<?php } ?></p>
</div>
<a class="checkout-return-link" href="order_history.php">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
View Order History
</a>
</div>

<?php if($payment_error!=="") { ?>
<div class="checkout-message checkout-message-error" role="alert"><?php echo payment_html($payment_error); ?></div>
<?php } ?>

<div class="payment-layout"><!-- Desktop payment form and order summary columns -->
<section class="payment-form-card" aria-labelledby="card-details-heading"><!-- Simulated card input form -->
<div class="payment-card-heading">
<h3 id="card-details-heading">Card Details</h3>
</div>

<form id="payment-form" method="post" action="payment.php" autocomplete="off">
<input type="hidden" name="order_id" value="<?php echo (int)$order["order_id"]; ?>">
<?php if($draft_key!=="") { ?><input type="hidden" name="draft" value="<?php echo payment_html($draft_key); ?>"><?php } ?>
<input type="hidden" name="payment_token" value="<?php echo payment_html($payment_token); ?>">

<div class="payment-field">
<label for="cardholder">Cardholder Name <span>*</span></label>
<input id="cardholder" name="cardholder" type="text" maxlength="60" value="<?php echo payment_html($cardholder); ?>" placeholder="Name shown on card" required>
</div>

<div class="payment-field">
<label for="card-number">Card Number <span>*</span></label>
<input id="card-number" name="card_number" type="text" inputmode="numeric" maxlength="23" placeholder="1234 5678 9012 3456" aria-describedby="card-security-note" required>
</div>

<div class="payment-field-row">
<div class="payment-field">
<label for="expiry">Expiry <span>*</span></label>
<input id="expiry" name="expiry" type="text" inputmode="numeric" maxlength="5" placeholder="MM/YY" required>
</div>
<div class="payment-field">
<label for="cvv">CVV <span>*</span></label>
<input id="cvv" name="cvv" type="password" inputmode="numeric" maxlength="4" placeholder="3 or 4 digits" required>
</div>
</div>

<p class="payment-security-note" id="card-security-note">EasyOrder does not save the full card number or CVV.</p>

<div class="payment-form-actions">
<button class="payment-primary-button" id="pay-now" type="submit" name="pay_now" value="1">Pay RM <?php echo number_format((float)$order["order_total"],2); ?></button>
<button class="payment-cancel-button" type="submit" name="cancel_payment" value="1" formnovalidate>Cancel Payment</button>
</div>
</form>
</section>

<aside class="payment-order-card" aria-labelledby="payment-summary-heading"><!-- Current order payment summary -->
<h3 id="payment-summary-heading">Payment Summary</h3>
<dl class="payment-summary-list">
<div><dt>Order ID</dt><dd><?php echo $is_open_draft ? "Assigned on confirmation" : "#".(int)$order["order_id"]; ?></dd></div>
<div><dt>Order Date</dt><dd><?php echo payment_html(date("d M Y, h:i A",strtotime($order["order_date"]))); ?></dd></div>
<div><dt>Payment Method</dt><dd>Credit / Debit Card</dd></div>

</dl>
<div class="payment-amount-row"><span>Amount to Pay</span><strong>RM <?php echo number_format((float)$order["order_total"],2); ?></strong></div>
</aside>
</div>

<?php } else { ?>

<section class="payment-unavailable-card"><!-- Invalid or unavailable payment state -->
<h2><?php echo $order && $order["payment_status"]==="Cancelled" ? "Payment Cancelled" : "Payment Unavailable"; ?></h2>
<?php if($payment_error!=="") { ?>
<p><?php echo payment_html($payment_error); ?></p>
<?php } else if($order && $order["payment_status"]==="Cancelled") { ?>
<p>The card payment for this order was cancelled.</p>
<?php } else if($order && $order["payment_method"]!=="Credit Card") { ?>
<p>This order does not use card payment.</p>
<?php } else { ?>
<p>This payment request is invalid or no longer available.</p>
<?php } ?>
<a class="payment-primary-link" href="order_history.php">View Order History</a>
</section>

<?php } ?>

</main>

<?php easyorder_render_customer_footer(isset($_SESSION["customer_id"])); ?>

<?php if($payment_available) { ?>
<script>
(function()
{
	const form=document.getElementById("payment-form");
	const cardNumber=document.getElementById("card-number");
	const expiry=document.getElementById("expiry");
	const cvv=document.getElementById("cvv");
	const payButton=document.getElementById("pay-now");

	// Format card inputs for readability without storing their values.
	cardNumber.addEventListener("input",function()
	{
		const digits=cardNumber.value.replace(/\D/g,"").slice(0,19);
		cardNumber.value=digits.replace(/(.{4})/g,"$1 ").trim();
	});

	expiry.addEventListener("input",function()
	{
		const digits=expiry.value.replace(/\D/g,"").slice(0,4);
		expiry.value=digits.length>2 ? digits.slice(0,2)+"/"+digits.slice(2) : digits;
	});

	cvv.addEventListener("input",function()
	{
		cvv.value=cvv.value.replace(/\D/g,"").slice(0,4);
	});

	form.addEventListener("submit",function(event)
	{
		if(event.submitter && event.submitter.name==="cancel_payment")
		{
			return;
		}
		if(form.checkValidity())
		{
			// Delay the disabled state until the browser has captured the clicked
			// submit button's name/value in the form request.
			window.setTimeout(function()
			{
				payButton.disabled=true;
				payButton.textContent="Processing Payment...";
			},0);
		}
	});
})();
</script>
<?php } ?>

</body>
</html>
