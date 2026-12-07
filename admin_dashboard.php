<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("dashboard");
require_once("admin_shell.php");

$authorization_flash = $_SESSION["admin_authorization_flash"] ?? null;
unset($_SESSION["admin_authorization_flash"]);

// Return one numeric dashboard value while keeping a safe fallback when a
// database query cannot be completed.
function easyorder_dashboard_scalar($connect,$sql,$column,$fallback=0)
{
	$result = mysqli_query($connect,$sql);
	if($result && ($row = mysqli_fetch_assoc($result)))
	{
		return $row[$column];
	}

	return $fallback;
}

// Return result rows for compact dashboard lists and charts.
function easyorder_dashboard_rows($connect,$sql)
{
	$rows = array();
	$result = mysqli_query($connect,$sql);
	if($result)
	{
		while($row = mysqli_fetch_assoc($result))
		{
			$rows[] = $row;
		}
	}

	return $rows;
}

// Map database statuses to the shared visual badge styles.
function easyorder_dashboard_status_class($status)
{
	$normalized = strtolower(trim((string)$status));
	if(in_array($normalized,array("paid","completed"),true))
	{
		return "status-success";
	}
	if(in_array($normalized,array("cancelled"),true))
	{
		return "status-danger";
	}
	if(in_array($normalized,array("preparing","ready for pickup","out for delivery"),true))
	{
		return "status-info";
	}

	return "status-warning";
}

// KPI data: reuse existing orders and payment statuses. No sample rows or SQL changes.
$today_orders = (int)easyorder_dashboard_scalar($connect,
    "SELECT COUNT(*) AS total FROM orders WHERE order_isDelete=0 AND DATE(order_date)=CURDATE()",
    "total"
);
$today_sales = (float)easyorder_dashboard_scalar($connect,
    "SELECT COALESCE(SUM(order_total),0) AS total FROM orders WHERE order_isDelete=0 AND DATE(order_date)=CURDATE() AND LOWER(payment_status)='paid' AND LOWER(order_status)<>'cancelled'",
    "total",0
);
$preparing_orders = (int)easyorder_dashboard_scalar($connect,
    "SELECT COUNT(*) AS total FROM orders WHERE order_isDelete=0 AND LOWER(order_status)='preparing'",
    "total"
);
$pending_cash_payments = (int)easyorder_dashboard_scalar($connect,
    "SELECT COUNT(*) AS total FROM orders WHERE order_isDelete=0 AND LOWER(payment_method)='cash' AND LOWER(payment_status)='pending' AND LOWER(order_status)<>'cancelled'",
    "total"
);

// Use actual paid sales for all seven dates. No invented chart values.
$seven_day_sales = (float)easyorder_dashboard_scalar($connect,
    "SELECT COALESCE(SUM(order_total),0) AS total FROM orders WHERE order_isDelete=0 AND order_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND DATE(order_date)<=CURDATE() AND LOWER(payment_status)='paid' AND LOWER(order_status)<>'cancelled'",
    "total",0
);
$sales_rows = easyorder_dashboard_rows($connect,
    "SELECT DATE(order_date) AS sales_date,COALESCE(SUM(order_total),0) AS sales_total FROM orders WHERE order_isDelete=0 AND order_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND DATE(order_date)<=CURDATE() AND LOWER(payment_status)='paid' AND LOWER(order_status)<>'cancelled' GROUP BY DATE(order_date) ORDER BY sales_date"
);
$sales_by_date = array();
foreach($sales_rows as $sales_row)
{
    $sales_by_date[$sales_row["sales_date"]] = (float)$sales_row["sales_total"];
}
$sales_chart = array();
for($day_offset=6;$day_offset>=0;$day_offset--)
{
    $date_key = date("Y-m-d",strtotime("-".$day_offset." days"));
    $sales_chart[] = array(
        "date"=>$date_key,
        "label"=>date("D",strtotime($date_key)),
        "value"=>$sales_by_date[$date_key] ?? 0
    );
}

// Scalable SVG chart: the pink area and red line are both data-driven.
$max_chart_sales = max(array_column($sales_chart,"value"));
if($max_chart_sales<=100)
{
    $chart_axis_max = 100;
}
else
{
    $unit = pow(10,floor(log10($max_chart_sales/5)));
    $chart_axis_max = ceil(($max_chart_sales/5)/$unit)*$unit*5;
}
$plot_left=max(63,16+strlen("RM ".number_format($chart_axis_max,0))*8);
$plot_right=619;
$plot_top=16;
$plot_bottom=253;
$plot_height=$plot_bottom-$plot_top;
$plot_step=($plot_right-$plot_left)/6;
$line_points=array();
$point_coords=array();
foreach($sales_chart as $i=>$chart_day)
{
    $x=$plot_left+$i*$plot_step;
    $y=$plot_bottom-($chart_day["value"]/$chart_axis_max)*$plot_height;
    $point_coords[]=array("x"=>$x,"y"=>$y,"day"=>$chart_day);
    $line_points[]=sprintf("%.2f,%.2f",$x,$y);
}
$line_path="M ".implode(" L ",$line_points);
$area_path=$line_path.sprintf(" L %.2f,%d L %d,%d Z",$plot_right,$plot_bottom,$plot_left,$plot_bottom);

// Display the most recent five orders, regardless of today's sales.
$recent_orders = easyorder_dashboard_rows($connect,
    "SELECT o.order_id,o.order_date,o.order_total,o.payment_method,o.payment_status,o.order_status,m.customer_name FROM orders o INNER JOIN customer m ON m.customer_id=o.order_customer WHERE o.order_isDelete=0 ORDER BY o.order_date DESC,o.order_id DESC LIMIT 5"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | EasyOrder</title>
<link rel="stylesheet" href="public.css">
<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
</head>

<body class="admin-body">

<?php easyorder_admin_shell_start("admin_dashboard.php"); ?>

<?php if($authorization_flash): ?>
	<div class="admin-alert admin-alert-<?php echo htmlspecialchars($authorization_flash["type"],ENT_QUOTES,"UTF-8"); ?>" role="status">
		<?php echo htmlspecialchars($authorization_flash["message"],ENT_QUOTES,"UTF-8"); ?>
	</div>
<?php endif; ?>

<!-- Dashboard CONTENT only. Shared Sidebar, Topbar, Footer are untouched. -->
<div class="edb-dashboard">
    <section class="edb-heading" aria-labelledby="edb-title">
        <h1 id="edb-title">Dashboard</h1>
        <p>Daily operations overview for EasyOrder.</p>
    </section>

    <!-- Four concise operational KPIs. -->
    <section class="edb-kpi-grid" aria-label="Daily operations statistics">
        <article class="edb-kpi-card">
            <span class="edb-kpi-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l1.2 13H3.8L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
            </span>
            <div class="edb-kpi-text"><h2>Today's Orders</h2><strong><?php echo $today_orders; ?></strong><p>Orders placed today</p></div>
        </article>
        <article class="edb-kpi-card">
            <span class="edb-kpi-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8V5a2 2 0 0 1 2-2h13v5"/><rect x="3" y="8" width="18" height="13" rx="2"/><path d="M14 12h7v5h-7a2.5 2.5 0 0 1 0-5Z"/><circle cx="16.5" cy="14.5" r=".65" fill="currentColor" stroke="none"/></svg>
            </span>
            <div class="edb-kpi-text"><h2>Today's Paid Sales</h2><strong>RM <?php echo number_format($today_sales,2); ?></strong><p>Collected from paid orders</p></div>
        </article>
        <article class="edb-kpi-card">
            <span class="edb-kpi-icon" aria-hidden="true">
                <?php echo easyorder_admin_icon("customers"); ?>
            </span>
            <div class="edb-kpi-text"><h2>Preparing Orders</h2><strong><?php echo $preparing_orders; ?></strong><p>Orders being prepared</p></div>
        </article>
        <article class="edb-kpi-card">
            <span class="edb-kpi-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 7h2m3 0h3M8 12h2m3 0h3M8 17h2m3 0h3"/></svg>
            </span>
            <div class="edb-kpi-text"><h2>Pending Cash Payments</h2><strong><?php echo $pending_cash_payments; ?></strong><p>Cash orders awaiting confirmation</p></div>
        </article>
    </section>

    <section class="edb-main-grid" aria-label="Sales and recent orders">
        <!-- Dynamic 7-day line/area chart; points change only when real sales change. -->
        <article class="edb-panel edb-sales-panel">
            <header class="edb-panel-head">
                <div><span class="edb-overline">SALES PERFORMANCE</span><h2>Paid Sales — Last 7 Days</h2></div>
                <strong class="edb-week-total">RM <?php echo number_format($seven_day_sales,2); ?></strong>
            </header>
            <div class="edb-chart-wrap">
                <svg class="edb-line-chart" viewBox="0 0 650 296" xmlns="http://www.w3.org/2000/svg" role="img" aria-labelledby="edb-chart-title edb-chart-description">
                    <title id="edb-chart-title">Paid sales over the last seven days</title>
                    <desc id="edb-chart-description"><?php echo htmlspecialchars(implode('; ',array_map(function($day) { return date('d M Y',strtotime($day['date'])).': RM '.number_format($day['value'],2); },$sales_chart)),ENT_QUOTES,'UTF-8'); ?></desc>
                    <defs><linearGradient id="edb-sales-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#EB3349" stop-opacity=".25"/><stop offset="100%" stop-color="#EB3349" stop-opacity=".01"/></linearGradient></defs>
                    <?php for($tick=0;$tick<=5;$tick++): ?>
                        <?php $line_y=$plot_bottom-($tick/5)*$plot_height; $tick_value=$chart_axis_max*$tick/5; ?>
                        <line x1="<?php echo $plot_left; ?>" y1="<?php echo number_format($line_y,2,'.',''); ?>" x2="<?php echo $plot_right; ?>" y2="<?php echo number_format($line_y,2,'.',''); ?>" stroke="#DEE4EB" stroke-dasharray="5 5" stroke-width="1"/>
                        <text x="<?php echo $plot_left-8; ?>" y="<?php echo number_format($line_y+4,2,'.',''); ?>" text-anchor="end" class="edb-axis-label">RM <?php echo number_format($tick_value,($tick_value==floor($tick_value) ? 0 : 2)); ?></text>
                    <?php endfor; ?>
                    <path d="<?php echo htmlspecialchars($area_path,ENT_QUOTES,'UTF-8'); ?>" fill="url(#edb-sales-fill)"/>
                    <path d="<?php echo htmlspecialchars($line_path,ENT_QUOTES,'UTF-8'); ?>" fill="none" stroke="#E21C35" stroke-width="3.2" stroke-linejoin="round" stroke-linecap="round"/>
                    <?php foreach($point_coords as $point): ?>
                        <circle cx="<?php echo number_format($point['x'],2,'.',''); ?>" cy="<?php echo number_format($point['y'],2,'.',''); ?>" r="5" fill="#FFF" stroke="#E21C35" stroke-width="2.5">
                            <title><?php echo htmlspecialchars(date('d M Y',strtotime($point['day']['date'])).': RM '.number_format($point['day']['value'],2),ENT_QUOTES,'UTF-8'); ?></title>
                        </circle>
                        <text x="<?php echo number_format($point['x'],2,'.',''); ?>" y="279" text-anchor="middle" class="edb-axis-label edb-weekday"><?php echo htmlspecialchars($point['day']['label'],ENT_QUOTES,'UTF-8'); ?></text>
                    <?php endforeach; ?>
                </svg>
            </div>
            <p class="edb-chart-note">Only orders with a Paid payment status are included in sales figures.</p>
        </article>

        <!-- Same order links and badges as the current dashboard. -->
        <article class="edb-panel edb-orders-panel">
            <header class="edb-panel-head">
                <div><span class="edb-overline">ORDER ACTIVITY</span><h2>Recent Orders</h2></div>
                <a class="edb-manage-orders" href="admin_order.php">Manage Orders <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 5 7 7-7 7"/></svg></a>
            </header>
            <?php if(count($recent_orders)>0): ?>
                <div class="edb-table-scroll">
                    <table class="edb-order-table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date &amp; Time</th><th>Total</th><th>Payment</th><th>Order Status</th></tr></thead>
                        <tbody>
                        <?php foreach($recent_orders as $order): ?>
                            <tr>
                                <td><a class="edb-order-link" href="admin_order_details.php?order_id=<?php echo (int)$order['order_id']; ?>">#<?php echo (int)$order['order_id']; ?></a><small><?php echo htmlspecialchars($order['payment_method'],ENT_QUOTES,'UTF-8'); ?></small></td>
                                <td><?php echo htmlspecialchars($order['customer_name'],ENT_QUOTES,'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(date('d M Y, h:i A',strtotime($order['order_date'])),ENT_QUOTES,'UTF-8'); ?></td>
                                <td>RM <?php echo number_format((float)$order['order_total'],2); ?></td>
                                <td><span class="admin-status-badge <?php echo easyorder_dashboard_status_class($order['payment_status']); ?>"><?php echo htmlspecialchars($order['payment_status'],ENT_QUOTES,'UTF-8'); ?></span></td>
                                <td><span class="admin-status-badge <?php echo easyorder_dashboard_status_class($order['order_status']); ?>"><?php echo htmlspecialchars($order['order_status'],ENT_QUOTES,'UTF-8'); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="edb-empty-orders">No orders yet. New customer orders will appear here.</div>
            <?php endif; ?>
        </article>
    </section>
</div>

<?php easyorder_admin_shell_end(); ?>

</body>
</html>
